<?php

namespace App\Http\Controllers\Employer;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Attendance and timesheet approval.
 *
 * Approval is what produces the tracked worker earning and the employer cost
 * record, so it is the most closely guarded action in the employer portal.
 */
class AttendanceController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $employer = $this->employer();

        $tab = in_array($request->input('tab'), ['awaiting', 'approved', 'corrections', 'in_progress'], true)
            ? $request->input('tab') : 'awaiting';

        $statuses = match ($tab) {
            'approved' => [AttendanceStatus::Approved->value],
            'corrections' => [AttendanceStatus::CorrectionRequested->value],
            'in_progress' => [AttendanceStatus::Scheduled->value, AttendanceStatus::CheckedIn->value],
            default => [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value],
        };

        $query = $employer->attendanceRecords()
            ->whereIn('status', $statuses)
            ->with(['workerProfile.user', 'booking.staffingRequest.location', 'approver'])
            ->when($request->input('q'), fn ($q, $term) => $q->whereHas(
                'workerProfile.user', fn ($u) => $u->where('name', 'like', "%{$term}%")
            ))
            ->orderBy('planned_start');

        if ($branchId = $this->scopedBranchId()) {
            $query->whereHas('booking.staffingRequest', fn ($q) => $q->where('employer_branch_id', $branchId));
        }

        $counts = $employer->attendanceRecords()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employer.attendance.index', [
            'employer' => $employer,
            'records' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'tab' => $tab,
            'counts' => [
                'awaiting' => (int) ($counts[AttendanceStatus::CheckedOut->value] ?? 0)
                    + (int) ($counts[AttendanceStatus::PendingApproval->value] ?? 0),
                'in_progress' => (int) ($counts[AttendanceStatus::Scheduled->value] ?? 0)
                    + (int) ($counts[AttendanceStatus::CheckedIn->value] ?? 0),
                'corrections' => (int) ($counts[AttendanceStatus::CorrectionRequested->value] ?? 0),
                'approved' => (int) ($counts[AttendanceStatus::Approved->value] ?? 0),
            ],
        ]);
    }

    public function approve(Request $request, AttendanceRecord $attendance): RedirectResponse
    {
        $this->authorize('approve', $attendance);

        $isHourly = $attendance->booking->pay_basis->isHourly();

        $validated = $request->validate([
            'approved_hours' => [$isHourly ? 'required' : 'nullable', 'numeric', 'min:0', 'max:24'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'approved_hours.required' => 'Enter the payable hours to approve for this hourly shift.',
        ]);

        try {
            $this->attendance->approve(
                $attendance,
                $request->user(),
                isset($validated['approved_hours']) ? (float) $validated['approved_hours'] : null,
                $validated['notes'] ?? null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->attendance->notifyApproved($attendance->fresh(['booking.earning', 'workerProfile.user', 'employer']));

        return back()->with('status', 'Attendance approved. The earning and cost records have been created.');
    }

    public function requestCorrection(Request $request, AttendanceRecord $attendance): RedirectResponse
    {
        $this->authorize('requestCorrection', $attendance);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'proposed_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
        ], [
            'reason.required' => 'Explain what needs correcting so the worker can respond.',
        ]);

        try {
            $this->attendance->requestCorrection(
                $attendance,
                $request->user(),
                $validated['reason'],
                isset($validated['proposed_hours']) ? (float) $validated['proposed_hours'] : null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->attendance->notifyCorrectionRequested($attendance->fresh(['workerProfile.user', 'employer', 'booking']), $validated['reason']);

        return back()->with('status', 'Correction requested. The worker has been notified.');
    }
}
