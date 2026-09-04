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
use App\Models\StaffingRequest;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The employer dashboard leads with what needs attention. Every figure is a
 * live query scoped to this company; nothing is hard-coded and there are no
 * decorative charts.
 */
class DashboardController extends Controller
{
    use ResolvesEmployer;

    public function index(): View
    {
        $employer = $this->employer();
        $requestIds = $employer->staffingRequests()->select('id');

        $activeRequests = $this->scopeToBranch($employer->staffingRequests())
            ->whereIn('status', [
                StaffingRequestStatus::Requested->value,
                StaffingRequestStatus::Matching->value,
                StaffingRequestStatus::PartiallyFilled->value,
                StaffingRequestStatus::FullyBooked->value,
            ]);

        $stillFilling = (clone $activeRequests)->whereColumn('positions_filled', '<', 'headcount')->count();

        $pendingApplications = Application::whereIn('staffing_request_id', $requestIds)
            ->whereIn('status', [ApplicationStatus::Applied->value, ApplicationStatus::UnderReview->value]);

        $pendingAttendance = $employer->attendanceRecords()
            ->whereIn('status', [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value]);

        $upcoming = $employer->bookings()
            ->where('status', BookingStatus::Confirmed->value)
            ->where('scheduled_start', '>=', now());

        return view('employer.dashboard', [
            'employer' => $employer,
            'stats' => [
                'active_requests' => (clone $activeRequests)->count(),
                'still_filling' => $stillFilling,
                'pending_applications' => (clone $pendingApplications)->count(),
                'confirmed_workers' => $employer->bookings()
                    ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::InProgress->value])
                    ->distinct('worker_profile_id')->count('worker_profile_id'),
                'upcoming_shifts' => (clone $upcoming)->count(),
                'pending_attendance' => (clone $pendingAttendance)->count(),
            ],
            'attention' => array_values(array_filter([
                (clone $pendingAttendance)->count() > 0 ? [
                    'icon' => 'clock',
                    'tone' => 'warn',
                    'label' => 'Attendance awaiting approval',
                    'count' => (clone $pendingAttendance)->count(),
                    'url' => route('employer.attendance.index'),
                    'action' => 'Approve attendance',
                ] : null,
                (clone $pendingApplications)->count() > 0 ? [
                    'icon' => 'inbox',
                    'tone' => 'info',
                    'label' => 'Applications to review',
                    'count' => (clone $pendingApplications)->count(),
                    'url' => route('employer.applications.index'),
                    'action' => 'Review applicants',
                ] : null,
                $stillFilling > 0 ? [
                    'icon' => 'target',
                    'tone' => 'gold',
                    'label' => 'Staffing requests still filling',
                    'count' => $stillFilling,
                    'url' => route('employer.matches.index'),
                    'action' => 'View candidate matches',
                ] : null,
                ! $employer->isApproved() ? [
                    'icon' => 'shield',
                    'tone' => 'err',
                    'label' => 'Company '.strtolower($employer->status->label()),
                    'count' => null,
                    'url' => route('employer.company.edit'),
                    'action' => 'Complete company profile',
                ] : null,
            ])),
            'recentRequests' => $this->scopeToBranch($employer->staffingRequests())
                ->with(['location', 'workType', 'branch'])
                ->withCount('applications')
                ->latest()
                ->limit(6)
                ->get(),
            'todaysShifts' => $employer->bookings()
                ->whereDate('scheduled_start', now()->toDateString())
                ->with(['workerProfile.user', 'staffingRequest', 'attendance'])
                ->orderBy('scheduled_start')
                ->get(),
            'notifications' => request()->user()->unreadNotifications()->limit(5)->get(),
            // Recent activity by this company's own team, from the audit trail.
            'activity' => \App\Models\AuditLog::query()
                ->whereIn('user_id', $employer->teamMembers()->select('user_id'))
                ->with('user')
                ->latest('created_at')
                ->limit(6)
                ->get(),
            'company' => [
                'branches' => $employer->branches()->where('is_active', true)->count(),
                'team' => $employer->teamMembers()->where('is_active', true)->count(),
                'requests_published' => $employer->staffingRequests()->whereNotNull('published_at')->count(),
            ],
            'ratingsPending' => $employer->bookings()
                ->where('status', BookingStatus::Completed->value)
                ->whereDoesntHave('ratings', fn ($q) => $q->where('rater_role', 'employer'))
                ->count(),
        ]);
    }

    /** Portal search across this company's own requests, bookings and workers. */
    public function search(Request $request): View
    {
        $employer = $this->employer();
        $term = trim((string) $request->input('q'));

        $requests = collect();
        $bookings = collect();
        $workers = collect();

        if ($term !== '') {
            $requests = $this->scopeToBranch($employer->staffingRequests())
                ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%"))
                ->with(['location', 'workType'])
                ->limit(20)->get();

            $bookings = $employer->bookings()
                ->where('reference', 'like', "%{$term}%")
                ->with(['workerProfile.user', 'staffingRequest'])
                ->limit(20)->get();

            $requestIds = $employer->staffingRequests()->select('id');

            $workers = WorkerProfile::query()
                ->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->where(fn ($q) => $q
                    ->whereHas('applications', fn ($a) => $a->whereIn('staffing_request_id', $requestIds))
                    ->orWhereHas('bookings', fn ($b) => $b->where('employer_id', $employer->id))
                    ->orWhereHas('talentPoolEntries', fn ($t) => $t->where('employer_id', $employer->id)))
                ->with(['user', 'location'])
                ->limit(20)->get();
        }

        return view('employer.search', [
            'employer' => $employer,
            'term' => $term,
            'requests' => $requests,
            'bookings' => $bookings,
            'workers' => $workers,
        ]);
    }
}
