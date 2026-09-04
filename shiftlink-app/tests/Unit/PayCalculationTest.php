<?php

namespace Tests\Unit;

use App\Enums\PayBasis;
use App\Support\Money;
use Tests\TestCase;

/**
 * The pay display rule: an amount is never shown without its basis, and the
 * platform never silently converts between bases.
 */
class PayCalculationTest extends TestCase
{
    public function test_an_hourly_rate_is_multiplied_by_the_approved_hours(): void
    {
        $this->assertSame(49200, Money::shiftValue(6000, PayBasis::PerHour, 8.2));
        $this->assertSame(46200, Money::shiftValue(6000, PayBasis::PerHour, 7.7));
        $this->assertSame(0, Money::shiftValue(6000, PayBasis::PerHour, 0.0));
    }

    public function test_a_per_shift_amount_is_never_scaled_by_hours(): void
    {
        $this->assertSame(45000, Money::shiftValue(45000, PayBasis::PerShift, 8.2));
        $this->assertSame(45000, Money::shiftValue(45000, PayBasis::PerShift, 2.0));
        $this->assertSame(45000, Money::shiftValue(45000, PayBasis::PerShift, 12.0));
    }

    public function test_a_per_day_amount_is_never_scaled_by_hours(): void
    {
        $this->assertSame(60000, Money::shiftValue(60000, PayBasis::PerDay, 9.0));
        $this->assertSame(60000, Money::shiftValue(60000, PayBasis::PerDay, 4.5));
    }

    public function test_the_same_amount_on_different_bases_produces_different_values(): void
    {
        $hourly = Money::shiftValue(6000, PayBasis::PerHour, 8.0);
        $perShift = Money::shiftValue(6000, PayBasis::PerShift, 8.0);

        $this->assertNotSame($hourly, $perShift);
        $this->assertSame(48000, $hourly);
        $this->assertSame(6000, $perShift);
    }

    public function test_negative_hours_never_produce_a_negative_amount(): void
    {
        $this->assertSame(0, Money::shiftValue(6000, PayBasis::PerHour, -3.0));
    }

    public function test_a_rate_is_always_rendered_with_its_basis(): void
    {
        $this->assertSame('TZS 6,000 / hour', Money::rate(6000, PayBasis::PerHour));
        $this->assertSame('TZS 45,000 / shift', Money::rate(45000, PayBasis::PerShift));
        $this->assertSame('TZS 60,000 / day', Money::rate(60000, PayBasis::PerDay));
    }

    public function test_every_pay_basis_has_a_suffix_so_no_amount_can_be_ambiguous(): void
    {
        foreach (PayBasis::cases() as $basis) {
            $this->assertNotSame('', $basis->suffix());
            $this->assertStringContainsString('/', Money::rate(1000, $basis));
        }
    }

    public function test_hours_are_rendered_readably(): void
    {
        $this->assertSame('8h', Money::hours(8.0));
        $this->assertSame('8h 12m', Money::hours(8.2));
        $this->assertSame('-', Money::hours(null));
    }

    public function test_only_the_three_approved_pay_bases_exist(): void
    {
        $this->assertSame(
            ['per_hour', 'per_shift', 'per_day'],
            array_map(fn (PayBasis $b) => $b->value, PayBasis::cases())
        );
    }
}
