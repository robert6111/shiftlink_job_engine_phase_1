<?php

namespace App\Policies;

use App\Enums\AttendanceStatus;
use App\Enums\Permission;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class AttendanceRecordPolicy
{
    use ScopesEmployerAccess;

    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() && $ability === 'view' ? true : null;
    }

    public function view(User $user, AttendanceRecord $record): bool
    {
        if ($user->isWorker()) {
            return $user->workerProfile?->id === $record->worker_profile_id;
        }

        return $this->allows($user, $record->employer_id, Permission::ViewBookings);
    }

    /**
     * Only the employer that owns the booking may approve its attendance, and
     * only while the record is not already final.
     */
    public function approve(User $user, AttendanceRecord $record): bool
    {
        return $this->allows($user, $record->employer_id, Permission::ApproveAttendance)
            && $this->withinBranchScope($user, $record->booking?->staffingRequest?->employer_branch_id)
            && ! $record->status->isFinal();
    }

    public function requestCorrection(User $user, AttendanceRecord $record): bool
    {
        return $this->approve($user, $record);
    }

    /** A worker records their own times and can never rewrite approved history. */
    public function record(User $user, AttendanceRecord $record): bool
    {
        return $user->isWorker()
            && $user->workerProfile?->id === $record->worker_profile_id
            && ! $record->status->isFinal();
    }

    public function amendAfterCorrection(User $user, AttendanceRecord $record): bool
    {
        return $this->record($user, $record)
            && $record->status === AttendanceStatus::CorrectionRequested;
    }
}
