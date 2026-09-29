<?php

namespace App\Enums;

/**
 * Staffing request lifecycle. Only the states the workflow actually uses are
 * defined here, and every transition is validated by
 * the allowedNext() map below.
 */
enum StaffingRequestStatus: string
{
    case Draft = 'draft';
    case PendingModeration = 'pending_moderation';
    case Requested = 'requested';
    case Matching = 'matching';
    case PartiallyFilled = 'partially_filled';
    case FullyBooked = 'fully_booked';
    case InProgress = 'in_progress';
    case AwaitingAttendanceApproval = 'awaiting_attendance_approval';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingModeration => 'Awaiting moderation',
            self::Requested => 'Requested',
            self::Matching => 'Matching',
            self::PartiallyFilled => 'Partially filled',
            self::FullyBooked => 'Fully booked',
            self::InProgress => 'In progress',
            self::AwaitingAttendanceApproval => 'Awaiting attendance approval',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Rejected => 'Rejected in moderation',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'b-neutral',
            self::PendingModeration => 'b-warn',
            self::Requested, self::Matching => 'b-info',
            self::PartiallyFilled => 'b-gold',
            self::FullyBooked => 'b-teal',
            self::InProgress => 'b-info',
            self::AwaitingAttendanceApproval => 'b-warn',
            self::Completed => 'b-ok',
            self::Cancelled, self::Rejected => 'b-err',
        };
    }

    /** States in which the request is publicly visible and matchable. */
    public function isLive(): bool
    {
        return in_array($this, [
            self::Requested, self::Matching, self::PartiallyFilled,
        ], true);
    }

    /** States in which the team is still being assembled. */
    public function isFilling(): bool
    {
        return in_array($this, [
            self::Requested, self::Matching, self::PartiallyFilled, self::FullyBooked,
        ], true);
    }

    /** States in which the request still accepts worker applications. */
    public function acceptsApplications(): bool
    {
        return $this->isLive();
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled, self::Rejected], true);
    }

    /** @return array<int,self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft => [self::PendingModeration, self::Cancelled],
            self::PendingModeration => [self::Requested, self::Rejected, self::Cancelled],
            self::Requested => [self::Matching, self::PartiallyFilled, self::FullyBooked, self::Cancelled],
            self::Matching => [self::PartiallyFilled, self::FullyBooked, self::Cancelled],
            self::PartiallyFilled => [self::FullyBooked, self::InProgress, self::Cancelled, self::Matching],
            self::FullyBooked => [self::InProgress, self::PartiallyFilled, self::Matching, self::Cancelled],
            self::InProgress => [self::AwaitingAttendanceApproval, self::Completed, self::Cancelled],
            self::AwaitingAttendanceApproval => [self::Completed],
            self::Completed, self::Cancelled, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
