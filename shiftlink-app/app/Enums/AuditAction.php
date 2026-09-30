<?php

namespace App\Enums;

/**
 * Auditable platform actions. Every value here is written through
 * App\Services\Audit\AuditLogger so records stay consistent.
 */
final class AuditAction
{
    public const WorkerVerificationApproved = 'worker.verification.approved';

    public const WorkerVerificationRejected = 'worker.verification.rejected';

    public const WorkerVerificationCorrection = 'worker.verification.correction_requested';

    public const DocumentReviewed = 'worker.document.reviewed';

    /** A payout was instructed to the gateway. Money may be in flight. */
    public const EarningDisbursementInstructed = 'earning.disbursement.instructed';

    /** The provider confirmed the payout settled to the worker's wallet. */
    public const EarningDisbursementSettled = 'earning.disbursement.settled';

    /** The provider refused or failed the payout. Nothing left the account. */
    public const EarningDisbursementFailed = 'earning.disbursement.failed';

    /** Any access to a privately stored file: a worker document or case evidence. */
    public const DocumentViewed = 'document.viewed';

    public const EmployerApproved = 'employer.approved';

    public const EmployerRejected = 'employer.rejected';

    public const EmployerCorrectionRequested = 'employer.correction_requested';

    public const RequestCreated = 'staffing_request.created';

    public const RequestUpdated = 'staffing_request.updated';

    public const RequestSubmitted = 'staffing_request.submitted';

    public const RequestModerated = 'staffing_request.moderated';

    public const RequestCancelled = 'staffing_request.cancelled';

    public const ApplicationStatusChanged = 'application.status_changed';

    public const ShortlistUpdated = 'application.shortlist_updated';

    public const BookingCreated = 'booking.created';

    public const BookingCancelled = 'booking.cancelled';

    public const AttendanceCheckedIn = 'attendance.checked_in';

    public const AttendanceCheckedOut = 'attendance.checked_out';

    public const AttendanceApproved = 'attendance.approved';

    public const AttendanceCorrectionRequested = 'attendance.correction_requested';

    public const RatingSubmitted = 'rating.submitted';

    public const TalentPoolUpdated = 'talent_pool.updated';

    public const DisputeCreated = 'dispute.created';

    public const DisputeUpdated = 'dispute.updated';

    public const DisputeResolved = 'dispute.resolved';

    public const UserSuspended = 'user.suspended';

    public const UserReinstated = 'user.reinstated';

    public const UserBlocked = 'user.blocked';

    public const UserRoleChanged = 'user.role_changed';

    public const TeamMemberAdded = 'employer.team.added';

    public const TeamMemberUpdated = 'employer.team.updated';

    public const TeamMemberRemoved = 'employer.team.removed';

    public const SettingUpdated = 'settings.updated';

    public const NotificationEventUpdated = 'settings.notification_event_updated';

    public const MatchingRulesViewed = 'matching.rules_viewed';

    public const MatchingRecalculated = 'matching.recalculated';

    public const AdminUserCreated = 'admin_user.created';

    public const AdminUserUpdated = 'admin_user.updated';

    public static function label(string $action): string
    {
        return ucfirst(str_replace(['.', '_'], [' - ', ' '], $action));
    }
}
