<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\StaffingRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Application;
use App\Models\Booking;
use App\Models\EmployerCostRecord;
use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Employer reports. Every figure is a query against this company's own
 * transactional records. Nothing is estimated, sampled or hard-coded.
 */
class ReportController extends Controller
{
    use ResolvesEmployer;

    public function index(Request $request): View
    {
        $employer = $this->employer();
        $this->authorize('viewReports', $employer);

        [$from, $to, $period] = $this->period($request);

        $requests = $employer->staffingRequests()->whereBetween('created_at', [$from, $to]);
        $requestIds = $employer->staffingRequests()->select('id');

        $bookings = $employer->bookings()->whereBetween('scheduled_start', [$from, $to]);
        $completed = (clone $bookings)->where('status', BookingStatus::Completed->value);

        $requestedHeadcount = (clone $requests)->sum('headcount');
        $filledHeadcount = (clone $requests)->sum('positions_filled');

        $costs = EmployerCostRecord::where('employer_id', $employer->id)
            ->whereHas('booking', fn ($q) => $q->whereBetween('scheduled_start', [$from, $to]));

        return view('employer.reports.index', [
            'employer' => $employer,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'summary' => [
                'requests_created' => (clone $requests)->count(),
                'requests_completed' => (clone $requests)->where('status', StaffingRequestStatus::Completed->value)->count(),
                'workers_requested' => (int) $requestedHeadcount,
                'workers_booked' => (int) $filledHeadcount,
                'fill_rate' => $requestedHeadcount > 0 ? round(($filledHeadcount / $requestedHeadcount) * 100) : 0,
                'bookings' => (clone $bookings)->count(),
                'completed_bookings' => (clone $completed)->count(),
                'completion_rate' => (clone $bookings)->count() > 0
                    ? round(((clone $completed)->count() / (clone $bookings)->count()) * 100)
                    : 0,
                'applications' => Application::whereIn('staffing_request_id', $requestIds)
                    ->whereBetween('applied_at', [$from, $to])->count(),
                'approved_hours' => (float) $employer->attendanceRecords()
                    ->where('status', AttendanceStatus::Approved->value)
                    ->whereBetween('planned_start', [$from, $to])
                    ->sum('approved_hours'),
                'total_cost' => (int) (clone $costs)->sum('amount'),
                'no_shows' => (clone $bookings)->where('status', BookingStatus::NoShow->value)->count(),
            ],
            // Cost per request, always shown beside the pay basis it came from.
            'byRequest' => $employer->staffingRequests()
                ->whereBetween('created_at', [$from, $to])
                ->with(['location', 'workType'])
                ->withCount([
                    'applications',
                    'bookings as booked_count' => fn ($q) => $q->whereNot('status', BookingStatus::Cancelled->value),
                ])
                ->withSum(['costRecords as cost_total' => fn ($q) => $q], 'amount')
                ->withSum(['costRecords as hours_total' => fn ($q) => $q], 'approved_hours')
                ->orderByDesc('created_at')
                ->limit(25)
                ->get(),
            'byCategory' => $employer->staffingRequests()
                ->whereBetween('created_at', [$from, $to])
                ->selectRaw('work_category_id, count(*) as requests, sum(headcount) as requested, sum(positions_filled) as filled')
                ->groupBy('work_category_id')
                ->with('category')
                ->get(),
            'topWorkers' => Booking::query()
                ->where('employer_id', $employer->id)
                ->where('status', BookingStatus::Completed->value)
                ->whereBetween('scheduled_start', [$from, $to])
                ->selectRaw('worker_profile_id, count(*) as shifts')
                ->groupBy('worker_profile_id')
                ->orderByDesc('shifts')
                ->with('workerProfile.user')
                ->limit(10)
                ->get(),
            'ratingSummary' => [
                'given' => Rating::where('employer_id', $employer->id)
                    ->where('rater_role', 'employer')->count(),
                'average_given' => Rating::where('employer_id', $employer->id)
                    ->where('rater_role', 'employer')->avg('score'),
                'received' => $employer->rating_count,
                'average_received' => $employer->rating_average,
            ],
            'applicationsByStatus' => Application::whereIn('staffing_request_id', $requestIds)
                ->whereBetween('applied_at', [$from, $to])
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
            'statuses' => ApplicationStatus::options(),
        ]);
    }

    /** @return array{0:Carbon,1:Carbon,2:string} */
    private function period(Request $request): array
    {
        $period = in_array($request->input('period'), ['month', 'last_month', 'quarter', 'year', 'all'], true)
            ? $request->input('period') : 'month';

        return match ($period) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth(), $period],
            'quarter' => [now()->startOfQuarter(), now()->endOfQuarter(), $period],
            'year' => [now()->startOfYear(), now()->endOfYear(), $period],
            'all' => [Carbon::create(2000, 1, 1), now()->endOfYear(), $period],
            default => [now()->startOfMonth(), now()->endOfMonth(), $period],
        };
    }
}
