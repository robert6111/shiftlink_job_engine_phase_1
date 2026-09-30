<?php

namespace App\Services\Payments;

/**
 * One payout instruction, in the smallest currency unit (TZS has no minor
 * unit, so this is whole shillings, as everywhere else in the platform).
 */
final class DisbursementRequest
{
    public function __construct(
        /** Stable per earning record. The same key must never pay twice. */
        public readonly string $idempotencyKey,
        public readonly int $amount,
        /** A wallet key from config('shiftlink.payments.wallets'). */
        public readonly string $wallet,
        /** The recipient's mobile money number, normalised to +255…. */
        public readonly string $msisdn,
        public readonly string $accountName,
        /** What the worker should see on their statement. */
        public readonly string $narrative,
    ) {}
}
