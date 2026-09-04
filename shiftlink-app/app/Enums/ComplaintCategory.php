<?php

namespace App\Enums;

enum ComplaintCategory: string
{
    case Attendance = 'attendance';
    case Payment = 'payment';
    case Conduct = 'conduct';
    case NoShow = 'no_show';
    case ShiftConditions = 'shift_conditions';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Attendance dispute',
            self::Payment => 'Payment or earnings',
            self::Conduct => 'Conduct',
            self::NoShow => 'No show',
            self::ShiftConditions => 'Shift conditions',
            self::Other => 'Other',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
