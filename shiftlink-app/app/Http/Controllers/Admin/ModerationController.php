<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\StaffingRequest;
use App\Services\Staffing\PermanentWorkDetector;
use App\Services\Staffing\StaffingRequestService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staffing request moderation.
 *
 * The queue flags anything that reads like permanent employment, an implausible
 * rate, or a missing pay basis, so an administrator sees why a request needs a
 * closer look before it reaches the public site.
 */
class ModerationController extends Controller
{
    public function __construct(
        private readonly StaffingRequestService $service,
        private readonly PermanentWorkDetector $permanent,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->input('status', ModerationStatus::Pending->value);

        $query = StaffingRequest::query()
            ->whereNotNull('submitted_at')
            ->with(['employer', 'location', 'workType', 'category', 'moderator'])
            ->when($status !== 'all', fn ($q) => $q->where('moderation_status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")
            ))
            ->orderBy('submitted_at');

        $requests = $query->paginate(config('shiftlink.pagination.tables'))->withQueryString();

        // Automated screening notes, recalculated on every view.
        $flags = $requests->mapWithKeys(fn (StaffingRequest $r) => [$r->id => $this->flags($r)]);

        $counts = StaffingRequest::whereNotNull('submitted_at')
            ->selectRaw('moderation_status, count(*) as aggregate')
            ->groupBy('moderation_status')->pluck('aggregate', 'moderation_status');

        return view('admin.moderation.index', [
            'requests' => $requests,
            'flags' => $flags,
            'status' => $status,
            'counts' => $counts,
            'statuses' => collect(ModerationStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all(),
        ]);
    }

    public function show(StaffingRequest $staffingRequest): View
    {
        $staffingRequest->load([
            'employer.location', 'location', 'workType', 'category', 'branch',
            'creator', 'moderator', 'skills', 'requirements',
        ]);

        return view('admin.moderation.show', [
            'request' => $staffingRequest,
            'flags' => $this->flags($staffingRequest),
            'history' => AuditLog::where('entity_type', StaffingRequest::class)
                ->where('entity_id', $staffingRequest->id)
                ->with('user')->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function decide(Request $request, StaffingRequest $staffingRequest): RedirectResponse
    {
        $this->authorize('moderate', $staffingRequest);

        $validated = $request->validate([
            'decision' => ['required', Rule::enum(ModerationStatus::class)],
            'notes' => ['nullable', 'required_unless:decision,approved', 'string', 'max:1000'],
        ], [
            'notes.required_unless' => 'Give the employer a reason for this decision.',
        ]);

        $decision = ModerationStatus::from($validated['decision']);

        $this->service->moderate($staffingRequest, $request->user(), $decision, $validated['notes'] ?? null);
        $this->service->notifyModerated($staffingRequest->fresh(['employer.teamMembers.user']));

        return redirect()
            ->route('admin.moderation.index')
            ->with('status', $staffingRequest->reference.' marked '.strtolower($decision->label()).'.');
    }

    /**
     * Automated screening. These are prompts for a human decision, never an
     * automatic rejection.
     *
     * @return array<int,array{tone:string,label:string,detail:string}>
     */
    private function flags(StaffingRequest $request): array
    {
        $flags = [];

        $hits = $this->permanent->scan($request->title, $request->description, (string) $request->instructions);

        if ($hits !== []) {
            $flags[] = [
                'tone' => 'b-err',
                'label' => 'Permanent-employment wording',
                'detail' => 'Contains "'.implode('", "', array_slice($hits, 0, 3)).'". Permanent work is out of scope.',
            ];
        }

        if ($request->pay_amount < 1000) {
            $flags[] = [
                'tone' => 'b-warn',
                'label' => 'Unusually low rate',
                'detail' => Money::rate($request->pay_amount, $request->pay_basis).' is well below typical rates. Confirm with the employer.',
            ];
        }

        if ($request->pay_basis === PayBasis::PerHour && $request->pay_amount > 100000) {
            $flags[] = [
                'tone' => 'b-warn',
                'label' => 'Unusually high hourly rate',
                'detail' => Money::rate($request->pay_amount, $request->pay_basis).' looks like a shift or day amount entered as an hourly rate.',
            ];
        }

        if (mb_strlen($request->description) < 80) {
            $flags[] = [
                'tone' => 'b-gold',
                'label' => 'Thin description',
                'detail' => 'Workers may not have enough information to decide whether to apply.',
            ];
        }

        if ($request->scheduledHours() > 14) {
            $flags[] = [
                'tone' => 'b-warn',
                'label' => 'Very long shift',
                'detail' => Money::hours($request->scheduledHours()).' scheduled. Confirm the times are correct.',
            ];
        }

        if (! $request->employer->isApproved()) {
            $flags[] = [
                'tone' => 'b-err',
                'label' => 'Company not approved',
                'detail' => $request->employer->name.' is '.strtolower($request->employer->status->label()).'.',
            ];
        }

        return $flags;
    }
}
