<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Settled = 'settled';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Issued',
            self::Settled => 'Marked settled',
            self::Void => 'Void',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'b-neutral',
            self::Issued => 'b-warn',
            self::Settled => 'b-ok',
            self::Void => 'b-err',
        };
    }
}
