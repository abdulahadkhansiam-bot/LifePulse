<?php

namespace App\Models\Member1_Rifaat;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory;

    protected $table = 'notification_preferences';

    protected $fillable = [
        'user_id',
        'in_app_enabled',
        'email_enabled',
        'outreach_alerts',
        'expiry_alerts',
        'eligibility_alerts',
        'emergency_override',
    ];

    protected function casts(): array
    {
        return [
            'in_app_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'outreach_alerts' => 'boolean',
            'expiry_alerts' => 'boolean',
            'eligibility_alerts' => 'boolean',
            'emergency_override' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function forUser(int $userId): self
    {
        return static::firstOrCreate(
            ['user_id' => $userId],
            [
                'in_app_enabled' => true,
                'email_enabled' => true,
                'outreach_alerts' => true,
                'expiry_alerts' => true,
                'eligibility_alerts' => true,
                'emergency_override' => true,
            ]
        );
    }

    public function allowsCategory(string $category, string $severity = 'info'): bool
    {
        if ($severity === 'critical' && $this->emergency_override) {
            return true;
        }

        return match ($category) {
            UserNotification::CATEGORY_OUTREACH, UserNotification::CATEGORY_EMERGENCY => $this->outreach_alerts,
            UserNotification::CATEGORY_EXPIRY => $this->expiry_alerts,
            UserNotification::CATEGORY_ELIGIBILITY => $this->eligibility_alerts,
            default => true,
        };
    }
}
