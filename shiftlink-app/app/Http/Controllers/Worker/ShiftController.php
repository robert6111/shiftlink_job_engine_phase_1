<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Application;
use App\Models\StaffingRequest;
use App\Services\Matching\MatchingService;
use App\Services\Staffing\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ShiftController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(
        private readonly MatchingService $matching,
        private readonly ApplicationService $applications,
    ) {}

    public function show(StaffingRequest $staffingRequest): View
    {
        $profile = $this->profile();

        // A worker may open any published shift, matched or not.
        abort_unless($staffingRequest->isPublished(), 404);

        $staffingRequest->load([
            'employer', 'location', 'workType', 'category', 'skills', 'requirements', 'branch',
        ]);

        $score = $profile->isMatchReady()
            ? $this->matching->ensureScore($profile, $staffingRequest, 'worker_viewed_shift')
            : null;

        $application = $profile->applications()
            ->where('staffing_request_id', $staffingRequest->id)
            ->first();

        return view('worker.shift-details', [
            'profile' => $profile,
            'request' => $staffingRequest,
            'score' => $score,
            'application' => $application,
            'canApply' => $application === null
                && $staffingRequest->acceptsApplications()
                && request()->user()->can('apply', $staffingRequest),
        ]);
    }

    /** The approved Application Submitted confirmation. */
    public function submitted(Application $application): View
    {
        $this->authorize('view', $application);

        $application->load(['staffingRequest.employer', 'staffingRequest.location', 'staffingRequest.workType']);

        return view('worker.application-submitted', [
            'application' => $application,
            'score' => $this->matching->scoreFor($application->workerProfile, $application->staffingRequest),
        ]);
    }

    public function apply(Request $request, StaffingRequest $staffingRequest): RedirectResponse
    {
        $profile = $this->profile();

        // An unpublished request is not visible to workers at all, so its
        // existence is not confirmed by the response either.
        abort_unless($staffingRequest->isPublished(), 404);

        $this->authorize('apply', $staffingRequest);

        $validated = $request->validate([
            'cover_note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $application = $this->applications->apply(
                $profile,
                $staffingRequest,
                $validated['cover_note'] ?? null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->applications->notifyEmployerOfApplication($application);

        // The approved design confirms the application on its own screen.
        return redirect()->route('worker.applications.submitted', $application);
    }
}
