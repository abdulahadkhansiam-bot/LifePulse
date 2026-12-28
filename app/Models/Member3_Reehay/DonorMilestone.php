<?php

namespace App\Models\Member3_Reehay;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorMilestone extends Model
{
    use HasFactory;

    protected $table = 'donor_milestones';

    /**
     * Ordered milestone tier definitions (ascending by required donations).
     */
    public const TIERS = [
        [
            'key' => 'first_drop',
            'name' => 'First Drop',
            'required' => 1,
            'icon' => '🩸',
            'color' => 'rose',
            'description' => 'Completed your first verified blood donation.',
        ],
        [
            'key' => 'bronze',
            'name' => 'Bronze Lifesaver',
            'required' => 3,
            'icon' => '🥉',
            'color' => 'amber',
            'description' => 'Saved up to 9 lives through 3 verified donations.',
        ],
        [
            'key' => 'silver',
            'name' => 'Silver Guardian',
            'required' => 5,
            'icon' => '🥈',
            'color' => 'slate',
            'description' => 'Consistent commitment with 5 verified donations.',
        ],
        [
            'key' => 'gold',
            'name' => 'Gold Hero',
            'required' => 10,
            'icon' => '🥇',
            'color' => 'yellow',
            'description' => 'A true community hero with 10 verified donations.',
        ],
        [
            'key' => 'platinum',
            'name' => 'Platinum Champion',
            'required' => 20,
            'icon' => '💎',
            'color' => 'cyan',
            'description' => 'Extraordinary dedication across 20 verified donations.',
        ],
        [
            'key' => 'diamond',
            'name' => 'Diamond Legend',
            'required' => 50,
            'icon' => '👑',
            'color' => 'purple',
            'description' => 'Legendary lifetime impact with 50 verified donations.',
        ],
    ];

    protected $fillable = [
        'user_id',
        'tier_key',
        'tier_name',
        'badge_icon',
        'badge_color',
        'donations_required',
        'donations_at_unlock',
        'achieved_at',
    ];

    protected function casts(): array
    {
        return [
            'donations_required' => 'integer',
            'donations_at_unlock' => 'integer',
            'achieved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function highestTierForCount(int $count): ?array
    {
        $highest = null;
        foreach (self::TIERS as $tier) {
            if ($count >= $tier['required']) {
                $highest = $tier;
            }
        }

        return $highest;
    }

    public static function nextTierForCount(int $count): ?array
    {
        foreach (self::TIERS as $tier) {
            if ($count < $tier['required']) {
                return $tier;
            }
        }

        return null;
    }
}
