<?php

namespace App\Models\Member4_Mashud;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Event Volunteer registration (join table for Feature R20).
 */
class EventVolunteer extends Model
{
    use HasFactory;

    protected $table = 'event_volunteers';

    // Volunteer roles
    public const ROLE_GENERAL = 'general';
    public const ROLE_INTAKE = 'intake';
    public const ROLE_SCREENING = 'screening';
    public const ROLE_REFRESHMENT = 'refreshment';

    protected $fillable = [
        'community_event_id',
        'volunteer_id',
        'role',
        'confirmed',
    ];

    protected function casts(): array
    {
        return [
            'confirmed' => 'boolean',
        ];
    }

    // ─── Relationships ────────────────────────────────────────

    public function event(): BelongsTo
    {
        return $this->belongsTo(CommunityEvent::class, 'community_event_id');
    }

    public function volunteer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'volunteer_id');
    }
}