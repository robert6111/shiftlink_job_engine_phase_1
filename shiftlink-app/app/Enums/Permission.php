<?php

namespace App\Enums;

/**
 * Employer-portal permissions. These are the only company-scoped permissions
 * in Phase 1; every one is checked server-side by a policy or gate.
 */
final class Permission
{
    public const ViewRequests = 'requests.view';

    public const ManageRequests = 'requests.manage';

    public const ViewCandidates = 'candidates.view';

    public const ManageApplications = 'applications.manage';

    public const ViewBookings = 'bookings.view';

    public const ManageBookings = 'bookings.manage';

    public const ApproveAttendance = 'attendance.approve';

    public const ViewMessages = 'messages.view';

    public const SendMessages = 'messages.send';

    public const ViewTalentPool = 'talent.view';

    public const ManageTalentPool = 'talent.manage';

    public const RateWorkers = 'ratings.manage';

    public const ViewReports = 'reports.view';

    public const ViewCosts = 'costs.view';

    public const ManageCosts = 'costs.manage';

    public const ManageCompany = 'company.manage';

    public const ManageBranches = 'branches.manage';

    public const ManageTeam = 'team.manage';

    /** @return array<int,string> */
    public static function all(): array
    {
        return [
            self::ViewRequests, self::ManageRequests,
            self::ViewCandidates, self::ManageApplications,
            self::ViewBookings, self::ManageBookings,
            self::ApproveAttendance,
            self::ViewMessages, self::SendMessages,
            self::ViewTalentPool, self::ManageTalentPool,
            self::RateWorkers,
            self::ViewReports, self::ViewCosts, self::ManageCosts,
            self::ManageCompany, self::ManageBranches, self::ManageTeam,
        ];
    }

    /** Human labels used by the Team and Permissions matrix. */
    public static function label(string $permission): string
    {
        return match ($permission) {
            self::ViewRequests => 'View staffing requests',
            self::ManageRequests => 'Create and edit staffing requests',
            self::ViewCandidates => 'View candidate matches',
            self::ManageApplications => 'Shortlist and decline applicants',
            self::ViewBookings => 'View bookings and shifts',
            self::ManageBookings => 'Confirm teams and cancel bookings',
            self::ApproveAttendance => 'Approve attendance and request corrections',
            self::ViewMessages => 'Read messages',
            self::SendMessages => 'Send messages',
            self::ViewTalentPool => 'View talent pool',
            self::ManageTalentPool => 'Add and remove talent pool workers',
            self::RateWorkers => 'Rate workers',
            self::ViewReports => 'View reports and insights',
            self::ViewCosts => 'View costs and invoices',
            self::ManageCosts => 'Update cost and invoice records',
            self::ManageCompany => 'Edit company profile',
            self::ManageBranches => 'Manage branches',
            self::ManageTeam => 'Manage team members and permissions',
            default => $permission,
        };
    }

    /** Grouped for the permission matrix table. */
    public static function groups(): array
    {
        return [
            'Staffing' => [self::ViewRequests, self::ManageRequests, self::ViewCandidates, self::ManageApplications],
            'Operations' => [self::ViewBookings, self::ManageBookings, self::ApproveAttendance],
            'Workforce' => [self::ViewTalentPool, self::ManageTalentPool, self::RateWorkers, self::ViewMessages, self::SendMessages],
            'Business' => [self::ViewReports, self::ViewCosts, self::ManageCosts],
            'Account' => [self::ManageCompany, self::ManageBranches, self::ManageTeam],
        ];
    }
}
