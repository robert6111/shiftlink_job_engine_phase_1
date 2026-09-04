<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\ComplaintCategory;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\NotificationEventKey;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    /** The outcomes an administrator can record. */
    public const OUTCOMES = [
        'upheld_complainant' => 'Upheld in favour of the complainant',
        'upheld_respondent' => 'Upheld in favour of the respondent',
        'partially_upheld' => 'Partially upheld',
        'no_action' => 'No action required',
        'withdrawn' => 'Withdrawn by the complainant',
        'referred' => 'Referred outside the platform',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function index(Request $request): View
    {
        $query = Complaint::query()
            ->with(['complainant', 'respondent', 'assignee', 'booking.staffingRequest'])
            ->when($request->input('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->input('priority'), fn ($q, $p) => $q->where('priority', $p))
            ->when($request->input('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->input('assigned'), fn ($q, $a) => $a === 'me'
                ? $q->where('assigned_to', $request->user()->id)
                : $q->whereNull('assigned_to'))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('reference', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")
            ))
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('created_at');

        $counts = Complaint::selectRaw('status, count(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');

        return view('admin.complaints.index', [
            'complaints' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'filters' => $request->only(['status', 'priority', 'category', 'assigned', 'q']),
            'counts' => $counts,
            'statuses' => ComplaintStatus::options(),
            'priorities' => ComplaintPriority::options(),
            'categories' => ComplaintCategory::options(),
        ]);
    }

    public function show(Complaint $complaint): View
    {
        $this->authorize('view', $complaint);

        $complaint->load([
            'complainant', 'respondent', 'assignee', 'resolver',
            'booking.staffingRequest.location', 'booking.workerProfile.user', 'booking.employer',
            'staffingRequest', 'updates.user', 'evidence.uploader',
        ]);

        return view('admin.complaints.show', [
            'complaint' => $complaint,
            'admins' => User::where('role', UserRole::Admin->value)
                ->where('status', 'active')->orderBy('name')->get(),
            'outcomes' => self::OUTCOMES,
            'statuses' => ComplaintStatus::options(),
            'priorities' => ComplaintPriority::options(),
        ]);
    }

    public function addNote(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('view', $complaint);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'status' => ['nullable', Rule::enum(ComplaintStatus::class)],
            'priority' => ['nullable', Rule::enum(ComplaintPriority::class)],
        ]);

        DB::transaction(function () use ($complaint, $validated, $request) {
            ComplaintUpdate::create([
                'complaint_id' => $complaint->id,
                'user_id' => $request->user()->id,
                'kind' => ComplaintUpdate::KIND_NOTE,
                'body' => $validated['body'],
            ]);

            $changes = array_filter([
                'status' => $validated['status'] ?? null,
                'priority' => $validated['priority'] ?? null,
            ]);

            if ($changes !== []) {
                $before = $complaint->only(array_keys($changes));
                $complaint->update($changes);

                ComplaintUpdate::create([
                    'complaint_id' => $complaint->id,
                    'user_id' => $request->user()->id,
                    'kind' => ComplaintUpdate::KIND_STATUS,
                    'body' => 'Case updated',
                    'meta' => ['before' => $before, 'after' => $changes],
                ]);
            }
        });

        $this->audit->log(
            action: AuditAction::DisputeUpdated,
            entity: $complaint,
            summary: 'Note added to case '.$complaint->reference,
        );

        return back()->with('status', 'Note added to the case.');
    }

    public function assign(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('assign', $complaint);

        $validated = $request->validate([
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('role', UserRole::Admin->value)],
        ]);

        $before = ['assigned_to' => $complaint->assigned_to];

        $complaint->update([
            'assigned_to' => $validated['assigned_to'] ?: null,
            'status' => $validated['assigned_to'] && $complaint->status === ComplaintStatus::Open
                ? ComplaintStatus::UnderReview->value
                : $complaint->status->value,
        ]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'user_id' => $request->user()->id,
            'kind' => ComplaintUpdate::KIND_ASSIGNMENT,
            'body' => $validated['assigned_to']
                ? 'Assigned to '.User::find($validated['assigned_to'])?->name
                : 'Unassigned',
            'meta' => ['before' => $before, 'after' => ['assigned_to' => $validated['assigned_to']]],
        ]);

        $this->audit->log(
            action: AuditAction::DisputeUpdated,
            entity: $complaint,
            summary: 'Case '.$complaint->reference.' reassigned',
            before: $before,
            after: ['assigned_to' => $validated['assigned_to']],
        );

        return back()->with('status', 'Case assignment updated.');
    }

    public function resolve(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('resolve', $complaint);

        if (! $complaint->isOpen()) {
            return back()->with('error', 'This case has already been closed.');
        }

        $validated = $request->validate([
            'resolution_outcome' => ['required', Rule::in(array_keys(self::OUTCOMES))],
            'resolution' => ['required', 'string', 'max:3000'],
            'notify_parties' => ['nullable', 'boolean'],
        ], [
            'resolution.required' => 'Record what was decided and why.',
        ]);

        $before = ['status' => $complaint->status->value];

        DB::transaction(function () use ($complaint, $validated, $request) {
            $complaint->forceFill([
                'status' => ComplaintStatus::Resolved->value,
                'resolution_outcome' => $validated['resolution_outcome'],
                'resolution' => $validated['resolution'],
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
            ])->save();

            ComplaintUpdate::create([
                'complaint_id' => $complaint->id,
                'user_id' => $request->user()->id,
                'kind' => ComplaintUpdate::KIND_RESOLUTION,
                'body' => $validated['resolution'],
                'meta' => ['outcome' => $validated['resolution_outcome']],
            ]);
        });

        $this->audit->log(
            action: AuditAction::DisputeResolved,
            entity: $complaint,
            summary: 'Case '.$complaint->reference.' resolved: '.self::OUTCOMES[$validated['resolution_outcome']],
            before: $before,
            after: [
                'status' => ComplaintStatus::Resolved->value,
                'outcome' => $validated['resolution_outcome'],
            ],
        );

        if ($request->boolean('notify_parties', true)) {
            $parties = collect([$complaint->complainant, $complaint->respondent])->filter();

            foreach ($parties as $party) {
                $this->notifications->send(
                    $party,
                    $party->isWorker()
                        ? NotificationEventKey::WorkerApplicationUpdated
                        : NotificationEventKey::EmployerDisputeUpdate,
                    'Case '.$complaint->reference.' resolved',
                    self::OUTCOMES[$validated['resolution_outcome']].'. '.$validated['resolution'],
                    route('complaints.show', $complaint),
                    'View the case',
                );
            }
        }

        return redirect()
            ->route('admin.complaints.index')
            ->with('status', 'Case '.$complaint->reference.' resolved.');
    }
}
