<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Employer;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class EmployerPolicy
{
    use ScopesEmployerAccess;

    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() && in_array($ability, ['view', 'approve'], true) ? true : null;
    }

    public function view(User $user, Employer $employer): bool
    {
        return $this->belongsToCompany($user, $employer);
    }

    public function update(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageCompany);
    }

    public function manageBranches(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageBranches);
    }

    public function manageTeam(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageTeam);
    }

    public function viewReports(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ViewReports);
    }

    public function viewCosts(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ViewCosts);
    }

    public function manageCosts(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageCosts);
    }

    public function manageTalentPool(User $user, Employer $employer): bool
    {
        return $this->allows($user, $employer, Permission::ManageTalentPool);
    }

    public function approve(User $user, Employer $employer): bool
    {
        return $user->isAdmin();
    }
}
