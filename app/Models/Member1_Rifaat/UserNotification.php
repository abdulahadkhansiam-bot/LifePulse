<?php

namespace App\Models\Member1_Rifaat;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    use HasFactory;

    protected $table = 'user_notifications';

    public const CATEGORY_OUTREACH = 'outreach';
    public const CATEGORY_EXPIRY = 'expiry';
    public const CATEGORY_ELIGIBILITY = 'eligibility';
    public const CATEGORY_EMERGENCY = 'emergency';
    public const CATEGORY_SYSTEM = 'system';

    public const SEVERITY_INFO = 'info';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    protected $fillable = [
        'user_id',
        'category',
        'severity',
        'title',
        'message',
        'action_url',
        'action_label',
        'metadata',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public static function unreadCountFor(?int $userId): int
    {
        if (! $userId) {
            return 0;
        }

        return static::where('user_id', $userId)->where('is_read', false)->count();
    }
}
