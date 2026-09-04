<?php

namespace App\Support;

/**
 * Tanzanian phone handling. Numbers are stored in one canonical form
 * (+255XXXXXXXXX) so "0712 345 678", "0712345678", "255712345678" and
 * "+255712345678" are all recognised as the same person.
 */
final class Phone
{
    public const COUNTRY_CODE = '255';

    public static function normalise(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $input) ?? '';

        if ($digits === '') {
            return null;
        }

        // 0712345678 -> 255712345678
        if (str_starts_with($digits, '0')) {
            $digits = self::COUNTRY_CODE.substr($digits, 1);
        }

        // 712345678 -> 255712345678
        if (strlen($digits) === 9) {
            $digits = self::COUNTRY_CODE.$digits;
        }

        return '+'.$digits;
    }

    public static function isValidTanzanian(?string $input): bool
    {
        $normalised = self::normalise($input);

        return $normalised !== null
            && preg_match('/^\+255[67]\d{8}$/', $normalised) === 1;
    }

    /** Display form: +255 712 345 678 */
    public static function format(?string $stored): ?string
    {
        if (! $stored) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $stored) ?? '';

        if (strlen($digits) !== 12) {
            return $stored;
        }

        return '+'.substr($digits, 0, 3).' '.substr($digits, 3, 3).' '
            .substr($digits, 6, 3).' '.substr($digits, 9, 3);
    }

    /** Masked form for confirmation screens: +255 712 *** 678 */
    public static function mask(?string $stored): ?string
    {
        if (! $stored) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $stored) ?? '';

        if (strlen($digits) !== 12) {
            return $stored;
        }

        return '+'.substr($digits, 0, 3).' '.substr($digits, 3, 3).' *** '.substr($digits, 9, 3);
    }
}
