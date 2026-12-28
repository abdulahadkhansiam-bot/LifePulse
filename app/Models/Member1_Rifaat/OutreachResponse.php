<?php

namespace App\Models\Member1_Rifaat;

use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutreachResponse extends Model
{
    use HasFactory;

    protected $table = 'outreach_responses';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_EXPIRED = 'expired';

    public const MATCH_EXACT = 'exact';
    public const MATCH_COMPATIBLE = 'compatible';

    protected $fillable = [
        'outreach_batch_id',
        'blood_request_id',
        'donor_id',
        'action_token',
        'priority_rank',
        'match_type',
        'status',
        'sent_at',
        'responded_at',
        'decline_reason',
    ];

    protected function casts(): array
    {
        return [
            'priority_rank' => 'integer',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(OutreachBatch::class, 'outreach_batch_id');
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function isTokenExpired(): bool
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        $batch = $this->batch;
        if (! $batch) {
            return true;
        }

        if (in_array($batch->status, [OutreachBatch::STATUS_TIMED_OUT, OutreachBatch::STATUS_CANCELLED, OutreachBatch::STATUS_EXHAUSTED], true)) {
            return true;
        }

        return $batch->expires_at !== null && Carbon::now()->gt($batch->expires_at);
    }
}
