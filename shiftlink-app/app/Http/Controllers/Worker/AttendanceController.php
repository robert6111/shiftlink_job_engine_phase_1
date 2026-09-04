<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function checkIn(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('checkIn', $booking);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->attendance->checkIn($booking, $request->user(), $validated['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->attendance->notifyCheckedIn($record);

        return redirect()
            ->route('worker.booking.show', $booking)
            ->with('status', 'Checked in at '.$record->checked_in_at->format('H:i').'.');
    }

    public function checkOut(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('checkOut', $booking);

        $validated = $request->validate([
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->attendance->checkOut(
                $booking,
                $request->user(),
                (int) ($validated['break_minutes'] ?? 0),
                $validated['note'] ?? null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->attendance->notifyAwaitingApproval($record);

        return redirect()
            ->route('worker.booking.show', $booking)
            ->with('status', 'Checked out. Your hours are with '.$booking->employer->name.' for approval.');
    }
}
