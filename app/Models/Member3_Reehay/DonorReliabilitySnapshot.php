<?php

namespace App\Models\Member3_Reehay;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorReliabilitySnapshot extends Model
{
    use HasFactory;

    protected $table = 'donor_reliability_snapshots';

    public const BASE_SCORE = 50;
    public const MIN_SCORE = 0;
    public const MAX_SCORE = 100;

    public const TIER_EXEMPLARY = 'exemplary';
    public const TIER_RELIABLE = 'reliable';
    public const TIER_DEVELOPING = 'developing';
    public const TIER_WATCHLIST = 'watchlist';
    public const TIER_RESTRICTED = 'restricted';

    protected $fillable = [
        'user_id',
        'score',
        'tier',
        'total_accepted',
        'total_declined',
        'total_ignored',
        'total_completed',
        'total_cancelled',
        'total_no_show',
        'avg_response_minutes',
        'last_calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'total_accepted' => 'integer',
            'total_declined' => 'integer',
            'total_ignored' => 'integer',
            'total_completed' => 'integer',
            'total_cancelled' => 'integer',
            'total_no_show' => 'integer',
            'avg_response_minutes' => 'integer',
            'last_calculated_at' => 'datetime',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function tierMeta(int $score): array
    {
        return match (true) {
            $score >= 85 => [
                'key' => self::TIER_EXEMPLARY,
                'label' => 'Exemplary',
                'color' => 'emerald',
                'multiplier' => '1.30x',
                'description' => 'Top-tier responder prioritized first for SOS emergencies.',
            ],
            $score >= 70 => [
                'key' => self::TIER_RELIABLE,
                'label' => 'Reliable',
                'color' => 'blue',
                'multiplier' => '1.15x',
                'description' => 'Consistently responds and fulfills scheduled donations.',
            ],
            $score >= 50 => [
                'key' => self::TIER_DEVELOPING,
                'label' => 'Developing',
                'color' => 'slate',
                'multiplier' => '1.00x',
                'description' => 'Standard baseline standing with room to build trust.',
            ],
            $score >= 30 => [
                'key' => self::TIER_WATCHLIST,
                'label' => 'Watchlist',
                'color' => 'amber',
                'multiplier' => '0.75x',
                'description' => 'Recent missed responses or cancellations lowered priority.',
            ],
            default => [
                'key' => self::TIER_RESTRICTED,
                'label' => 'Restricted',
                'color' => 'red',
                'multiplier' => '0.50x',
                'description' => 'Repeated no-shows; requires confirmed donations to recover.',
            ],
        };
    }

    public function getTierInfoAttribute(): array
    {
        return self::tierMeta($this->score);
    }

    public function acceptanceRate(): ?float
    {
        $total = $this->total_accepted + $this->total_declined + $this->total_ignored;
        if ($total === 0) {
            return null;
        }

        return round(($this->total_accepted / $total) * 100, 1);
    }
}
