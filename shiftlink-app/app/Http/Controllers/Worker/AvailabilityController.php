<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Http\Requests\Worker\StoreAvailabilityRequest;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\WorkerAvailability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    use ResolvesWorkerProfile;

    public function index(): View
    {
        $profile = $this->profile();

        $recurring = $profile->availabilities()
            ->where('kind', WorkerAvailability::KIND_RECURRING)
            ->orderBy('day_of_week')->orderBy('start_time')->get();

        $dates = $profile->availabilities()
            ->where('kind', WorkerAvailability::KIND_DATE)
            ->whereDate('available_on', '>=', now()->toDateString())
            ->orderBy('available_on')->orderBy('start_time')->get();

        // The four weeks shown on the calendar, with real availability marks.
        $calendar = collect(range(0, 27))->map(function (int $offset) use ($recurring, $dates) {
            $day = now()->startOfWeek()->addDays($offset);
            $hasDate = $dates->contains(fn ($a) => $a->available_on->isSameDay($day) && $a->is_available);
            $hasRecurring = $recurring->contains(fn ($a) => (int) $a->day_of_week === (int) $day->dayOfWeek && $a->is_available);

            return [
                'date' => $day,
                'available' => $hasDate || $hasRecurring,
                'specific' => $hasDate,
                'past' => $day->isBefore(now()->startOfDay()),
            ];
        });

        return view('worker.availability', [
            'profile' => $profile,
            'recurring' => $recurring,
            'dates' => $dates,
            'calendar' => $calendar,
            'onboarding' => $this->onboarding($profile),
        ]);
    }

    public function store(StoreAvailabilityRequest $request): RedirectResponse
    {
        $profile = $this->profile();
        $kind = $request->input('kind');

        $created = DB::transaction(function () use ($request, $profile, $kind) {
            if ($kind === WorkerAvailability::KIND_RECURRING) {
                $days = collect($request->input('days', []))->map(fn ($d) => (int) $d)->unique();
                $made = 0;

                foreach ($days as $day) {
                    if ($this->overlaps($profile, $kind, $day, null, $request->input('start_time'), $request->input('end_time'))) {
                        continue;
                    }

                    WorkerAvailability::create([
                        'worker_profile_id' => $profile->id,
                        'kind' => $kind,
                        'day_of_week' => $day,
                        'start_time' => $request->input('start_time'),
                        'end_time' => $request->input('end_time'),
                        'is_available' => true,
                    ]);
                    $made++;
                }

                return $made;
            }

            $date = Carbon::parse($request->input('available_on'))->toDateString();

            if ($this->overlaps($profile, $kind, null, $date, $request->input('start_time'), $request->input('end_time'))) {
                return 0;
            }

            WorkerAvailability::create([
                'worker_profile_id' => $profile->id,
                'kind' => $kind,
                'available_on' => $date,
                'start_time' => $request->input('start_time'),
                'end_time' => $request->input('end_time'),
                'is_available' => true,
            ]);

            return 1;
        });

        if ($created === 0) {
            return back()->with('warning', 'That time block overlaps availability you have already set.');
        }

        // Availability is a matching factor, so scores are recalculated.
        RecalculateWorkerMatches::dispatch($profile->id, 'worker_availability_changed');

        return redirect()
            ->route('worker.availability.index')
            ->with('status', $created === 1
                ? 'Availability added.'
                : $created.' availability blocks added.');
    }

    public function destroy(WorkerAvailability $availability): RedirectResponse
    {
        $profile = $this->profile();

        abort_unless($availability->worker_profile_id === $profile->id, 403);

        $availability->delete();

        RecalculateWorkerMatches::dispatch($profile->id, 'worker_availability_changed');

        return redirect()
            ->route('worker.availability.index')
            ->with('status', 'Availability removed.');
    }

    /** Prevents duplicate or overlapping blocks on the same day or date. */
    private function overlaps($profile, string $kind, ?int $day, ?string $date, string $start, string $end): bool
    {
        return $profile->availabilities()
            ->where('kind', $kind)
            ->when($day !== null, fn ($q) => $q->where('day_of_week', $day))
            ->when($date !== null, fn ($q) => $q->whereDate('available_on', $date))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->exists();
    }
}
