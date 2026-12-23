<?php

namespace App\Models\Member1_Siam;

use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'donor_id', 'center_id', 'slot_id', 'blood_request_id',
        'status', 'notes', 'rescheduled_at', 'previous_slot_id',
    ];

    protected $casts = [
        'rescheduled_at' => 'datetime',
    ];

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(BloodCenter::class, 'center_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class, 'slot_id');
    }

    public function previousSlot(): BelongsTo
    {
        return $this->belongsTo(AppointmentSlot::class, 'previous_slot_id');
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    /** Convenience: is this appointment still cancelable? */
    public function isCancelable(): bool
    {
        return in_array($this->status, ['scheduled', 'rescheduled'])
            && $this->slot->starts_at->isFuture();
    }
}
