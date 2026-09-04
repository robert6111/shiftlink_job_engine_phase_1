<?php

namespace Tests\Unit;

use App\Services\Matching\MatchingEngine;
use Tests\TestCase;

/**
 * The approved Phase 1 weighting is a contract, not a preference. These tests
 * fail loudly if any weight is changed without an approved scope change.
 */
class MatchingWeightsTest extends TestCase
{
    public function test_the_approved_weights_are_exactly_as_specified(): void
    {
        $weights = app(MatchingEngine::class)->weights();

        $this->assertSame(30, $weights['skills'], 'Skills must be weighted 30%');
        $this->assertSame(18, $weights['experience'], 'Experience must be weighted 18%');
        $this->assertSame(18, $weights['availability'], 'Availability must be weighted 18%');
        $this->assertSame(14, $weights['location'], 'Location must be weighted 14%');
        $this->assertSame(10, $weights['documents'], 'Documents must be weighted 10%');
        $this->assertSame(10, $weights['rating'], 'Rating must be weighted 10%');
    }

    public function test_the_weights_total_one_hundred(): void
    {
        $engine = app(MatchingEngine::class);

        $this->assertSame(100, $engine->totalWeight());
        $this->assertSame(100, array_sum($engine->weights()));
    }

    public function test_there_are_exactly_six_factors_and_no_others(): void
    {
        $this->assertSame(
            ['skills', 'experience', 'availability', 'location', 'documents', 'rating'],
            array_keys(app(MatchingEngine::class)->weights())
        );
    }

    public function test_the_weights_are_not_editable_through_the_interface(): void
    {
        $this->assertFalse(
            (bool) config('shiftlink.matching.weights_editable'),
            'Phase 1 weights are fixed; the matching rules screen is inspection-only.'
        );
    }
}
