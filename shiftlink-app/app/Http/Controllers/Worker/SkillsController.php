<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Http\Requests\Worker\StoreExperienceRequest;
use App\Http\Requests\Worker\UpdateSkillsRequest;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\Skill;
use App\Models\WorkCategory;
use App\Models\WorkerExperience;
use App\Models\WorkType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SkillsController extends Controller
{
    use ResolvesWorkerProfile;

    public function edit(): View
    {
        $profile = $this->profile();
        $profile->load(['skills', 'experiences.category', 'preference', 'preferredCategories', 'preferredWorkTypes']);

        return view('worker.skills', [
            'profile' => $profile,
            'categories' => WorkCategory::with(['skills' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
                ->where('is_active', true)->orderBy('sort_order')->get(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'selectedSkillIds' => $profile->skills->pluck('id')->all(),
            'selectedCategoryIds' => $profile->preferredCategories->pluck('id')->all(),
            'selectedWorkTypeIds' => $profile->preferredWorkTypes->pluck('id')->all(),
            'onboarding' => $this->onboarding($profile),
        ]);
    }

    public function update(UpdateSkillsRequest $request): RedirectResponse
    {
        $profile = $this->profile();

        DB::transaction(function () use ($request, $profile) {
            $skillIds = collect($request->input('skills', []))
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique();

            // Only real, active skills are ever attached.
            $valid = Skill::whereIn('id', $skillIds)->where('is_active', true)->pluck('id');

            $profile->skills()->sync(
                $valid->mapWithKeys(fn (int $id) => [$id => [
                    'years_experience' => (int) ($request->input('skill_years.'.$id, 0)),
                    'proficiency' => in_array($request->input('skill_level.'.$id), ['beginner', 'intermediate', 'advanced'], true)
                        ? $request->input('skill_level.'.$id)
                        : 'intermediate',
                ]])->all()
            );

            $profile->preferredCategories()->sync($request->input('preferred_categories', []));
            $profile->preferredWorkTypes()->sync($request->input('preferred_work_types', []));

            $profile->preference()->updateOrCreate(
                ['worker_profile_id' => $profile->id],
                [
                    'minimum_hourly_rate' => $request->input('minimum_hourly_rate'),
                    'accepts_night_shifts' => $request->boolean('accepts_night_shifts'),
                    'accepts_weekends' => $request->boolean('accepts_weekends'),
                    'notice_hours' => $request->integer('notice_hours') ?: 12,
                ]
            );
        });

        // Skills are the largest single matching factor, so scores are refreshed.
        RecalculateWorkerMatches::dispatch($profile->id, 'worker_skills_changed');

        return redirect()
            ->route('worker.skills.edit')
            ->with('status', 'Your skills and preferences have been saved.');
    }

    public function storeExperience(StoreExperienceRequest $request): RedirectResponse
    {
        $profile = $this->profile();

        DB::transaction(function () use ($request, $profile) {
            WorkerExperience::create([
                'worker_profile_id' => $profile->id,
                'role_title' => $request->string('role_title')->trim()->toString(),
                'organisation' => $request->input('organisation'),
                'work_category_id' => $request->input('work_category_id'),
                'started_on' => $request->input('started_on'),
                'ended_on' => $request->boolean('is_current') ? null : $request->input('ended_on'),
                'is_current' => $request->boolean('is_current'),
                'summary' => $request->input('summary'),
            ]);

            $this->syncTotalExperience($profile);
        });

        RecalculateWorkerMatches::dispatch($profile->id, 'worker_experience_changed');

        return redirect()
            ->route('worker.skills.edit')
            ->with('status', 'Experience added.');
    }

    public function destroyExperience(WorkerExperience $experience): RedirectResponse
    {
        $profile = $this->profile();

        abort_unless($experience->worker_profile_id === $profile->id, 403);

        DB::transaction(function () use ($experience, $profile) {
            $experience->delete();
            $this->syncTotalExperience($profile);
        });

        RecalculateWorkerMatches::dispatch($profile->id, 'worker_experience_changed');

        return redirect()
            ->route('worker.skills.edit')
            ->with('status', 'Experience removed.');
    }

    /** Total recorded months, recalculated from the experience rows themselves. */
    private function syncTotalExperience($profile): void
    {
        $months = $profile->experiences()->get()->sum(fn (WorkerExperience $e) => $e->months());

        $profile->forceFill(['total_experience_months' => min(65535, $months)])->save();
    }
}
