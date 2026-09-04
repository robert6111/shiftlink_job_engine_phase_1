<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Scheduled = 'scheduled';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case CorrectionRequested = 'correction_requested';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::CheckedIn => 'Checked in',
            self::CheckedOut => 'Checked out',
            self::PendingApproval => 'Awaiting approval',
            self::Approved => 'Approved',
            self::CorrectionRequested => 'Correction requested',
            self::Missed => 'Missed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Scheduled => 'b-neutral',
            self::CheckedIn => 'b-info',
            self::CheckedOut, self::PendingApproval => 'b-warn',
            self::Approved => 'b-ok',
            self::CorrectionRequested => 'b-gold',
            self::Missed => 'b-err',
        };
    }

    /** Approved attendance is final and the worker can no longer change it. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Approved, self::Missed], true);
    }

    public function isAwaitingEmployer(): bool
    {
        return in_array($this, [self::CheckedOut, self::PendingApproval], true);
    }

    /** @return array<int,self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Scheduled => [self::CheckedIn, self::Missed],
            self::CheckedIn => [self::CheckedOut, self::Missed],
            self::CheckedOut => [self::PendingApproval, self::Approved, self::CorrectionRequested],
            self::PendingApproval => [self::Approved, self::CorrectionRequested],
            self::CorrectionRequested => [self::PendingApproval, self::Approved],
            self::Approved, self::Missed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }
}
