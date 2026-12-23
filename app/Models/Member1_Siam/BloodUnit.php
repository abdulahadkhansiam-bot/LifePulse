<?php

namespace App\Models\Member1_Siam;

use App\Models\User;
use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Member 1 (Siam) — Feature R7 (Blood inventory management, FEFO issuing).
 *
 * Reads/writes the SHARED `blood_inventory` table created by Member 1
 * (Rifaat) for Feature R8 (Expiry & Low-Stock Alerts).
 *
 * Member 1's schema uses: bag_serial_number (not unit_code), component_type
 * (with values 'whole_blood' / 'red_cells' / 'platelets' / 'plasma'), status
 * (with 'transfused' instead of 'issued'), hospital_name (string, not
 * center_id FK), expiry_date (DATETIME, not DATE).
 *
 * Member 1's migration adds four columns the FEFO issuing workflow needs:
 *
 *   alter table blood_inventory
 *     add column donor_id bigint unsigned null,
 *     add column reserved_for_request_id bigint unsigned null,
 *     add column issued_at timestamp null,
 *     add column issued_to_request_id bigint unsigned null;
 *
 * (Foreign-key constraints are added in the same migration.)
 *
 * Accessor aliases let Member 1's existing InventoryService keep using
 * unit_code / component / issued without rewriting every reference.
 */
class BloodUnit extends Model
{
    use HasFactory, Auditable;

    protected $table = 'blood_inventory';

    public const STATUS_AVAILABLE   = 'available';
    public const STATUS_RESERVED    = 'reserved';
    public const STATUS_ISSUED      = 'transfused';   // team uses 'transfused'
    public const STATUS_EXPIRED     = 'expired';
    public const STATUS_DISCARDED   = 'discarded';

    // Component value mapping: Member 1's original values -> team's values
    public const COMPONENT_WHOLE      = 'whole_blood';
    public const COMPONENT_PLASMA     = 'plasma';
    public const COMPONENT_PLATELETS  = 'platelets';
    public const COMPONENT_RBC        = 'red_cells';

    protected $fillable = [
        'bag_serial_number', 'blood_group', 'component_type', 'volume_ml',
        'collection_date', 'expiry_date', 'storage_location', 'status',
        'hospital_name',
        // Member 1's added columns:
        'donor_id', 'reserved_for_request_id',
        'issued_at', 'issued_to_request_id',
    ];

    protected $casts = [
        'collection_date' => 'date',
        'expiry_date'     => 'datetime',
        'issued_at'       => 'datetime',
    ];

    // ---- Relationships -------------------------------------------------

    /**
     * Team's blood_inventory has no center_id FK; it stores hospital_name.
     * If you need a BloodCenter object, look one up via the hospital_name:
     *   BloodCenter::where('name', $unit->hospital_name)->first()
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function reservedForRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'reserved_for_request_id');
    }

    public function issuedToRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'issued_to_request_id');
    }

    // ---- Accessor aliases (keep Member 1's original API working) ------

    /** Member 1's code reads $unit->unit_code; team's column is bag_serial_number. */
    public function getUnitCodeAttribute(): string
    {
        return $this->bag_serial_number;
    }

    public function getComponentAttribute(): string
    {
        return $this->component_type;
    }

    /**
     * Team's expiry_date is DATETIME; Member 1's code reads $unit->expiry_date
     * as a Date and compares with ->isPast(). The cast already returns a
     * Carbon instance which has isPast() / diffInDays(), so no extra work
     * needed - but provide a daysUntilExpiry() helper that handles both.
     */
    public function daysUntilExpiry(): int
    {
        if (! $this->expiry_date) {
            return PHP_INT_MAX;
        }
        return (int) now()->startOfDay()->diffInDays($this->expiry_date, false);
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    /**
     * Translate a Member 1 component value ('whole', 'rbc', etc.) to the
     * team's value ('whole_blood', 'red_cells', etc.) so Member 1's
     * InventoryService can query the shared table with team's enum values.
     */
    public static function normalizeComponent(string $value): string
    {
        return match ($value) {
            'whole'     => self::COMPONENT_WHOLE,
            'rbc'       => self::COMPONENT_RBC,
            'plasma', 'platelets' => $value, // already matches
            default     => $value,
        };
    }
}
