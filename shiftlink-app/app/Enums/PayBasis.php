<?php

namespace App\Enums;

/**
 * Approved Phase 1 pay bases. A pay amount is never displayed, stored or
 * calculated without one of these. The system never converts between bases.
 */
enum PayBasis: string
{
    case PerHour = 'per_hour';
    case PerShift = 'per_shift';
    case PerDay = 'per_day';

    public function label(): string
    {
        return match ($this) {
            self::PerHour => 'Per hour',
            self::PerShift => 'Per shift',
            self::PerDay => 'Per day',
        };
    }

    /** The suffix shown after every amount, e.g. "TZS 6,000 / hour". */
    public function suffix(): string
    {
        return match ($this) {
            self::PerHour => '/ hour',
            self::PerShift => '/ shift',
            self::PerDay => '/ day',
        };
    }

    /** Plain wording for how a shift value follows from this basis. */
    public function explanation(): string
    {
        return match ($this) {
            self::PerHour => 'The amount is multiplied by the hours approved on the attendance record.',
            self::PerShift => 'The agreed amount for the shift, regardless of the hours it runs to.',
            self::PerDay => 'The agreed amount for the day, regardless of the hours it runs to.',
        };
    }

    public function isHourly(): bool
    {
        return $this === self::PerHour;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
