<?php

namespace App\Http\Controllers\Employer;

use App\Enums\DocumentType;
use App\Enums\PayBasis;
use App\Enums\StaffingRequestStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Http\Requests\Employer\StaffingRequestRequest;
use App\Models\Location;
use App\Models\StaffingRequest;
use App\Models\WorkCategory;
use App\Models\WorkerProfile;
use App\Models\WorkType;
use App\Services\Staffing\StaffingRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffingRequestController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly StaffingRequestService $service) {}

    public function index(Request $request): View
    {
        $employer = $this->employer();

        $status = $request->input('status');

        $query = $this->scopeToBranch($employer->staffingRequests())
            ->with(['location', 'workType', 'category', 'branch'])
            ->withCount(['applications', 'bookings'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")
            ))
            ->latest();

        $counts = $this->scopeToBranch($employer->staffingRequests())
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.requests.index', [
            'employer' => $employer,
            'requests' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'statuses' => StaffingRequestStatus::options(),
        ]);
    }

    public function create(): View
    {
        $employer = $this->employer();

        return view('employer.requests.create', $this->formData($employer) + [
            'employer' => $employer,
            'request' => null,
        ]);
    }

    public function store(StaffingRequestRequest $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('create', StaffingRequest::class);

        try {
            $staffingRequest = $this->service->create($employer, $request->user(), $request->payload());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Publishing is a deliberate second action, matching the approved flow.
        if ($request->boolean('submit_now')) {
            try {
                $this->service->submit($staffingRequest, $request->user());
                $this->service->notifySubmitted($staffingRequest);
            } catch (RuntimeException $e) {
                return redirect()
                    ->route('employer.requests.show', $staffingRequest)
                    ->with('error', $e->getMessage());
            }

            return redirect()
                ->route('employer.requests.show', $staffingRequest)
                ->with('status', 'Staffing request '.$staffingRequest->reference.' submitted for moderation.');
        }

        return redirect()
            ->route('employer.requests.show', $staffingRequest)
            ->with('status', 'Staffing request saved as a draft.');
    }

    public function show(StaffingRequest $staffingRequest): View
    {
        $this->authorize('view', $staffingRequest);

        $staffingRequest->load([
            'location', 'workType', 'category', 'branch', 'creator', 'moderator',
            'skills', 'requirements', 'bookings.workerProfile.user',
        ]);
        $staffingRequest->loadCount(['applications', 'matchingScores']);

        return view('employer.requests.show', [
            'employer' => $this->employer(),
            'request' => $staffingRequest,
        ]);
    }

    public function edit(StaffingRequest $staffingRequest): View
    {
        $this->authorize('update', $staffingRequest);

        $employer = $this->employer();
        $staffingRequest->load(['skills', 'requirements']);

        return view('employer.requests.create', $this->formData($employer) + [
            'employer' => $employer,
            'request' => $staffingRequest,
        ]);
    }

    public function update(StaffingRequestRequest $request, StaffingRequest $staffingRequest): RedirectResponse
    {
        $this->authorize('update', $staffingRequest);

        try {
            $this->service->update($staffingRequest, $request->user(), $request->payload());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('employer.requests.show', $staffingRequest)
            ->with('status', 'Staffing request updated.');
    }

    public function submit(StaffingRequest $staffingRequest): RedirectResponse
    {
        $this->authorize('submit', $staffingRequest);

        try {
            $this->service->submit($staffingRequest, request()->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->service->notifySubmitted($staffingRequest);

        return redirect()
            ->route('employer.requests.show', $staffingRequest)
            ->with('status', 'Submitted for moderation. It becomes visible to workers once ShiftLink TZ approves it.');
    }

    public function cancel(Request $request, StaffingRequest $staffingRequest): RedirectResponse
    {
        $this->authorize('cancel', $staffingRequest);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->service->cancel($staffingRequest, $request->user(), $validated['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('employer.requests.index')
            ->with('status', 'Staffing request '.$staffingRequest->reference.' cancelled.');
    }

    /** @return array<string,mixed> */
    private function formData($employer): array
    {
        return [
            'categories' => WorkCategory::with(['skills' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
                ->where('is_active', true)->orderBy('sort_order')->get(),
            // Only the approved flexible work types are offered. There is no
            // permanent option and one cannot be created.
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'branches' => $employer->branches()->where('is_active', true)->orderBy('name')->get(),
            'payBases' => PayBasis::options(),
            'documentTypes' => DocumentType::options(),
            // A real count of workers who could be matched, not an estimate.
            'availableWorkers' => WorkerProfile::query()
                ->matchReady()
                ->where('verification_status', VerificationStatus::Verified->value)
                ->when($employer->location_id, fn ($q) => $q->where('location_id', $employer->location_id))
                ->count(),
            'employerLocation' => $employer->location,
        ];
    }
}
