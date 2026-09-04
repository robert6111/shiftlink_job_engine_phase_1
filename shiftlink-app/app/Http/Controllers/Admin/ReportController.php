<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ComplaintStatus;
use App\Enums\EmployerStatus;
use App\Enums\ModerationStatus;
use App\Enums\StaffingRequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\EarningRecord;
use App\Models\Employer;
use App\Models\EmployerCostRecord;
use App\Models\MatchingScore;
use App\Models\MatchingScoreHistory;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Platform reports. Every number is a live query. Nothing here is estimated,
 * projected or hard-coded, and no metric is published that the database cannot
 * substantiate.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $period] = $this->period($request);

        $inPeriod = fn ($query, string $column = 'created_at') => $query->whereBetween($column, [$from, $to]);

        return view('admin.reports.index', [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'people' => [
                'registered_workers' => User::where('role', UserRole::Worker->value)->count(),
                'new_workers' => $inPeriod(User::where('role', UserRole::Worker->value))->count(),
                'verified_workers' => WorkerProfile::where('verification_status', VerificationStatus::Verified->value)->count(),
                'pending_verification' => WorkerProfile::where('verification_status', VerificationStatus::Pending->value)->count(),
                'match_ready_workers' => WorkerProfile::matchReady()->count(),
                'registered_employers' => Employer::count(),
                'new_employers' => $inPeriod(Employer::query())->count(),
                'approved_employers' => Employer::where('status', EmployerStatus::Approved->value)->count(),
                'pending_employers' => Employer::where('status', EmployerStatus::Pending->value)->count(),
            ],
            'staffing' => [
                'requests_created' => $inPeriod(StaffingRequest::query())->count(),
                'requests_published' => $inPeriod(StaffingRequest::where('moderation_status', ModerationStatus::Approved->value), 'published_at')->count(),
                'requests_rejected' => $inPeriod(StaffingRequest::where('moderation_status', ModerationStatus::Rejected->value), 'moderated_at')->count(),
                'requests_completed' => $inPeriod(StaffingRequest::where('status', StaffingRequestStatus::Completed->value), 'updated_at')->count(),
                'live_now' => StaffingRequest::publiclyVisible()->count(),
                'workers_requested' => (int) $inPeriod(StaffingRequest::query())->sum('headcount'),
                'workers_booked' => (int) $inPeriod(StaffingRequest::query())->sum('positions_filled'),
                'applications' => $inPeriod(Application::query(), 'applied_at')->count(),
                'bookings' => $inPeriod(Booking::query(), 'confirmed_at')->count(),
                'completed_bookings' => $inPeriod(Booking::where('status', BookingStatus::Completed->value), 'confirmed_at')->count(),
                'cancelled_bookings' => $inPeriod(Booking::where('status', BookingStatus::Cancelled->value), 'confirmed_at')->count(),
            ],
            'attendance' => [
                'approved' => $inPeriod(AttendanceRecord::where('status', AttendanceStatus::Approved->value), 'approved_at')->count(),
                'awaiting' => AttendanceRecord::whereIn('status', [
                    AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value,
                ])->count(),
                'corrections' => AttendanceRecord::where('status', AttendanceStatus::CorrectionRequested->value)->count(),
                'approved_hours' => (float) $inPeriod(AttendanceRecord::where('status', AttendanceStatus::Approved->value), 'approved_at')->sum('approved_hours'),
                'tracked_earnings' => (int) $inPeriod(EarningRecord::query(), 'approved_at')->sum('gross_amount'),
                'tracked_costs' => (int) $inPeriod(EmployerCostRecord::query())->sum('amount'),
            ],
            'matching' => [
                'stored_scores' => MatchingScore::count(),
                'calculations' => $inPeriod(MatchingScoreHistory::query(), 'calculated_at')->count(),
                'average_score' => MatchingScore::avg('total_score'),
                'above_threshold' => MatchingScore::where('total_score', '>=', config('shiftlink.matching.recommendation_threshold'))->count(),
                'applications_from_matches' => Application::whereNotNull('match_score')->count(),
                'average_applied_score' => Application::whereNotNull('match_score')->avg('match_score'),
            ],
            'complaints' => [
                'raised' => $inPeriod(Complaint::query())->count(),
                'open' => Complaint::whereIn('status', [
                    ComplaintStatus::Open->value, ComplaintStatus::UnderReview->value, ComplaintStatus::AwaitingResponse->value,
                ])->count(),
                'resolved' => $inPeriod(Complaint::where('status', ComplaintStatus::Resolved->value), 'resolved_at')->count(),
                'by_category' => Complaint::selectRaw('category, count(*) as aggregate')
                    ->groupBy('category')->pluck('aggregate', 'category'),
            ],
            'byLocation' => StaffingRequest::query()
                ->whereBetween('created_at', [$from, $to])
                ->selectRaw('location_id, count(*) as requests, sum(headcount) as requested, sum(positions_filled) as filled')
                ->groupBy('location_id')
                ->with('location')
                ->orderByDesc('requests')
                ->get(),
            'byCategory' => StaffingRequest::query()
                ->whereBetween('created_at', [$from, $to])
                ->selectRaw('work_category_id, count(*) as requests, sum(headcount) as requested, sum(positions_filled) as filled')
                ->groupBy('work_category_id')
                ->with('category')
                ->orderByDesc('requests')
                ->get(),
            'byWorkType' => StaffingRequest::query()
                ->whereBetween('created_at', [$from, $to])
                ->selectRaw('work_type_id, count(*) as requests')
                ->groupBy('work_type_id')
                ->with('workType')
                ->orderByDesc('requests')
                ->get(),
            'applicationsByStatus' => Application::whereBetween('applied_at', [$from, $to])
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')->pluck('aggregate', 'status'),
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
