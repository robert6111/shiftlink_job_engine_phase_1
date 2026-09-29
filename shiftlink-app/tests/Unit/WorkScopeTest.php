<?php

namespace Tests\Unit;

use App\Models\WorkType;
use App\Services\Staffing\PermanentWorkDetector;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Scope guards: ShiftLink TZ handles flexible work only, and Tanzanian mobile
 * numbers are normalised before anything is stored against them.
 */
class WorkScopeTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    public function test_exactly_six_work_types_exist_and_none_is_permanent(): void
    {
        $this->seedReference();

        $names = WorkType::orderBy('sort_order')->pluck('name');

        $this->assertCount(6, $names);

        foreach ($names as $name) {
            $this->assertStringNotContainsStringIgnoringCase('permanent', $name);
            $this->assertStringNotContainsStringIgnoringCase('full-time', $name);
        }
    }

    public function test_permanent_employment_wording_is_detected(): void
    {
        $detector = app(PermanentWorkDetector::class);

        $this->assertTrue($detector->looksPermanent('Permanent Warehouse Supervisor'));
        $this->assertTrue($detector->looksPermanent('We are hiring on a full-time permanent basis'));
        $this->assertTrue($detector->looksPermanent('Salary paid per month with pension'));
        $this->assertTrue($detector->looksPermanent('Monthly salary negotiable'));
    }

    public function test_ordinary_flexible_wording_is_not_flagged(): void
    {
        $detector = app(PermanentWorkDetector::class);

        $this->assertFalse($detector->looksPermanent(
            'Event support assistant for one evening function. Paid per shift.'
        ));
        $this->assertFalse($detector->looksPermanent(
            'Casual warehouse cover for a dispatch peak, paid per day.'
        ));
        $this->assertFalse($detector->looksPermanent(
            'This is not a permanent position. The shift is a single evening.'
        ));
    }

    public function test_the_detector_reports_which_phrase_it_found(): void
    {
        $hits = app(PermanentWorkDetector::class)->scan('Permanent role with a monthly salary');

        $this->assertNotEmpty($hits);
        $this->assertNotSame('', app(PermanentWorkDetector::class)->message($hits));
    }

    public function test_tanzanian_numbers_are_normalised_to_one_stored_form(): void
    {
        foreach (['0712345678', '+255712345678', '255712345678', '712345678', '0712 345 678'] as $input) {
            $this->assertSame('+255712345678', Phone::normalise($input), 'Failed for '.$input);
        }
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->assertTrue(Phone::isValidTanzanian('+255712345678'));
        $this->assertTrue(Phone::isValidTanzanian('+255612345678'));
        $this->assertFalse(Phone::isValidTanzanian('+255112345678'));
        $this->assertFalse(Phone::isValidTanzanian('+25571234567'));
        $this->assertFalse(Phone::isValidTanzanian('not a number'));
    }

    public function test_a_number_can_be_masked_for_display(): void
    {
        $masked = Phone::mask('+255712345678');

        $this->assertStringNotContainsString('2345', $masked);
        $this->assertStringContainsString('+255', $masked);
    }
}
