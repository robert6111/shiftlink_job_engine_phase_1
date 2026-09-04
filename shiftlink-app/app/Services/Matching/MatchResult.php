<?php

namespace App\Services\Matching;

/**
 * The outcome of one deterministic match calculation. Factor scores are
 * absolute points out of each factor weight, so they always sum to the total.
 */
final class MatchResult
{
    /**
     * @param  array<string,float>  $factors  factor key => points awarded
     * @param  array<int,string>  $reasons  human-readable match reasons
     * @param  array<string,string>  $notes  factor key => explanation line
     */
    public function __construct(
        public readonly float $total,
        public readonly array $factors,
        public readonly array $reasons,
        public readonly array $notes,
    ) {}

    public function factor(string $key): float
    {
        return $this->factors[$key] ?? 0.0;
    }

    public function percentage(): int
    {
        return (int) round($this->total);
    }

    public function explanation(): array
    {
        return [
            'reasons' => $this->reasons,
            'notes' => $this->notes,
            'weights' => config('shiftlink.matching.weights'),
        ];
    }

    public function toColumns(): array
    {
        return [
            'total_score' => round($this->total, 2),
            'skills_score' => round($this->factor('skills'), 2),
            'experience_score' => round($this->factor('experience'), 2),
            'availability_score' => round($this->factor('availability'), 2),
            'location_score' => round($this->factor('location'), 2),
            'documents_score' => round($this->factor('documents'), 2),
            'rating_score' => round($this->factor('rating'), 2),
            'explanation' => $this->explanation(),
        ];
    }
}
