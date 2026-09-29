<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Booking;
use App\Models\StaffingRequest;
use App\Services\Staffing\BookingService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly BookingService $bookings) {}

    /** The Confirm Team screen. */
    public function confirm(StaffingRequest $staffingRequest): View
    {
        $this->authorize('book', $staffingRequest);

        $staffingRequest->load(['location', 'workType', 'category', 'branch']);

        $selectable = $staffingRequest->applications()
            ->whereIn('status', [
                ApplicationStatus::Applied->value,
                ApplicationStatus::UnderReview->value,
                ApplicationStatus::Shortlisted->value,
            ])
            ->with(['workerProfile.user', 'workerProfile.location', 'workerProfile.skills'])
            ->orderByDesc('status')
            ->orderByDesc('match_score')
            ->get();

        return view('employer.bookings.confirm', [
            'employer' => $this->employer(),
            'request' => $staffingRequest,
            'applications' => $selectable,
            'alreadyBooked' => $staffingRequest->bookings()
                ->whereNot('status', BookingStatus::Cancelled->value)
                ->with('workerProfile.user')
                ->get(),
            'remaining' => $staffingRequest->positionsRemaining(),
        ]);
    }

    public function store(Request $request, StaffingRequest $staffingRequest): RedirectResponse
    {
        $this->authorize('book', $staffingRequest);

        $validated = $request->validate([
            'applications' => ['required', 'array', 'min:1'],
            'applications.*' => ['integer'],
            'instructions' => ['nullable', 'string', 'max:3000'],
        ], [
            'applications.required' => 'Select at least one worker to confirm.',
        ]);

        try {
            $bookings = $this->bookings->confirmTeam(
                $staffingRequest,
                $validated['applications'],
                $request->user(),
                $validated['instructions'] ?? null,
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->bookings->notifyConfirmed($bookings);

        $staffingRequest->refresh();

        // The approved design shows the confirmation as a dialog over the
        // candidate matches screen, so that is where the employer lands. The
        // standalone record of the booked team stays available behind it.
        return redirect()
            ->route('employer.matches.show', $staffingRequest)
            ->with('booking_confirmation', [
                'count' => $bookings->count(),
                'references' => $bookings->pluck('reference')->all(),
                'filled' => (int) $staffingRequest->positions_filled,
                'headcount' => (int) $staffingRequest->headcount,
                'indicative_cost' => $bookings->sum(fn (Booking $booking) => Money::shiftValue(
                    (int) $booking->pay_amount,
                    $booking->pay_basis,
                    $staffingRequest->scheduledHours(),
                )),
            ]);
    }

    /** The Booking Confirmed success state. */
    public function confirmed(StaffingRequest $staffingRequest): View
    {
        $this->authorize('view', $staffingRequest);

        $staffingRequest->load(['location', 'workType', 'branch']);

        return view('employer.bookings.confirmed', [
            'employer' => $this->employer(),
            'request' => $staffingRequest,
            'bookings' => $staffingRequest->bookings()
                ->whereNot('status', BookingStatus::Cancelled->value)
                ->with(['workerProfile.user', 'workerProfile.location'])
                ->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $employer = $this->employer();

        $status = $request->input('status');

        $query = $employer->bookings()
            ->with(['workerProfile.user', 'staffingRequest.location', 'staffingRequest.workType', 'staffingRequest.branch', 'attendance.booking.staffingRequest', 'costRecord'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('reference', 'like', "%{$term}%")
                    ->orWhereHas('workerProfile.user', fn ($u) => $u->where('name', 'like', "%{$term}%"))
            ))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('scheduled_start', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('scheduled_start', '<=', $d))
            ->orderByDesc('scheduled_start');

        if ($branchId = $this->scopedBranchId()) {
            $query->whereHas('staffingRequest', fn ($q) => $q->where('employer_branch_id', $branchId));
        }

        $counts = $employer->bookings()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.bookings.index', [
            'employer' => $employer,
            'bookings' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'statuses' => BookingStatus::options(),
        ]);
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load([
            'workerProfile.user', 'workerProfile.location', 'staffingRequest.location',
            'staffingRequest.workType', 'attendance.adjustments.requester', 'earning',
            'costRecord', 'ratings', 'confirmedBy',
        ]);

        return view('employer.bookings.show', [
            'employer' => $this->employer(),
            'booking' => $booking,
        ]);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->bookings->cancel($booking, $request->user(), $validated['reason']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('employer.bookings.index')
            ->with('status', 'Booking '.$booking->reference.' cancelled.');
    }
}
