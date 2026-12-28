<?php

namespace App\Services\Member3_Reehay;

use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorReliabilityEvent;
use App\Models\Member3_Reehay\DonorReliabilitySnapshot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReliabilityScoreService
{
    /**
     * Clamp any score strictly between 0 and 100.
     */
    public function clampScore(int $score): int
    {
        return max(
            DonorReliabilitySnapshot::MIN_SCORE,
            min(DonorReliabilitySnapshot::MAX_SCORE, $score)
        );
    }

    /**
     * Get or initialize a donor's reliability snapshot.
     */
    public function getOrCreateSnapshot(User $donor): DonorReliabilitySnapshot
    {
        $snapshot = DonorReliabilitySnapshot::where('user_id', $donor->id)->first();
        if ($snapshot) {
            return $snapshot;
        }

        $tierMeta = DonorReliabilitySnapshot::tierMeta(DonorReliabilitySnapshot::BASE_SCORE);

        return DonorReliabilitySnapshot::create([
            'user_id' => $donor->id,
            'score' => DonorReliabilitySnapshot::BASE_SCORE,
            'tier' => $tierMeta['key'],
            'last_calculated_at' => Carbon::now(),
        ]);
    }

    /**
     * Record a reliability event, update the snapshot, and sync donor_profiles.reliability_score.
     */
    public function recordEvent(
        User $donor,
        string $eventType,
        ?string $reason = null,
        ?int $deltaOverride = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?int $recordedBy = null
    ): DonorReliabilityEvent {
        return DB::transaction(function () use ($donor, $eventType, $reason, $deltaOverride, $sourceType, $sourceId, $recordedBy) {
            $snapshot = $this->getOrCreateSnapshot($donor);
            $scoreBefore = $snapshot->score;
            $delta = $deltaOverride ?? (DonorReliabilityEvent::EVENT_WEIGHTS[$eventType] ?? 0);
            $scoreAfter = $this->clampScore($scoreBefore + $delta);
            $tierMeta = DonorReliabilitySnapshot::tierMeta($scoreAfter);

            $event = DonorReliabilityEvent::create([
                'user_id' => $donor->id,
                'event_type' => $eventType,
                'score_delta' => $delta,
                'score_before' => $scoreBefore,
                'score_after' => $scoreAfter,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'reason' => $reason ?? DonorReliabilityEvent::EVENT_LABELS[$eventType] ?? null,
                'recorded_by' => $recordedBy,
            ]);

            $updates = [
                'score' => $scoreAfter,
                'tier' => $tierMeta['key'],
                'last_calculated_at' => Carbon::now(),
            ];

            match ($eventType) {
                DonorReliabilityEvent::EVENT_DONATION_COMPLETED => $updates['total_completed'] = $snapshot->total_completed + 1,
                DonorReliabilityEvent::EVENT_OUTREACH_ACCEPTED => $updates['total_accepted'] = $snapshot->total_accepted + 1,
                DonorReliabilityEvent::EVENT_OUTREACH_DECLINED => $updates['total_declined'] = $snapshot->total_declined + 1,
                DonorReliabilityEvent::EVENT_OUTREACH_IGNORED => $updates['total_ignored'] = $snapshot->total_ignored + 1,
                DonorReliabilityEvent::EVENT_APPOINTMENT_CANCELLED_EARLY,
                DonorReliabilityEvent::EVENT_APPOINTMENT_CANCELLED_LATE => $updates['total_cancelled'] = $snapshot->total_cancelled + 1,
                DonorReliabilityEvent::EVENT_APPOINTMENT_NO_SHOW => $updates['total_no_show'] = $snapshot->total_no_show + 1,
                default => null,
            };

            $snapshot->update($updates);
            $this->syncToDonorProfile($donor->id, $scoreAfter);

            return $event;
        });
    }

    /**
     * Recalculate a donor's reliability score from live platform history across:
     * - donor_donations (R2)
     * - appointments (R9)
     * - outreach_responses (R5)
     * - donor_responses (R4)
     * - manual adjustments in donor_reliability_events (R13)
     */
    public function recalculateFromHistory(User $donor): DonorReliabilitySnapshot
    {
        return DB::transaction(function () use ($donor) {
            $score = DonorReliabilitySnapshot::BASE_SCORE;
            $completed = 0;
            $cancelled = 0;
            $noShow = 0;
            $accepted = 0;
            $declined = 0;
            $ignored = 0;
            $responseTimes = [];

            // 1. Verified donations (R2)
            if (Schema::hasTable('donor_donations')) {
                $verifiedDonations = DonorDonation::where('user_id', $donor->id)
                    ->where('status', DonorDonation::STATUS_VERIFIED)
                    ->count();
                $completed += $verifiedDonations;
                $score += $verifiedDonations * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_DONATION_COMPLETED];
            }

            // 2. Appointments (R9)
            if (Schema::hasTable('appointments')) {
                $apptRows = DB::table('appointments')
                    ->where('donor_id', $donor->id)
                    ->select('status', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('status')
                    ->pluck('cnt', 'status');

                $apptCompleted = (int) ($apptRows['completed'] ?? 0);
                $apptCancelled = (int) ($apptRows['cancelled'] ?? 0);
                $apptNoShow = (int) ($apptRows['no_show'] ?? 0);

                $completed += $apptCompleted;
                $cancelled += $apptCancelled;
                $noShow += $apptNoShow;

                $score += $apptCompleted * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_DONATION_COMPLETED];
                $score += $apptCancelled * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_APPOINTMENT_CANCELLED_EARLY];
                $score += $apptNoShow * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_APPOINTMENT_NO_SHOW];
            }

            // 3. Batch outreach responses (R5)
            if (Schema::hasTable('outreach_responses')) {
                $outreach = DB::table('outreach_responses')
                    ->where('donor_id', $donor->id)
                    ->select('status', 'sent_at', 'responded_at')
                    ->get();

                foreach ($outreach as $row) {
                    if ($row->status === 'accepted') {
                        $accepted++;
                        $score += DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_OUTREACH_ACCEPTED];
                    } elseif ($row->status === 'declined') {
                        $declined++;
                    } elseif ($row->status === 'expired') {
                        $ignored++;
                        $score += DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_OUTREACH_IGNORED];
                    }

                    if ($row->sent_at && $row->responded_at) {
                        $minutes = max(0, (int) Carbon::parse($row->sent_at)->diffInMinutes(Carbon::parse($row->responded_at)));
                        $responseTimes[] = $minutes;
                        if ($minutes <= 15 && $row->status === 'accepted') {
                            $score += DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_FAST_RESPONSE];
                        }
                    }
                }
            }

            // 4. Donor matching responses (R4)
            if (Schema::hasTable('donor_responses')) {
                $respRows = DB::table('donor_responses')
                    ->where('donor_id', $donor->id)
                    ->select('status', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('status')
                    ->pluck('cnt', 'status');

                $dAccepted = (int) ($respRows['accepted'] ?? 0);
                $dDeclined = (int) ($respRows['declined'] ?? 0);
                $dExpired = (int) ($respRows['expired'] ?? 0);

                $accepted += $dAccepted;
                $declined += $dDeclined;
                $ignored += $dExpired;

                $score += $dAccepted * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_OUTREACH_ACCEPTED];
                $score += $dExpired * DonorReliabilityEvent::EVENT_WEIGHTS[DonorReliabilityEvent::EVENT_OUTREACH_IGNORED];
            }

            // 5. Explicit manual adjustments recorded in the event ledger
            $manualDelta = (int) DonorReliabilityEvent::where('user_id', $donor->id)
                ->where('event_type', DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT)
                ->sum('score_delta');
            $score += $manualDelta;

            $finalScore = $this->clampScore($score);
            $tierMeta = DonorReliabilitySnapshot::tierMeta($finalScore);
            $avgResponse = count($responseTimes) > 0
                ? (int) round(array_sum($responseTimes) / count($responseTimes))
                : null;

            $snapshot = DonorReliabilitySnapshot::updateOrCreate(
                ['user_id' => $donor->id],
                [
                    'score' => $finalScore,
                    'tier' => $tierMeta['key'],
                    'total_accepted' => $accepted,
                    'total_declined' => $declined,
                    'total_ignored' => $ignored,
                    'total_completed' => $completed,
                    'total_cancelled' => $cancelled,
                    'total_no_show' => $noShow,
                    'avg_response_minutes' => $avgResponse,
                    'last_calculated_at' => Carbon::now(),
                ]
            );

            $this->syncToDonorProfile($donor->id, $finalScore);

            return $snapshot;
        });
    }

    /**
     * Get ranked donors ordered by reliability score descending.
     */
    public function getRankings(int $limit = 20, ?string $bloodGroup = null): Collection
    {
        $query = DonorReliabilitySnapshot::with('donor:id,name,email,blood_group,city,role')
            ->orderByDesc('score')
            ->orderByDesc('total_completed')
            ->limit($limit);

        if ($bloodGroup) {
            $query->whereHas('donor', function ($q) use ($bloodGroup) {
                $q->where('blood_group', $bloodGroup);
            });
        }

        return $query->get();
    }

    /**
     * Batch recalculate reliability snapshots for all donors.
     */
    public function recalculateAllDonors(): int
    {
        $count = 0;
        User::where('role', User::ROLE_DONOR)->chunkById(100, function ($donors) use (&$count) {
            foreach ($donors as $donor) {
                $this->recalculateFromHistory($donor);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Sync computed reliability_score back into the shared donor_profiles table if present.
     */
    protected function syncToDonorProfile(int $userId, int $score): void
    {
        if (! Schema::hasTable('donor_profiles') || ! Schema::hasColumn('donor_profiles', 'reliability_score')) {
            return;
        }

        DB::table('donor_profiles')
            ->where('user_id', $userId)
            ->update(['reliability_score' => $score]);
    }
}
