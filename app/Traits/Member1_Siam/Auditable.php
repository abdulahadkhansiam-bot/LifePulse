<?php

namespace App\Traits\Member1_Siam;

use App\Services\Member1_Siam\AuditService;
use Illuminate\Support\Facades\Auth;

/**
 * Add to a model to automatically capture create / update / delete events
 * into the audit_logs table (Feature 18).
 *
 * Usage:
 *   class BloodUnit extends Model {
 *       use Auditable;
 *   }
 *
 * The trait depends on App\Services\AuditService being resolvable from the
 * container. For console commands where no user is logged in, user_id will
 * be null which is fine - we still log the action with the system as actor.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            app(AuditService::class)->log(
                action: static::auditAction('create'),
                model: $model,
                before: null,
                after: $model->getAttributes(),
            );
        });

        static::updated(function ($model) {
            app(AuditService::class)->log(
                action: static::auditAction('update'),
                model: $model,
                before: $model->getOriginal(),
                after: $model->getAttributes(),
            );
        });

        static::deleted(function ($model) {
            app(AuditService::class)->log(
                action: static::auditAction('delete'),
                model: $model,
                before: $model->getOriginal(),
                after: null,
            );
        });
    }

    protected static function auditAction(string $event): string
    {
        $short = strtolower(
            preg_replace('/([a-z])([A-Z])/', '$1_$2',
            class_basename(static::class))
        );
        return $short . '.' . $event;
    }
}
