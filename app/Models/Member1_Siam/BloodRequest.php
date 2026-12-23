<?php

namespace App\Models\Member1_Siam;

use App\Models\User;
use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Member 1 (Siam) — Feature R4 / R7 / R9 use this model.
 *
 * Reads/writes the SHARED `blood_requests` table created by Member 3
 * (Reehay) for Feature R3 (Request Tracking) + Feature R5 (Emergency).
 *
 * Member 3's schema uses: user_id, patient_name, blood_group, component_type,
 * units_needed, units_fulfilled, hospital_name, city, latitude, longitude,
 * status (open/partial/fulfilled/expired), urgency (normal/urgent/critical),
 * deadline_at, notes, is_emergency, emergency_level, current_radius_km,
 * escalation_count, last_escalated_at, is_broadcast_pinned, contact_phone.
 *
 * Member 1's matching + inventory code originally used slightly different
 * column names (units_required, component, deadline, center_id). To keep
 * the team's table as the single source of truth, this model exposes
 * accessor aliases so Member 1's existing service code keeps working
 * without rewriting every reference:
 *
 *   $req->units_required  -> reads units_needed
 *   $req->component       -> reads component_type
 *   $req->deadline        -> reads deadline_at
 *   $req->center          -> returns a lightweight BloodCenter stub built
 *                             from the request's hospital_name + lat/lng
 *
 * Urgency values: the team uses 'normal' (Member 1 originally used 'routine').
 * Use the URGENCY_NORMAL constant when filtering / comparing.
 */
class BloodRequest extends Model
{
    use HasFactory, Auditable;

    protected $table = 'blood_requests';

    public const STATUS_OPEN      = 'open';
    public const STATUS_PARTIAL   = 'partial';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_EXPIRED   = 'expired';

    public const URGENCY_NORMAL   = 'normal';
    public const URGENCY_URGENT   = 'urgent';
    public const URGENCY_CRITICAL = 'critical';

    protected $fillable = [
        'user_id', 'patient_name', 'blood_group', 'component_type',
        'units_needed', 'units_fulfilled', 'hospital_name', 'city',
        'latitude', 'longitude', 'status', 'urgency', 'deadline_at',
        'notes', 'contact_phone',
    ];

    protected $casts = [
        'deadline_at' => 'datetime',
    ];

    // ---- Relationships -------------------------------------------------

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Alias for code that calls $req->requester via a different name
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function donorResponses(): HasMany
    {
        return $this->hasMany(DonorResponse::class, 'blood_request_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'blood_request_id');
    }

    /**
     * The team's blood_requests table has no center_id; inventory at the
     * "center" is matched via hospital_name. We expose a synthetic
     * BloodCenter model built from the request's own lat/lng + hospital_name
     * so Member 1's InventoryService can use a familiar ->center accessor.
     */
    public function getCenterAttribute(): ?BloodCenter
    {
        if (! $this->hospital_name) {
            return null;
        }
        // Look up an existing BloodCenter row matching this hospital_name;
        // fall back to an in-memory stub if no row exists yet.
        $center = BloodCenter::where('name', $this->hospital_name)->first();
        if ($center) {
            return $center;
        }
        $center = new BloodCenter();
        $center->name = $this->hospital_name;
        $center->city = $this->city;
        $center->latitude = $this->latitude;
        $center->longitude = $this->longitude;
        return $center;
    }

    // ---- Accessor aliases (keep Member 1's original API working) ------

    public function getUnitsRequiredAttribute(): int
    {
        return (int) $this->units_needed;
    }

    public function getComponentAttribute(): string
    {
        return $this->component_type;
    }

    public function getDeadlineAttribute()
    {
        return $this->deadline_at;
    }

    /** Same shape as the team's hospital_name field - inventory matches on this. */
    public function getCenterIdAttribute(): ?int
    {
        $center = BloodCenter::where('name', $this->hospital_name)->first();
        return $center?->id;
    }

    // ---- Lifecycle helpers --------------------------------------------

    /** Promote status to partial/fulfilled based on units_fulfilled. */
    public function refreshStatus(): void
    {
        if ($this->units_fulfilled >= $this->units_needed) {
            $this->status = self::STATUS_FULFILLED;
        } elseif ($this->units_fulfilled > 0) {
            $this->status = self::STATUS_PARTIAL;
        } elseif ($this->status !== self::STATUS_EXPIRED) {
            $this->status = self::STATUS_OPEN;
        }
        $this->save();
    }
}
