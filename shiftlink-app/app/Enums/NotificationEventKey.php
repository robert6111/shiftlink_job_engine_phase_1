<?php

namespace App\Enums;

/**
 * The platform notification events. Channels are configurable per event in the
 * admin Notification Events screen; only channels that are actually integrated
 * can be enabled (see App\Services\Notifications\ChannelRegistry).
 */
enum NotificationEventKey: string
{
    // Worker
    case WorkerVerificationApproved = 'worker.verification_approved';
    case WorkerVerificationRejected = 'worker.verification_rejected';
    case WorkerSuitableShift = 'worker.suitable_shift';
    case WorkerApplicationUpdated = 'worker.application_updated';
    case WorkerBookingConfirmed = 'worker.booking_confirmed';
    case WorkerShiftReminder = 'worker.shift_reminder';
    case WorkerMessageReceived = 'worker.message_received';
    case WorkerAttendanceApproved = 'worker.attendance_approved';
    case WorkerAttendanceCorrection = 'worker.attendance_correction';
    case WorkerRatingRequest = 'worker.rating_request';

    // Employer
    case EmployerCompanyApproved = 'employer.company_approved';
    case EmployerCompanyRejected = 'employer.company_rejected';
    case EmployerNewApplication = 'employer.new_application';
    case EmployerCandidatesReady = 'employer.candidates_ready';
    case EmployerBookingConfirmed = 'employer.booking_confirmed';
    case EmployerWorkerCheckedIn = 'employer.worker_checked_in';
    case EmployerAttendanceAwaiting = 'employer.attendance_awaiting';
    case EmployerMessageReceived = 'employer.message_received';
    case EmployerRequestModerated = 'employer.request_moderated';
    case EmployerDisputeUpdate = 'employer.dispute_update';

    // Admin
    case AdminVerificationQueued = 'admin.verification_queued';
    case AdminEmployerQueued = 'admin.employer_queued';
    case AdminRequestQueued = 'admin.request_queued';
    case AdminDisputeRaised = 'admin.dispute_raised';

    public function audience(): UserRole
    {
        return match (true) {
            str_starts_with($this->value, 'worker.') => UserRole::Worker,
            str_starts_with($this->value, 'employer.') => UserRole::Employer,
            default => UserRole::Admin,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::WorkerVerificationApproved => 'Verification approved',
            self::WorkerVerificationRejected => 'Verification rejected',
            self::WorkerSuitableShift => 'Suitable shift available',
            self::WorkerApplicationUpdated => 'Application status updated',
            self::WorkerBookingConfirmed => 'Booking confirmed',
            self::WorkerShiftReminder => 'Upcoming shift reminder',
            self::WorkerMessageReceived => 'Employer message received',
            self::WorkerAttendanceApproved => 'Attendance approved',
            self::WorkerAttendanceCorrection => 'Attendance correction requested',
            self::WorkerRatingRequest => 'Rating request',
            self::EmployerCompanyApproved => 'Company approved',
            self::EmployerCompanyRejected => 'Company approval declined',
            self::EmployerNewApplication => 'New application received',
            self::EmployerCandidatesReady => 'Candidate matches ready',
            self::EmployerBookingConfirmed => 'Team booked',
            self::EmployerWorkerCheckedIn => 'Worker checked in',
            self::EmployerAttendanceAwaiting => 'Attendance awaiting approval',
            self::EmployerMessageReceived => 'Worker message received',
            self::EmployerRequestModerated => 'Staffing request moderated',
            self::EmployerDisputeUpdate => 'Dispute update',
            self::AdminVerificationQueued => 'Worker verification queued',
            self::AdminEmployerQueued => 'Employer approval queued',
            self::AdminRequestQueued => 'Staffing request awaiting moderation',
            self::AdminDisputeRaised => 'Dispute raised',
        };
    }

    /** Channels enabled by default in Phase 1. */
    public function defaultChannels(): array
    {
        return $this->audience() === UserRole::Admin
            ? ['database']
            : ['database', 'mail'];
    }
}
