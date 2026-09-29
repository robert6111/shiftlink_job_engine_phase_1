<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\ComplaintStatus;
use App\Enums\EmployerStatus;
use App\Enums\ModerationStatus;
use App\Enums\StaffingRequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Employer;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\System\SystemHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The admin overview answers one question: what needs attention?
 *
 * It is a queue-led page with real counts, not a dashboard of decorative
 * charts. Deeper analysis lives on Reports & Analytics.
 */
class OverviewController extends Controller
{
    public function __construct(private readonly SystemHealth $health) {}

    public function index(): View
    {
        $pendingVerifications = WorkerProfile::where('verification_status', VerificationStatus::Pending->value);
        $pendingEmployers = Employer::where('status', EmployerStatus::Pending->value);
        $pendingModeration = StaffingRequest::where('moderation_status', ModerationStatus::Pending->value)
            ->whereNotNull('submitted_at');
        $openComplaints = Complaint::whereIn('status', [
            ComplaintStatus::Open->value,
            ComplaintStatus::UnderReview->value,
            ComplaintStatus::AwaitingResponse->value,
        ]);

        return view('admin.overview', [
            'queues' => [
                [
                    'key' => 'verifications',
                    'icon' => 'shieldcheck',
                    'label' => 'Worker verifications',
                    'sub' => 'Documents awaiting review',
                    'count' => (clone $pendingVerifications)->count(),
                    'oldest' => (clone $pendingVerifications)->min('verification_submitted_at'),
                    'url' => route('admin.verifications.index'),
                ],
                [
                    'key' => 'employers',
                    'icon' => 'building',
                    'label' => 'Employer approvals',
                    'sub' => 'Companies awaiting approval',
                    'count' => (clone $pendingEmployers)->count(),
                    'oldest' => (clone $pendingEmployers)->min('created_at'),
                    'url' => route('admin.employers.index'),
                ],
                [
                    'key' => 'moderation',
                    'icon' => 'flag',
                    'label' => 'Request moderation',
                    'sub' => 'Staffing requests awaiting review',
                    'count' => (clone $pendingModeration)->count(),
                    'oldest' => (clone $pendingModeration)->min('submitted_at'),
                    'url' => route('admin.moderation.index'),
                ],
                [
                    'key' => 'complaints',
                    'icon' => 'scale',
                    'label' => 'Complaints & disputes',
                    'sub' => 'Cases requiring attention',
                    'count' => (clone $openComplaints)->count(),
                    'oldest' => (clone $openComplaints)->min('created_at'),
                    'url' => route('admin.complaints.index'),
                ],
            ],
            'platform' => [
                'workers' => User::where('role', UserRole::Worker->value)->count(),
                'verified_workers' => WorkerProfile::where('verification_status', VerificationStatus::Verified->value)->count(),
                'employers' => Employer::count(),
                'approved_employers' => Employer::where('status', EmployerStatus::Approved->value)->count(),
                'live_requests' => StaffingRequest::publiclyVisible()->count(),
                'active_bookings' => Booking::whereIn('status', [
                    BookingStatus::Confirmed->value,
                    BookingStatus::InProgress->value,
                    BookingStatus::AwaitingApproval->value,
                ])->count(),
                'shifts_today' => Booking::whereDate('scheduled_start', now()->toDateString())
                    ->whereNot('status', BookingStatus::Cancelled->value)->count(),
                'completed_this_month' => StaffingRequest::where('status', StaffingRequestStatus::Completed->value)
                    ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            ],
            'oldest' => $this->oldestWaiting(),
            'recentActions' => AuditLog::with('user')->latest('created_at')->limit(10)->get(),
            'services' => $this->health->checks(),
        ]);
    }

    /** Cross-platform admin search. */
    public function search(Request $request): View
    {
        $term = trim((string) $request->input('q'));

        $users = collect();
        $employers = collect();
        $requests = collect();

        if ($term !== '') {
            $users = User::query()
                ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"))
                ->limit(25)->get();

            $employers = Employer::query()
                ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('registration_number', 'like', "%{$term}%"))
                ->limit(25)->get();

            $requests = StaffingRequest::query()
                ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%"))
                ->with(['employer', 'location'])
                ->limit(25)->get();
        }

        return view('admin.search', compact('term', 'users', 'employers', 'requests'));
    }

    public function notifications(Request $request): View
    {
        return view('admin.notifications', [
            'notifications' => $request->user()->notifications()->paginate(config('shiftlink.pagination.tables')),
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Notifications marked as read.');
    }

    /**
     * The oldest items across every queue, merged and ordered by how long they
     * have been waiting. Each row is a real record.
     *
     * @return Collection<int,array<string,mixed>>
     */
    private function oldestWaiting()
    {
        $verifications = WorkerProfile::where('verification_status', VerificationStatus::Pending->value)
            ->whereNotNull('verification_submitted_at')
            ->with('user')
            ->orderBy('verification_submitted_at')
            ->limit(5)
            ->get()
            ->map(fn (WorkerProfile $p) => [
                'label' => $p->user->name.' - identity documents',
                'type' => 'Worker verification',
                'badge' => 'b-teal',
                'submitted' => $p->verification_submitted_at,
                'assignee' => null,
                'url' => route('admin.verifications.show', $p),
                'action' => 'Review',
            ]);

        $employers = Employer::where('status', EmployerStatus::Pending->value)
            ->orderBy('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Employer $e) => [
                'label' => $e->name,
                'type' => 'Employer approval',
                'badge' => 'b-info',
                'submitted' => $e->created_at,
                'assignee' => null,
                'url' => route('admin.employers.show', $e),
                'action' => 'Review',
            ]);

        $requests = StaffingRequest::where('moderation_status', ModerationStatus::Pending->value)
            ->whereNotNull('submitted_at')
            ->with('employer')
            ->orderBy('submitted_at')
            ->limit(5)
            ->get()
            ->map(fn (StaffingRequest $r) => [
                'label' => $r->title.' - '.$r->employer->name,
                'type' => 'Request moderation',
                'badge' => 'b-gold',
                'submitted' => $r->submitted_at,
                'assignee' => null,
                'url' => route('admin.moderation.show', $r),
                'action' => 'Review',
            ]);

        $complaints = Complaint::whereIn('status', [
            ComplaintStatus::Open->value,
            ComplaintStatus::UnderReview->value,
            ComplaintStatus::AwaitingResponse->value,
        ])
            ->with('assignee')
            ->orderBy('created_at')
            ->limit(5)
            ->get()
            ->map(fn (Complaint $c) => [
                'label' => $c->reference.' - '.$c->subject,
                'type' => 'Dispute',
                'badge' => 'b-err',
                'submitted' => $c->created_at,
                'assignee' => $c->assignee?->name,
                'url' => route('admin.complaints.show', $c),
                'action' => 'Open case',
            ]);

        return $verifications
            ->concat($employers)
            ->concat($requests)
            ->concat($complaints)
            ->sortBy('submitted')
            ->take(8)
            ->values();
    }
}
