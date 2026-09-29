<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\DocumentType;
use App\Enums\EarningStatus;
use App\Enums\EmployerStatus;
use App\Enums\ModerationStatus;
use App\Enums\PayBasis;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\EarningRecord;
use App\Models\EmployerCostRecord;
use App\Models\MatchingScore;
use App\Models\MatchingScoreHistory;
use App\Models\Skill;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerAvailability;
use App\Models\WorkerProfile;
use App\Services\Matching\MatchingService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Phase 1 acceptance: the whole lifecycle driven through the application's own
 * HTTP endpoints, with no manual database editing at any point.
 *
 * Register → verify → post → moderate → match → apply → shortlist → confirm →
 * check in → check out → approve attendance → earnings and cost recorded →
 * mutual ratings → audit trail.
 */
class LifecycleAcceptanceTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    public function test_the_full_shift_lifecycle_works_end_to_end(): void
    {
        $this->seedReference();
        Storage::fake('local');

        $admin = $this->admin();

        // ---------------------------------------------------------------
        // 1. A worker registers
        // ---------------------------------------------------------------
        $this->post('/register/worker', [
            'name' => 'Amina Hassan',
            'phone' => '0713111222',
            'email' => 'amina.hassan@example.test',
            'password' => 'a-strong-password-1',
            'password_confirmation' => 'a-strong-password-1',
            'terms' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $workerUser = User::where('email', 'amina.hassan@example.test')->firstOrFail();

        $this->assertSame('+255713111222', $workerUser->phone, 'The phone number must be normalised on registration.');
        $this->assertNotSame('a-strong-password-1', $workerUser->getAuthPassword());

        $profile = WorkerProfile::where('user_id', $workerUser->id)->firstOrFail();

        // ---------------------------------------------------------------
        // 2. The worker completes their profile
        // ---------------------------------------------------------------
        $this->actingAs($workerUser)->put('/worker/profile', [
            'name' => 'Amina Hassan',
            'headline' => 'Event steward and registration desk assistant',
            'bio' => 'Four years of event work across Dar es Salaam.',
            'location_id' => $this->location()->id,
            'area' => 'Masaki',
            'max_travel_km' => 25,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $skillIds = Skill::where('work_category_id', $this->category()->id)
            ->limit(4)->pluck('id')->all();

        $this->actingAs($workerUser)->put('/worker/skills', [
            'skills' => $skillIds,
            'total_experience_months' => 48,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($workerUser)->post('/worker/availability', [
            'kind' => WorkerAvailability::KIND_RECURRING,
            'days' => [0, 1, 2, 3, 4, 5, 6],
            'start_time' => '06:00',
            'end_time' => '23:59',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($workerUser)->post('/worker/documents', [
            'type' => DocumentType::NationalId->value,
            'reference_number' => '19900101-12345-00001-11',
            'document' => UploadedFile::fake()->create('national-id.pdf', 90, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($workerUser)->post('/worker/documents/submit')->assertSessionHasNoErrors()->assertRedirect();

        $profile = $profile->fresh();
        $this->assertSame(VerificationStatus::Pending, $profile->verification_status);
        $this->assertTrue($profile->isMatchReady(), 'A completed profile must be ready for matching.');

        // ---------------------------------------------------------------
        // 3. An administrator verifies the worker
        // ---------------------------------------------------------------
        $this->actingAs($admin)->post('/admin/verifications/'.$profile->id.'/decide', [
            'decision' => 'approve',
            'reason' => 'National ID confirmed.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $profile = $profile->fresh();
        $this->assertSame(VerificationStatus::Verified, $profile->verification_status);
        $this->assertTrue($profile->hasVerifiedIdentity());

        // ---------------------------------------------------------------
        // 4. A company registers and is approved
        // ---------------------------------------------------------------
        $employer = $this->employer(['name' => 'Acceptance Events Ltd'], EmployerStatus::Pending);

        $this->actingAs($employer->owner)->get('/employer/requests/create')->assertRedirect();

        $this->actingAs($admin)->post('/admin/employers/'.$employer->id.'/decide', [
            'decision' => 'approve',
            'notes' => 'Registration confirmed.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertTrue($employer->fresh()->isApproved());

        // ---------------------------------------------------------------
        // 5. The company posts a staffing request and submits it
        // ---------------------------------------------------------------
        $this->actingAs($employer->owner)->post('/employer/requests', [
            'title' => 'Corporate Function Steward',
            'work_category_id' => $this->category()->id,
            'work_type_id' => $this->workType()->id,
            'description' => 'Steward a corporate evening function: welcome guests, direct them to seating, assist the catering team and help clear the venue at the end of the night.',
            'location_id' => $this->location()->id,
            'area' => 'Masaki',
            'work_date' => now()->addDays(4)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '22:00',
            'headcount' => 1,
            'pay_amount' => 6000,
            'pay_basis' => PayBasis::PerHour->value,
            'min_experience_months' => 12,
            'skills_required' => array_slice($skillIds, 0, 2),
            'skills_preferred' => array_slice($skillIds, 2),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $request = StaffingRequest::where('title', 'Corporate Function Steward')->firstOrFail();

        $this->actingAs($employer->owner)
            ->post('/employer/requests/'.$request->reference.'/submit')
            ->assertRedirect();

        $request = $request->fresh();
        $this->assertNotNull($request->submitted_at);
        $this->assertFalse($request->isPublished(), 'A request must not be public before moderation.');
        $this->get('/shifts/'.$request->reference)->assertNotFound();

        // ---------------------------------------------------------------
        // 6. An administrator moderates and publishes it
        // ---------------------------------------------------------------
        $this->actingAs($admin)->post('/admin/moderation/'.$request->reference.'/decide', [
            'decision' => ModerationStatus::Approved->value,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $request = $request->fresh();
        $this->assertTrue($request->isPublished());
        $this->get('/shifts/'.$request->reference)->assertOk()->assertSee('/ hour');

        // ---------------------------------------------------------------
        // 7. Matching produces an explainable score
        // ---------------------------------------------------------------
        app(MatchingService::class)->recalculateForRequest($request, 'acceptance_test');

        $score = MatchingScore::where('staffing_request_id', $request->id)
            ->where('worker_profile_id', $profile->id)
            ->firstOrFail();

        $this->assertGreaterThan(config('shiftlink.matching.recommendation_threshold'), $score->total_score);
        $this->assertEqualsWithDelta(
            array_sum(array_column($score->factors(), 'score')),
            $score->total_score,
            0.01
        );
        $this->assertNotEmpty($score->reasons());

        $this->assertSame(
            1,
            app(MatchingService::class)->recommendationsFor($profile->fresh())->count(),
            'The verified, complete worker must be recommended this shift.'
        );

        // ---------------------------------------------------------------
        // 8. The worker applies
        // ---------------------------------------------------------------
        $this->actingAs($workerUser)->post('/worker/shifts/'.$request->reference.'/apply', [
            'cover_note' => 'I have stewarded corporate functions in Masaki before.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $application = Application::where('worker_profile_id', $profile->id)->firstOrFail();

        $this->assertSame(ApplicationStatus::Applied, $application->status);
        $this->assertNotNull($application->match_score, 'The score at the time of applying must be recorded.');

        // ---------------------------------------------------------------
        // 9. The employer shortlists and confirms
        // ---------------------------------------------------------------
        $this->actingAs($employer->owner)
            ->post('/employer/applications/'.$application->id.'/shortlist')
            ->assertRedirect();

        $this->actingAs($employer->owner)
            ->post('/employer/requests/'.$request->reference.'/confirm', [
                'applications' => [$application->id],
                'instructions' => 'Report to the events supervisor at the main entrance.',
            ])
            ->assertRedirect();

        $booking = Booking::where('worker_profile_id', $profile->id)->firstOrFail();

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(ApplicationStatus::Confirmed, $application->fresh()->status);
        $this->assertSame(1, (int) $request->fresh()->positions_filled);
        $this->assertSame(6000, (int) $booking->pay_amount);
        $this->assertSame(PayBasis::PerHour, $booking->pay_basis);
        $this->assertNotNull($booking->attendance);
        $this->assertSame(AttendanceStatus::Scheduled, $booking->attendance->status);

        // ---------------------------------------------------------------
        // 10. The shift is worked. Time travel puts it in the past so the
        //     platform's own check-in and check-out endpoints can run.
        // ---------------------------------------------------------------
        $this->travelTo($booking->scheduled_start->copy()->addMinutes(2));

        $this->actingAs($workerUser)
            ->post('/worker/bookings/'.$booking->reference.'/check-in', ['note' => 'Arrived on site.'])
            ->assertRedirect();

        $this->assertSame(AttendanceStatus::CheckedIn, $booking->fresh()->attendance->status);
        $this->assertSame(BookingStatus::InProgress, $booking->fresh()->status);

        $this->travelTo($booking->scheduled_end->copy()->addMinutes(8));

        $this->actingAs($workerUser)
            ->post('/worker/bookings/'.$booking->reference.'/check-out', [
                'break_minutes' => 30,
                'note' => 'Venue cleared and handed over.',
            ])
            ->assertRedirect();

        $record = $booking->fresh()->attendance;

        $this->assertContains($record->status, [AttendanceStatus::CheckedOut, AttendanceStatus::PendingApproval]);
        $this->assertNotNull($record->checked_in_at);
        $this->assertNotNull($record->checked_out_at);
        $this->assertGreaterThan(0, (float) $record->recorded_hours);

        // ---------------------------------------------------------------
        // 11. The employer approves the attendance
        // ---------------------------------------------------------------
        $approvedHours = round((float) $record->recorded_hours, 2);

        $this->actingAs($employer->owner)
            ->post('/employer/attendance/'.$record->id.'/approve', [
                'approved_hours' => $approvedHours,
                'notes' => 'Times confirmed against the site log.',
            ])
            ->assertRedirect();

        $record = $record->fresh();

        $this->assertSame(AttendanceStatus::Approved, $record->status);
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);

        // ---------------------------------------------------------------
        // 12. Earnings and cost are recorded from one calculation
        // ---------------------------------------------------------------
        $earning = EarningRecord::where('worker_profile_id', $profile->id)->firstOrFail();
        $cost = EmployerCostRecord::where('employer_id', $employer->id)->firstOrFail();

        $expected = Money::shiftValue(6000, PayBasis::PerHour, $approvedHours);

        $this->assertSame($expected, (int) $earning->gross_amount);
        $this->assertSame($expected, (int) $cost->amount);
        $this->assertSame(PayBasis::PerHour, $earning->pay_basis);
        $this->assertGreaterThan(0, $expected);

        // Phase 1 tracks; it never claims to have paid.
        $this->assertNotSame(EarningStatus::Paid, $earning->status);

        $this->actingAs($workerUser)
            ->get('/worker/earnings')
            ->assertOk()
            ->assertSee(number_format($expected));

        $this->actingAs($employer->owner)
            ->get('/employer/costs')
            ->assertOk()
            ->assertSee(number_format($expected));

        // ---------------------------------------------------------------
        // 13. Both sides rate each other
        // ---------------------------------------------------------------
        $this->actingAs($employer->owner)->post('/employer/bookings/'.$booking->reference.'/rate', [
            'score' => 5,
            'comment' => 'Punctual, presentable and calm with guests.',
            'would_work_again' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($workerUser)->post('/worker/bookings/'.$booking->reference.'/rate', [
            'score' => 5,
            'comment' => 'Clear instructions and a well-run site.',
            'would_work_again' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $profile = $profile->fresh();

        $this->assertSame(1, (int) $profile->rating_count);
        $this->assertEqualsWithDelta(5.0, (float) $profile->rating_average, 0.01);
        $this->assertSame(1, (int) $profile->shifts_completed);

        // ---------------------------------------------------------------
        // 14. Everything that mattered is in the audit trail
        // ---------------------------------------------------------------
        $actions = AuditLog::pluck('action')->unique()->values()->all();

        foreach ([
            AuditAction::WorkerVerificationApproved,
            AuditAction::EmployerApproved,
            AuditAction::RequestCreated,
            AuditAction::RequestModerated,
            AuditAction::BookingCreated,
            AuditAction::AttendanceApproved,
            AuditAction::RatingSubmitted,
        ] as $expectedAction) {
            $this->assertContains($expectedAction, $actions, 'Missing audit entry: '.$expectedAction);
        }

        // ---------------------------------------------------------------
        // 15. The administrator can still explain the score afterwards
        // ---------------------------------------------------------------
        $history = MatchingScoreHistory::where('worker_profile_id', $profile->id)->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/matching/history/'.$history->id)
            ->assertOk()
            ->assertSee('Factor breakdown')
            ->assertSee('Recorded reasons');
    }
}
