<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\BookingStatus;
use App\Enums\EmployerStatus;
use App\Enums\EmployerTeamRole;
use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Enums\StaffingRequestStatus;
use App\Models\AttendanceRecord;
use App\Models\Booking;
use App\Models\EarningRecord;
use App\Models\StaffingRequest;
use App\Services\Attendance\AttendanceService;
use App\Services\Matching\MatchingService;
use App\Services\Staffing\ApplicationService;
use App\Services\Staffing\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

class EmployerPortalTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_an_employer_reaches_every_portal_screen(): void
    {
        $employer = $this->employer();
        $this->staffingRequest($employer);

        $paths = [
            '/employer', '/employer/requests', '/employer/requests/create',
            '/employer/matches', '/employer/applications', '/employer/bookings',
            '/employer/attendance', '/employer/messages', '/employer/talent',
            '/employer/reports', '/employer/costs', '/employer/company',
            '/employer/branches', '/employer/team', '/employer/ratings',
            '/employer/notifications', '/complaints/new',
        ];

        foreach ($paths as $path) {
            $this->actingAs($employer->owner)->get($path)->assertOk();
        }
    }

    public function test_an_employer_can_create_and_submit_a_staffing_request(): void
    {
        $employer = $this->employer();

        $this->actingAs($employer->owner)->post('/employer/requests', [
            'title' => 'Conference Registration Helper',
            'work_category_id' => $this->category()->id,
            'work_type_id' => $this->workType()->id,
            'description' => 'Staff the registration desk for a one-day conference, checking delegates in and issuing badges.',
            'location_id' => $this->location()->id,
            'area' => 'Mlimani City',
            'work_date' => now()->addDays(9)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '15:00',
            'headcount' => 3,
            'pay_amount' => 6000,
            'pay_basis' => PayBasis::PerHour->value,
            'min_experience_months' => 6,
        ])->assertRedirect();

        $request = StaffingRequest::where('title', 'Conference Registration Helper')->first();

        $this->assertNotNull($request);
        $this->assertSame($employer->id, $request->employer_id);
        $this->assertSame(PayBasis::PerHour, $request->pay_basis);
        $this->assertSame(6000, (int) $request->pay_amount);
    }

    public function test_a_request_that_describes_permanent_employment_is_refused(): void
    {
        $employer = $this->employer();

        $this->actingAs($employer->owner)->post('/employer/requests', [
            'title' => 'Warehouse Supervisor — permanent position',
            'work_category_id' => $this->category()->id,
            'work_type_id' => $this->workType()->id,
            'description' => 'A permanent position with a monthly salary and pension after probation.',
            'location_id' => $this->location()->id,
            'work_date' => now()->addDays(9)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '17:00',
            'headcount' => 1,
            'pay_amount' => 900000,
            'pay_basis' => PayBasis::PerShift->value,
        ]);

        $this->assertSame(0, StaffingRequest::where('employer_id', $employer->id)->count());
    }

    public function test_an_unapproved_company_cannot_publish_a_request(): void
    {
        $employer = $this->employer([], EmployerStatus::Pending);

        $this->actingAs($employer->owner)
            ->get('/employer/requests/create')
            ->assertRedirect();

        $this->actingAs($employer->owner)->post('/employer/requests', [
            'title' => 'Event Support Assistant',
            'work_category_id' => $this->category()->id,
            'work_type_id' => $this->workType()->id,
            'description' => 'Support a corporate function for one evening in Masaki.',
            'location_id' => $this->location()->id,
            'work_date' => now()->addDays(6)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '22:00',
            'headcount' => 2,
            'pay_amount' => 45000,
            'pay_basis' => PayBasis::PerShift->value,
        ]);

        $this->assertSame(0, StaffingRequest::count());
    }

    public function test_an_employer_sees_candidates_with_a_match_score_and_its_reasons(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.7, 'rating_count' => 11]);

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        $this->actingAs($employer->owner)
            ->get('/employer/requests/'.$request->reference.'/matches')
            ->assertOk()
            ->assertSee($worker->user->name)
            ->assertSee('score-ring', false)
            ->assertSee('Skills 30/30', false);
    }

    public function test_an_employer_never_sees_a_workers_document_number(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        $document = $worker->documents()->first();

        $body = $this->actingAs($employer->owner)
            ->get('/employer/requests/'.$request->reference.'/candidates/'.$worker->id)
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString($document->reference_number, $body);
        $this->assertStringNotContainsString($document->file_path, $body);
        $this->assertStringContainsString('Verified', $body);
    }

    public function test_an_employer_can_shortlist_and_confirm_a_worker(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);
        $worker = $this->worker();

        $application = app(ApplicationService::class)->apply($worker, $request, 'Available.');

        $this->actingAs($employer->owner)
            ->post('/employer/applications/'.$application->id.'/shortlist')
            ->assertRedirect();

        $this->assertSame(ApplicationStatus::Shortlisted, $application->fresh()->status);

        $this->actingAs($employer->owner)
            ->post('/employer/requests/'.$request->reference.'/confirm', [
                'applications' => [$application->id],
                'instructions' => 'Report to the site supervisor at the main entrance.',
            ])
            ->assertRedirect();

        $booking = Booking::where('worker_profile_id', $worker->id)->first();

        $this->assertNotNull($booking);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(ApplicationStatus::Confirmed, $application->fresh()->status);
        $this->assertNotNull($booking->attendance, 'Confirming a booking must create its attendance record.');
    }

    public function test_cancelling_a_booking_does_not_reopen_a_completed_request(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 2]);

        $booking = $this->confirmedBooking($employer, $request, $this->worker());

        // The request has since run its course.
        $request->forceFill(['status' => StaffingRequestStatus::Completed->value])->save();

        app(BookingService::class)->cancel($booking, $employer->owner, 'Client cancelled the event.');

        $request->refresh();

        $this->assertSame(
            StaffingRequestStatus::Completed,
            $request->status,
            'A cancelled booking must not drag a completed request back into matching.',
        );

        // The headcount is still corrected, because that number is simply true.
        $this->assertSame(0, $request->positions_filled);
    }

    public function test_cancelling_the_last_booking_returns_a_live_request_to_matching(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);

        $booking = $this->confirmedBooking($employer, $request, $this->worker());

        $this->assertSame(StaffingRequestStatus::FullyBooked, $request->fresh()->status);

        app(BookingService::class)->cancel($booking, $employer->owner, 'Worker withdrew.');

        $request->refresh();

        $this->assertSame(StaffingRequestStatus::Matching, $request->status);
        $this->assertSame(0, $request->positions_filled);
    }

    public function test_a_second_approval_of_the_same_attendance_cannot_count_the_shift_twice(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);
        $worker = $this->worker();

        $booking = $this->confirmedBooking($employer, $request, $worker);
        $attendance = app(AttendanceService::class);

        $attendance->checkIn($booking->fresh(), $worker->user);
        $attendance->checkOut($booking->fresh(), $worker->user);

        // What a second, concurrent request would be holding: the row as it
        // looked before the first approval committed.
        $stale = AttendanceRecord::find($booking->attendance->id);

        $attendance->approve($booking->fresh()->attendance, $employer->owner, 8.0);

        try {
            $attendance->approve($stale, $employer->owner, 8.0);
            $this->fail('A second approval of the same attendance must be refused.');
        } catch (RuntimeException) {
            // Expected: the locked re-read sees the record is already final.
        }

        $this->assertSame(1, EarningRecord::where('booking_id', $booking->id)->count());
        $this->assertSame(1, $worker->fresh()->shifts_completed);
    }

    /** Confirms one worker onto a request and returns the booking. */
    private function confirmedBooking($employer, $request, $worker): Booking
    {
        $application = app(ApplicationService::class)->apply($worker, $request, null);

        return app(BookingService::class)
            ->confirmTeam($request->fresh(), [$application->id], $employer->owner)
            ->first();
    }

    public function test_a_booking_records_the_pay_basis_agreed_at_the_time(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['pay_amount' => 6000, 'pay_basis' => PayBasis::PerHour]);
        $worker = $this->worker();

        $application = app(ApplicationService::class)->apply($worker, $request, null);
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::Shortlisted, $employer->owner);

        $this->actingAs($employer->owner)->post('/employer/requests/'.$request->reference.'/confirm', [
            'applications' => [$application->id],
        ]);

        $booking = Booking::where('worker_profile_id', $worker->id)->firstOrFail();

        $this->assertSame(6000, (int) $booking->pay_amount);
        $this->assertSame(PayBasis::PerHour, $booking->pay_basis);
    }

    public function test_an_applicant_can_be_confirmed_without_a_separate_shortlisting_step(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);
        $worker = $this->worker();

        $application = app(ApplicationService::class)->apply($worker, $request, null);

        $this->assertSame(ApplicationStatus::Applied, $application->status);

        $this->actingAs($employer->owner)
            ->post('/employer/requests/'.$request->reference.'/confirm', [
                'applications' => [$application->id],
            ])
            ->assertRedirect();

        $this->assertSame(ApplicationStatus::Confirmed, $application->fresh()->status);
        $this->assertNotNull(Booking::where('worker_profile_id', $worker->id)->first());
    }

    public function test_headcount_cannot_be_exceeded(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['headcount' => 1]);

        $first = app(ApplicationService::class)->apply($this->worker(), $request, null);
        $second = app(ApplicationService::class)->apply($this->worker(), $request, null);

        $this->actingAs($employer->owner)->post('/employer/requests/'.$request->reference.'/confirm', [
            'applications' => [$first->id, $second->id],
        ]);

        $this->assertLessThanOrEqual(1, Booking::where('staffing_request_id', $request->id)->count());
    }

    public function test_a_finance_team_member_cannot_manage_staffing_requests(): void
    {
        $employer = $this->employer();
        $finance = $this->teamMember($employer, EmployerTeamRole::Finance);

        $this->actingAs($finance)->get('/employer/costs')->assertOk();
        $this->actingAs($finance)->get('/employer/requests/create')->assertForbidden();
        $this->actingAs($finance)->get('/employer/team')->assertForbidden();
    }

    public function test_the_cost_screen_never_claims_a_payment_was_made(): void
    {
        $employer = $this->employer();

        $body = $this->actingAs($employer->owner)->get('/employer/costs')->assertOk()->getContent();

        foreach (['Paid automatically', 'Payment sent', 'Payout complete', 'Funds transferred'] as $claim) {
            $this->assertStringNotContainsString($claim, $body);
        }
    }

    public function test_an_employer_cannot_reach_the_worker_or_admin_portal(): void
    {
        $employer = $this->employer();

        $this->actingAs($employer->owner)->get('/worker')->assertForbidden();
        $this->actingAs($employer->owner)->get('/admin')->assertForbidden();
        $this->actingAs($employer->owner)->get('/admin/audit')->assertForbidden();
    }

    public function test_an_employer_only_sees_their_own_requests(): void
    {
        $mine = $this->employer(['name' => 'My Company Ltd']);
        $theirs = $this->employer(['name' => 'Their Company Ltd']);

        $this->staffingRequest($mine, ['title' => 'My Own Request Title']);
        $this->staffingRequest($theirs, ['title' => 'Their Private Request Title']);

        $this->actingAs($mine->owner)
            ->get('/employer/requests')
            ->assertOk()
            ->assertSee('My Own Request Title')
            ->assertDontSee('Their Private Request Title');
    }

    public function test_a_moderated_out_request_is_not_published(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['moderation_status' => ModerationStatus::Rejected]);

        $this->assertFalse($request->isPublished());
        $this->get('/shifts/'.$request->reference)->assertNotFound();
    }
}
