<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\DocumentStatus;
use App\Enums\NotificationEventKey;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Jobs\RecalculateWorkerMatches;
use App\Models\AuditLog;
use App\Models\WorkerDocument;
use App\Models\WorkerProfile;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Worker verification. Every decision records the reviewer, the time, the
 * outcome and the reason, notifies the worker, and is written to the audit log.
 */
class WorkerVerificationController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', VerificationStatus::Pending->value);

        $query = WorkerProfile::query()
            ->with(['user', 'location', 'verifiedBy'])
            ->withCount([
                'documents',
                'documents as pending_documents_count' => fn ($q) => $q->where('status', DocumentStatus::Pending->value),
            ])
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->whereHas(
                'user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")
            ))
            ->orderByRaw('CASE WHEN verification_submitted_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('verification_submitted_at');

        $counts = WorkerProfile::selectRaw('verification_status, count(*) as aggregate')
            ->groupBy('verification_status')
            ->pluck('aggregate', 'verification_status');

        return view('admin.verifications.index', [
            'profiles' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'statuses' => collect(VerificationStatus::cases())
                ->mapWithKeys(fn ($c) => [$c->value => $c->shortLabel()])->all(),
        ]);
    }

    public function show(WorkerProfile $workerProfile): View
    {
        $workerProfile->load([
            'user', 'location', 'documents.reviewer', 'skills', 'experiences',
            'availabilities', 'verifiedBy',
        ]);

        return view('admin.verifications.show', [
            'profile' => $workerProfile,
            'documents' => $workerProfile->documents()->latest()->get(),
            'history' => AuditLog::where('entity_type', WorkerProfile::class)
                ->where('entity_id', $workerProfile->id)
                ->with('user')
                ->latest('created_at')
                ->limit(20)
                ->get(),
            'statuses' => DocumentStatus::cases(),
        ]);
    }

    public function decide(Request $request, WorkerProfile $workerProfile): RedirectResponse
    {
        $this->authorize('verify', $workerProfile);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'request_correction'])],
            'reason' => ['nullable', 'required_unless:decision,approve', 'string', 'max:1000'],
        ], [
            'reason.required_unless' => 'Give the worker a reason so they know what to fix.',
        ]);

        $from = $workerProfile->verification_status;

        $status = match ($validated['decision']) {
            'approve' => VerificationStatus::Verified,
            'reject' => VerificationStatus::Rejected,
            default => VerificationStatus::Unverified,
        };

        DB::transaction(function () use ($workerProfile, $status, $validated, $request) {
            $workerProfile->forceFill([
                'verification_status' => $status->value,
                'verified_at' => $status === VerificationStatus::Verified ? now() : null,
                'verified_by' => $request->user()->id,
                'verification_notes' => $validated['reason'] ?? null,
            ])->save();

            // Approving the worker approves their pending documents with them.
            if ($status === VerificationStatus::Verified) {
                $workerProfile->documents()
                    ->where('status', DocumentStatus::Pending->value)
                    ->update([
                        'status' => DocumentStatus::Verified->value,
                        'reviewed_by' => $request->user()->id,
                        'reviewed_at' => now(),
                    ]);
            }
        });

        $this->audit->log(
            action: match ($validated['decision']) {
                'approve' => AuditAction::WorkerVerificationApproved,
                'reject' => AuditAction::WorkerVerificationRejected,
                default => AuditAction::WorkerVerificationCorrection,
            },
            entity: $workerProfile,
            summary: 'Verification '.$status->shortLabel().' for '.$workerProfile->user->name,
            before: ['verification_status' => $from->value],
            after: ['verification_status' => $status->value, 'reason' => $validated['reason'] ?? null],
        );

        $this->notifications->send(
            $workerProfile->user,
            $status === VerificationStatus::Verified
                ? NotificationEventKey::WorkerVerificationApproved
                : NotificationEventKey::WorkerVerificationRejected,
            $status === VerificationStatus::Verified
                ? 'Your identity is verified'
                : 'Your verification needs attention',
            $status === VerificationStatus::Verified
                ? 'You can now be matched to shifts that require verified workers.'
                : ($validated['reason'] ?? 'Please review your documents and submit them again.'),
            route('worker.documents.index'),
            'Open documents',
        );

        // Documents are a matching factor, so scores are refreshed.
        RecalculateWorkerMatches::dispatch($workerProfile->id, 'worker_verification_changed');

        return redirect()
            ->route('admin.verifications.index')
            ->with('status', 'Verification recorded for '.$workerProfile->user->name.'.');
    }

    public function reviewDocument(Request $request, WorkerDocument $document): RedirectResponse
    {
        $this->authorize('review', $document);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(DocumentStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $before = ['status' => $document->status->value];

        $document->forceFill([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_notes' => $validated['notes'] ?? null,
        ])->save();

        $this->audit->log(
            action: AuditAction::DocumentReviewed,
            entity: $document,
            summary: $document->displayName().' marked '.DocumentStatus::from($validated['status'])->label(),
            before: $before,
            after: ['status' => $validated['status'], 'notes' => $validated['notes'] ?? null],
        );

        return back()->with('status', 'Document review recorded.');
    }

    public function download(WorkerDocument $document): StreamedResponse
    {
        $this->authorize('download', $document);

        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $this->audit->log(
            action: AuditAction::DocumentReviewed,
            entity: $document,
            summary: 'Opened document '.$document->displayName().' for review',
        );

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
