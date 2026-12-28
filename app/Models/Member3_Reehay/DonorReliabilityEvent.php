<?php

namespace App\Models\Member3_Reehay;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorReliabilityEvent extends Model
{
    use HasFactory;

    protected $table = 'donor_reliability_events';

    public const EVENT_DONATION_COMPLETED = 'donation_completed';
    public const EVENT_OUTREACH_ACCEPTED = 'outreach_accepted';
    public const EVENT_FAST_RESPONSE = 'fast_response';
    public const EVENT_OUTREACH_DECLINED = 'outreach_declined';
    public const EVENT_OUTREACH_IGNORED = 'outreach_ignored';
    public const EVENT_APPOINTMENT_CANCELLED_EARLY = 'appointment_cancelled_early';
    public const EVENT_APPOINTMENT_CANCELLED_LATE = 'appointment_cancelled_late';
    public const EVENT_APPOINTMENT_NO_SHOW = 'appointment_no_show';
    public const EVENT_MANUAL_ADJUSTMENT = 'manual_adjustment';

    /**
     * Default point deltas per reliability event type.
     */
    public const EVENT_WEIGHTS = [
        self::EVENT_DONATION_COMPLETED => 10,
        self::EVENT_OUTREACH_ACCEPTED => 5,
        self::EVENT_FAST_RESPONSE => 3,
        self::EVENT_OUTREACH_DECLINED => 0,
        self::EVENT_OUTREACH_IGNORED => -4,
        self::EVENT_APPOINTMENT_CANCELLED_EARLY => -2,
        self::EVENT_APPOINTMENT_CANCELLED_LATE => -5,
        self::EVENT_APPOINTMENT_NO_SHOW => -15,
        self::EVENT_MANUAL_ADJUSTMENT => 0,
    ];

    public const EVENT_LABELS = [
        self::EVENT_DONATION_COMPLETED => 'Completed Blood Donation',
        self::EVENT_OUTREACH_ACCEPTED => 'Accepted Outreach Request',
        self::EVENT_FAST_RESPONSE => 'Fast Response (≤ 15 min)',
        self::EVENT_OUTREACH_DECLINED => 'Honest Decline (Neutral)',
        self::EVENT_OUTREACH_IGNORED => 'Ignored Outreach (Timed Out)',
        self::EVENT_APPOINTMENT_CANCELLED_EARLY => 'Cancelled Early (> 24h notice)',
        self::EVENT_APPOINTMENT_CANCELLED_LATE => 'Cancelled Late (≤ 24h notice)',
        self::EVENT_APPOINTMENT_NO_SHOW => 'Appointment No-Show',
        self::EVENT_MANUAL_ADJUSTMENT => 'Manual Administrative Adjustment',
    ];

    protected $fillable = [
        'user_id',
        'event_type',
        'score_delta',
        'score_before',
        'score_after',
        'source_type',
        'source_id',
        'reason',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'score_delta' => 'integer',
            'score_before' => 'integer',
            'score_after' => 'integer',
            'source_id' => 'integer',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function label(): string
    {
        return self::EVENT_LABELS[$this->event_type] ?? ucfirst(str_replace('_', ' ', $this->event_type));
    }
}
