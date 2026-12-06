<?php

namespace App\Models\Member4_Reehay;

use App\Models\User;
use App\Models\Member4_Reehay\BloodRequest as ReehayBloodRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Abuse Flag (Feature R14: Spam and Fraud Prevention).
 *
 * Heuristic rules engine flags suspicious duplicate patient requests
 * within 7 days and suspicious posting frequencies for administrator
 * moderation.
 */
class AbuseFlag extends Model
{
    use HasFactory;

    protected $table = 'abuse_flags';

    // Flag types produced by the heuristic rules engine
    public const TYPE_DUPLICATE_REQUEST = 'duplicate_request';
    public const TYPE_HIGH_POSTING_FREQUENCY = 'high_posting_frequency';
    public const TYPE_SUSPICIOUS_PATTERN = 'suspicious_pattern';

    // Severity levels
    public const SEVERITY_LOW = 'low';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_CRITICAL = 'critical';

    // Review statuses
    public const STATUS_OPEN = 'open';
    public const STATUS_DISMISSED = 'dismissed';
    public const STATUS_ACTIONED = 'actioned';

    // Heuristic thresholds
    public const DUPLICATE_WINDOW_DAYS = 7; // duplicate requests within 7 days
    public const HIGH_FREQUENCY_MAX_PER_DAY = 5; // more than 5 posts/day is suspicious

    protected $fillable = [
        'user_id',
        'blood_request_id',
        'reviewed_by',
        'flag_type',
        'severity',
        'reason',
        'evidence',
        'status',
        'reviewed_at',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'evidence' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(ReehayBloodRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ─── Domain Logic ─────────────────────────────────────────

    /**
     * Whether this flag is still awaiting moderator review.
     */
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Whether this flag requires urgent admin attention.
     */
    public function isCritical(): bool
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }

    /**
     * Mark the flag as reviewed by an administrator.
     */
    public function review(User $admin, string $status, string $notes = null): void
    {
        $this->status = $status;
        $this->reviewed_by = $admin->id;
        $this->reviewed_at = Carbon::now();
        $this->admin_notes = $notes;
        $this->save();
    }

    /**
     * Severity label for display.
     */
    public function severityLabel(): string
    {
        return match ($this->severity) {
            self::SEVERITY_LOW => 'Low',
            self::SEVERITY_WARNING => 'Warning',
            self::SEVERITY_CRITICAL => 'Critical',
            default => 'Unknown',
        };
    }

    // ─── Query Scopes ─────────────────────────────────────────

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }
}
