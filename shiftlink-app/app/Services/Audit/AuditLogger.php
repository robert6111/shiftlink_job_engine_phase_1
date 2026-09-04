<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * The one place audit records are written. Controllers and services call this
 * rather than constructing AuditLog rows themselves, so every entry carries
 * the same actor, request and entity metadata.
 */
class AuditLogger
{
    public function log(
        string $action,
        ?Model $entity = null,
        ?string $summary = null,
        ?array $before = null,
        ?array $after = null,
        ?User $actor = null,
    ): AuditLog {
        $actor ??= Auth::user();

        return AuditLog::create([
            'user_id' => $actor?->id,
            'actor_role' => $actor?->role?->value,
            'action' => $action,
            'entity_type' => $entity ? $entity::class : null,
            'entity_id' => $entity?->getKey(),
            'summary' => $summary,
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
        ]);
    }

    /** Convenience for status changes on a model. */
    public function logStatusChange(string $action, Model $entity, string $from, string $to, ?string $summary = null): AuditLog
    {
        return $this->log(
            action: $action,
            entity: $entity,
            summary: $summary,
            before: ['status' => $from],
            after: ['status' => $to],
        );
    }
}
