<?php

namespace App\Models\Member1_Rifaat;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDeliveryLog extends Model
{
    use HasFactory;

    protected $table = 'notification_delivery_logs';

    public const CHANNEL_IN_APP = 'in_app';
    public const CHANNEL_EMAIL = 'email';

    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_SENT = 'sent';
    public const STATUS_SKIPPED = 'skipped_by_preference';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'user_notification_id',
        'channel',
        'category',
        'recipient_address',
        'subject',
        'status',
        'error_message',
        'dispatched_at',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(UserNotification::class, 'user_notification_id');
    }
}
