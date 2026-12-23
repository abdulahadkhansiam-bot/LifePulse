<?php

namespace App\Models\Member1_Siam;

use App\Traits\Member1_Siam\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BloodCenter extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'name', 'code', 'address_line', 'city', 'state', 'postal_code',
        'latitude', 'longitude', 'contact_phone', 'contact_email', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class, 'center_id');
    }

    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'center_id');
    }

    public function appointmentSlots(): HasMany
    {
        return $this->hasMany(AppointmentSlot::class, 'center_id');
    }
}
