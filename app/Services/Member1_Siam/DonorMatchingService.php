<?php

namespace App\Services\Member1_Siam;

use App\Models\Member1_Siam\BloodRequest;
use App\Models\Member1_Siam\DonorProfile;
use App\Models\Member1_Siam\DonorResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The donor-matching engine (Feature 4).
 *
 * Ranks eligible donors for a given BloodRequest by:
 *   - blood-group compatibility tier  (40%)
 *   - proximity (Haversine distance)  (30%)
 *   - historical reliability_score    (20%)
 *   - availability recency            (10%)
 *
 * Resolvable from the container - depends on BloodCompatibilityService
 * and DistanceService which are both stateless.
 */
class DonorMatchingService
{
    /** Days the matching engine considers "recently donated". */
    protected const AVAILABILITY_HORIZON_DAYS = 90;

    public function __construct(
        protected BloodCompatibilityService $compatibility,
        protected DistanceService $distance,
    ) {}

    /**
     * Build the ranked list of eligible donors for $request inside a
     * $radiusKm circle around the request (or its delivery center).
     *
     * @return Collection<int, \stdClass>
     */
    public function rankEligibleDonors(BloodRequest $request, float $radiusKm = 50): Collection
    {
        $recipientGroup = strtoupper(trim((string) $request->blood_group));
        $compatibleGroups = $this->compatibility->compatibleDonorGroups($recipientGroup);

        // 1. Seed: available donors whose blood group is compatible.
        $donors = DonorProfile::with('user')
            ->where('is_available', true)
            ->whereIn('blood_group', $compatibleGroups)
            ->get();

        // 2. Eligibility filter (engine + 56-day cool-down window).
        $donors = $donors->filter(function (DonorProfile $profile): bool {
            if (! $profile->isEligible()) {
                return false;
            }
            if ($profile->next_eligible_date
                && $profile->next_eligible_date->isFuture()) {
                return false;
            }

            return true;
        });

        // 3. Geo filter - drop donors without coords or outside radius.
        $origin = $this->requestOrigin($request);

        $ranked = [];
        foreach ($donors as $profile) {
            $distanceKm = $this->distance->distanceKmBetween($origin, $profile);

            if ($distanceKm === null) {
                continue;
            }
            if ($distanceKm > $radiusKm) {
                continue;
            }

            $ranked[] = $this->buildRankedEntry(
                $profile,
                $recipientGroup,
                $distanceKm,
                $radiusKm,
            );
        }

        // 5. Sort by composite score DESC (then by distance ASC for stability).
        usort($ranked, function (\stdClass $a, \stdClass $b): int {
            if ($b->score === $a->score) {
                return $a->distance_km <=> $b->distance_km;
            }

            return $b->score <=> $a->score;
        });

        return collect($ranked);
    }

    /**
     * Create pending DonorResponse rows for the top $batchSize donors
     * in $ranked. Donors that already have a response for this
     * request are skipped (idempotent).
     *
     * @param  Collection<int, \stdClass>  $ranked
     * @return int                          Number of donors notified.
     */
    public function notifyMatchedDonors(
        BloodRequest $request,
        Collection $ranked,
        int $batchSize = 10,
    ): int {
        if ($ranked->isEmpty() || $batchSize <= 0) {
            return 0;
        }

        // Existing donor IDs for this request - to make the batch idempotent.
        $existingDonorIds = DonorResponse::where('blood_request_id', $request->getKey())
            ->pluck('donor_id')
            ->all();

        $top = $ranked->take($batchSize);
        $notified = 0;

        foreach ($top as $index => $entry) {
            /** @var DonorProfile $profile */
            $profile = $entry->donor_profile;
            $donorId = $profile->user_id;

            if (in_array($donorId, $existingDonorIds, true)) {
                continue;
            }

            DonorResponse::create([
                'blood_request_id' => $request->getKey(),
                'donor_id'         => $donorId,
                'status'           => 'pending',
                'rank'             => $index + 1,
                'distance_km'      => round($entry->distance_km, 2),
                'responded_at'     => null,
            ]);

            $notified++;
        }

        return $notified;
    }

    // -----------------------------------------------------------------
    // Internals
    // -----------------------------------------------------------------

    /**
     * Determine the lat/lng used as the matching origin. Falls back to
     * the request's associated BloodCenter if the request itself has
     * no coordinates.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    protected function requestOrigin(BloodRequest $request): ?array
    {
        $lat = $request->latitude  !== null ? (float) $request->latitude  : null;
        $lon = $request->longitude !== null ? (float) $request->longitude : null;

        if ($lat !== null && $lon !== null && ! ($lat === 0.0 && $lon === 0.0)) {
            return ['latitude' => $lat, 'longitude' => $lon];
        }

        $center = $request->center;
        if ($center
            && $center->latitude  !== null
            && $center->longitude !== null) {
            return [
                'latitude'  => (float) $center->latitude,
                'longitude' => (float) $center->longitude,
            ];
        }

        return null;
    }

    /**
     * Assemble a single ranked entry with a composite score and a
     * breakdown of how each component contributed.
     */
    protected function buildRankedEntry(
        DonorProfile $profile,
        string $recipientGroup,
        float $distanceKm,
        float $radiusKm,
    ): \stdClass {
        // --- component scores (each 0..100) ---

        $compatibilityScore = $this->compatibility->compatibilityTierScore(
            $recipientGroup,
            (string) $profile->blood_group,
        );

        // distance: 100 at 0 km, linearly decaying to 0 at $radiusKm.
        $distanceScore = max(0.0, 100.0 * (1.0 - ($distanceKm / max(1.0, $radiusKm))));

        $reliabilityScore = $this->clampReliability((float) ($profile->reliability_score ?? 0));

        $availabilityScore = $this->availabilityScore($profile->last_donation_date);

        // --- weighted composite ---
        $composite = 0.40 * $compatibilityScore
                   + 0.30 * $distanceScore
                   + 0.20 * $reliabilityScore
                   + 0.10 * $availabilityScore;

        $entry = new \stdClass();
        $entry->donor_profile    = $profile;
        $entry->user             = $profile->user;
        $entry->blood_group      = $profile->blood_group;
        $entry->distance_km      = round($distanceKm, 2);
        $entry->score            = round($composite, 2);
        $entry->score_breakdown = [
            'compatibility' => round($compatibilityScore, 2),
            'distance'      => round($distanceScore, 2),
            'reliability'   => round($reliabilityScore, 2),
            'availability'  => round($availabilityScore, 2),
        ];

        return $entry;
    }

    /**
     * Reliability is stored as 0..100 on DonorProfile but we clamp it
     * defensively in case a legacy row has a 0..1 ratio.
     */
    protected function clampReliability(float $raw): float
    {
        if ($raw >= 0.0 && $raw <= 1.0) {
            // Looks like a 0..1 ratio - normalise.
            return $raw * 100.0;
        }

        return max(0.0, min(100.0, $raw));
    }

    /**
     * Availability recency score: donors who haven't donated recently
     * score higher. A donor who has never donated gets 100.
     *
     * Days since last donation is normalised over AVAILABILITY_HORIZON_DAYS.
     */
    protected function availabilityScore(?Carbon $lastDonation): float
    {
        if ($lastDonation === null) {
            return 100.0;
        }

        $daysSince = (int) $lastDonation->startOfDay()
            ->diffInDays(Carbon::now()->startOfDay(), false);

        if ($daysSince <= 0) {
            return 0.0;
        }

        return max(0.0, min(100.0, 100.0 * ($daysSince / self::AVAILABILITY_HORIZON_DAYS)));
    }
}
