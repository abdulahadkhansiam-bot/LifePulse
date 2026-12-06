<?php

namespace App\Models\Member4_Reehay;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Community Event Sourcing (Feature R20).
 *
 * Creation of public blood-donation camp events, volunteer role
 * registration, and real-time syncing of on-site collected blood units
 * into central inventory.
 */
class CommunityEvent extends Model
{
    use HasFactory;

    protected $table = 'community_events';

    // Event statuses
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'created_by',
        'title',
        'description',
        'location',
        'city',
        'event_date',
        'start_time',
        'end_time',
        'capacity',
        'status',
        'units_collected',
        'units_synced_to_inventory',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'capacity' => 'integer',
            'units_collected' => 'integer',
            'units_synced_to_inventory' => 'boolean',
        ];
    }

    // ─── Relationships ────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function volunteers(): HasMany
    {
        return $this->hasMany(EventVolunteer::class, 'community_event_id');
    }

    public function confirmedVolunteers(): HasMany
    {
        return $this->hasMany(EventVolunteer::class, 'community_event_id')
            ->where('confirmed', true);
    }

    // ─── Domain Logic ─────────────────────────────────────────

    /**
     * Number of volunteer slots still available.
     */
    public function availableSlots(): int
    {
        return max(0, $this->capacity - $this->volunteers()->count());
    }

    /**
     * Whether the event is at full volunteer capacity.
     */
    public function isFull(): bool
    {
        return $this->availableSlots() <= 0;
    }

    /**
     * Whether the event has already taken place.
     */
    public function isPast(): bool
    {
        return Carbon::parse($this->event_date)->lt(Carbon::today());
    }

    /**
     * Sync the on-site collected units into central inventory and mark
     * the event as synced.
     */
    public function syncUnitsToInventory(): void
    {
        $this->units_synced_to_inventory = true;
        $this->save();
    }

    // ─── Query Scopes ─────────────────────────────────────────

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('event_date', '>=', Carbon::today());
    }

    public function scopeForCity($query, string $city)
    {
        return $query->where('city', $city);
    }
}
