<?php

namespace App\Services\Member3_Reehay;

use App\Models\Member1_Rifaat\UserNotification;
use App\Models\Member3_Reehay\DonorCard;
use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorMilestone;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MilestoneService
{
    /**
     * Count total verified donations for a donor.
     */
    public function countVerifiedDonations(User $donor): int
    {
        return DonorDonation::where('user_id', $donor->id)
            ->verified()
            ->count();
    }

    /**
     * Record a new donation. If recorded by hospital/admin staff, it can be
     * verified immediately; donor self-logs remain pending until confirmed.
     */
    public function recordDonation(User $donor, array $data, ?User $actor = null): DonorDonation
    {
        $autoVerify = $actor && in_array($actor->role, [User::ROLE_HOSPITAL, User::ROLE_ADMIN], true);

        return DB::transaction(function () use ($donor, $data, $actor, $autoVerify) {
            $donation = DonorDonation::create([
                'user_id' => $donor->id,
                'blood_request_id' => $data['blood_request_id'] ?? null,
                'donation_date' => $data['donation_date'],
                'blood_group' => $data['blood_group'] ?? ($donor->blood_group ?? 'O+'),
                'component_type' => $data['component_type'] ?? 'whole_blood',
                'volume_ml' => (int) ($data['volume_ml'] ?? 450),
                'center_name' => $data['center_name'],
                'status' => $autoVerify ? DonorDonation::STATUS_VERIFIED : DonorDonation::STATUS_PENDING,
                'verified_by' => $autoVerify ? $actor->id : null,
                'verified_at' => $autoVerify ? Carbon::now() : null,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($autoVerify) {
                $this->evaluateMilestones($donor);
                $this->refreshActiveCardIfExists($donor);
            }

            return $donation;
        });
    }

    /**
     * Verify a pending donation, unlock any new milestones, and notify the donor.
     */
    public function verifyDonation(DonorDonation $donation, User $verifier): array
    {
        return DB::transaction(function () use ($donation, $verifier) {
            if ($donation->status !== DonorDonation::STATUS_VERIFIED) {
                $donation->update([
                    'status' => DonorDonation::STATUS_VERIFIED,
                    'verified_by' => $verifier->id,
                    'verified_at' => Carbon::now(),
                ]);
            }

            $donor = $donation->donor()->firstOrFail();
            $evaluation = $this->evaluateMilestones($donor);
            $card = $this->refreshActiveCardIfExists($donor);

            return [
                'donation' => $donation->fresh(),
                'evaluation' => $evaluation,
                'card' => $card,
            ];
        });
    }

    /**
     * Evaluate donor milestone eligibility and idempotently award new badges.
     */
    public function evaluateMilestones(User $donor): array
    {
        $total = $this->countVerifiedDonations($donor);
        $existingKeys = DonorMilestone::where('user_id', $donor->id)
            ->pluck('tier_key')
            ->all();

        $newlyUnlocked = [];

        foreach (DonorMilestone::TIERS as $tier) {
            if ($total >= $tier['required'] && ! in_array($tier['key'], $existingKeys, true)) {
                $milestone = DonorMilestone::create([
                    'user_id' => $donor->id,
                    'tier_key' => $tier['key'],
                    'tier_name' => $tier['name'],
                    'badge_icon' => $tier['icon'],
                    'badge_color' => $tier['color'],
                    'donations_required' => $tier['required'],
                    'donations_at_unlock' => $total,
                    'achieved_at' => Carbon::now(),
                ]);

                $newlyUnlocked[] = $milestone;
                $this->sendMilestoneNotification($donor, $milestone);
            }
        }

        $unlocked = DonorMilestone::where('user_id', $donor->id)
            ->orderBy('donations_required')
            ->get();

        $highest = DonorMilestone::highestTierForCount($total);
        $next = DonorMilestone::nextTierForCount($total);

        if ($next === null) {
            $progress = 100;
            $remaining = 0;
        } else {
            $prevRequired = $highest ? $highest['required'] : 0;
            $span = max(1, $next['required'] - $prevRequired);
            $progress = (int) min(100, round((($total - $prevRequired) / $span) * 100));
            $remaining = max(0, $next['required'] - $total);
        }

        return [
            'total_donations' => $total,
            'lives_impacted' => $total * 3,
            'current_tier' => $highest ? $highest['name'] : 'New Donor',
            'current_tier_meta' => $highest,
            'next_tier' => $next,
            'donations_to_next' => $remaining,
            'progress_percent' => $progress,
            'unlocked' => $unlocked,
            'newly_unlocked' => $newlyUnlocked,
        ];
    }

    /**
     * Generate a new digital donor card (deactivating any prior active card).
     */
    public function generateCard(User $donor): DonorCard
    {
        return DB::transaction(function () use ($donor) {
            $evaluation = $this->evaluateMilestones($donor);

            DonorCard::where('user_id', $donor->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $year = Carbon::now()->format('Y');
            $sequence = str_pad((string) (DonorCard::count() + 1), 6, '0', STR_PAD_LEFT);
            $suffix = strtoupper(Str::random(4));
            $cardNumber = "LP-{$year}-{$sequence}-{$suffix}";

            return DonorCard::create([
                'user_id' => $donor->id,
                'card_number' => $cardNumber,
                'verification_token' => hash('sha256', $donor->id . '|' . Str::uuid() . '|' . microtime(true)),
                'blood_group' => $donor->blood_group ?? 'N/A',
                'total_donations' => $evaluation['total_donations'],
                'current_tier' => $evaluation['current_tier'],
                'issued_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ]);
        });
    }

    /**
     * Refresh the active card's counters and tier if the donor already has one.
     */
    public function refreshActiveCardIfExists(User $donor): ?DonorCard
    {
        $card = DonorCard::where('user_id', $donor->id)
            ->where('is_active', true)
            ->latest('issued_at')
            ->first();

        if (! $card) {
            return null;
        }

        $total = $this->countVerifiedDonations($donor);
        $highest = DonorMilestone::highestTierForCount($total);

        $card->update([
            'blood_group' => $donor->blood_group ?? $card->blood_group,
            'total_donations' => $total,
            'current_tier' => $highest ? $highest['name'] : 'New Donor',
        ]);

        return $card->fresh();
    }

    /**
     * Look up a card by its public verification token.
     */
    public function verifyByToken(string $token): ?DonorCard
    {
        return DonorCard::with('user')
            ->where('verification_token', $token)
            ->first();
    }

    /**
     * Return top donors ranked by verified donations.
     */
    public function getLeaderboard(int $limit = 10): Collection
    {
        return DonorDonation::select('user_id', DB::raw('COUNT(*) as verified_count'))
            ->verified()
            ->groupBy('user_id')
            ->orderByDesc('verified_count')
            ->limit($limit)
            ->with('donor:id,name,blood_group,city')
            ->get()
            ->map(function ($row) {
                $tier = DonorMilestone::highestTierForCount((int) $row->verified_count);

                return [
                    'donor' => $row->donor,
                    'verified_count' => (int) $row->verified_count,
                    'lives_impacted' => (int) $row->verified_count * 3,
                    'tier' => $tier ? $tier['name'] : 'New Donor',
                    'icon' => $tier ? $tier['icon'] : '🩸',
                ];
            });
    }

    /**
     * Render a crisp, print-ready standalone SVG digital donor card.
     * All dynamic values are strictly XML-escaped.
     */
    public function renderCardSvg(DonorCard $card): string
    {
        $esc = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $donorName = $esc($card->user?->name ?? 'Voluntary Donor');
        $bloodGroup = $esc($card->blood_group ?: 'N/A');
        $cardNumber = $esc($card->card_number);
        $tier = $esc($card->current_tier);
        $donations = (int) $card->total_donations;
        $lives = $donations * 3;
        $issued = $esc($card->issued_at?->format('d M Y') ?? '');
        $expires = $esc($card->expires_at?->format('d M Y') ?? 'No Expiry');
        $tokenShort = $esc(strtoupper(substr($card->verification_token, 0, 16)));
        $statusText = $card->isValid() ? 'VERIFIED ACTIVE' : 'INACTIVE / EXPIRED';
        $statusColor = $card->isValid() ? '#34d399' : '#f87171';

        // Deterministic decorative QR-style verification grid from token hash
        $hash = hash('sha256', $card->verification_token);
        $qrRects = '';
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $idx = ($r * 7 + $c) % 64;
                $isBorderCorner = ($r < 2 && $c < 2) || ($r < 2 && $c > 4) || ($r > 4 && $c < 2);
                if ($isBorderCorner || hexdec($hash[$idx]) >= 7) {
                    $x = 574 + ($c * 11);
                    $y = 198 + ($r * 11);
                    $qrRects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"9\" height=\"9\" rx=\"1.5\" fill=\"#0f172a\"/>";
                }
            }
        }

        return <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="720" height="420" viewBox="0 0 720 420">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0f172a"/>
      <stop offset="55%" stop-color="#1e293b"/>
      <stop offset="100%" stop-color="#450a0a"/>
    </linearGradient>
    <linearGradient id="accent" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#dc2626"/>
      <stop offset="100%" stop-color="#f43f5e"/>
    </linearGradient>
  </defs>
  <rect x="0" y="0" width="720" height="420" rx="28" fill="url(#bg)"/>
  <rect x="1" y="1" width="718" height="418" rx="27" fill="none" stroke="#334155" stroke-width="2"/>
  <rect x="0" y="0" width="720" height="10" rx="5" fill="url(#accent)"/>

  <!-- Brand Header -->
  <circle cx="56" cy="58" r="22" fill="#dc2626"/>
  <path d="M56 71l-1.5-1.3C49.4 65 46 62 46 58.2c0-3 2.4-5.4 5.4-5.4 1.7 0 3.3.8 4.6 2.1 1.3-1.3 2.9-2.1 4.6-2.1 3 0 5.4 2.4 5.4 5.4 0 3.8-3.4 6.8-8.5 11.5L56 71z" fill="#ffffff"/>
  <text x="90" y="56" font-family="Inter, Arial, sans-serif" font-size="24" font-weight="800" fill="#ffffff">Life<tspan fill="#ef4444">Pulse</tspan></text>
  <text x="90" y="74" font-family="Inter, Arial, sans-serif" font-size="11" font-weight="600" letter-spacing="1.5" fill="#94a3b8">OFFICIAL DIGITAL DONOR CARD</text>

  <!-- Status Pill -->
  <rect x="520" y="40" width="160" height="28" rx="14" fill="#0f172a" stroke="{$statusColor}" stroke-width="1.5"/>
  <circle cx="538" cy="54" r="4" fill="{$statusColor}"/>
  <text x="550" y="58" font-family="Inter, Arial, sans-serif" font-size="10" font-weight="700" letter-spacing="0.8" fill="{$statusColor}">{$statusText}</text>

  <!-- Blood Group Badge -->
  <rect x="40" y="114" width="122" height="122" rx="22" fill="#7f1d1d" fill-opacity="0.45" stroke="#ef4444" stroke-width="2"/>
  <text x="101" y="142" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="10" font-weight="700" letter-spacing="1.4" fill="#fca5a5">BLOOD GROUP</text>
  <text x="101" y="198" text-anchor="middle" font-family="Inter, Arial, sans-serif" font-size="48" font-weight="800" fill="#ffffff">{$bloodGroup}</text>

  <!-- Donor Identity -->
  <text x="186" y="138" font-family="Inter, Arial, sans-serif" font-size="11" font-weight="600" letter-spacing="1.2" fill="#94a3b8">DONOR NAME</text>
  <text x="186" y="170" font-family="Inter, Arial, sans-serif" font-size="28" font-weight="800" fill="#ffffff">{$donorName}</text>

  <text x="186" y="202" font-family="Inter, Arial, sans-serif" font-size="11" font-weight="600" letter-spacing="1.2" fill="#94a3b8">MILESTONE TIER</text>
  <text x="186" y="228" font-family="Inter, Arial, sans-serif" font-size="18" font-weight="700" fill="#fb7185">{$tier}</text>

  <!-- QR Verification Box -->
  <rect x="562" y="186" width="101" height="101" rx="12" fill="#f8fafc"/>
  {$qrRects}
  <text x="612" y="304" text-anchor="middle" font-family="monospace" font-size="9" fill="#94a3b8">{$tokenShort}</text>

  <!-- Stats Divider -->
  <line x1="40" y1="274" x2="532" y2="274" stroke="#334155" stroke-width="1"/>

  <text x="40" y="302" font-family="Inter, Arial, sans-serif" font-size="10" font-weight="600" letter-spacing="1.2" fill="#94a3b8">VERIFIED DONATIONS</text>
  <text x="40" y="330" font-family="Inter, Arial, sans-serif" font-size="26" font-weight="800" fill="#ffffff">{$donations}</text>

  <text x="200" y="302" font-family="Inter, Arial, sans-serif" font-size="10" font-weight="600" letter-spacing="1.2" fill="#94a3b8">LIVES IMPACTED</text>
  <text x="200" y="330" font-family="Inter, Arial, sans-serif" font-size="26" font-weight="800" fill="#34d399">Up to {$lives}</text>

  <text x="370" y="302" font-family="Inter, Arial, sans-serif" font-size="10" font-weight="600" letter-spacing="1.2" fill="#94a3b8">VALID UNTIL</text>
  <text x="370" y="328" font-family="Inter, Arial, sans-serif" font-size="16" font-weight="700" fill="#e2e8f0">{$expires}</text>

  <!-- Footer Strip -->
  <rect x="0" y="362" width="720" height="58" rx="0" fill="#020617" fill-opacity="0.7"/>
  <text x="40" y="396" font-family="monospace" font-size="13" font-weight="700" fill="#e2e8f0">CARD NO: {$cardNumber}</text>
  <text x="680" y="396" text-anchor="end" font-family="Inter, Arial, sans-serif" font-size="11" fill="#94a3b8">Issued {$issued} • LifePulse Network</text>
</svg>
SVG;
    }

    /**
     * Send an in-app notification when a milestone is unlocked (if R17 table exists).
     */
    protected function sendMilestoneNotification(User $donor, DonorMilestone $milestone): void
    {
        if (! Schema::hasTable('user_notifications')) {
            return;
        }

        try {
            UserNotification::create([
                'user_id' => $donor->id,
                'category' => UserNotification::CATEGORY_SYSTEM,
                'severity' => UserNotification::SEVERITY_INFO,
                'title' => "Milestone Unlocked: {$milestone->tier_name}",
                'message' => "Congratulations! You reached {$milestone->donations_required} verified donation(s) and earned the {$milestone->tier_name} badge.",
                'action_label' => 'View Milestones',
                'metadata' => [
                    'tier_key' => $milestone->tier_key,
                    'donations_required' => $milestone->donations_required,
                ],
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-fatal: do not block milestone awarding if notification table differs.
        }
    }
}
