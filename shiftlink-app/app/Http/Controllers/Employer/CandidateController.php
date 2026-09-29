<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\StaffingRequestStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Rating;
use App\Models\StaffingRequest;
use App\Models\WorkerProfile;
use App\Services\Matching\MatchingService;
use App\Services\Staffing\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Candidate matches.
 *
 * An employer only ever sees candidates for their own staffing requests, and
 * only the worker information they are authorised to see - verification status
 * rather than identity numbers, and never a document file.
 */
class CandidateController extends Controller
{
    use ResolvesEmployer;

    public function __construct(
        private readonly MatchingService $matching,
        private readonly ApplicationService $applications,
    ) {}

    public function index(): View
    {
        $employer = $this->employer();

        $requests = $this->scopeToBranch($employer->staffingRequests())
            ->whereIn('status', [
                StaffingRequestStatus::Requested->value,
                StaffingRequestStatus::Matching->value,
                StaffingRequestStatus::PartiallyFilled->value,
                StaffingRequestStatus::FullyBooked->value,
            ])
            ->with(['location', 'workType'])
            ->withCount(['matchingScores', 'applications'])
            ->orderBy('work_date')
            ->paginate(config('shiftlink.pagination.tables'));

        return view('employer.matches.index', [
            'employer' => $employer,
            'requests' => $requests,
        ]);
    }

    public function show(Request $request, StaffingRequest $staffingRequest): View
    {
        $this->authorize('viewCandidates', $staffingRequest);

        $staffingRequest->load(['location', 'workType', 'category', 'skills', 'requirements']);

        $filters = [
            'verified' => $request->boolean('verified'),
            'min_score' => $request->integer('min_score'),
            'available' => $request->boolean('available'),
            'applied' => $request->boolean('applied'),
        ];

        $appliedWorkerIds = $staffingRequest->applications()->pluck('worker_profile_id');
        $bookedWorkerIds = $staffingRequest->bookings()->pluck('worker_profile_id');

        $query = $this->matching->candidatesFor($staffingRequest)
            ->when($filters['min_score'], fn ($q, $min) => $q->where('total_score', '>=', $min))
            ->when($filters['verified'], fn ($q) => $q->whereHas(
                'workerProfile', fn ($w) => $w->where('verification_status', VerificationStatus::Verified->value)
            ))
            ->when($filters['available'], fn ($q) => $q->where('availability_score', '>', 0))
            ->when($filters['applied'], fn ($q) => $q->whereIn('worker_profile_id', $appliedWorkerIds));

        return view('employer.matches.show', [
            'employer' => $this->employer(),
            'request' => $staffingRequest,
            'candidates' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'filters' => $filters,
            'appliedWorkerIds' => $appliedWorkerIds,
            'bookedWorkerIds' => $bookedWorkerIds,
            'weights' => config('shiftlink.matching.weights'),
        ]);
    }

    public function profile(StaffingRequest $staffingRequest, WorkerProfile $workerProfile): View
    {
        $this->authorize('viewCandidates', $staffingRequest);
        $this->authorize('view', $workerProfile);

        $workerProfile->load([
            'user', 'location', 'skills.category', 'experiences.category',
            'preference', 'preferredWorkTypes', 'availabilities',
        ]);
        $staffingRequest->load(['skills', 'location', 'workType', 'branch']);

        $employer = $this->employer();

        return view('employer.matches.profile', [
            'employer' => $employer,
            'request' => $staffingRequest,
            'worker' => $workerProfile,
            'score' => $this->matching->scoreFor($workerProfile, $staffingRequest),
            'application' => $staffingRequest->applications()
                ->where('worker_profile_id', $workerProfile->id)->first(),
            // Verification status only. Documents and identity numbers are
            // never exposed to an employer.
            'documentSummary' => $workerProfile->documents()
                ->selectRaw('type, status, count(*) as aggregate')
                ->groupBy('type', 'status')
                ->get(),
            'history' => $workerProfile->bookings()
                ->where('employer_id', $employer->id)
                ->with('staffingRequest')
                ->latest('scheduled_start')
                ->limit(10)
                ->get(),
            'inTalentPool' => $employer->talentPool()
                ->where('worker_profile_id', $workerProfile->id)->exists(),
            // Feedback other employers left, without naming any private detail.
            'feedback' => $workerProfile->ratingsReceived()
                ->with(['employer:id,name', 'booking.staffingRequest:id,title'])
                ->latest()->limit(5)->get(),
            // The week around the shift, from the worker's declared availability.
            'week' => collect(range(0, 6))->map(function (int $i) use ($workerProfile, $staffingRequest) {
                $day = $staffingRequest->work_date->copy()->startOfWeek()->addDays($i);

                $blocks = $workerProfile->availabilities->filter(function ($a) use ($day) {
                    return $a->is_available && ($a->isRecurring()
                        ? (int) $a->day_of_week === (int) $day->dayOfWeek
                        : $a->available_on?->isSameDay($day));
                });

                return [
                    'date' => $day,
                    'open' => $blocks->isNotEmpty(),
                    'label' => $blocks->isEmpty()
                        ? '—'
                        : $blocks->map(fn ($b) => $b->timeRange())->unique()->take(2)->implode(', '),
                ];
            }),
            'ownRating' => Rating::where('employer_id', $employer->id)
                ->where('worker_profile_id', $workerProfile->id)
                ->where('rater_role', 'employer')->avg('score'),
            'weights' => config('shiftlink.matching.weights'),
        ]);
    }

    /** Invite a matched worker who has not applied yet. */
    public function invite(StaffingRequest $staffingRequest, WorkerProfile $workerProfile): RedirectResponse
    {
        $this->authorize('manageApplications', $staffingRequest);
        $this->authorize('view', $workerProfile);

        if ($staffingRequest->applications()->where('worker_profile_id', $workerProfile->id)->exists()) {
            return back()->with('warning', 'This worker already has an application on this request.');
        }

        try {
            $application = $this->applications->apply($workerProfile, $staffingRequest);
            $this->applications->changeStatus(
                $application,
                ApplicationStatus::UnderReview,
                request()->user(),
                'Invited by the employer from candidate matches',
            );
            $this->applications->notifyWorkerOfStatus($application);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $workerProfile->user->name.' has been invited and added to your applicants.');
    }
}
