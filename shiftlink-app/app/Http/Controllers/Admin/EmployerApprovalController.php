<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\DocumentStatus;
use App\Enums\EmployerStatus;
use App\Enums\NotificationEventKey;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployerApprovalController extends Controller
{
    /** The checklist an administrator confirms before approving a company. */
    public const CHECKLIST = [
        'identity' => 'Business registration number supplied and plausible',
        'documents' => 'Supporting business documents uploaded',
        'contact' => 'Contact person named with a working email and phone number',
        'location' => 'Business address and city recorded',
        'flexible' => 'Company confirmed it will post flexible work only',
    ];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', EmployerStatus::Pending->value);

        $query = Employer::query()
            ->with(['location', 'category', 'owner'])
            ->withCount(['documents', 'staffingRequests'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('registration_number', 'like', "%{$term}%")
            ))
            ->orderBy('created_at');

        $counts = Employer::selectRaw('status, count(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');

        return view('admin.employers.index', [
            'employers' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'statuses' => collect(EmployerStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
        ]);
    }

    public function show(Employer $employer): View
    {
        $employer->load([
            'location', 'category', 'owner', 'branches.location',
            'teamMembers.user', 'documents.uploader', 'verifications.reviewer',
        ]);
        $employer->loadCount(['staffingRequests', 'bookings']);

        return view('admin.employers.show', [
            'employer' => $employer,
            'checklist' => self::CHECKLIST,
            'autoChecks' => [
                'identity' => filled($employer->registration_number),
                'documents' => $employer->documents()->exists(),
                'contact' => filled($employer->contact_person_email) && filled($employer->contact_person_phone),
                'location' => $employer->location_id !== null && filled($employer->address),
                'flexible' => (bool) $employer->flexible_work_only_confirmed,
            ],
            'history' => AuditLog::where('entity_type', Employer::class)
                ->where('entity_id', $employer->id)
                ->with('user')->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function decide(Request $request, Employer $employer): RedirectResponse
    {
        $this->authorize('approve', $employer);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'request_correction', 'suspend'])],
            'notes' => ['nullable', 'required_unless:decision,approve', 'string', 'max:1000'],
            'checklist' => ['nullable', 'array'],
        ], [
            'notes.required_unless' => 'Give the company a reason so they know what to correct.',
        ]);

        $status = match ($validated['decision']) {
            'approve' => EmployerStatus::Approved,
            'reject' => EmployerStatus::Rejected,
            'suspend' => EmployerStatus::Suspended,
            default => EmployerStatus::CorrectionRequested,
        };

        $from = $employer->status;

        DB::transaction(function () use ($employer, $status, $validated, $request) {
            $employer->forceFill([
                'status' => $status->value,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['notes'] ?? null,
            ])->save();

            EmployerVerification::create([
                'employer_id' => $employer->id,
                'reviewer_id' => $request->user()->id,
                'decision' => $status->value,
                'checklist' => array_keys($validated['checklist'] ?? []),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($status === EmployerStatus::Approved) {
                $employer->documents()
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
                'approve' => AuditAction::EmployerApproved,
                'reject', 'suspend' => AuditAction::EmployerRejected,
                default => AuditAction::EmployerCorrectionRequested,
            },
            entity: $employer,
            summary: $employer->name.' '.strtolower($status->label()),
            before: ['status' => $from->value],
            after: ['status' => $status->value, 'notes' => $validated['notes'] ?? null],
        );

        $recipients = $employer->teamMembers()->where('is_active', true)
            ->with('user')->get()->pluck('user')->filter();

        $this->notifications->send(
            $recipients,
            $status === EmployerStatus::Approved
                ? NotificationEventKey::EmployerCompanyApproved
                : NotificationEventKey::EmployerCompanyRejected,
            $status === EmployerStatus::Approved
                ? 'Your company is approved'
                : 'Your company registration needs attention',
            $status === EmployerStatus::Approved
                ? 'You can now publish staffing requests and book workers.'
                : ($validated['notes'] ?? 'Please review your company details.'),
            route('employer.company.edit'),
            'Open company profile',
        );

        return redirect()
            ->route('admin.employers.index')
            ->with('status', $employer->name.' marked '.strtolower($status->label()).'.');
    }
}
