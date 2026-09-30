<?php

namespace App\Services\Payments;

/**
 * A provider that can send money to a worker's mobile money wallet.
 *
 * ShiftLink instructs a payout and never holds the funds itself. An
 * implementation is expected to be a licensed Tanzanian payment provider, or an
 * aggregator over several, reached over HTTP.
 *
 * Mobile money does not settle inside the request that instructs it. A gateway
 * therefore reports whether the instruction was accepted, which is not the same
 * as whether money arrived, and confirms settlement separately.
 */
interface PaymentGateway
{
    /** The driver name, as it appears in config and on the status screen. */
    public function name(): string;

    /**
     * Instruct one payout.
     *
     * An implementation must treat the request's idempotency key as
     * authoritative: the same key must never move money twice, however many
     * times this is called.
     */
    public function disburse(DisbursementRequest $request): DisbursementResult;
}
