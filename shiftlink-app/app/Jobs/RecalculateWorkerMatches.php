<?php

namespace App\Jobs;

use App\Models\WorkerProfile;
use App\Services\Matching\MatchingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Recalculates one worker against every matchable staffing request.
 *
 * Dispatched whenever a matching input changes for that worker: skills,
 * experience, availability, location, documents or rating.
 */
class RecalculateWorkerMatches implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $workerProfileId,
        public readonly string $trigger = 'worker_changed',
    ) {}

    public function handle(MatchingService $matching): void
    {
        $worker = WorkerProfile::find($this->workerProfileId);

        if (! $worker) {
            return;
        }

        $matching->recalculateForWorker($worker, $this->trigger);
    }

    /** @return array<int,object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('match-worker-'.$this->workerProfileId))->expireAfter(180)];
    }
}
