<?php

namespace App\Enums;

/**
 * Administrator moderation decision on a staffing request. A request is only
 * published to the public site and to matching once it is Approved.
 */
enum ModerationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Flagged = 'flagged';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::Approved => 'Approved',
            self::Flagged => 'Flagged',
            self::Rejected => 'Rejected',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Approved => 'b-ok',
            self::Flagged => 'b-gold',
            self::Rejected => 'b-err',
        };
    }
}
