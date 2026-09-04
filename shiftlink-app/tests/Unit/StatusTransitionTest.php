<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\BookingStatus;
use App\Enums\StaffingRequestStatus;
use Tests\TestCase;

/**
 * Status machines. A record must never be able to skip a step, and a final
 * state must stay final.
 */
class StatusTransitionTest extends TestCase
{
    public function test_an_application_follows_the_approved_path(): void
    {
        $this->assertTrue(ApplicationStatus::Applied->canTransitionTo(ApplicationStatus::Shortlisted));
        $this->assertTrue(ApplicationStatus::Shortlisted->canTransitionTo(ApplicationStatus::Confirmed));
        $this->assertTrue(ApplicationStatus::Applied->canTransitionTo(ApplicationStatus::NotSelected));
    }

    public function test_an_application_cannot_be_confirmed_without_being_shortlisted(): void
    {
        $this->assertFalse(ApplicationStatus::Applied->canTransitionTo(ApplicationStatus::Confirmed));
        $this->assertFalse(ApplicationStatus::UnderReview->canTransitionTo(ApplicationStatus::Confirmed));
    }

    public function test_a_closed_application_cannot_be_reopened(): void
    {
        foreach ([ApplicationStatus::NotSelected, ApplicationStatus::Withdrawn, ApplicationStatus::Cancelled] as $final) {
            $this->assertSame([], $final->allowedNext(), $final->value.' must be final');

            foreach (ApplicationStatus::cases() as $target) {
                $this->assertFalse($final->canTransitionTo($target));
            }
        }
    }

    public function test_a_booking_follows_the_approved_path(): void
    {
        $this->assertTrue(BookingStatus::Confirmed->canTransitionTo(BookingStatus::InProgress));
        $this->assertTrue(BookingStatus::InProgress->canTransitionTo(BookingStatus::AwaitingApproval));
        $this->assertTrue(BookingStatus::AwaitingApproval->canTransitionTo(BookingStatus::Completed));
    }

    public function test_a_booking_cannot_jump_straight_to_completed(): void
    {
        $this->assertFalse(BookingStatus::Confirmed->canTransitionTo(BookingStatus::Completed));
        $this->assertFalse(BookingStatus::InProgress->canTransitionTo(BookingStatus::Completed));
    }

    public function test_a_completed_or_cancelled_booking_is_final(): void
    {
        $this->assertSame([], BookingStatus::Completed->allowedNext());
        $this->assertSame([], BookingStatus::Cancelled->allowedNext());
        $this->assertSame([], BookingStatus::NoShow->allowedNext());
    }

    public function test_attendance_must_be_checked_in_before_it_can_be_checked_out(): void
    {
        $this->assertTrue(AttendanceStatus::Scheduled->canTransitionTo(AttendanceStatus::CheckedIn));
        $this->assertTrue(AttendanceStatus::CheckedIn->canTransitionTo(AttendanceStatus::CheckedOut));
        $this->assertFalse(AttendanceStatus::Scheduled->canTransitionTo(AttendanceStatus::CheckedOut));
        $this->assertFalse(AttendanceStatus::Scheduled->canTransitionTo(AttendanceStatus::Approved));
        $this->assertFalse(AttendanceStatus::CheckedIn->canTransitionTo(AttendanceStatus::Approved));
    }

    public function test_approved_attendance_is_final(): void
    {
        $this->assertSame([], AttendanceStatus::Approved->allowedNext());

        foreach (AttendanceStatus::cases() as $target) {
            $this->assertFalse(AttendanceStatus::Approved->canTransitionTo($target));
        }
    }

    public function test_a_correction_can_be_requested_and_then_approved(): void
    {
        $this->assertTrue(AttendanceStatus::CheckedOut->canTransitionTo(AttendanceStatus::CorrectionRequested));
        $this->assertTrue(AttendanceStatus::CorrectionRequested->canTransitionTo(AttendanceStatus::Approved));
    }

    public function test_a_staffing_request_cannot_be_published_without_moderation(): void
    {
        $this->assertTrue(StaffingRequestStatus::Draft->canTransitionTo(StaffingRequestStatus::PendingModeration));
        $this->assertTrue(StaffingRequestStatus::PendingModeration->canTransitionTo(StaffingRequestStatus::Requested));
        $this->assertFalse(StaffingRequestStatus::Draft->canTransitionTo(StaffingRequestStatus::Requested));
        $this->assertFalse(StaffingRequestStatus::Draft->canTransitionTo(StaffingRequestStatus::FullyBooked));
    }

    public function test_a_completed_or_rejected_request_is_final(): void
    {
        $this->assertSame([], StaffingRequestStatus::Completed->allowedNext());
        $this->assertSame([], StaffingRequestStatus::Cancelled->allowedNext());
        $this->assertSame([], StaffingRequestStatus::Rejected->allowedNext());
    }

    public function test_no_status_can_transition_to_itself(): void
    {
        foreach (ApplicationStatus::cases() as $status) {
            $this->assertFalse($status->canTransitionTo($status));
        }

        foreach (BookingStatus::cases() as $status) {
            $this->assertFalse($status->canTransitionTo($status));
        }

        foreach (AttendanceStatus::cases() as $status) {
            $this->assertFalse($status->canTransitionTo($status));
        }
    }
}
