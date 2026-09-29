<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Application;
use App\Models\StaffingRequest;
use App\Services\Staffing\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ApplicationController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly ApplicationService $applications) {}

    public function index(Request $request): View
    {
        $employer = $this->employer();
        $requestIds = $this->scopeToBranch($employer->staffingRequests())->select('id');

        $status = $request->input('status');

        $query = Application::query()
            ->whereIn('staffing_request_id', $requestIds)
            ->with(['workerProfile.user', 'workerProfile.location', 'staffingRequest.location', 'staffingRequest.workType'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('request'), fn ($q, $ref) => $q->whereHas(
                'staffingRequest', fn ($r) => $r->where('reference', $ref)
            ))
            ->latest('applied_at');

        $counts = Application::whereIn('staffing_request_id', $requestIds)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.applications.index', [
            'employer' => $employer,
            'applications' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'statuses' => ApplicationStatus::options(),
            'requests' => $this->scopeToBranch($employer->staffingRequests())->latest()->limit(50)->get(),
        ]);
    }

    /** The Application Shortlist screen for one staffing request. */
    public function show(Request $request, StaffingRequest $staffingRequest): View
    {
        $this->authorize('view', $staffingRequest);

        $staffingRequest->load(['location', 'workType', 'category', 'skills']);

        $tab = in_array($request->input('tab'), ['all', 'shortlisted', 'declined'], true)
            ? $request->input('tab') : 'all';

        $statuses = match ($tab) {
            'shortlisted' => [ApplicationStatus::Shortlisted->value, ApplicationStatus::Confirmed->value],
            'declined' => [ApplicationStatus::NotSelected->value, ApplicationStatus::Withdrawn->value, ApplicationStatus::Cancelled->value],
            default => [
                ApplicationStatus::Applied->value,
                ApplicationStatus::UnderReview->value,
                ApplicationStatus::Shortlisted->value,
                ApplicationStatus::Confirmed->value,
            ],
        };

        $applications = $staffingRequest->applications()
            ->whereIn('status', $statuses)
            ->with(['workerProfile.user', 'workerProfile.location', 'workerProfile.skills'])
            ->orderByDesc('match_score')
            ->orderBy('applied_at')
            ->paginate(config('shiftlink.pagination.tables'))
            ->withQueryString();

        $counts = $staffingRequest->applications()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.applications.show', [
            'employer' => $this->employer(),
            'request' => $staffingRequest,
            'applications' => $applications,
            'tab' => $tab,
            'counts' => $counts,
            'shortlistedCount' => (int) ($counts[ApplicationStatus::Shortlisted->value] ?? 0),
        ]);
    }

    public function shortlist(Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);

        try {
            $this->applications->changeStatus(
                $application, ApplicationStatus::Shortlisted, request()->user(), 'Shortlisted by the employer'
            );
            $this->applications->notifyWorkerOfStatus($application);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $application->workerProfile->user->name.' shortlisted.');
    }

    public function unshortlist(Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);

        try {
            $this->applications->changeStatus(
                $application, ApplicationStatus::UnderReview, request()->user(), 'Removed from the shortlist'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $application->workerProfile->user->name.' removed from the shortlist.');
    }

    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $target = ApplicationStatus::from($validated['status']);

        // Confirming a worker creates a booking; that only happens through the
        // Confirm Team flow, never through a status dropdown.
        if ($target === ApplicationStatus::Confirmed) {
            return back()->with(
                'error',
                'Use Confirm Team to book a worker so a booking record is created.'
            );
        }

        try {
            $this->applications->changeStatus($application, $target, $request->user(), $validated['reason'] ?? null);
            $this->applications->notifyWorkerOfStatus($application);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Application moved to '.$target->label().'.');
    }
}
