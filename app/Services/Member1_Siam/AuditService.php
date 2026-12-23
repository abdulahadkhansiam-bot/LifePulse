<?php

namespace App\Services\Member1_Siam;

use App\Models\Member1_Siam\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Central audit logger used by the Auditable trait and by controllers when
 * an explicit action that does NOT touch a model needs to be recorded
 * (e.g. a CSV export, a manual issue action with side effects).
 *
 * Feature 18 - Audit trail and reports.
 */
class AuditService
{
    /**
     * Record a single audit event.
     *
     * @param string         $action      Dotted action name e.g. "blood_unit.issue"
     * @param Model|string|null $model    The affected model OR a class-name string
     * @param array|null     $before      Snapshot of attrs before the action
     * @param array|null     $after       Snapshot of attrs after the action
     */
    public function log(
        string $action,
        Model|string|null $model = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        $userId = Auth::id();

        $entityType = match (true) {
            $model instanceof Model => get_class($model),
            is_string($model)       => $model,
            default                 => null,
        };

        $entityId = $model instanceof Model ? $model->getKey() : null;

        return AuditLog::create([
            'user_id'      => $userId,
            'action'       => $action,
            'entity_type'  => $entityType,
            'entity_id'    => $entityId,
            'before'       => $before,
            'after'        => $after,
            'ip_address'   => Request::ip(),
            'user_agent'   => Request::userAgent(),
        ]);
    }

    /**
     * Convenience wrapper for action that operates on a collection
     * (e.g. bulk issue) - logs a single summary entry.
     */
    public function logBulk(string $action, string $entityType, array $ids, array $meta = []): AuditLog
    {
        return AuditLog::create([
            'user_id'     => Auth::id(),
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => null,
            'before'      => ['ids' => $ids],
            'after'       => $meta,
            'ip_address'  => Request::ip(),
            'user_agent'  => Request::userAgent(),
        ]);
    }
}
