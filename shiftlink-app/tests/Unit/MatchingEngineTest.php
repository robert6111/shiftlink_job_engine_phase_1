<?php

namespace Tests\Unit;

use App\Enums\BookingStatus;
use App\Enums\VerificationStatus;
use App\Models\Booking;
use App\Models\WorkerAvailability;
use App\Services\Matching\MatchingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Behaviour of each of the six factors, and of the total. The engine must be
 * deterministic: the same inputs always produce the same score.
 */
class MatchingEngineTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    private MatchingEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        $this->engine = app(MatchingEngine::class);
    }

    public function test_a_strong_candidate_scores_close_to_one_hundred(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.8, 'rating_count' => 14]);

        $result = $this->engine->score($worker, $request);

        $this->assertGreaterThan(85, $result->total);
        $this->assertLessThanOrEqual(100, $result->total);
    }

    public function test_the_total_never_exceeds_one_hundred(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 5.0, 'rating_count' => 40, 'months' => 240]);

        $this->assertLessThanOrEqual(100.0, $this->engine->score($worker, $request)->total);
    }

    public function test_the_same_inputs_always_produce_the_same_score(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.4, 'rating_count' => 9]);

        $first = $this->engine->score($worker, $request)->total;
        $second = $this->engine->score($worker->fresh(['skills', 'availabilities', 'documents', 'experiences']), $request->fresh(['skills', 'requirements']))->total;

        $this->assertSame($first, $second, 'Matching must be deterministic.');
    }

    public function test_each_factor_stays_within_its_own_weight(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 5.0, 'rating_count' => 20]);

        $result = $this->engine->score($worker, $request);
        $weights = $this->engine->weights();

        foreach ($weights as $key => $weight) {
            $this->assertGreaterThanOrEqual(0, $result->factors[$key]);
            $this->assertLessThanOrEqual($weight, $result->factors[$key], $key.' exceeded its weight');
        }
    }

    public function test_the_factors_sum_to_the_total(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.1, 'rating_count' => 6]);

        $result = $this->engine->score($worker, $request);

        $this->assertEqualsWithDelta(array_sum($result->factors), $result->total, 0.01);
    }

    public function test_a_worker_with_no_matching_skills_loses_the_skills_factor(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $worker = $this->worker();
        $worker->skills()->detach();
        $worker = $worker->fresh(['skills', 'availabilities', 'documents', 'experiences']);

        $result = $this->engine->score($worker, $request);

        $this->assertSame(0.0, $result->factors['skills']);
    }

    public function test_a_conflicting_confirmed_booking_zeroes_availability(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        Booking::create([
            'reference' => 'BK-TEST-CONFLICT',
            'staffing_request_id' => $request->id,
            'application_id' => null,
            'worker_profile_id' => $worker->id,
            'employer_id' => $employer->id,
            'scheduled_start' => $request->startsAt(),
            'scheduled_end' => $request->endsAt(),
            'pay_amount' => $request->pay_amount,
            'pay_basis' => $request->pay_basis->value,
            'status' => BookingStatus::Confirmed->value,
            'confirmed_by' => $employer->owner_user_id,
            'confirmed_at' => now(),
        ]);

        $result = $this->engine->score($worker->fresh(), $request);

        $this->assertSame(0.0, $result->factors['availability']);
        $this->assertStringContainsString('Already booked', $result->notes['availability']);
    }

    public function test_a_worker_with_no_availability_scores_zero_on_availability(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        WorkerAvailability::where('worker_profile_id', $worker->id)->delete();

        $result = $this->engine->score($worker->fresh(['skills', 'availabilities', 'documents', 'experiences']), $request);

        $this->assertSame(0.0, $result->factors['availability']);
    }

    public function test_an_overnight_block_covers_a_shift_that_starts_after_midnight(): void
    {
        $employer = $this->employer();

        // A shift running 00:30 to 05:30, so it sits entirely inside the
        // small hours of its own date.
        $request = $this->staffingRequest($employer, [
            'start_time' => '00:30',
            'end_time' => '05:30',
        ]);

        $worker = $this->worker();
        WorkerAvailability::where('worker_profile_id', $worker->id)->delete();

        // The worker declares the night before: 22:00 until 06:00. An
        // overnight block belongs to the day it starts on.
        WorkerAvailability::create([
            'worker_profile_id' => $worker->id,
            'kind' => WorkerAvailability::KIND_RECURRING,
            'day_of_week' => $request->work_date->copy()->subDay()->dayOfWeek,
            'start_time' => '22:00',
            'end_time' => '06:00',
            'is_available' => true,
        ]);

        $result = $this->engine->score(
            $worker->fresh(['skills', 'availabilities', 'documents', 'experiences']),
            $request,
        );

        $this->assertSame(
            (float) config('shiftlink.matching.weights.availability'),
            $result->factors['availability'],
            'A block declared the evening before must cover the whole of an after-midnight shift.',
        );
    }

    public function test_an_unverified_worker_scores_zero_on_documents(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['verification' => VerificationStatus::Unverified]);

        $result = $this->engine->score($worker, $request);

        $this->assertSame(0.0, $result->factors['documents']);
    }

    public function test_a_verified_worker_takes_the_whole_documents_factor(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        $result = $this->engine->score($worker, $request);

        $this->assertSame((float) $this->engine->weights()['documents'], $result->factors['documents']);
    }

    public function test_a_worker_with_no_ratings_gets_a_neutral_baseline_not_a_penalty(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating_count' => 0]);

        $result = $this->engine->score($worker, $request);
        $weight = $this->engine->weights()['rating'];

        $this->assertSame($weight * 0.6, $result->factors['rating']);
        $this->assertStringContainsString('neutral baseline', $result->notes['rating']);
    }

    public function test_a_five_star_worker_takes_the_whole_rating_factor(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 5.0, 'rating_count' => 12]);

        $result = $this->engine->score($worker, $request);

        $this->assertSame((float) $this->engine->weights()['rating'], $result->factors['rating']);
    }

    public function test_a_worker_in_the_same_city_takes_the_whole_location_factor(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        $result = $this->engine->score($worker, $request);

        $this->assertSame((float) $this->engine->weights()['location'], $result->factors['location']);
    }

    public function test_a_distant_worker_loses_location_points(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['location_id' => $this->location('mwanza')->id]);

        $result = $this->engine->score($worker, $request);

        $this->assertLessThan((float) $this->engine->weights()['location'], $result->factors['location']);
    }

    public function test_experience_below_the_requirement_reduces_but_does_not_zero_the_factor(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['min_experience_months' => 36]);

        $strong = $this->engine->score($this->worker(['months' => 48]), $request);
        $weak = $this->engine->score($this->worker(['months' => 6]), $request);

        $this->assertGreaterThan($weak->factors['experience'], $strong->factors['experience']);
        $this->assertGreaterThan(0, $weak->factors['experience']);
    }

    public function test_every_score_carries_written_reasons_so_it_can_be_explained(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.9, 'rating_count' => 18]);

        $result = $this->engine->score($worker, $request);

        $this->assertNotEmpty($result->reasons);
        $this->assertNotEmpty($result->notes);

        foreach (array_keys($this->engine->weights()) as $factor) {
            $this->assertArrayHasKey($factor, $result->notes, 'Factor '.$factor.' must record a note');
        }
    }
}
