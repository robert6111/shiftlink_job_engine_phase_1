<?php

namespace App\Http\Controllers\Employer;

use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\RaterRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Rating;
use App\Models\TalentPoolEntry;
use App\Models\WorkerProfile;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The talent pool holds workers this company has actually worked with, so they
 * can be re-booked for future temporary shifts. It is not a permanent
 * recruitment database and cannot be used to advertise permanent work.
 */
class TalentPoolController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $employer = $this->employer();

        $entries = $employer->talentPool()
            ->with(['workerProfile.user', 'workerProfile.location', 'workerProfile.skills', 'addedBy'])
            ->when($request->input('q'), fn ($q, $term) => $q->whereHas(
                'workerProfile.user', fn ($u) => $u->where('name', 'like', "%{$term}%")
            ))
            ->orderByDesc('last_worked_on')
            ->paginate(config('shiftlink.pagination.tables'))
            ->withQueryString();

        // Workers who completed a shift for this company but are not saved yet.
        $eligible = WorkerProfile::query()
            ->whereHas('bookings', fn ($q) => $q
                ->where('employer_id', $employer->id)
                ->where('status', BookingStatus::Completed->value))
            ->whereDoesntHave('talentPoolEntries', fn ($q) => $q->where('employer_id', $employer->id))
            ->with(['user', 'location'])
            ->withCount(['bookings as engagements_count' => fn ($q) => $q
                ->where('employer_id', $employer->id)
                ->where('status', BookingStatus::Completed->value)])
            ->limit(20)
            ->get();

        return view('employer.talent.index', [
            'employer' => $employer,
            'entries' => $entries,
            'eligible' => $eligible,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $employer = $this->employer();
        $this->authorize('manageTalentPool', $employer);

        $validated = $request->validate([
            'worker_profile_id' => ['required', 'integer', 'exists:worker_profiles,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $worker = WorkerProfile::findOrFail($validated['worker_profile_id']);

        // Only a worker who has genuinely completed a shift for this company
        // may be saved. This is a repeat-staffing list, not a candidate search.
        $completed = $worker->bookings()
            ->where('employer_id', $employer->id)
            ->where('status', BookingStatus::Completed->value)
            ->orderByDesc('scheduled_start')
            ->get();

        if ($completed->isEmpty()) {
            return back()->with('error', 'Only workers who have completed a shift for your company can be added to the talent pool.');
        }

        DB::transaction(function () use ($employer, $worker, $validated, $completed, $request) {
            $entry = TalentPoolEntry::updateOrCreate(
                ['employer_id' => $employer->id, 'worker_profile_id' => $worker->id],
                [
                    'added_by' => $request->user()->id,
                    'notes' => $validated['notes'] ?? null,
                    'engagements_count' => $completed->count(),
                    'last_worked_on' => $completed->first()->scheduled_start->toDateString(),
                    'average_rating' => Rating::where('employer_id', $employer->id)
                        ->where('worker_profile_id', $worker->id)
                        ->where('rater_role', RaterRole::Employer->value)
                        ->avg('score'),
                ]
            );

            $this->audit->log(
                action: AuditAction::TalentPoolUpdated,
                entity: $entry,
                summary: 'Added '.$worker->user->name.' to the talent pool',
                after: ['worker_profile_id' => $worker->id],
            );
        });

        return back()->with('status', $worker->user->name.' added to your talent pool.');
    }

    public function destroy(TalentPoolEntry $entry): RedirectResponse
    {
        $this->authorize('delete', $entry);

        $name = $entry->workerProfile->user->name;

        $this->audit->log(
            action: AuditAction::TalentPoolUpdated,
            entity: $entry,
            summary: 'Removed '.$name.' from the talent pool',
            before: ['worker_profile_id' => $entry->worker_profile_id],
        );

        $entry->delete();

        return back()->with('status', $name.' removed from your talent pool.');
    }
}
