<?php

namespace App\Models\Member4_Reehay;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Clinical Donor Screening Record (Feature R10).
 *
 * Hospital staff record donor vitals (heart rate, blood pressure,
 * temperature, hemoglobin) and enforce temporary or permanent deferral
 * dates with automated eligibility resets.
 */
class ClinicalScreeningRecord extends Model
{
    use HasFactory;

    protected $table = 'clinical_screening_records';

    // Deferral types
    public const DEFERRAL_NONE = 'none';
    public const DEFERRAL_TEMPORARY = 'temporary';
    public const DEFERRAL_PERMANENT = 'permanent';

    protected $fillable = [
        'user_id',
        'screened_by',
        'screening_date',
        'heart_rate',
        'blood_pressure_systolic',
        'blood_pressure_diastolic',
        'temperature_c',
        'hemoglobin_g_dl',
        'deferral_type',
        'deferral_reason',
        'deferral_until',
        'eligibility_reset_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'screening_date' => 'datetime',
            'heart_rate' => 'integer',
            'blood_pressure_systolic' => 'integer',
            'blood_pressure_diastolic' => 'integer',
            'temperature_c' => 'decimal:1',
            'hemoglobin_g_dl' => 'decimal:1',
            'deferral_until' => 'date',
            'eligibility_reset_date' => 'date',
        ];
    }

    // ─── Relationships ────────────────────────────────────────

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function screener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'screened_by');
    }

    // ─── Domain Logic ─────────────────────────────────────────

    /**
     * Whether this screening resulted in any deferral.
     */
    public function isDeferred(): bool
    {
        return $this->deferral_type !== self::DEFERRAL_NONE;
    }

    /**
     * Whether this is a permanent deferral (donor can never donate again).
     */
    public function isPermanentDeferral(): bool
    {
        return $this->deferral_type === self::DEFERRAL_PERMANENT;
    }

    /**
     * Whether this is a temporary deferral still within its window.
     */
    public function isTemporarilyDeferred(): bool
    {
        if ($this->deferral_type !== self::DEFERRAL_TEMPORARY) {
            return false;
        }

        return $this->deferral_until && Carbon::now()->lte($this->deferral_until);
    }

    /**
     * Whether the automated eligibility reset date has been reached.
     */
    public function isResetDue(): bool
    {
        return $this->eligibility_reset_date
            && Carbon::now()->gte($this->eligibility_reset_date);
    }

    /**
     * Human readable label for the deferral type.
     */
    public function deferralLabel(): string
    {
        return match ($this->deferral_type) {
            self::DEFERRAL_NONE => 'No Deferral',
            self::DEFERRAL_TEMPORARY => 'Temporary Deferral',
            self::DEFERRAL_PERMANENT => 'Permanent Deferral',
            default => 'Unknown',
        };
    }

    // ─── Query Scopes ─────────────────────────────────────────

    public function scopeForDonor($query, int $donorId)
    {
        return $query->where('user_id', $donorId);
    }

    public function scopeDeferred($query)
    {
        return $query->where('deferral_type', '!=', self::DEFERRAL_NONE);
    }

    public function scopePendingReset($query)
    {
        return $query->whereNull('eligibility_reset_date')
            ->orWhere('eligibility_reset_date', '<=', Carbon::now());
    }
}
