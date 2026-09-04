<?php

namespace App\Support;

use App\Enums\PayBasis;

/**
 * Every monetary value in ShiftLink TZ is rendered through this class so a
 * rate can never be printed without its pay basis.
 */
final class Money
{
    /** A bare total, e.g. "TZS 82,000". Only for values explicitly labelled a total or cost. */
    public static function amount(int|float|null $amount): string
    {
        return config('shiftlink.currency', 'TZS').' '.number_format((float) ($amount ?? 0));
    }

    /** A rate with its basis, e.g. "TZS 6,000 / hour". */
    public static function rate(int|float|null $amount, PayBasis|string|null $basis): string
    {
        $basis = self::basis($basis);

        return self::amount($amount).($basis ? ' '.$basis->suffix() : '');
    }

    public static function basis(PayBasis|string|null $basis): ?PayBasis
    {
        if ($basis instanceof PayBasis) {
            return $basis;
        }

        return $basis === null ? null : PayBasis::tryFrom($basis);
    }

    /**
     * The tracked value of one approved shift. No tax, deduction, overtime,
     * commission or penalty is applied - Phase 1 tracks only.
     */
    public static function shiftValue(int $payAmount, PayBasis|string $basis, ?float $approvedHours): int
    {
        $basis = self::basis($basis);

        if ($basis === PayBasis::PerHour) {
            return (int) round($payAmount * max(0.0, (float) ($approvedHours ?? 0)));
        }

        // Per shift and per day use the agreed amount exactly as agreed.
        return $payAmount;
    }

    /** Human hours, e.g. "8h 12m". */
    public static function hours(?float $hours): string
    {
        if ($hours === null) {
            return '-';
        }

        $whole = (int) floor($hours);
        $minutes = (int) round(($hours - $whole) * 60);

        if ($minutes === 60) {
            $whole++;
            $minutes = 0;
        }

        return $minutes === 0 ? $whole.'h' : $whole.'h '.$minutes.'m';
    }
}
