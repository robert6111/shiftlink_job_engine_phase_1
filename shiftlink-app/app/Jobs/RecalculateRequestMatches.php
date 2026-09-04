<?php

namespace App\Jobs;

use App\Models\StaffingRequest;
use App\Services\Matching\MatchingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Recalculates every match-ready worker against one staffing request.
 *
 * Dispatched when a request is published, when its requirements change and
 * when its remaining headcount changes.
 */
class RecalculateRequestMatches implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $staffingRequestId,
        public readonly string $trigger = 'request_changed',
    ) {}

    public function handle(MatchingService $matching): void
    {
        $request = StaffingRequest::find($this->staffingRequestId);

        if (! $request) {
            return;
        }

        $matching->recalculateForRequest($request, $this->trigger);
    }

    /** @return array<int,object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('match-request-'.$this->staffingRequestId))->expireAfter(180)];
    }
}
