<?php

namespace App\Services\Staffing;

use App\Enums\AuditAction;
use App\Enums\DocumentType;
use App\Enums\ModerationStatus;
use App\Enums\NotificationEventKey;
use App\Enums\StaffingRequestStatus;
use App\Jobs\RecalculateRequestMatches;
use App\Models\Employer;
use App\Models\StaffingRequest;
use App\Models\StaffingRequestRequirement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creating, editing, submitting and moderating staffing requests.
 *
 * A request only becomes publicly visible - and only enters matching - once an
 * administrator has approved it in moderation.
 */
class StaffingRequestService
{
    public function __construct(
        private readonly PermanentWorkDetector $permanent,
        private readonly NotificationDispatcher $notifications,
        private readonly AuditLogger $audit,
    ) {}

    /** @param array<string,mixed> $data */
    public function create(Employer $employer, User $actor, array $data): StaffingRequest
    {
        if (! $employer->isApproved()) {
            throw new RuntimeException('The company must be approved before a staffing request can be created.');
        }

        $this->assertNotPermanent($data);

        return DB::transaction(function () use ($employer, $actor, $data) {
            $request = StaffingRequest::create([
                'reference' => $this->reference(),
                'employer_id' => $employer->id,
                'employer_branch_id' => $data['employer_branch_id'] ?? null,
                'created_by' => $actor->id,
                'title' => $data['title'],
                'work_category_id' => $data['work_category_id'],
                'work_type_id' => $data['work_type_id'],
                'description' => $data['description'],
                'location_id' => $data['location_id'],
                'area' => $data['area'] ?? null,
                'work_date' => $data['work_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'ends_next_day' => (bool) ($data['ends_next_day'] ?? false),
                'headcount' => $data['headcount'],
                'min_experience_months' => $data['min_experience_months'] ?? 0,
                'pay_amount' => $data['pay_amount'],
                'pay_basis' => $data['pay_basis'],
                'instructions' => $data['instructions'] ?? null,
                'status' => StaffingRequestStatus::Draft->value,
                'moderation_status' => ModerationStatus::Pending->value,
            ]);

            $this->syncSkills($request, $data);
            $this->syncRequirements($request, $data);

            $this->audit->log(
                action: AuditAction::RequestCreated,
                entity: $request,
                summary: 'Created staffing request '.$request->reference,
                after: $this->snapshot($request),
                actor: $actor,
            );

            return $request;
        });
    }

    /** @param array<string,mixed> $data */
    public function update(StaffingRequest $request, User $actor, array $data): StaffingRequest
    {
        $this->assertNotPermanent($data);

        return DB::transaction(function () use ($request, $actor, $data) {
            $before = $this->snapshot($request);

            $request->update([
                'employer_branch_id' => $data['employer_branch_id'] ?? null,
                'title' => $data['title'],
                'work_category_id' => $data['work_category_id'],
                'work_type_id' => $data['work_type_id'],
                'description' => $data['description'],
                'location_id' => $data['location_id'],
                'area' => $data['area'] ?? null,
                'work_date' => $data['work_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'ends_next_day' => (bool) ($data['ends_next_day'] ?? false),
                'headcount' => max($data['headcount'], $request->positions_filled),
                'min_experience_months' => $data['min_experience_months'] ?? 0,
                'pay_amount' => $data['pay_amount'],
                'pay_basis' => $data['pay_basis'],
                'instructions' => $data['instructions'] ?? null,
            ]);

            $this->syncSkills($request, $data);
            $this->syncRequirements($request, $data);

            // An edited published request goes back for moderation.
            if ($request->moderation_status === ModerationStatus::Approved
                && $this->materiallyChanged($before, $this->snapshot($request))) {
                $request->forceFill([
                    'moderation_status' => ModerationStatus::Pending->value,
                    'published_at' => null,
                    'status' => StaffingRequestStatus::PendingModeration->value,
                ])->save();
            }

            $this->audit->log(
                action: AuditAction::RequestUpdated,
                entity: $request,
                summary: 'Updated staffing request '.$request->reference,
                before: $before,
                after: $this->snapshot($request),
                actor: $actor,
            );

            RecalculateRequestMatches::dispatch($request->id, 'request_updated');

            return $request;
        });
    }

    /** Submit a draft for moderation, or publish directly when moderation is off. */
    public function submit(StaffingRequest $request, User $actor): StaffingRequest
    {
        if (! $request->employer->isApproved()) {
            throw new RuntimeException('The company must be approved before a staffing request can be published.');
        }

        $hits = $this->permanent->scan($request->title, $request->description, (string) $request->instructions);

        if ($hits !== []) {
            throw new RuntimeException($this->permanent->message($hits));
        }

        $moderationRequired = SystemSetting::boolean('work.require_moderation', true);

        return DB::transaction(function () use ($request, $moderationRequired) {
            $from = $request->status;

            $request->forceFill([
                'submitted_at' => now(),
                'status' => $moderationRequired
                    ? StaffingRequestStatus::PendingModeration->value
                    : StaffingRequestStatus::Requested->value,
                'moderation_status' => $moderationRequired
                    ? ModerationStatus::Pending->value
                    : ModerationStatus::Approved->value,
                'published_at' => $moderationRequired ? null : now(),
            ])->save();

            $this->audit->logStatusChange(
                AuditAction::RequestSubmitted,
                $request,
                $from->value,
                $request->status->value,
                'Submitted staffing request '.$request->reference,
            );

            if (! $moderationRequired) {
                RecalculateRequestMatches::dispatch($request->id, 'request_published');
            }

            return $request;
        });
    }

    public function notifySubmitted(StaffingRequest $request): void
    {
        if ($request->moderation_status !== ModerationStatus::Pending) {
            return;
        }

        $this->notifications->toAdmins(
            NotificationEventKey::AdminRequestQueued,
            'Staffing request awaiting moderation',
            $request->employer->name.' submitted '.$request->reference.' — '.$request->title.'.',
            route('admin.moderation.show', $request),
        );
    }

    /** The administrator decision that publishes or blocks a request. */
    public function moderate(StaffingRequest $request, User $admin, ModerationStatus $decision, ?string $notes = null): StaffingRequest
    {
        return DB::transaction(function () use ($request, $admin, $decision, $notes) {
            $before = [
                'moderation_status' => $request->moderation_status->value,
                'status' => $request->status->value,
            ];

            $request->forceFill([
                'moderation_status' => $decision->value,
                'moderated_by' => $admin->id,
                'moderated_at' => now(),
                'moderation_notes' => $notes,
                'status' => match ($decision) {
                    ModerationStatus::Approved => StaffingRequestStatus::Requested->value,
                    ModerationStatus::Rejected => StaffingRequestStatus::Rejected->value,
                    default => $request->status->value,
                },
                'published_at' => $decision === ModerationStatus::Approved ? now() : null,
            ])->save();

            $this->audit->log(
                action: AuditAction::RequestModerated,
                entity: $request,
                summary: 'Moderation decision on '.$request->reference.': '.$decision->label(),
                before: $before,
                after: ['moderation_status' => $decision->value, 'status' => $request->status->value, 'notes' => $notes],
                actor: $admin,
            );

            if ($decision === ModerationStatus::Approved) {
                RecalculateRequestMatches::dispatch($request->id, 'request_approved');
            }

            return $request;
        });
    }

    public function notifyModerated(StaffingRequest $request): void
    {
        $recipients = $request->employer->teamMembers()->where('is_active', true)
            ->with('user')->get()->pluck('user')->filter();

        $this->notifications->send(
            $recipients,
            NotificationEventKey::EmployerRequestModerated,
            'Staffing request '.strtolower($request->moderation_status->label()),
            $request->reference.' — '.$request->title.' is now '
                .strtolower($request->moderation_status->label()).'.'
                .($request->moderation_notes ? ' '.$request->moderation_notes : ''),
            route('employer.requests.show', $request),
            'Open staffing request',
        );
    }

    public function cancel(StaffingRequest $request, User $actor, string $reason): StaffingRequest
    {
        if ($request->status->isClosed()) {
            throw new RuntimeException('This staffing request is already closed.');
        }

        return DB::transaction(function () use ($request, $reason) {
            $from = $request->status;

            $request->forceFill([
                'status' => StaffingRequestStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'published_at' => null,
            ])->save();

            $this->audit->logStatusChange(
                AuditAction::RequestCancelled,
                $request,
                $from->value,
                StaffingRequestStatus::Cancelled->value,
                'Cancelled '.$request->reference.': '.$reason,
            );

            return $request;
        });
    }

    /** @param array<string,mixed> $data */
    private function assertNotPermanent(array $data): void
    {
        $hits = $this->permanent->scan(
            (string) ($data['title'] ?? ''),
            (string) ($data['description'] ?? ''),
            (string) ($data['instructions'] ?? ''),
        );

        if ($hits !== []) {
            throw new RuntimeException($this->permanent->message($hits));
        }
    }

    /** @param array<string,mixed> $data */
    private function syncSkills(StaffingRequest $request, array $data): void
    {
        $required = collect($data['required_skills'] ?? [])->map(fn ($id) => (int) $id)->filter();
        $preferred = collect($data['preferred_skills'] ?? [])->map(fn ($id) => (int) $id)->filter()->diff($required);

        // Integer keys must not be renumbered, so the arrays are unioned rather
        // than merged through the collection helper.
        $payload = $required->values()->mapWithKeys(fn (int $id) => [$id => ['is_required' => true]])->all()
            + $preferred->values()->mapWithKeys(fn (int $id) => [$id => ['is_required' => false]])->all();

        $request->skills()->sync($payload);
    }

    /** @param array<string,mixed> $data */
    private function syncRequirements(StaffingRequest $request, array $data): void
    {
        $request->requirements()->delete();

        foreach ($data['document_requirements'] ?? [] as $type) {
            if (! $type) {
                continue;
            }

            StaffingRequestRequirement::create([
                'staffing_request_id' => $request->id,
                'kind' => StaffingRequestRequirement::KIND_DOCUMENT,
                'document_type' => $type,
                'description' => DocumentType::from($type)->label().' verified on the worker profile',
                'is_mandatory' => true,
            ]);
        }

        foreach ($data['other_requirements'] ?? [] as $line) {
            $line = trim((string) $line);

            if ($line === '') {
                continue;
            }

            StaffingRequestRequirement::create([
                'staffing_request_id' => $request->id,
                'kind' => StaffingRequestRequirement::KIND_OTHER,
                'description' => mb_substr($line, 0, 500),
                'is_mandatory' => true,
            ]);
        }
    }

    /** @return array<string,mixed> */
    private function snapshot(StaffingRequest $request): array
    {
        return $request->only([
            'title', 'work_category_id', 'work_type_id', 'description', 'location_id',
            'work_date', 'start_time', 'end_time', 'headcount', 'pay_amount', 'pay_basis',
        ]);
    }

    private function materiallyChanged(array $before, array $after): bool
    {
        foreach (['title', 'description', 'pay_amount', 'pay_basis', 'work_date', 'work_type_id'] as $key) {
            if (($before[$key] ?? null) != ($after[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private function reference(): string
    {
        do {
            $reference = 'SR-'.now()->format('Y').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (StaffingRequest::where('reference', $reference)->exists());

        return $reference;
    }
}
