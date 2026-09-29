<?php

namespace App\Support;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\ComplaintStatus;
use App\Enums\EmployerStatus;
use App\Enums\ModerationStatus;
use App\Enums\Permission;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\Complaint;
use App\Models\Employer;
use App\Models\Message;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;

/**
 * Builds the employer and admin sidebars. Every badge count is a real query
 * scoped to what the signed-in user is allowed to see; nothing is hard-coded.
 *
 * Hiding an item here is a convenience only - access is enforced by policies
 * and middleware regardless of what the sidebar shows.
 */
class PortalNavigation
{
    /** @return array<int,array<string,mixed>> */
    public function employer(User $user, Employer $employer, string $active): array
    {
        $counts = $this->employerCounts($employer);
        $can = fn (string $p) => $user->hasEmployerPermission($p);

        $items = [
            ['group', 'Operations'],
            ['Dashboard', 'grid', 'dashboard', route('employer.dashboard'), null, true],
            ['Staffing Requests', 'briefcase', 'requests', route('employer.requests.index'), null, $can(Permission::ViewRequests)],
            ['Candidate Matches', 'target', 'matches', route('employer.matches.index'), null, $can(Permission::ViewCandidates)],
            ['Applications', 'inbox', 'applications', route('employer.applications.index'), $counts['applications'], $can(Permission::ViewRequests)],
            ['Bookings &amp; Shifts', 'cal', 'bookings', route('employer.bookings.index'), null, $can(Permission::ViewBookings)],
            ['Attendance Approval', 'clock', 'attendance', route('employer.attendance.index'), $counts['attendance'], $can(Permission::ApproveAttendance)],
            ['group', 'Workforce'],
            ['Talent Pool', 'users', 'talent', route('employer.talent.index'), null, $can(Permission::ViewTalentPool)],
            ['Messages', 'msg', 'messages', route('employer.messages.index'), $counts['messages'], $can(Permission::ViewMessages)],
            ['Ratings', 'star', 'ratings', route('employer.ratings.index'), $counts['ratings'], $can(Permission::RateWorkers)],
            ['group', 'Business'],
            ['Reports &amp; Insights', 'chart', 'reports', route('employer.reports.index'), null, $can(Permission::ViewReports)],
            ['Cost &amp; Invoices', 'wallet', 'costs', route('employer.costs.index'), null, $can(Permission::ViewCosts)],
            ['group', 'Account'],
            ['Company', 'building', 'company', route('employer.company.edit'), null, true],
            ['Branches', 'pin', 'branches', route('employer.branches.index'), null, $can(Permission::ManageBranches) || $can(Permission::ViewRequests)],
            ['Team &amp; Permissions', 'shield', 'team', route('employer.team.index'), null, $can(Permission::ManageTeam)],
            ['Notifications', 'bell', 'notifications', route('employer.notifications.index'), $counts['notifications'], true],
        ];

        return $this->build($items, $active);
    }

    /** @return array<string,int|null> */
    public function employerCounts(Employer $employer): array
    {
        $requestIds = $employer->staffingRequests()->select('id');

        return [
            'applications' => $this->nullIfZero(
                Application::whereIn('staffing_request_id', $requestIds)
                    ->whereIn('status', [ApplicationStatus::Applied->value, ApplicationStatus::UnderReview->value])
                    ->count()
            ),
            'attendance' => $this->nullIfZero(
                $employer->attendanceRecords()
                    ->whereIn('status', [AttendanceStatus::CheckedOut->value, AttendanceStatus::PendingApproval->value])
                    ->count()
            ),
            'messages' => $this->nullIfZero($this->unreadMessagesForEmployer($employer)),
            'ratings' => $this->nullIfZero($this->pendingEmployerRatings($employer)),
            'notifications' => $this->nullIfZero(
                $employer->owner?->unreadNotifications()->count() ?? 0
            ),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function admin(string $active): array
    {
        $counts = $this->adminCounts();

        $items = [
            ['group', 'Operations'],
            ['Platform Overview', 'grid', 'overview', route('admin.overview'), null, true],
            ['Worker Verifications', 'shieldcheck', 'verifications', route('admin.verifications.index'), $counts['verifications'], true],
            ['Employer Approvals', 'building', 'employers', route('admin.employers.index'), $counts['employers'], true],
            ['Request Moderation', 'flag', 'moderation', route('admin.moderation.index'), $counts['moderation'], true],
            ['Complaints', 'scale', 'complaints', route('admin.complaints.index'), $counts['complaints'], true],
            ['group', 'Matching'],
            ['Matching Rules', 'sliders', 'rules', route('admin.matching.rules'), null, true],
            ['Matching History', 'history', 'history', route('admin.matching.history'), null, true],
            ['group', 'Platform'],
            ['User Management', 'users', 'users', route('admin.users.index'), null, true],
            ['Reports &amp; Analytics', 'chart', 'reports', route('admin.reports.index'), null, true],
            ['Notification Events', 'bell', 'events', route('admin.notification-events.index'), null, true],
            ['Audit Logs', 'logs', 'audit', route('admin.audit.index'), null, true],
            ['group', 'System'],
            ['System Status', 'activity', 'status', route('admin.status'), null, true],
            ['Admin Users', 'key', 'adminusers', route('admin.admin-users.index'), null, true],
            ['Settings', 'gear', 'settings', route('admin.settings.edit'), null, true],
        ];

        return $this->build($items, $active);
    }

    /** @return array<string,int|null> */
    public function adminCounts(): array
    {
        return [
            'verifications' => $this->nullIfZero(
                WorkerProfile::where('verification_status', VerificationStatus::Pending->value)->count()
            ),
            'employers' => $this->nullIfZero(
                Employer::where('status', EmployerStatus::Pending->value)->count()
            ),
            'moderation' => $this->nullIfZero(
                StaffingRequest::where('moderation_status', ModerationStatus::Pending->value)
                    ->whereNotNull('submitted_at')
                    ->count()
            ),
            'complaints' => $this->nullIfZero(
                Complaint::whereIn('status', [
                    ComplaintStatus::Open->value,
                    ComplaintStatus::UnderReview->value,
                    ComplaintStatus::AwaitingResponse->value,
                ])->count()
            ),
        ];
    }

    private function unreadMessagesForEmployer(Employer $employer): int
    {
        $userIds = $employer->teamMembers()->pluck('user_id')->push($employer->owner_user_id)->unique();

        return Message::query()
            ->whereHas('conversation', fn ($q) => $q->where('employer_id', $employer->id))
            ->whereNotIn('user_id', $userIds)
            ->whereHas('conversation.participants', function ($q) use ($userIds) {
                $q->whereIn('user_id', $userIds)
                    ->where(function ($w) {
                        $w->whereNull('last_read_at')
                            ->orWhereColumn('conversation_participants.last_read_at', '<', 'messages.created_at');
                    });
            })
            ->count();
    }

    private function pendingEmployerRatings(Employer $employer): int
    {
        return $employer->bookings()
            ->where('status', BookingStatus::Completed->value)
            ->whereDoesntHave('ratings', fn ($q) => $q->where('rater_role', 'employer'))
            ->count();
    }

    private function nullIfZero(int $value): ?int
    {
        return $value > 0 ? $value : null;
    }

    /** @return array<int,array<string,mixed>> */
    private function build(array $items, string $active): array
    {
        $out = [];

        foreach ($items as $item) {
            if ($item[0] === 'group') {
                $out[] = ['type' => 'group', 'label' => $item[1]];

                continue;
            }

            [$label, $icon, $key, $url, $count, $visible] = $item;

            if (! $visible) {
                continue;
            }

            $out[] = [
                'type' => 'link',
                'label' => $label,
                'icon' => $icon,
                'key' => $key,
                'url' => $url,
                'count' => $count,
                'active' => $key === $active,
            ];
        }

        // Drop a group heading that ended up with no visible links beneath it.
        $filtered = [];
        foreach ($out as $i => $entry) {
            if ($entry['type'] === 'group') {
                $next = $out[$i + 1] ?? null;
                if (! $next || $next['type'] === 'group') {
                    continue;
                }
            }
            $filtered[] = $entry;
        }

        return $filtered;
    }
}
