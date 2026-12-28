<?php

namespace App\Models\Member1_Rifaat;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalProfile extends Model
{
    use HasFactory;

    protected $table = 'hospital_profiles';

    protected $fillable = [
        'user_id',
        'hospital_name',
        'license_number',
        'phone',
        'email',
        'city',
        'address',
        'latitude',
        'longitude',
        'available_blood_groups',
        'is_verified',
        'is_24_7',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'available_blood_groups' => 'array',
            'is_verified' => 'boolean',
            'is_24_7' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
