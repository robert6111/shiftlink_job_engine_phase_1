<?php

namespace App\Http\Controllers\Worker;

use App\Enums\AttendanceStatus;
use App\Enums\EarningStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 1 earnings tracking. It records what approved shifts are worth. It is
 * not payroll: no tax, deduction, overtime, commission or penalty is applied,
 * and ShiftLink TZ does not pay workers.
 */
class EarningsController extends Controller
{
    use ResolvesWorkerProfile;

    public function index(Request $request): View
    {
        $profile = $this->profile();

        $period = in_array($request->input('period'), ['month', 'last_month', 'all'], true)
            ? $request->input('period') : 'month';

        [$from, $to] = match ($period) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'all' => [null, null],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };

        $query = $profile->earnings()
            ->with(['booking.staffingRequest.location', 'booking.employer', 'attendanceRecord'])
            ->when($from, fn ($q) => $q->whereBetween('approved_at', [$from, $to]))
            ->latest('approved_at');

        $earnings = $query->paginate(config('shiftlink.pagination.default'))->withQueryString();

        $summaryQuery = $profile->earnings()
            ->where('status', '!=', EarningStatus::Cancelled->value)
            ->when($from, fn ($q) => $q->whereBetween('approved_at', [$from, $to]));

        // Shifts worked but not yet approved carry no earning record. They are
        // shown separately and clearly labelled as an estimate, never as money
        // already earned.
        $awaiting = $profile->attendanceRecords()
            ->whereIn('status', [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value, AttendanceStatus::CorrectionRequested->value])
            ->with(['booking.staffingRequest', 'booking.employer'])
            ->orderByDesc('planned_start')
            ->get();

        return view('worker.earnings', [
            'profile' => $profile,
            'earnings' => $earnings,
            'awaiting' => $awaiting,
            'period' => $period,
            'summary' => [
                'tracked_total' => (int) (clone $summaryQuery)->sum('gross_amount'),
                'shifts' => (clone $summaryQuery)->count(),
                'hours' => (float) (clone $summaryQuery)->sum('approved_hours'),
                'awaiting' => $profile->attendanceRecords()
                    ->whereIn('status', [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value])
                    ->count(),
            ],
        ]);
    }
}
