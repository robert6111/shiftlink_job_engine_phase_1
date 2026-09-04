<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\Permission;
use App\Enums\RaterRole;
use App\Models\Booking;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class BookingPolicy
{
    use ScopesEmployerAccess;

    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() && $ability === 'view' ? true : null;
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->isWorker()) {
            return $this->isOwnBooking($user, $booking);
        }

        return $this->allows($user, $booking->employer_id, Permission::ViewBookings)
            && $this->withinBranchScope($user, $booking->staffingRequest?->employer_branch_id);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->allows($user, $booking->employer_id, Permission::ManageBookings)
            && $booking->status->isActive();
    }

    /** Only the booked worker may record their own attendance. */
    public function checkIn(User $user, Booking $booking): bool
    {
        return $this->isOwnBooking($user, $booking)
            && $booking->status === BookingStatus::Confirmed
            && $booking->attendance !== null;
    }

    public function checkOut(User $user, Booking $booking): bool
    {
        return $this->isOwnBooking($user, $booking)
            && $booking->status === BookingStatus::InProgress;
    }

    public function approveAttendance(User $user, Booking $booking): bool
    {
        return $this->allows($user, $booking->employer_id, Permission::ApproveAttendance)
            && $this->withinBranchScope($user, $booking->staffingRequest?->employer_branch_id);
    }

    /** Ratings are only ever tied to a completed booking, one per side. */
    public function rateAsEmployer(User $user, Booking $booking): bool
    {
        return $this->allows($user, $booking->employer_id, Permission::RateWorkers)
            && $booking->status === BookingStatus::Completed
            && $booking->ratings()->where('rater_role', RaterRole::Employer->value)->doesntExist();
    }

    public function rateAsWorker(User $user, Booking $booking): bool
    {
        return $this->isOwnBooking($user, $booking)
            && $booking->status === BookingStatus::Completed
            && $booking->ratings()->where('rater_role', RaterRole::Worker->value)->doesntExist();
    }

    private function isOwnBooking(User $user, Booking $booking): bool
    {
        return $user->isWorker()
            && $user->workerProfile !== null
            && $user->workerProfile->id === $booking->worker_profile_id;
    }
}
