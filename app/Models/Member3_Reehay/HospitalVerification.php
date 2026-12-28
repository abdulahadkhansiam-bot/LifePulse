<?php

namespace App\Models\Member3_Reehay;

use App\Models\Member1_Rifaat\HospitalProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HospitalVerification extends Model
{
    use HasFactory;

    protected $table = 'hospital_verifications';

    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUSPENDED = 'suspended';

    public const TYPES = [
        'hospital' => 'Hospital',
        'blood_bank' => 'Blood Bank',
        'clinic' => 'Clinical Center',
        'ngo' => 'Voluntary Blood NGO',
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Pending Submission Review',
        self::STATUS_UNDER_REVIEW => 'Under Review',
        self::STATUS_APPROVED => 'Verified & Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_SUSPENDED => 'Suspended',
    ];

    /**
     * Allowed state transitions for KYC verification workflow.
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED, self::STATUS_REJECTED],
        self::STATUS_UNDER_REVIEW => [self::STATUS_APPROVED, self::STATUS_REJECTED],
        self::STATUS_APPROVED => [self::STATUS_SUSPENDED],
        self::STATUS_REJECTED => [self::STATUS_PENDING],
        self::STATUS_SUSPENDED => [self::STATUS_APPROVED, self::STATUS_REJECTED],
    ];

    protected $fillable = [
        'user_id',
        'hospital_profile_id',
        'institution_name',
        'institution_type',
        'license_number',
        'registration_authority',
        'license_expires_at',
        'contact_person',
        'contact_phone',
        'official_email',
        'city',
        'address',
        'document_path',
        'document_original_name',
        'document_mime',
        'document_size_kb',
        'status',
        'verified_badge_code',
        'rejection_reason',
        'review_notes',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'license_expires_at' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'document_size_kb' => 'integer',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function hospitalProfile(): BelongsTo
    {
        return $this->belongsTo(HospitalProfile::class, 'hospital_profile_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'hospital_verification_id')->orderByDesc('created_at');
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status] ?? [];

        return in_array($targetStatus, $allowed, true);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isLicenseExpired(): bool
    {
        return $this->license_expires_at !== null && $this->license_expires_at->isPast();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->institution_type] ?? ucfirst(str_replace('_', ' ', $this->institution_type));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePendingQueue($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_UNDER_REVIEW]);
    }
}
