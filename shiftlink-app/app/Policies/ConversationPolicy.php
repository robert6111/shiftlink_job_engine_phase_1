<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Conversation;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

/**
 * A conversation is private to its two sides. No administrator browsing and
 * no cross-company access: an employer sees only its own threads.
 */
class ConversationPolicy
{
    use ScopesEmployerAccess;

    public function view(User $user, Conversation $conversation): bool
    {
        if ($user->isWorker()) {
            return $user->workerProfile?->id === $conversation->worker_profile_id;
        }

        return $this->allows($user, $conversation->employer_id, Permission::ViewMessages);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        if ($user->isWorker()) {
            return $user->workerProfile?->id === $conversation->worker_profile_id;
        }

        return $this->allows($user, $conversation->employer_id, Permission::SendMessages);
    }
}
