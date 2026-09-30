<?php

namespace App\Services\Payments;

/**
 * What a gateway reports back about one instruction.
 *
 * The three outcomes are deliberately distinct, because conflating them is how
 * a platform either pays somebody twice or tells them they were paid when they
 * were not:
 *
 *   rejected   nothing was sent, and the earning is safe to instruct again
 *   accepted   the instruction is with the provider, money may be in flight,
 *              and it must NOT be instructed again
 *   settled    the provider confirmed the money reached the wallet
 */
final class DisbursementResult
{
    private function __construct(
        public readonly bool $accepted,
        public readonly bool $settled,
        public readonly ?string $reference,
        public readonly ?string $failureReason,
        public readonly ?string $note,
    ) {}

    /** Accepted by the provider, settlement still to be confirmed. */
    public static function accepted(string $reference, ?string $note = null): self
    {
        return new self(true, false, $reference, null, $note);
    }

    /** Accepted and confirmed settled in the same exchange. */
    public static function settled(string $reference, ?string $note = null): self
    {
        return new self(true, true, $reference, null, $note);
    }

    /** Refused outright. Nothing left the account, so a retry is safe. */
    public static function rejected(string $reason): self
    {
        return new self(false, false, null, $reason, null);
    }
}
