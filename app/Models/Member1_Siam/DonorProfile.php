<?php

namespace App\Models\Member1_Siam;

use App\Models\User;
use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Member 1 (Siam) — Feature R4 (Compatibility-based Donor Matching)
 *
 * This model reads/writes the SHARED `donor_profiles` table created by
 * Rifaat for Feature R1. Member 1's schema covers the
 * eligibility-engine columns; Member 1's migration adds the location +
 * reliability columns needed for distance-based donor ranking:
 *
 *   alter table donor_profiles
 *     add column latitude decimal(10,7) null,
 *     add column longitude decimal(10,7) null,
 *     add column reliability_score smallint unsigned default 50,
 *     add column is_available tinyint(1) default 1,
 *     add column address_line varchar(255) null;
 *
 * So the table is shared between two members' code; each member's model
 * only touches the columns they care about. This is the team's
 * integration pattern (see Member1_Rifaat\DonorProfile for the other side).
 */
class DonorProfile extends Model
{
    use HasFactory, Auditable;

    protected $table = 'donor_profiles';

    // Only fill the columns Member 1 owns + the ones Member 1 already
    // allows us to write (Member 1's fillable list also includes these).
    protected $fillable = [
        'user_id',
        'blood_group',
        'date_of_birth',
        'weight_kg',
        'last_donation_date',
        'next_eligible_date',
        // Member 1's added columns:
        'latitude',
        'longitude',
        'address_line',
        'reliability_score',
        'is_available',
    ];

    protected $casts = [
        'date_of_birth'      => 'date',
        'last_donation_date' => 'date',
        'next_eligible_date' => 'date',
        'is_available'       => 'boolean',
    ];

    // ---- Relationships -------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'donor_id', 'user_id');
    }

    // ---- Derived attributes --------------------------------------------

    public function getAgeAttribute(): int
    {
        return $this->date_of_birth ? $this->date_of_birth->age : 0;
    }

    /**
     * Member 1's lightweight eligibility check (used by the matching engine).
     * Member 1 has a richer evaluation in EligibilityController; we use a
     * minimal version here that doesn't duplicate their logic.
     *
     *   - age between 18 and 65
     *   - weight >= 50 kg
     *   - no donation in last 56 days (next_eligible_date in the past or null)
     */
    public function isEligible(): bool
    {
        if ($this->age < 18 || $this->age > 65) {
            return false;
        }
        if ($this->weight_kg !== null && $this->weight_kg < 50) {
            return false;
        }
        if ($this->next_eligible_date && $this->next_eligible_date->isFuture()) {
            return false;
        }
        return true;
    }

    /** Compute and persist the next eligible donation date (56-day gap). */
    public function recomputeNextEligibleDate(): void
    {
        if ($this->last_donation_date) {
            $this->next_eligible_date = $this->last_donation_date->copy()->addDays(56);
        } else {
            $this->next_eligible_date = null;
        }
        $this->save();
    }
}
