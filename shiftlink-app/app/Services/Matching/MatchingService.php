<?php

namespace App\Services\Matching;

use App\Models\MatchingRun;
use App\Models\MatchingScore;
use App\Models\MatchingScoreHistory;
use App\Models\StaffingRequest;
use App\Models\WorkerProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Owns persistence and recalculation of match scores. Controllers never
 * calculate a score themselves - they ask this service.
 *
 * Recalculation is triggered deliberately whenever a matching input changes:
 * worker skills, experience, availability, location, documents or rating, and
 * staffing request requirements.
 */
class MatchingService
{
    public function __construct(private readonly MatchingEngine $engine) {}

    public function engine(): MatchingEngine
    {
        return $this->engine;
    }

    /**
     * Score one worker against one request and store the result.
     */
    public function scoreAndStore(WorkerProfile $worker, StaffingRequest $request, string $trigger, ?MatchingRun $run = null): MatchingScore
    {
        $worker->loadMissing(['skills', 'experiences', 'availabilities', 'documents', 'location']);
        $request->loadMissing(['skills', 'requirements', 'location', 'category']);

        $result = $this->engine->score($worker, $request);
        $columns = $result->toColumns();

        $score = MatchingScore::updateOrCreate(
            [
                'staffing_request_id' => $request->id,
                'worker_profile_id' => $worker->id,
            ],
            $columns + ['calculated_at' => now()],
        );

        MatchingScoreHistory::create($columns + [
            'matching_run_id' => $run?->id,
            'staffing_request_id' => $request->id,
            'worker_profile_id' => $worker->id,
            'trigger' => $trigger,
            'calculated_at' => now(),
        ]);

        return $score;
    }

    /**
     * Recalculate every match-ready worker against one staffing request.
     */
    public function recalculateForRequest(StaffingRequest $request, string $trigger = 'request_changed'): int
    {
        $started = microtime(true);

        $run = MatchingRun::create([
            'staffing_request_id' => $request->id,
            'triggered_by' => Auth::id(),
            'trigger' => $trigger,
        ]);

        $request->loadMissing(['skills', 'requirements', 'location', 'category']);

        $count = 0;

        WorkerProfile::query()
            ->matchReady()
            ->with(['skills', 'experiences', 'availabilities', 'documents', 'location'])
            ->chunkById(200, function (Collection $workers) use ($request, $trigger, $run, &$count) {
                foreach ($workers as $worker) {
                    $this->scoreAndStore($worker, $request, $trigger, $run);
                    $count++;
                }
            });

        $run->update([
            'pairs_evaluated' => $count,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $count;
    }

    /**
     * Recalculate one worker against every currently matchable request.
     */
    public function recalculateForWorker(WorkerProfile $worker, string $trigger = 'worker_changed'): int
    {
        if (! $worker->isMatchReady()) {
            // Nothing meaningful can be scored yet; clear any stale scores so
            // the worker is never shown a percentage built on missing data.
            MatchingScore::where('worker_profile_id', $worker->id)->delete();

            return 0;
        }

        $started = microtime(true);

        $run = MatchingRun::create([
            'worker_profile_id' => $worker->id,
            'triggered_by' => Auth::id(),
            'trigger' => $trigger,
        ]);

        $worker->loadMissing(['skills', 'experiences', 'availabilities', 'documents', 'location']);

        $count = 0;

        StaffingRequest::query()
            ->matchable()
            ->with(['skills', 'requirements', 'location', 'category'])
            ->chunkById(200, function (Collection $requests) use ($worker, $trigger, $run, &$count) {
                foreach ($requests as $request) {
                    $this->scoreAndStore($worker, $request, $trigger, $run);
                    $count++;
                }
            });

        $run->update([
            'pairs_evaluated' => $count,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $count;
    }

    /**
     * The personalised Recommended Shifts feed. Only ever called for an
     * authenticated worker whose profile carries enough matching data.
     */
    public function recommendationsFor(WorkerProfile $worker, int $limit = 20)
    {
        if (! $worker->isMatchReady()) {
            return MatchingScore::query()->whereRaw('1 = 0');
        }

        $threshold = (float) config('shiftlink.matching.recommendation_threshold', 40);

        return MatchingScore::query()
            ->where('worker_profile_id', $worker->id)
            ->where('total_score', '>=', $threshold)
            ->whereHas('staffingRequest', fn ($q) => $q->matchable())
            ->whereDoesntHave('staffingRequest.applications', fn ($q) => $q->where('worker_profile_id', $worker->id))
            ->with(['staffingRequest.employer', 'staffingRequest.location', 'staffingRequest.workType', 'staffingRequest.category'])
            ->orderByDesc('total_score')
            ->limit($limit);
    }

    /**
     * Ranked candidates for one staffing request, for the employer portal.
     */
    public function candidatesFor(StaffingRequest $request)
    {
        return MatchingScore::query()
            ->where('staffing_request_id', $request->id)
            ->whereHas('workerProfile', fn ($q) => $q->matchReady())
            ->with(['workerProfile.user', 'workerProfile.location', 'workerProfile.skills'])
            ->orderByDesc('total_score');
    }

    /** The stored score for one pair, if it exists. */
    public function scoreFor(WorkerProfile $worker, StaffingRequest $request): ?MatchingScore
    {
        return MatchingScore::query()
            ->where('worker_profile_id', $worker->id)
            ->where('staffing_request_id', $request->id)
            ->first();
    }

    /**
     * Ensure a fresh score exists for a pair, calculating it on demand.
     */
    public function ensureScore(WorkerProfile $worker, StaffingRequest $request, string $trigger = 'on_demand'): ?MatchingScore
    {
        if (! $worker->isMatchReady()) {
            return null;
        }

        return $this->scoreFor($worker, $request)
            ?? $this->scoreAndStore($worker, $request, $trigger);
    }

    /** Drop stored scores for a request that is no longer matchable. */
    public function clearForRequest(StaffingRequest $request): void
    {
        DB::transaction(function () use ($request) {
            MatchingScore::where('staffing_request_id', $request->id)->delete();
        });
    }
}
