<?php

namespace App\Models;

use App\Enums\NotificationEventKey;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;

class NotificationEvent extends Model
{
    protected $fillable = [
        'key', 'name', 'audience', 'description', 'channels', 'is_enabled',
        'template_subject', 'template_body',
    ];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'is_enabled' => 'boolean',
            'audience' => UserRole::class,
        ];
    }

    public function eventKey(): ?NotificationEventKey
    {
        return NotificationEventKey::tryFrom($this->key);
    }

    public function hasChannel(string $channel): bool
    {
        return in_array($channel, $this->channels ?? [], true);
    }

    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
