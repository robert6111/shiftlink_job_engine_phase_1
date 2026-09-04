<?php

namespace App\Enums;

/**
 * Employer team roles. Each maps to an explicit permission set enforced
 * server-side by policies - never by hiding menu links alone.
 */
enum EmployerTeamRole: string
{
    case CompanyAdmin = 'company_admin';
    case StaffingManager = 'staffing_manager';
    case Finance = 'finance';
    case BranchManager = 'branch_manager';

    public function label(): string
    {
        return match ($this) {
            self::CompanyAdmin => 'Company Admin',
            self::StaffingManager => 'Staffing Manager',
            self::Finance => 'Finance',
            self::BranchManager => 'Branch Manager',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CompanyAdmin => 'Full access to every company function, including team and permissions.',
            self::StaffingManager => 'Creates staffing requests, reviews candidates, books teams and approves attendance.',
            self::Finance => 'Reads costs, invoices and reports. Cannot post requests or book workers.',
            self::BranchManager => 'Manages requests, bookings and attendance for their assigned branch only.',
        };
    }

    /** @return array<int,string> */
    public function permissions(): array
    {
        return match ($this) {
            self::CompanyAdmin => Permission::all(),
            self::StaffingManager => [
                Permission::ViewRequests, Permission::ManageRequests,
                Permission::ViewCandidates, Permission::ManageApplications,
                Permission::ViewBookings, Permission::ManageBookings,
                Permission::ApproveAttendance,
                Permission::ViewMessages, Permission::SendMessages,
                Permission::ViewTalentPool, Permission::ManageTalentPool,
                Permission::RateWorkers, Permission::ViewReports,
            ],
            self::Finance => [
                Permission::ViewRequests, Permission::ViewBookings,
                Permission::ViewCosts, Permission::ManageCosts,
                Permission::ViewReports,
            ],
            self::BranchManager => [
                Permission::ViewRequests, Permission::ManageRequests,
                Permission::ViewCandidates, Permission::ManageApplications,
                Permission::ViewBookings, Permission::ManageBookings,
                Permission::ApproveAttendance,
                Permission::ViewMessages, Permission::SendMessages,
                Permission::ViewTalentPool, Permission::RateWorkers,
            ],
        };
    }

    /** Branch managers see only the branch they are assigned to. */
    public function isBranchScoped(): bool
    {
        return $this === self::BranchManager;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
