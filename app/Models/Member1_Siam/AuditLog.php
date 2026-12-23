<?php

namespace App\Models\Member1_Siam;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'action', 'entity_type', 'entity_id',
        'before', 'after', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'before' => 'array',
        'after'  => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Human-friendly label for the action column in reports. */
    public function getActionLabelAttribute(): string
    {
        return ucwords(str_replace(['.', '_'], ' ', $this->action));
    }

    /** Render a compact entity reference like "BloodUnit #42". */
    public function getEntityLabelAttribute(): string
    {
        if (! $this->entity_type) return '-';
        $base = class_basename($this->entity_type);
        return $base . ($this->entity_id ? ' #' . $this->entity_id : '');
    }
}
