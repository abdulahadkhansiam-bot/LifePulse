<?php

namespace App\Models\Member3_Reehay;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorCard extends Model
{
    use HasFactory;

    protected $table = 'donor_cards';

    protected $fillable = [
        'user_id',
        'card_number',
        'verification_token',
        'blood_group',
        'total_donations',
        'current_tier',
        'issued_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_donations' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function livesImpacted(): int
    {
        return $this->total_donations * 3;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
