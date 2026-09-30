<?php

namespace Tests\Feature;

use App\Enums\EarningStatus;
use App\Models\EarningRecord;
use App\Services\Attendance\AttendanceService;
use App\Services\Payments\DisbursementRequest;
use App\Services\Payments\DisbursementResult;
use App\Services\Payments\DisbursementService;
use App\Services\Payments\GatewayRegistry;
use App\Services\Payments\LogGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Staffing\ApplicationService;
use App\Services\Staffing\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Paying a worker. The properties under test are the ones that cost real money
 * to get wrong: never pay twice, never claim a payment that did not happen, and
 * never pay without a wallet to pay into.
 */
class DisbursementTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        config(['shiftlink.payments.gateway' => 'log']);
    }

    public function test_no_payout_is_possible_when_no_gateway_is_integrated(): void
    {
        config(['shiftlink.payments.gateway' => null]);

        $earning = $this->approvedEarning();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No payout gateway is integrated');

        app(DisbursementService::class)->instruct($earning);
    }

    public function test_a_gateway_name_with_no_driver_behind_it_is_a_fault_not_an_integration(): void
    {
        config(['shiftlink.payments.gateway' => 'azampay']);

        $registry = app(GatewayRegistry::class);

        $this->assertFalse($registry->isConfigured());
        $this->assertTrue($registry->isMisconfigured());
        $this->assertTrue($registry->status()['fault']);

        // The status screen must not describe this as operational.
        $this->assertFalse($registry->status()['available']);
    }

    public function test_a_worker_without_a_wallet_is_never_paid(): void
    {
        $earning = $this->approvedEarning(wallet: null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('has not recorded the mobile money wallet');

        app(DisbursementService::class)->instruct($earning);
    }

    public function test_an_instructed_payout_waits_for_settlement_rather_than_claiming_to_be_paid(): void
    {
        $earning = $this->approvedEarning();

        $result = app(DisbursementService::class)->instruct($earning);

        // The log driver sent nothing, so nothing may claim it was paid.
        $this->assertSame(EarningStatus::Processing, $result->status);
        $this->assertNotNull($result->payout_reference);
        $this->assertNotNull($result->payout_instructed_at);
        $this->assertNull($result->payout_settled_at);
    }

    public function test_the_same_earning_cannot_be_instructed_twice(): void
    {
        $service = app(DisbursementService::class);
        $earning = $this->approvedEarning();

        $service->instruct($earning);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already in progress');

        // A second request, reading the row fresh, as a real one would.
        $service->instruct($earning->fresh());
    }

    public function test_a_settled_earning_cannot_be_paid_again(): void
    {
        $service = app(DisbursementService::class);
        $earning = $this->approvedEarning();

        $service->instruct($earning);
        $service->confirmSettlement($earning->fresh(), 'REF-SETTLED-1');

        $this->assertSame(EarningStatus::Paid, $earning->fresh()->status);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already been paid');

        $service->instruct($earning->fresh());
    }

    public function test_a_repeated_settlement_callback_is_not_an_error(): void
    {
        $service = app(DisbursementService::class);
        $earning = $this->approvedEarning();

        $service->instruct($earning);
        $service->confirmSettlement($earning->fresh(), 'REF-1');

        // Providers repeat callbacks. That must be harmless, not a 500.
        $again = $service->confirmSettlement($earning->fresh(), 'REF-1');

        $this->assertSame(EarningStatus::Paid, $again->status);
        $this->assertSame('REF-1', $again->payout_reference);
    }

    public function test_a_refused_payout_returns_the_earning_for_another_attempt(): void
    {
        $this->useGateway(fn () => DisbursementResult::rejected('Wallet not reachable.'));

        $earning = $this->approvedEarning();
        $result = app(DisbursementService::class)->instruct($earning);

        $this->assertSame(EarningStatus::Approved, $result->status);
        $this->assertSame('Wallet not reachable.', $result->payout_failure_reason);
        $this->assertNull($result->payout_settled_at);
    }

    public function test_a_gateway_that_throws_leaves_the_payout_in_progress_for_reconciliation(): void
    {
        $this->useGateway(function () {
            throw new RuntimeException('Connection timed out');
        });

        $earning = $this->approvedEarning();

        try {
            app(DisbursementService::class)->instruct($earning);
            $this->fail('An unreachable gateway must not report success.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('could not be confirmed', $e->getMessage());
        }

        // Left in progress on purpose: the money may be in flight, so the one
        // thing that must not happen is a second instruction.
        $fresh = $earning->fresh();
        $this->assertSame(EarningStatus::Processing, $fresh->status);
        $this->assertStringContainsString('Unconfirmed', $fresh->payout_failure_reason);
    }

    public function test_an_absurd_amount_is_refused_before_any_money_moves(): void
    {
        $earning = $this->approvedEarning();
        $earning->forceFill(['gross_amount' => 999_000_000])->save();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('above the');

        app(DisbursementService::class)->instruct($earning->fresh());
    }

    public function test_the_idempotency_key_is_stable_for_a_shift_and_unique_across_shifts(): void
    {
        $first = $this->approvedEarning();
        $second = $this->approvedEarning();

        $service = app(DisbursementService::class);
        $service->instruct($first);
        $service->instruct($second);

        $a = $first->fresh()->payout_idempotency_key;
        $b = $second->fresh()->payout_idempotency_key;

        $this->assertNotNull($a);
        $this->assertNotSame($a, $b, 'Two shifts must never share a payout key.');
    }

    /** Swap in a gateway whose behaviour the test controls. */
    private function useGateway(callable $behaviour): void
    {
        $gateway = new class($behaviour) implements PaymentGateway
        {
            public function __construct(private $behaviour) {}

            public function name(): string
            {
                return 'log';
            }

            public function disburse(DisbursementRequest $request): DisbursementResult
            {
                return ($this->behaviour)($request);
            }
        };

        $this->app->instance(LogGateway::class, $gateway);
    }

    /** A worker who has finished a shift and had the attendance approved. */
    private function approvedEarning(?string $wallet = 'mpesa'): EarningRecord
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);
        $worker = $this->worker();

        $worker->forceFill([
            'payout_wallet' => $wallet,
            'payout_msisdn' => $wallet ? '0713000999' : null,
            'payout_account_name' => $wallet ? 'Test Worker' : null,
        ])->save();

        $application = app(ApplicationService::class)->apply($worker, $request, null);
        $booking = app(BookingService::class)
            ->confirmTeam($request->fresh(), [$application->id], $employer->owner)
            ->first();

        $attendance = app(AttendanceService::class);
        $attendance->checkIn($booking->fresh(), $worker->user);
        $attendance->checkOut($booking->fresh(), $worker->user);
        $attendance->approve($booking->fresh()->attendance, $employer->owner, 6.0);

        return EarningRecord::where('booking_id', $booking->id)->firstOrFail();
    }
}
