<?php

namespace App\Services\Staffing;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\NotificationEventKey;
use App\Enums\StaffingRequestStatus;
use App\Jobs\RecalculateRequestMatches;
use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\Booking;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Confirming a team.
 *
 * A shortlist is not a booking. This service is the only way a booking record
 * is created, and it runs in one transaction so a partial confirmation can
 * never leave the request, the applications and the attendance rows disagreeing.
 */
class BookingService
{
    public function __construct(
        private readonly ApplicationService $applications,
        private readonly NotificationDispatcher $notifications,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<int,int>  $applicationIds
     * @return Collection<int,Booking>
     */
    public function confirmTeam(StaffingRequest $request, array $applicationIds, User $actor, ?string $instructions = null): Collection
    {
        if (! $request->employer->isApproved()) {
            throw new RuntimeException('The company must be approved before workers can be booked.');
        }

        if ($request->status->isClosed()) {
            throw new RuntimeException('This staffing request is closed.');
        }

        $applicationIds = array_values(array_unique(array_map('intval', $applicationIds)));

        if ($applicationIds === []) {
            throw new RuntimeException('Select at least one worker to confirm.');
        }

        return DB::transaction(function () use ($request, $applicationIds, $actor, $instructions) {
            // Lock the request row so two people confirming at once cannot
            // together exceed the headcount.
            $request = StaffingRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            $remaining = $request->positionsRemaining();

            if ($remaining <= 0) {
                throw new RuntimeException('This staffing request is already fully booked.');
            }

            $applications = Application::whereIn('id', $applicationIds)
                ->where('staffing_request_id', $request->id)
                ->whereIn('status', [
                    ApplicationStatus::Applied->value,
                    ApplicationStatus::UnderReview->value,
                    ApplicationStatus::Shortlisted->value,
                ])
                ->with(['workerProfile.user', 'staffingRequest'])
                ->get();

            if ($applications->isEmpty()) {
                throw new RuntimeException('None of the selected applicants can still be confirmed.');
            }

            if ($applications->count() > $remaining) {
                throw new RuntimeException(
                    'Only '.$remaining.' '.Str::plural('place', $remaining)
                    .' remain on this staffing request. Deselect '.($applications->count() - $remaining).'.'
                );
            }

            $bookings = new Collection;

            foreach ($applications as $application) {
                // A worker can only ever hold one booking per request.
                if (Booking::where('staffing_request_id', $request->id)
                    ->where('worker_profile_id', $application->worker_profile_id)
                    ->exists()) {
                    continue;
                }

                $booking = Booking::create([
                    'reference' => $this->reference(),
                    'staffing_request_id' => $request->id,
                    'employer_id' => $request->employer_id,
                    'worker_profile_id' => $application->worker_profile_id,
                    'application_id' => $application->id,
                    'status' => BookingStatus::Confirmed->value,
                    // Pay terms are frozen onto the booking.
                    'pay_amount' => $request->pay_amount,
                    'pay_basis' => $request->pay_basis->value,
                    'scheduled_start' => $request->startsAt(),
                    'scheduled_end' => $request->endsAt(),
                    'instructions' => $instructions ?: $request->instructions,
                    'confirmed_by' => $actor->id,
                    'confirmed_at' => now(),
                ]);

                AttendanceRecord::create([
                    'booking_id' => $booking->id,
                    'worker_profile_id' => $booking->worker_profile_id,
                    'employer_id' => $booking->employer_id,
                    'status' => AttendanceStatus::Scheduled->value,
                    'planned_start' => $booking->scheduled_start,
                    'planned_end' => $booking->scheduled_end,
                ]);

                // The status machine allows Confirmed only from Shortlisted.
                // An employer may confirm someone straight from the applicant
                // list, so the intermediate step is recorded rather than
                // skipped: the history still shows how the application moved.
                if ($application->status !== ApplicationStatus::Shortlisted) {
                    $this->applications->changeStatus(
                        $application,
                        ApplicationStatus::Shortlisted,
                        $actor,
                        'Shortlisted while confirming the team',
                    );
                }

                $this->applications->changeStatus(
                    $application, ApplicationStatus::Confirmed, $actor, 'Confirmed on booking '.$booking->reference
                );

                $this->audit->log(
                    action: AuditAction::BookingCreated,
                    entity: $booking,
                    summary: 'Booked '.$application->workerProfile->user->name.' on '.$request->reference,
                    after: [
                        'reference' => $booking->reference,
                        'worker_profile_id' => $booking->worker_profile_id,
                        'pay_amount' => $booking->pay_amount,
                        'pay_basis' => $booking->pay_basis->value,
                    ],
                    actor: $actor,
                );

                $bookings->push($booking);
            }

            $filled = $request->bookings()->whereNot('status', BookingStatus::Cancelled->value)->count();

            $request->forceFill([
                'positions_filled' => $filled,
                'status' => $filled >= $request->headcount
                    ? StaffingRequestStatus::FullyBooked->value
                    : StaffingRequestStatus::PartiallyFilled->value,
            ])->save();

            return $bookings;
        });
    }

    /** Raised after the transaction commits so a rollback cannot send a false alert. */
    public function notifyConfirmed(Collection $bookings): void
    {
        foreach ($bookings as $booking) {
            $booking->loadMissing(['workerProfile.user', 'staffingRequest.location', 'employer']);

            $this->notifications->send(
                $booking->workerProfile->user,
                NotificationEventKey::WorkerBookingConfirmed,
                'You are booked: '.$booking->staffingRequest->title,
                $booking->employer->name.' confirmed you for '
                    .$booking->scheduled_start->format('D j M').' at '
                    .$booking->scheduled_start->format('H:i').'.',
                route('worker.booking.show', $booking),
                'View shift',
                ['booking_id' => $booking->id],
            );
        }

        $first = $bookings->first();

        if ($first) {
            $this->notifications->send(
                $this->applications->employerRecipients($first->staffingRequest),
                NotificationEventKey::EmployerBookingConfirmed,
                'Team booked for '.$first->staffingRequest->title,
                $bookings->count().' '.Str::plural('worker', $bookings->count())
                    .' confirmed on '.$first->staffingRequest->reference.'.',
                route('employer.bookings.confirmed', $first->staffingRequest),
                'View booking',
            );
        }
    }

    public function cancel(Booking $booking, User $actor, string $reason): Booking
    {
        if (! $booking->status->isActive()) {
            throw new RuntimeException('This booking can no longer be cancelled.');
        }

        return DB::transaction(function () use ($booking, $actor, $reason) {
            $from = $booking->status;

            $booking->forceFill([
                'status' => BookingStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancel_reason' => $reason,
            ])->save();

            $booking->attendance?->forceFill(['status' => AttendanceStatus::Missed->value])->save();

            if ($booking->application) {
                $booking->application->forceFill([
                    'status' => ApplicationStatus::Cancelled->value,
                    'status_changed_at' => now(),
                    'status_changed_by' => $actor->id,
                    'status_reason' => $reason,
                ])->save();
            }

            $request = $booking->staffingRequest;
            $filled = $request->bookings()->whereNot('status', BookingStatus::Cancelled->value)->count();

            // The filled count is always true. The status only moves back
            // while the request is still being filled: one cancelled booking
            // never reopens a request that is completed, cancelled, already
            // running or waiting on attendance approval.
            $attributes = ['positions_filled' => $filled];

            if ($request->status->isFilling()) {
                $attributes['status'] = $filled === 0
                    ? StaffingRequestStatus::Matching->value
                    : StaffingRequestStatus::PartiallyFilled->value;
            }

            $request->forceFill($attributes)->save();

            $this->audit->logStatusChange(
                AuditAction::BookingCancelled,
                $booking,
                $from->value,
                BookingStatus::Cancelled->value,
                'Booking '.$booking->reference.' cancelled: '.$reason,
            );

            RecalculateRequestMatches::dispatch($request->id, 'booking_cancelled');

            return $booking;
        });
    }

    private function reference(): string
    {
        do {
            $reference = 'BK-'.now()->format('Y').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        } while (Booking::where('reference', $reference)->exists());

        return $reference;
    }
}
