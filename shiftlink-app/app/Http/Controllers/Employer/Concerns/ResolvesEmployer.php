<?php

namespace App\Http\Controllers\Employer\Concerns;

use App\Enums\EmployerTeamRole;
use App\Models\Employer;
use App\Models\EmployerBranch;

trait ResolvesEmployer
{
    /** The company the signed-in user acts for. */
    protected function employer(): Employer
    {
        $employer = request()->user()?->currentEmployer();

        abort_if($employer === null, 403, 'This account is not linked to a company.');

        return $employer;
    }

    /** The branch a branch manager is limited to, or null for everyone else. */
    protected function scopedBranchId(): ?int
    {
        $membership = request()->user()?->activeMembership();

        return $membership?->role === EmployerTeamRole::BranchManager
            ? $membership->employer_branch_id
            : null;
    }

    /**
     * Applies branch scoping to a query builder or a relation.
     *
     * A branch manager sees only records for their own branch; records with no
     * branch stay visible to everyone in the company.
     *
     * @template TQuery
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    protected function scopeToBranch($query, string $column = 'employer_branch_id')
    {
        $branchId = $this->scopedBranchId();

        if ($branchId === null) {
            return $query;
        }

        return $query->where(
            fn ($q) => $q->where($column, $branchId)->orWhereNull($column)
        );
    }

    /** Whether the given branch is inside the signed-in user's branch scope. */
    protected function branchInScope(int|EmployerBranch|null $branch): bool
    {
        $branchId = $this->scopedBranchId();

        if ($branchId === null || $branch === null) {
            return true;
        }

        return ($branch instanceof EmployerBranch ? $branch->id : $branch) === $branchId;
    }
}
