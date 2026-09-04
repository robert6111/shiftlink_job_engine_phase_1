<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail. Records are written through
 * App\Services\Audit\AuditLogger and are never updated or deleted.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'actor_role', 'action', 'entity_type', 'entity_id',
        'summary', 'before_values', 'after_values', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
            'actor_role' => UserRole::class,
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entityLabel(): string
    {
        if (! $this->entity_type) {
            return '-';
        }

        return class_basename($this->entity_type).' #'.$this->entity_id;
    }
}
