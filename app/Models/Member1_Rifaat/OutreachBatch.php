<?php

namespace App\Models\Member1_Rifaat;

use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OutreachBatch extends Model
{
    use HasFactory;

    protected $table = 'outreach_batches';

    public const STATUS_DISPATCHED = 'dispatched';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_TIMED_OUT = 'timed_out';
    public const STATUS_EXHAUSTED = 'exhausted';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'blood_request_id',
        'initiated_by',
        'batch_number',
        'batch_size',
        'timeout_minutes',
        'status',
        'priority_strategy',
        'dispatched_at',
        'expires_at',
        'escalated_at',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'batch_number' => 'integer',
            'batch_size' => 'integer',
            'timeout_minutes' => 'integer',
            'dispatched_at' => 'datetime',
            'expires_at' => 'datetime',
            'escalated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(OutreachResponse::class, 'outreach_batch_id');
    }

    public function isTimedOut(): bool
    {
        return $this->status === self::STATUS_DISPATCHED
            && $this->expires_at !== null
            && Carbon::now()->gte($this->expires_at);
    }

    public function acceptedCount(): int
    {
        return $this->responses->where('status', OutreachResponse::STATUS_ACCEPTED)->count();
    }

    public function declinedCount(): int
    {
        return $this->responses->where('status', OutreachResponse::STATUS_DECLINED)->count();
    }

    public function pendingCount(): int
    {
        return $this->responses->where('status', OutreachResponse::STATUS_PENDING)->count();
    }
}
