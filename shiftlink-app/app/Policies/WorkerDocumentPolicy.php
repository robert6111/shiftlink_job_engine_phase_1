<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\User;
use App\Models\WorkerDocument;

/**
 * Private worker documents. Only the worker who uploaded the file and a
 * platform administrator may open it. Employers never can - they see a
 * verification status instead.
 */
class WorkerDocumentPolicy
{
    public function view(User $user, WorkerDocument $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isWorker()
            && $user->workerProfile?->id === $document->worker_profile_id;
    }

    public function download(User $user, WorkerDocument $document): bool
    {
        return $this->view($user, $document);
    }

    public function delete(User $user, WorkerDocument $document): bool
    {
        return $user->isWorker()
            && $user->workerProfile?->id === $document->worker_profile_id
            && $document->status !== DocumentStatus::Verified;
    }

    public function review(User $user, WorkerDocument $document): bool
    {
        return $user->isAdmin();
    }
}
