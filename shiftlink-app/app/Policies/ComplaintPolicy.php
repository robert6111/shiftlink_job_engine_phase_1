<?php

namespace App\Policies;

use App\Models\Complaint;
use App\Models\User;

/**
 * Disputes are visible to the two parties and to administrators. Nobody else
 * can open a case, including other employees of the same company who are not
 * a party to it.
 */
class ComplaintPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Complaint $complaint): bool
    {
        return $complaint->complainant_id === $user->id
            || $complaint->respondent_id === $user->id;
    }

    public function comment(User $user, Complaint $complaint): bool
    {
        return $this->view($user, $complaint) && $complaint->isOpen();
    }

    public function resolve(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin();
    }

    public function assign(User $user, Complaint $complaint): bool
    {
        return $user->isAdmin();
    }
}
