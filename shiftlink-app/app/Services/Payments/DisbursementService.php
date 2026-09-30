<?php

namespace App\Services\Payments;

use App\Enums\AuditAction;
use App\Enums\EarningStatus;
use App\Models\EarningRecord;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Paying a worker what an approved shift was worth.
 *
 * Mobile money does not settle inside the request that instructs it, so the
 * intent is committed before the provider is called and the outcome is recorded
 * afterwards. If the process dies in between, the earning is left in progress
 * rather than approved: it cannot be instructed a second time, and the daily
 * reconciliation can settle it from the provider's own record using the
 * idempotency key. Stuck and recoverable is the right failure, because the
 * alternative is paying somebody twice.
 *
 * ShiftLink never holds the money. This instructs a licensed provider to move
 * it, and records what the provider said.
 */
class DisbursementService
{
    public function __construct(
        private readonly GatewayRegistry $gateways,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Instruct a payout for one approved earning.
     *
     * Returns the earning as it now stands: in progress if the provider took
     * the instruction, still approved if it refused.
     */
    public function instruct(EarningRecord $earning, ?User $actor = null): EarningRecord
    {
        $gateway = $this->gateways->gatewayOrFail();

        // Step one: commit the intent under a lock, so no second request can
        // instruct the same earning while this one is in flight.
        $request = DB::transaction(function () use ($earning, $gateway) {
            $locked = EarningRecord::whereKey($earning->getKey())->lockForUpdate()->first();

            if (! $locked) {
                throw new RuntimeException('That earning record no longer exists.');
            }

            $this->assertPayable($locked);

            $worker = $locked->workerProfile;
            $msisdn = Phone::normalise($worker->payout_msisdn);

            if ($msisdn === null) {
                throw new RuntimeException(
                    'This worker has not recorded a valid mobile money number to be paid on.'
                );
            }

            $key = $locked->payout_idempotency_key ?: $this->idempotencyKey($locked);

            $locked->forceFill([
                'status' => EarningStatus::Processing->value,
                'payout_idempotency_key' => $key,
                'payout_gateway' => $gateway->name(),
                'payout_wallet' => $worker->payout_wallet,
                'payout_instructed_at' => now(),
                'payout_failure_reason' => null,
                'payout_attempts' => $locked->payout_attempts + 1,
            ])->save();

            return new DisbursementRequest(
                idempotencyKey: $key,
                amount: (int) $locked->gross_amount,
                wallet: (string) $worker->payout_wallet,
                msisdn: $msisdn,
                accountName: $worker->payout_account_name ?: $worker->user->name,
                narrative: 'ShiftLink shift '.$locked->booking->reference,
            );
        });

        // Step two: call the provider outside the transaction, so a slow or
        // hanging gateway never holds a database lock open.
        try {
            $result = $gateway->disburse($request);
        } catch (Throwable $e) {
            // The provider may or may not have received this. The earning stays
            // in progress deliberately, for reconciliation to resolve.
            $this->recordUnresolved($earning, $e->getMessage(), $actor);

            throw new RuntimeException(
                'The payout could not be confirmed with the gateway. It has been left in '
                .'progress for reconciliation rather than retried, so the worker cannot be paid twice.',
                previous: $e,
            );
        }

        return $this->recordOutcome($earning, $request, $result, $actor);
    }

    /**
     * Confirm a payout settled. This is what a provider callback, or the
     * reconciliation job, calls once the money has actually landed.
     */
    public function confirmSettlement(EarningRecord $earning, string $reference, ?User $actor = null): EarningRecord
    {
        return DB::transaction(function () use ($earning, $reference, $actor) {
            $locked = EarningRecord::whereKey($earning->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === EarningStatus::Paid) {
                // A provider repeating a callback is normal and not an error.
                return $locked;
            }

            if ($locked->status !== EarningStatus::Processing) {
                throw new RuntimeException(
                    'Only an earning with a payout in progress can be confirmed settled.'
                );
            }

            $before = ['status' => $locked->status->value];

            $locked->forceFill([
                'status' => EarningStatus::Paid->value,
                'payout_reference' => $reference,
                'payout_settled_at' => now(),
                'payout_failure_reason' => null,
            ])->save();

            $this->audit->log(
                action: AuditAction::EarningDisbursementSettled,
                entity: $locked,
                summary: Money::amount($locked->gross_amount).' settled to the worker for booking '
                    .$locked->booking->reference,
                before: $before,
                after: ['status' => EarningStatus::Paid->value, 'reference' => $reference],
                actor: $actor,
            );

            return $locked;
        });
    }

    /**
     * Record a payout the provider has refused. Safe only where the provider
     * is authoritative that nothing was sent, which returns the earning to
     * approved so it can be instructed again.
     */
    public function recordFailure(EarningRecord $earning, string $reason, ?User $actor = null): EarningRecord
    {
        return DB::transaction(function () use ($earning, $reason, $actor) {
            $locked = EarningRecord::whereKey($earning->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status === EarningStatus::Paid) {
                throw new RuntimeException('A settled payout cannot be marked failed.');
            }

            $before = ['status' => $locked->status->value];

            $locked->forceFill([
                'status' => EarningStatus::Approved->value,
                'payout_failure_reason' => $reason,
                'payout_instructed_at' => null,
            ])->save();

            $this->audit->log(
                action: AuditAction::EarningDisbursementFailed,
                entity: $locked,
                summary: 'Payout refused for booking '.$locked->booking->reference.': '.$reason,
                before: $before,
                after: ['status' => EarningStatus::Approved->value],
                actor: $actor,
            );

            return $locked;
        });
    }

    /** Everything that must be true before any money is instructed. */
    private function assertPayable(EarningRecord $earning): void
    {
        if ($earning->status === EarningStatus::Paid) {
            throw new RuntimeException('This shift has already been paid.');
        }

        if ($earning->status === EarningStatus::Processing) {
            throw new RuntimeException(
                'A payout for this shift is already in progress. It will settle or fail on its own; '
                .'instructing it again risks paying twice.'
            );
        }

        if ($earning->status !== EarningStatus::Approved) {
            throw new RuntimeException('Only an approved earning can be paid.');
        }

        $amount = (int) $earning->gross_amount;

        if ($amount <= 0) {
            throw new RuntimeException('There is nothing to pay on this shift.');
        }

        $ceiling = (int) config('shiftlink.payments.max_disbursement', 5000000);

        if ($amount > $ceiling) {
            throw new RuntimeException(
                'This payout of '.Money::amount($amount).' is above the '.Money::amount($ceiling)
                .' limit for a single instruction and needs to be reviewed.'
            );
        }

        $worker = $earning->workerProfile;

        if (! $worker || blank($worker->payout_wallet) || blank($worker->payout_msisdn)) {
            throw new RuntimeException(
                'This worker has not recorded the mobile money wallet they are paid on.'
            );
        }

        $wallets = array_keys(config('shiftlink.payments.wallets', []));

        if (! in_array($worker->payout_wallet, $wallets, true)) {
            throw new RuntimeException('That mobile money service is not one ShiftLink TZ pays out to.');
        }
    }

    private function recordOutcome(
        EarningRecord $earning,
        DisbursementRequest $request,
        DisbursementResult $result,
        ?User $actor,
    ): EarningRecord {
        if (! $result->accepted) {
            return $this->recordFailure($earning, $result->failureReason ?? 'Refused by the gateway.', $actor);
        }

        $settled = DB::transaction(function () use ($earning, $result) {
            $locked = EarningRecord::whereKey($earning->getKey())->lockForUpdate()->firstOrFail();

            $locked->forceFill([
                'payout_reference' => $result->reference,
                'status' => $result->settled
                    ? EarningStatus::Paid->value
                    : EarningStatus::Processing->value,
                'payout_settled_at' => $result->settled ? now() : null,
            ])->save();

            return $locked;
        });

        $this->audit->log(
            action: $result->settled
                ? AuditAction::EarningDisbursementSettled
                : AuditAction::EarningDisbursementInstructed,
            entity: $settled,
            summary: Money::amount($settled->gross_amount).' '
                .($result->settled ? 'settled to' : 'instructed for')
                .' the worker on booking '.$settled->booking->reference
                .' via '.$settled->payout_gateway,
            after: [
                'reference' => $result->reference,
                'status' => $settled->status->value,
                'idempotency_key' => $request->idempotencyKey,
                'note' => $result->note,
            ],
            actor: $actor,
        );

        return $settled;
    }

    /** Left in progress on purpose: see the note at the top of this class. */
    private function recordUnresolved(EarningRecord $earning, string $reason, ?User $actor): void
    {
        $earning->forceFill([
            'payout_failure_reason' => 'Unconfirmed with the gateway: '.$reason,
        ])->save();

        $this->audit->log(
            action: AuditAction::EarningDisbursementInstructed,
            entity: $earning,
            summary: 'Payout for booking '.$earning->booking->reference
                .' could not be confirmed with the gateway and is awaiting reconciliation',
            after: ['reason' => $reason, 'status' => EarningStatus::Processing->value],
            actor: $actor,
        );
    }

    private function idempotencyKey(EarningRecord $earning): string
    {
        // Derived from the earning itself, so the key is the same on every
        // attempt for this shift and different for every other shift.
        return 'earning-'.$earning->getKey().'-'.substr(
            hash('sha256', $earning->getKey().'|'.$earning->booking_id.'|'.$earning->gross_amount), 0, 32
        );
    }
}
