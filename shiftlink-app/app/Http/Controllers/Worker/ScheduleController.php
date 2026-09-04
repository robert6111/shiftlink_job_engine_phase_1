<?php

namespace App\Http\Controllers\Worker;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    use ResolvesWorkerProfile;

    public function index(Request $request): View
    {
        $profile = $this->profile();

        $tab = in_array($request->input('tab'), ['upcoming', 'current', 'completed'], true)
            ? $request->input('tab') : 'upcoming';

        $query = $profile->bookings()
            ->with(['staffingRequest.location', 'staffingRequest.workType', 'employer', 'attendance']);

        $query = match ($tab) {
            'current' => $query->whereIn('status', [BookingStatus::InProgress->value, BookingStatus::AwaitingApproval->value])
                ->orderBy('scheduled_start'),
            'completed' => $query->whereIn('status', [BookingStatus::Completed->value, BookingStatus::Cancelled->value, BookingStatus::NoShow->value])
                ->orderByDesc('scheduled_start'),
            default => $query->where('status', BookingStatus::Confirmed->value)
                ->where('scheduled_end', '>=', now())
                ->orderBy('scheduled_start'),
        };

        $counts = $profile->bookings()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('worker.schedule', [
            'profile' => $profile,
            'bookings' => $query->paginate(config('shiftlink.pagination.default'))->withQueryString(),
            'tab' => $tab,
            'counts' => [
                'upcoming' => (int) ($counts[BookingStatus::Confirmed->value] ?? 0),
                'current' => (int) ($counts[BookingStatus::InProgress->value] ?? 0)
                    + (int) ($counts[BookingStatus::AwaitingApproval->value] ?? 0),
                'completed' => (int) ($counts[BookingStatus::Completed->value] ?? 0),
            ],
        ]);
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);

        $booking->load([
            'staffingRequest.location', 'staffingRequest.workType', 'staffingRequest.category',
            'staffingRequest.requirements', 'employer', 'attendance.adjustments.requester',
            'earning', 'ratings',
        ]);

        return view('worker.check-in-out', [
            'profile' => $this->profile(),
            'booking' => $booking,
            'attendance' => $booking->attendance,
        ]);
    }
}
