<?php

namespace App\Http\Controllers\Worker;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\EarningStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Message;
use App\Models\StaffingRequest;
use App\Services\Matching\MatchingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly MatchingService $matching) {}

    public function index(): View
    {
        $profile = $this->profile();
        $profile->loadCount(['skills', 'documents']);

        $nextBooking = $profile->bookings()
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::InProgress->value])
            ->where('scheduled_end', '>=', now()->subHours(6))
            ->with(['staffingRequest.location', 'employer', 'attendance'])
            ->orderBy('scheduled_start')
            ->first();

        // Recommended shifts are only produced for a worker whose profile
        // carries enough matching data. Anonymous visitors never reach here.
        $recommendations = $profile->isMatchReady()
            ? $this->matching->recommendationsFor($profile, 3)->get()
            : collect();

        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();

        return view('worker.dashboard', [
            'profile' => $profile,
            'onboarding' => $this->onboarding($profile),
            'nextBooking' => $nextBooking,
            'recommendations' => $recommendations,
            // Nearby work is a location browse, not a personalised score.
            'nearby' => StaffingRequest::publiclyVisible()
                ->when($profile->location_id, fn ($q) => $q->where('location_id', $profile->location_id))
                ->whereDoesntHave('applications', fn ($q) => $q->where('worker_profile_id', $profile->id))
                ->with(['employer:id,name', 'location:id,name', 'category:id,name,icon', 'workType:id,name'])
                ->orderBy('work_date')
                ->limit(4)
                ->get(),
            'counts' => [
                'applications_open' => $profile->applications()
                    ->whereIn('status', [
                        ApplicationStatus::Applied->value,
                        ApplicationStatus::UnderReview->value,
                        ApplicationStatus::Shortlisted->value,
                    ])->count(),
                'confirmed_upcoming' => $profile->bookings()
                    ->where('status', BookingStatus::Confirmed->value)
                    ->where('scheduled_start', '>=', now())
                    ->count(),
                'unread_messages' => $this->unreadMessages($profile),
                'unread_notifications' => request()->user()->unreadNotifications()->count(),
            ],
            'week' => [
                'shifts_confirmed' => $profile->bookings()
                    ->whereBetween('scheduled_start', [$weekStart, $weekEnd])
                    ->whereIn('status', [
                        BookingStatus::Confirmed->value,
                        BookingStatus::InProgress->value,
                        BookingStatus::AwaitingApproval->value,
                        BookingStatus::Completed->value,
                    ])->count(),
                'hours_completed' => (float) $profile->attendanceRecords()
                    ->where('status', AttendanceStatus::Approved->value)
                    ->whereBetween('planned_start', [$weekStart, $weekEnd])
                    ->sum('approved_hours'),
                'awaiting_approval' => $profile->attendanceRecords()
                    ->whereIn('status', [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value])
                    ->count(),
            ],
            'earnings' => [
                'tracked_this_month' => (int) $profile->earnings()
                    ->where('status', '!=', EarningStatus::Cancelled->value)
                    ->whereBetween('approved_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('gross_amount'),
            ],
        ]);
    }

    private function unreadMessages($profile): int
    {
        return Message::query()
            ->whereHas('conversation', fn ($q) => $q->where('worker_profile_id', $profile->id))
            ->where('user_id', '!=', request()->user()->id)
            ->whereHas('conversation.participants', function ($q) {
                $q->where('user_id', request()->user()->id)
                    ->where(function ($w) {
                        $w->whereNull('last_read_at')
                            ->orWhereColumn('conversation_participants.last_read_at', '<', 'messages.created_at');
                    });
            })
            ->count();
    }
}
