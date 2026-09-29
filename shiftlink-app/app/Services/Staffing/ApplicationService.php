<?php

namespace App\Services\Staffing;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Enums\NotificationEventKey;
use App\Enums\StaffingRequestStatus;
use App\Models\Application;
use App\Models\Shortlist;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\Audit\AuditLogger;
use App\Services\Matching\MatchingService;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The application workflow. Every status change goes through here so the
 * transition rules in ApplicationStatus are enforced in one place and every
 * change raises the right notification and audit entry.
 */
class ApplicationService
{
    public function __construct(
        private readonly MatchingService $matching,
        private readonly NotificationDispatcher $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function apply(WorkerProfile $worker, StaffingRequest $request, ?string $coverNote = null): Application
    {
        if (! $request->acceptsApplications()) {
            throw new RuntimeException('This shift is no longer accepting applications.');
        }

        if ($request->applications()->where('worker_profile_id', $worker->id)->exists()) {
            throw new RuntimeException('You have already applied for this shift.');
        }

        return DB::transaction(function () use ($worker, $request, $coverNote) {
            $score = $this->matching->ensureScore($worker, $request, 'application');

            $application = Application::create([
                'staffing_request_id' => $request->id,
                'worker_profile_id' => $worker->id,
                'status' => ApplicationStatus::Applied->value,
                'match_score' => $score?->total_score,
                'cover_note' => $coverNote,
                'applied_at' => now(),
                'status_changed_at' => now(),
            ]);

            // The first application moves a request from Requested to Matching.
            if ($request->status === StaffingRequestStatus::Requested) {
                $request->forceFill(['status' => StaffingRequestStatus::Matching->value])->save();
            }

            $this->audit->log(
                action: AuditAction::ApplicationStatusChanged,
                entity: $application,
                summary: 'Worker applied for '.$request->reference,
                after: ['status' => ApplicationStatus::Applied->value],
                actor: $worker->user,
            );

            return $application;
        });

        // Notifications are raised by the caller after the transaction commits.
    }

    /** Notify the employer that a new application arrived. */
    public function notifyEmployerOfApplication(Application $application): void
    {
        $request = $application->staffingRequest;
        $recipients = $this->employerRecipients($request);

        $this->notifications->send(
            $recipients,
            NotificationEventKey::EmployerNewApplication,
            'New application for '.$request->title,
            $application->workerProfile->user->name.' applied for '.$request->reference.'.',
            route('employer.applications.show', $request),
            'Review applicants',
            ['application_id' => $application->id],
        );
    }

    /**
     * Move an application to a new status, validating the transition.
     */
    public function changeStatus(Application $application, ApplicationStatus $to, User $actor, ?string $reason = null): Application
    {
        $from = $application->status;

        if ($from === $to) {
            return $application;
        }

        if (! $from->canTransitionTo($to)) {
            throw new RuntimeException(
                'An application cannot move from '.$from->label().' to '.$to->label().'.'
            );
        }

        // The audit summary below names the request. Callers that already
        // loaded it pay nothing; the rest are spared a lazy load.
        $application->loadMissing('staffingRequest');

        return DB::transaction(function () use ($application, $from, $to, $actor, $reason) {
            $application->forceFill([
                'status' => $to->value,
                'status_changed_at' => now(),
                'status_changed_by' => $actor->id,
                'status_reason' => $reason,
            ])->save();

            if ($to === ApplicationStatus::Shortlisted) {
                Shortlist::firstOrCreate(
                    [
                        'staffing_request_id' => $application->staffing_request_id,
                        'worker_profile_id' => $application->worker_profile_id,
                    ],
                    [
                        'application_id' => $application->id,
                        'added_by' => $actor->id,
                    ]
                );
            }

            if ($from === ApplicationStatus::Shortlisted && $to !== ApplicationStatus::Confirmed) {
                Shortlist::where('staffing_request_id', $application->staffing_request_id)
                    ->where('worker_profile_id', $application->worker_profile_id)
                    ->delete();
            }

            $this->audit->logStatusChange(
                AuditAction::ApplicationStatusChanged,
                $application,
                $from->value,
                $to->value,
                'Application for '.$application->staffingRequest->reference.' moved to '.$to->label(),
            );

            return $application;
        });
    }

    public function notifyWorkerOfStatus(Application $application): void
    {
        $request = $application->staffingRequest;

        $this->notifications->send(
            $application->workerProfile->user,
            NotificationEventKey::WorkerApplicationUpdated,
            'Application update: '.$request->title,
            'Your application for '.$request->title.' is now '.$application->status->label().'.',
            route('worker.applications'),
            'View applications',
            ['application_id' => $application->id],
        );
    }

    public function withdraw(Application $application, User $actor): Application
    {
        return $this->changeStatus($application, ApplicationStatus::Withdrawn, $actor, 'Withdrawn by the worker');
    }

    /** Every company user allowed to see applications for this request. */
    public function employerRecipients(StaffingRequest $request)
    {
        return $request->employer
            ->teamMembers()
            ->where('is_active', true)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique('id');
    }
}
