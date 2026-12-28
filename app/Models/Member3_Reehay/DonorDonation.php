<?php

namespace App\Models\Member3_Reehay;

use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorDonation extends Model
{
    use HasFactory;

    protected $table = 'donor_donations';

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    public const COMPONENTS = [
        'whole_blood' => 'Whole Blood',
        'red_cells' => 'Red Blood Cells (PRBC)',
        'plasma' => 'Plasma',
        'platelets' => 'Platelets',
    ];

    protected $fillable = [
        'user_id',
        'blood_request_id',
        'donation_date',
        'blood_group',
        'component_type',
        'volume_ml',
        'center_name',
        'status',
        'verified_by',
        'verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'donation_date' => 'date',
            'verified_at' => 'datetime',
            'volume_ml' => 'integer',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class, 'blood_request_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function scopeVerified($query)
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
