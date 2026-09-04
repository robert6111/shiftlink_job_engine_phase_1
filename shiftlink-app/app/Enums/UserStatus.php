<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Blocked => 'Blocked',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Active => 'b-ok',
            self::Suspended => 'b-warn',
            self::Blocked => 'b-err',
        };
    }

    public function canSignIn(): bool
    {
        return $this === self::Active;
    }
}
