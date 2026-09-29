<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\CostStatus;
use App\Enums\EarningStatus;
use App\Enums\NotificationEventKey;
use App\Enums\StaffingRequestStatus;
use App\Models\AttendanceAdjustment;
use App\Models\AttendanceRecord;
use App\Models\Booking;
use App\Models\EarningRecord;
use App\Models\EmployerCostRecord;
use App\Models\TalentPoolEntry;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Attendance, and everything that follows from approving it.
 *
 * Approval is one transaction: the attendance record is finalised, the worker
 * earning and the employer cost record are produced from the same approved
 * hours and the same pay basis, the booking and staffing request are advanced,
 * and the action is audited. Either all of that happens or none of it does.
 */
class AttendanceService
{
    public function __construct(
        private readonly NotificationDispatcher $notifications,
        private readonly AuditLogger $audit,
    ) {}

    public function checkIn(Booking $booking, User $actor, ?string $note = null): AttendanceRecord
    {
        $record = $booking->attendance;

        if (! $record) {
            throw new RuntimeException('This booking has no attendance record.');
        }

        if ($record->checked_in_at) {
            throw new RuntimeException('You have already checked in for this shift.');
        }

        if (! $record->status->canTransitionTo(AttendanceStatus::CheckedIn)) {
            throw new RuntimeException('This shift can no longer be checked into.');
        }

        return DB::transaction(function () use ($booking, $record, $actor, $note) {
            $record->forceFill([
                'status' => AttendanceStatus::CheckedIn->value,
                'checked_in_at' => now(),
                'check_in_note' => $note,
            ])->save();

            $booking->forceFill(['status' => BookingStatus::InProgress->value])->save();

            $request = $booking->staffingRequest;

            if ($request->status->canTransitionTo(StaffingRequestStatus::InProgress)) {
                $request->forceFill(['status' => StaffingRequestStatus::InProgress->value])->save();
            }

            $this->audit->log(
                action: AuditAction::AttendanceCheckedIn,
                entity: $record,
                summary: 'Checked in for booking '.$booking->reference,
                after: ['checked_in_at' => $record->checked_in_at?->toDateTimeString()],
                actor: $actor,
            );

            return $record;
        });
    }

    public function checkOut(Booking $booking, User $actor, int $breakMinutes = 0, ?string $note = null): AttendanceRecord
    {
        $record = $booking->attendance;

        if (! $record || ! $record->checked_in_at) {
            throw new RuntimeException('You need to check in before you can check out.');
        }

        if ($record->checked_out_at) {
            throw new RuntimeException('You have already checked out of this shift.');
        }

        return DB::transaction(function () use ($booking, $record, $actor, $breakMinutes, $note) {
            $record->forceFill([
                'checked_out_at' => now(),
                'break_minutes' => max(0, $breakMinutes),
                'check_out_note' => $note,
                'status' => AttendanceStatus::PendingApproval->value,
            ])->save();

            $record->forceFill(['recorded_hours' => $record->computeRecordedHours()])->save();

            $booking->forceFill(['status' => BookingStatus::AwaitingApproval->value])->save();

            $request = $booking->staffingRequest;

            if ($request->status->canTransitionTo(StaffingRequestStatus::AwaitingAttendanceApproval)
                && ! $request->bookings()->where('status', BookingStatus::InProgress->value)->exists()) {
                $request->forceFill(['status' => StaffingRequestStatus::AwaitingAttendanceApproval->value])->save();
            }

            $this->audit->log(
                action: AuditAction::AttendanceCheckedOut,
                entity: $record,
                summary: 'Checked out of booking '.$booking->reference,
                after: [
                    'checked_out_at' => $record->checked_out_at?->toDateTimeString(),
                    'recorded_hours' => $record->recorded_hours,
                ],
                actor: $actor,
            );

            return $record;
        });
    }

    public function notifyCheckedIn(AttendanceRecord $record): void
    {
        $this->notifications->send(
            $this->employerRecipients($record),
            NotificationEventKey::EmployerWorkerCheckedIn,
            'Worker checked in',
            $record->workerProfile->user->name.' checked in at '.$record->checked_in_at->format('H:i').'.',
            route('employer.attendance.index'),
            'Open attendance',
        );
    }

    public function notifyAwaitingApproval(AttendanceRecord $record): void
    {
        $this->notifications->send(
            $this->employerRecipients($record),
            NotificationEventKey::EmployerAttendanceAwaiting,
            'Attendance awaiting your approval',
            $record->workerProfile->user->name.' checked out. '
                .Money::hours($record->recorded_hours).' recorded for approval.',
            route('employer.attendance.index'),
            'Approve attendance',
        );
    }

    /**
     * Approve attendance and produce the tracked earning and cost records.
     *
     * @param  float|null  $approvedHours  required for hourly work only
     */
    public function approve(AttendanceRecord $record, User $actor, ?float $approvedHours, ?string $notes = null): AttendanceRecord
    {
        if ($record->status->isFinal()) {
            throw new RuntimeException('This attendance record has already been finalised.');
        }

        if (! $record->checked_out_at) {
            throw new RuntimeException('The worker has not checked out of this shift yet.');
        }

        $booking = $record->booking;

        if ($booking->pay_basis->isHourly()) {
            if ($approvedHours === null || $approvedHours <= 0) {
                throw new RuntimeException('Enter the payable hours to approve for this hourly shift.');
            }

            if ($approvedHours > 24) {
                throw new RuntimeException('Approved hours cannot exceed 24 for a single shift.');
            }
        } else {
            // Per-shift and per-day work is paid the agreed amount. Hours are
            // still recorded for reporting but they do not change the amount.
            $approvedHours = $approvedHours ?? $record->recorded_hours;
        }

        return DB::transaction(function () use ($record, $booking, $actor, $approvedHours, $notes) {
            // Re-read the row under a lock and check the status again. Two
            // approvals arriving together would otherwise both pass the check
            // above and count the shift, the earning and the cost twice.
            $locked = AttendanceRecord::whereKey($record->getKey())->lockForUpdate()->first();

            if (! $locked || $locked->status->isFinal()) {
                throw new RuntimeException('This attendance record has already been finalised.');
            }

            $before = [
                'status' => $locked->status->value,
                'approved_hours' => $locked->approved_hours,
            ];

            $record->forceFill([
                'status' => AttendanceStatus::Approved->value,
                'approved_hours' => $approvedHours,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'approval_notes' => $notes,
            ])->save();

            AttendanceAdjustment::create([
                'attendance_record_id' => $record->id,
                'requested_by' => $actor->id,
                'kind' => AttendanceAdjustment::KIND_APPROVAL,
                'reason' => $notes ?: 'Attendance approved',
                'previous_values' => $before,
                'proposed_values' => ['approved_hours' => $approvedHours],
                'status' => 'resolved',
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            // One calculation, used for both sides of the ledger.
            $amount = Money::shiftValue($booking->pay_amount, $booking->pay_basis, $approvedHours);

            EarningRecord::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'worker_profile_id' => $booking->worker_profile_id,
                    'attendance_record_id' => $record->id,
                    'pay_amount' => $booking->pay_amount,
                    'pay_basis' => $booking->pay_basis->value,
                    'approved_hours' => $approvedHours,
                    'gross_amount' => $amount,
                    'status' => EarningStatus::Approved->value,
                    'approved_at' => now(),
                ]
            );

            EmployerCostRecord::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'employer_id' => $booking->employer_id,
                    'staffing_request_id' => $booking->staffing_request_id,
                    'attendance_record_id' => $record->id,
                    'pay_amount' => $booking->pay_amount,
                    'pay_basis' => $booking->pay_basis->value,
                    'approved_hours' => $approvedHours,
                    'amount' => $amount,
                    'status' => CostStatus::Approved->value,
                ]
            );

            $booking->forceFill(['status' => BookingStatus::Completed->value])->save();

            $worker = $booking->workerProfile;
            $worker->increment('shifts_completed');

            $this->completeRequestIfDone($booking);
            $this->refreshTalentPool($booking);

            $this->audit->log(
                action: AuditAction::AttendanceApproved,
                entity: $record,
                summary: 'Approved '.Money::hours($approvedHours).' on booking '.$booking->reference
                    .' ('.Money::amount($amount).' tracked)',
                before: $before,
                after: [
                    'status' => AttendanceStatus::Approved->value,
                    'approved_hours' => $approvedHours,
                    'amount' => $amount,
                    'pay_basis' => $booking->pay_basis->value,
                ],
                actor: $actor,
            );

            return $record;
        });
    }

    public function notifyApproved(AttendanceRecord $record): void
    {
        $earning = $record->booking->earning;

        $this->notifications->send(
            $record->workerProfile->user,
            NotificationEventKey::WorkerAttendanceApproved,
            'Attendance approved',
            $record->employer->name.' approved '.Money::hours($record->approved_hours).'. '
                .Money::amount($earning?->gross_amount ?? 0).' has been tracked in your earnings.',
            route('worker.earnings'),
            'View earnings',
        );

        $this->notifications->send(
            $record->workerProfile->user,
            NotificationEventKey::WorkerRatingRequest,
            'Rate '.$record->employer->name,
            'Your shift is complete. Let other workers know how it went.',
            route('worker.ratings.index'),
            'Rate the employer',
        );
    }

    public function requestCorrection(AttendanceRecord $record, User $actor, string $reason, ?float $proposedHours = null): AttendanceAdjustment
    {
        if ($record->status->isFinal()) {
            throw new RuntimeException('This attendance record has already been finalised.');
        }

        return DB::transaction(function () use ($record, $actor, $reason, $proposedHours) {
            // The same lock as approval: a correction must not overwrite the
            // status of a record that another request has just finalised.
            $locked = AttendanceRecord::whereKey($record->getKey())->lockForUpdate()->first();

            if (! $locked || $locked->status->isFinal()) {
                throw new RuntimeException('This attendance record has already been finalised.');
            }

            $before = ['status' => $locked->status->value, 'recorded_hours' => $locked->recorded_hours];

            $adjustment = AttendanceAdjustment::create([
                'attendance_record_id' => $record->id,
                'requested_by' => $actor->id,
                'kind' => AttendanceAdjustment::KIND_CORRECTION_REQUEST,
                'reason' => $reason,
                'previous_values' => $before,
                'proposed_values' => $proposedHours !== null ? ['approved_hours' => $proposedHours] : null,
                'status' => 'open',
            ]);

            $record->forceFill(['status' => AttendanceStatus::CorrectionRequested->value])->save();

            $this->audit->log(
                action: AuditAction::AttendanceCorrectionRequested,
                entity: $record,
                summary: 'Correction requested on booking '.$record->booking->reference,
                before: $before,
                after: ['status' => AttendanceStatus::CorrectionRequested->value, 'reason' => $reason],
                actor: $actor,
            );

            return $adjustment;
        });
    }

    public function notifyCorrectionRequested(AttendanceRecord $record, string $reason): void
    {
        $this->notifications->send(
            $record->workerProfile->user,
            NotificationEventKey::WorkerAttendanceCorrection,
            'Attendance correction requested',
            $record->employer->name.' asked about your times on '
                .$record->planned_start->format('D j M').': '.$reason,
            route('worker.booking.show', $record->booking),
            'Open the shift',
        );
    }

    /** A staffing request completes when every live booking is approved. */
    private function completeRequestIfDone(Booking $booking): void
    {
        $request = $booking->staffingRequest;

        $outstanding = $request->bookings()
            ->whereNotIn('status', [BookingStatus::Completed->value, BookingStatus::Cancelled->value, BookingStatus::NoShow->value])
            ->exists();

        if (! $outstanding && $request->status !== StaffingRequestStatus::Completed) {
            $request->forceFill(['status' => StaffingRequestStatus::Completed->value])->save();
        }
    }

    /**
     * Keeps an existing talent pool entry current after a completed shift.
     *
     * Finishing a shift does not put a worker in anyone's talent pool. An
     * entry exists only where an employer added the worker deliberately, in
     * App\Http\Controllers\Employer\TalentPoolController, and this only
     * updates the count and the date on an entry that is already there.
     */
    private function refreshTalentPool(Booking $booking): void
    {
        $entry = TalentPoolEntry::where('employer_id', $booking->employer_id)
            ->where('worker_profile_id', $booking->worker_profile_id)
            ->first();

        if (! $entry) {
            return;
        }

        $entry->forceFill([
            'engagements_count' => $entry->engagements_count + 1,
            'last_worked_on' => $booking->scheduled_start->toDateString(),
        ])->save();
    }

    private function employerRecipients(AttendanceRecord $record)
    {
        return $record->employer
            ->teamMembers()
            ->where('is_active', true)
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter()
            ->unique('id');
    }
}
