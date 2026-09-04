<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Policies\Concerns\ScopesEmployerAccess;

class WorkerProfilePolicy
{
    use ScopesEmployerAccess;

    public function before(User $user, string $ability): ?bool
    {
        // Administrators review workers for verification and dispute handling.
        return $user->isAdmin() && in_array($ability, ['view', 'verify'], true) ? true : null;
    }

    public function view(User $user, WorkerProfile $profile): bool
    {
        if ($user->isWorker()) {
            return $user->workerProfile?->id === $profile->id;
        }

        // An employer may view a worker only where a real relationship exists:
        // the worker applied to, matched with, or worked for this company.
        return $user->isEmployer()
            && $user->hasEmployerPermission(Permission::ViewCandidates)
            && $this->hasRelationship($user, $profile);
    }

    public function update(User $user, WorkerProfile $profile): bool
    {
        return $user->isWorker() && $user->workerProfile?->id === $profile->id;
    }

    public function verify(User $user, WorkerProfile $profile): bool
    {
        return $user->isAdmin();
    }

    private function hasRelationship(User $user, WorkerProfile $profile): bool
    {
        $employer = $user->currentEmployer();

        if (! $employer) {
            return false;
        }

        $requestIds = $employer->staffingRequests()->select('id');

        return $profile->applications()->whereIn('staffing_request_id', $requestIds)->exists()
            || $profile->bookings()->where('employer_id', $employer->id)->exists()
            || $profile->matchingScores()->whereIn('staffing_request_id', $requestIds)->exists()
            || $profile->talentPoolEntries()->where('employer_id', $employer->id)->exists();
    }
}
