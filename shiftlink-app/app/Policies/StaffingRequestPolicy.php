<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\StaffingRequestStatus;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class StaffingRequestPolicy
{
    use ScopesEmployerAccess;

    /** Administrators may inspect any request for moderation. */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin() && in_array($ability, ['view', 'moderate', 'viewCandidates'], true)) {
            return true;
        }

        return null;
    }

    public function view(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ViewRequests)
            && $this->withinBranchScope($user, $request->employer_branch_id);
    }

    public function create(User $user): bool
    {
        return $user->isEmployer()
            && $user->hasEmployerPermission(Permission::ManageRequests)
            && ($user->currentEmployer()?->isApproved() ?? false);
    }

    public function update(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ManageRequests)
            && $this->withinBranchScope($user, $request->employer_branch_id)
            && in_array($request->status, [
                StaffingRequestStatus::Draft,
                StaffingRequestStatus::PendingModeration,
                StaffingRequestStatus::Requested,
                StaffingRequestStatus::Matching,
            ], true);
    }

    public function submit(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ManageRequests)
            && $request->status === StaffingRequestStatus::Draft;
    }

    public function cancel(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ManageRequests)
            && ! $request->status->isClosed();
    }

    public function viewCandidates(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ViewCandidates)
            && $this->withinBranchScope($user, $request->employer_branch_id);
    }

    public function manageApplications(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ManageApplications)
            && $this->withinBranchScope($user, $request->employer_branch_id);
    }

    public function book(User $user, StaffingRequest $request): bool
    {
        return $this->allows($user, $request->employer_id, Permission::ManageBookings)
            && $this->withinBranchScope($user, $request->employer_branch_id)
            && ($user->currentEmployer()?->isApproved() ?? false)
            && ! $request->status->isClosed();
    }

    public function moderate(User $user, StaffingRequest $request): bool
    {
        return $user->isAdmin();
    }

    /** Workers apply; they never manage a request. */
    public function apply(User $user, StaffingRequest $request): bool
    {
        return $user->isWorker()
            && $user->workerProfile !== null
            && $request->acceptsApplications();
    }
}
