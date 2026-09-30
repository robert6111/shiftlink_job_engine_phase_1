<?php

namespace App\Enums;

/**
 * Worker earnings. An approved shift is recorded at its tracked value and,
 * where a payout gateway is configured, is instructed for payment and moves
 * to paid only once the provider confirms it settled.
 */
enum EarningStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    /** Instructed to the gateway, not yet confirmed settled. */
    case Processing = 'processing';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved',
            self::Processing => 'Payment in progress',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Approved => 'b-ok',
            self::Processing => 'b-warn',
            self::Paid => 'b-teal',
            self::Cancelled => 'b-err',
        };
    }
}
