<?php

namespace App\Models\Member1_Siam;

use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppointmentSlot extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'center_id', 'starts_at', 'ends_at', 'max_capacity',
        'current_bookings', 'is_open',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'is_open'   => 'boolean',
    ];

    public function center(): BelongsTo
    {
        return $this->belongsTo(BloodCenter::class, 'center_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'slot_id');
    }

    /** Number of seats still free in this slot. */
    public function remainingCapacity(): int
    {
        return max(0, $this->max_capacity - $this->current_bookings);
    }

    public function isFull(): bool
    {
        return $this->current_bookings >= $this->max_capacity;
    }
}
