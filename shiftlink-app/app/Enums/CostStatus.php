<?php

namespace App\Enums;

/**
 * Employer cost tracking status. Phase 1 tracks the cost of approved
 * attendance and whether it has been placed on an invoice record. No payment
 * gateway is integrated.
 */
enum CostStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Invoiced = 'invoiced';
    case Settled = 'settled';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting approval',
            self::Approved => 'Approved',
            self::Invoiced => 'Invoiced',
            self::Settled => 'Marked settled',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'b-warn',
            self::Approved => 'b-ok',
            self::Invoiced => 'b-info',
            self::Settled => 'b-teal',
            self::Cancelled => 'b-err',
        };
    }
}
