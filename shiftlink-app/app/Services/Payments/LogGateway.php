<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The development payout driver.
 *
 * This is not a payment integration and does not claim to be one. It writes the
 * instruction to the application log so the flow can be exercised end to end
 * without a provider contract, exactly as the OTP log channel does.
 *
 * It reports the instruction as accepted and never as settled, because nothing
 * was sent. An earning driven by this driver therefore stops at "payment in
 * progress" and only reaches paid if a settlement is confirmed, which in
 * development means somebody doing it deliberately.
 */
class LogGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'log';
    }

    public function disburse(DisbursementRequest $request): DisbursementResult
    {
        $reference = 'LOG-'.Str::upper(Str::random(12));

        Log::info('ShiftLink payout instructed (log driver, no money moved)', [
            'idempotency_key' => $request->idempotencyKey,
            'reference' => $reference,
            'amount' => $request->amount,
            'wallet' => $request->wallet,
            // Enough to identify the destination without writing a full
            // mobile number to the log.
            'msisdn' => Str::mask($request->msisdn, '*', 4, 5),
            'narrative' => $request->narrative,
        ]);

        return DisbursementResult::accepted(
            $reference,
            'Written to the application log. No payment provider is integrated.',
        );
    }
}
