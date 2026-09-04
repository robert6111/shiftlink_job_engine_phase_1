<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class ApplicationPolicy
{
    use ScopesEmployerAccess;

    public function view(User $user, Application $application): bool
    {
        if ($user->isWorker()) {
            return $user->workerProfile?->id === $application->worker_profile_id;
        }

        return $this->allows($user, $application->staffingRequest?->employer_id, Permission::ViewRequests);
    }

    public function manage(User $user, Application $application): bool
    {
        return $this->allows($user, $application->staffingRequest?->employer_id, Permission::ManageApplications)
            && $this->withinBranchScope($user, $application->staffingRequest?->employer_branch_id);
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $user->isWorker()
            && $user->workerProfile?->id === $application->worker_profile_id
            && $application->status->isOpen();
    }
}
