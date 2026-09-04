<?php

namespace App\Policies\Concerns;

use App\Enums\Permission;
use App\Models\Employer;
use App\Models\EmployerBranch;
use App\Models\User;

/**
 * Shared employer scoping. Two checks always apply together:
 *
 *   1. the record belongs to the user's own company (horizontal isolation)
 *   2. the user's team role carries the permission (vertical isolation)
 *
 * Branch managers are additionally restricted to their assigned branch.
 */
trait ScopesEmployerAccess
{
    protected function belongsToCompany(User $user, int|Employer|null $employer): bool
    {
        if ($employer === null) {
            return false;
        }

        $employerId = $employer instanceof Employer ? $employer->id : $employer;
        $current = $user->currentEmployer();

        return $current !== null && $current->id === $employerId;
    }

    protected function allows(User $user, int|Employer|null $employer, string $permission): bool
    {
        return $user->isEmployer()
            && $this->belongsToCompany($user, $employer)
            && $user->hasEmployerPermission($permission);
    }

    /**
     * A branch manager only reaches records for the branch they manage.
     * Records with no branch are visible to everyone in the company.
     */
    protected function withinBranchScope(User $user, int|EmployerBranch|null $branch): bool
    {
        $role = $user->employerRole();

        if (! $role || ! $role->isBranchScoped()) {
            return true;
        }

        if ($branch === null) {
            return true;
        }

        $branchId = $branch instanceof EmployerBranch ? $branch->id : $branch;

        return $user->activeMembership()?->employer_branch_id === $branchId;
    }

    protected function isCompanyAdmin(User $user, int|Employer|null $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageTeam);
    }
}
