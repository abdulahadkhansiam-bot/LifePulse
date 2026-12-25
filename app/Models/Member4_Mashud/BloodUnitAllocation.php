<?php

namespace App\Models\Member4_Mashud;

use App\Models\Member1_Rifaat\BloodInventory;
use App\Models\Member4_Mashud\BloodRequest as MashudBloodRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Blood Unit Allocation (Feature R11).
 *
 * Hospital staff reserve blood units against requests, verify
 * collection via a secure 6-digit OTP, and auto-release uncollected
 * units after 4 hours.
 */
class BloodUnitAllocation extends Model
{
    use HasFactory;

    protected $table = 'blood_unit_allocations';

    // Allocation statuses
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_COLLECTED = 'collected';
    public const STATUS_RELEASED = 'released';
    public const STATUS_EXPIRED = 'expired';

    // Auto-release window: uncollected units return to inventory after 4 hours
    public const AUTO_RELEASE_HOURS = 4;

    protected $fillable = [
        'blood_request_id',
        'blood_inventory_id',
        'allocated_by',
        'bag_serial_number',
        'blood_group',
        'component_type',
        'volume_ml',
        'status',
        'otp_code',
        'otp_expires_at',
        'collected_at',
        'released_at',
        'release_reason',
        'auto_release_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'collected_at' => 'datetime',
            'released_at' => 'datetime',
            'auto_release_at' => 'datetime',
            'volume_ml' => 'integer',
        ];
    }

    // ─── Relationships ────────────────────────────────────────

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(MashudBloodRequest::class, 'blood_request_id');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(BloodInventory::class, 'blood_inventory_id');
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    // ─── Domain Logic ─────────────────────────────────────────

    /**
     * Generate a secure 6-digit numeric OTP for unit collection.
     */
    public function generateOtp(): string
    {
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->otp_code = $otp;
        $this->otp_expires_at = Carbon::now()->addMinutes(30);
        $this->save();

        return $otp;
    }

    /**
     * Verify the collection OTP. Returns true when valid and not expired.
     */
    public function verifyOtp(string $otp): bool
    {
        if ($this->status !== self::STATUS_RESERVED) {
            return false;
        }

        if (! $this->otp_code || ! $this->otp_expires_at) {
            return false;
        }

        if (! hash_equals($this->otp_code, $otp)) {
            return false;
        }

        return Carbon::now()->lte($this->otp_expires_at);
    }

    /**
     * Mark the unit as collected once the OTP is verified.
     */
    public function markCollected(): void
    {
        $this->status = self::STATUS_COLLECTED;
        $this->collected_at = Carbon::now();
        $this->save();
    }

    /**
     * Release the unit back to available inventory (auto-release after
     * the 4-hour window, or manual release by staff).
     */
    public function release(string $reason = 'manual'): void
    {
        $this->status = self::STATUS_RELEASED;
        $this->released_at = Carbon::now();
        $this->release_reason = $reason;
        $this->save();
    }

    /**
     * Whether the auto-release window (4 hours from reservation) has
     * elapsed and the unit is still reserved.
     */
    public function isDueForAutoRelease(): bool
    {
        return $this->status === self::STATUS_RESERVED
            && $this->auto_release_at
            && Carbon::now()->gte($this->auto_release_at);
    }

    /**
     * Hours remaining before auto-release.
     */
    public function hoursUntilRelease(): float
    {
        return max(0, Carbon::now()->diffInHours($this->auto_release_at, false));
    }

    // ─── Query Scopes ─────────────────────────────────────────

    public function scopeReserved($query)
    {
        return $query->where('status', self::STATUS_RESERVED);
    }

    public function scopeDueForRelease($query)
    {
        return $query->where('status', self::STATUS_RESERVED)
            ->where('auto_release_at', '<=', Carbon::now());
    }

    public function scopeForRequest($query, int $requestId)
    {
        return $query->where('blood_request_id', $requestId);
    }
}
