<?php

namespace App\Http\Controllers\Worker\Concerns;

use App\Models\WorkerPreference;
use App\Models\WorkerProfile;

trait ResolvesWorkerProfile
{
    /**
     * The signed-in worker's profile, created on first use so a worker never
     * meets an error page because a row is missing.
     */
    protected function profile(): WorkerProfile
    {
        $user = request()->user();

        $profile = $user->workerProfile;

        if (! $profile) {
            $profile = WorkerProfile::create(['user_id' => $user->id]);
            WorkerPreference::create(['worker_profile_id' => $profile->id]);
            $user->setRelation('workerProfile', $profile);
        }

        return $profile;
    }

    /**
     * The onboarding checklist shown across the worker app. Each entry is a
     * real database check, never a hard-coded step.
     *
     * @return array<int,array{key:string,label:string,done:bool,url:string}>
     */
    protected function onboarding(WorkerProfile $profile): array
    {
        return [
            [
                'key' => 'profile',
                'label' => 'Complete your profile',
                'done' => $profile->location_id !== null,
                'url' => route('worker.profile.edit'),
            ],
            [
                'key' => 'skills',
                'label' => 'Add skills and experience',
                'done' => $profile->skills()->exists(),
                'url' => route('worker.skills.edit'),
            ],
            [
                'key' => 'documents',
                'label' => 'Upload your identity document',
                'done' => $profile->documents()->exists(),
                'url' => route('worker.documents.index'),
            ],
            [
                'key' => 'availability',
                'label' => 'Set your availability',
                'done' => $profile->availabilities()->where('is_available', true)->exists(),
                'url' => route('worker.availability.index'),
            ],
        ];
    }
}
