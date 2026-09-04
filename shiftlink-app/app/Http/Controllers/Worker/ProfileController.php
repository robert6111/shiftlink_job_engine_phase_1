<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Http\Requests\Worker\UpdateProfileRequest;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use ResolvesWorkerProfile;

    public function edit(): View
    {
        $profile = $this->profile();

        return view('worker.profile', [
            'profile' => $profile,
            'user' => request()->user(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'onboarding' => $this->onboarding($profile),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $profile = $this->profile();
        $user = $request->user();

        // Location and travel radius feed the matching location factor, so the
        // worker's scores are recalculated whenever they change.
        $locationChanged = $profile->location_id !== (int) $request->input('location_id')
            || $profile->max_travel_km !== (int) $request->input('max_travel_km');

        DB::transaction(function () use ($request, $profile, $user) {
            $user->update([
                'name' => $request->string('name')->trim()->toString(),
                'email' => $request->input('email'),
            ]);

            $profile->update([
                'headline' => $request->input('headline'),
                'bio' => $request->input('bio'),
                'date_of_birth' => $request->input('date_of_birth'),
                'gender' => $request->input('gender'),
                'location_id' => $request->input('location_id'),
                'area' => $request->input('area'),
                'max_travel_km' => $request->integer('max_travel_km'),
            ]);

            $profile->refresh();

            if ($profile->isMatchReady() && ! $profile->profile_completed_at) {
                $profile->forceFill(['profile_completed_at' => now()])->save();
            }
        });

        if ($locationChanged) {
            RecalculateWorkerMatches::dispatch($profile->id, 'worker_location_changed');
        }

        return redirect()
            ->route('worker.profile.edit')
            ->with('status', 'Your profile has been saved.');
    }
}
