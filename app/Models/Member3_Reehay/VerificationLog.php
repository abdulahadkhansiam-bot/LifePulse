<?php

namespace App\Models\Member3_Reehay;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationLog extends Model
{
    use HasFactory;

    protected $table = 'verification_logs';

    protected $fillable = [
        'hospital_verification_id',
        'actor_id',
        'from_status',
        'to_status',
        'notes',
    ];

    public function verification(): BelongsTo
    {
        return $this->belongsTo(HospitalVerification::class, 'hospital_verification_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
