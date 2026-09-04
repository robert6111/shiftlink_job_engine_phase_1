<?php

namespace App\Enums;

/**
 * Worker earnings tracking. Phase 1 records what a completed, approved shift
 * is worth. It does not process payouts.
 */
enum EarningStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved',
            self::Paid => 'Marked paid',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Approved => 'b-ok',
            self::Paid => 'b-teal',
            self::Cancelled => 'b-err',
        };
    }
}
