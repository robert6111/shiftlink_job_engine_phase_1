<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
            self::Expired => 'Expired',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Verified => 'b-ok',
            self::Rejected => 'b-err',
            self::Expired => 'b-neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Verified => 'checkc',
            self::Rejected => 'xc',
            self::Expired => 'alert',
        };
    }
}
