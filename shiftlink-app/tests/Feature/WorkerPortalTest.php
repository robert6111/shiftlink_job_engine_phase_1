<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ModerationStatus;
use App\Enums\VerificationStatus;
use App\Models\Application;
use App\Models\WorkerAvailability;
use App\Services\Matching\MatchingService;
use App\Services\Staffing\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

class WorkerPortalTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_a_worker_reaches_every_portal_screen(): void
    {
        $worker = $this->worker();

        $paths = [
            '/worker', '/worker/profile', '/worker/skills', '/worker/documents',
            '/worker/availability', '/worker/recommended', '/worker/applications',
            '/worker/schedule', '/worker/earnings', '/worker/messages',
            '/worker/notifications', '/worker/ratings', '/worker/account',
            '/complaints/new',
        ];

        foreach ($paths as $path) {
            $this->actingAs($worker->user)->get($path)->assertOk();
        }
    }

    public function test_a_worker_can_apply_for_a_published_shift(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        $this->actingAs($worker->user)
            ->post('/worker/shifts/'.$request->reference.'/apply', [
                'cover_note' => 'I am available and have done this work before.',
            ])
            ->assertRedirect();

        $application = Application::where('worker_profile_id', $worker->id)->first();

        $this->assertNotNull($application);
        $this->assertSame(ApplicationStatus::Applied, $application->status);
        $this->assertSame($request->id, $application->staffing_request_id);
    }

    public function test_applying_leads_to_the_approved_confirmation_screen(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        $response = $this->actingAs($worker->user)
            ->post('/worker/shifts/'.$request->reference.'/apply', ['cover_note' => 'Available.'])
            ->assertRedirect();

        $this->actingAs($worker->user)
            ->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Application submitted')
            ->assertSee('What happens next')
            ->assertSee('Under review');
    }

    public function test_a_worker_cannot_see_another_workers_application_confirmation(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $mine = $this->worker();
        $theirs = $this->worker();

        $application = app(ApplicationService::class)->apply($theirs, $request, null);

        $this->actingAs($mine->user)
            ->get('/worker/applications/'.$application->id.'/submitted')
            ->assertForbidden();
    }

    public function test_a_worker_cannot_apply_twice_for_the_same_shift(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        $this->actingAs($worker->user)->post('/worker/shifts/'.$request->reference.'/apply');
        $this->actingAs($worker->user)->post('/worker/shifts/'.$request->reference.'/apply');

        $this->assertSame(1, Application::where('worker_profile_id', $worker->id)
            ->where('staffing_request_id', $request->id)->count());
    }

    public function test_a_worker_cannot_apply_for_an_unpublished_shift(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, [
            'moderation_status' => ModerationStatus::Pending,
        ]);
        $worker = $this->worker();

        $this->actingAs($worker->user)
            ->post('/worker/shifts/'.$request->reference.'/apply')
            ->assertNotFound();

        $this->assertSame(0, Application::count());
    }

    public function test_recommendations_are_only_produced_for_a_profile_with_enough_data(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $complete = $this->worker();
        $thin = $this->worker();

        // Strip the thin profile back below the matching threshold.
        $thin->skills()->detach();
        WorkerAvailability::where('worker_profile_id', $thin->id)->delete();
        $thin->forceFill(['location_id' => null])->save();
        $thin = $thin->fresh();

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        $this->assertTrue($complete->fresh()->isMatchReady());
        $this->assertFalse($thin->isMatchReady());
        $this->assertNotEmpty($thin->missingProfileRequirements());

        $this->assertSame(0, app(MatchingService::class)->recommendationsFor($thin)->count());
        $this->assertGreaterThan(0, app(MatchingService::class)->recommendationsFor($complete->fresh())->count());
    }

    public function test_the_recommended_screen_explains_what_is_missing_instead_of_showing_scores(): void
    {
        $worker = $this->worker();
        $worker->skills()->detach();
        WorkerAvailability::where('worker_profile_id', $worker->id)->delete();

        $response = $this->actingAs($worker->user)->get('/worker/recommended')->assertOk();

        $response->assertSee('No recommendations yet');
        $response->assertSee('Finish your profile');
        $response->assertDontSee('matchpill', false);
    }

    public function test_a_worker_sees_a_match_percentage_only_once_signed_in(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['rating' => 4.8, 'rating_count' => 10]);

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        $this->get('/shifts/'.$request->reference)
            ->assertOk()
            ->assertDontSee('matchpill', false);

        $this->actingAs($worker->user)
            ->get('/worker/shifts/'.$request->reference)
            ->assertOk()
            ->assertSee('matchpill', false);
    }

    public function test_a_worker_can_update_their_profile(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker->user)->put('/worker/profile', [
            'name' => 'Renamed Worker',
            'headline' => 'Experienced event steward',
            'bio' => 'Five years of event and hospitality work across Dar es Salaam.',
            'location_id' => $this->location()->id,
            'area' => 'Mikocheni',
            'max_travel_km' => 30,
        ])->assertRedirect();

        $worker = $worker->fresh(['user']);

        $this->assertSame('Renamed Worker', $worker->user->name);
        $this->assertSame(30, (int) $worker->max_travel_km);
        $this->assertSame('Mikocheni', $worker->area);
    }

    public function test_a_worker_can_declare_availability(): void
    {
        $worker = $this->worker();
        WorkerAvailability::where('worker_profile_id', $worker->id)->delete();

        $this->actingAs($worker->user)->post('/worker/availability', [
            'kind' => WorkerAvailability::KIND_RECURRING,
            'days' => [1, 2, 3],
            'start_time' => '08:00',
            'end_time' => '18:00',
        ])->assertRedirect();

        $this->assertSame(3, WorkerAvailability::where('worker_profile_id', $worker->id)->count());
    }

    public function test_a_worker_never_sees_another_workers_earnings(): void
    {
        $mine = $this->worker();
        $theirs = $this->worker();

        $body = $this->actingAs($mine->user)->get('/worker/earnings')->assertOk()->getContent();

        $this->assertStringNotContainsString($theirs->user->name, $body);
    }

    public function test_an_unverified_worker_is_told_what_verification_requires(): void
    {
        $worker = $this->worker(['verification' => VerificationStatus::Unverified]);

        $this->actingAs($worker->user)
            ->get('/worker/documents')
            ->assertOk()
            ->assertSee('National ID');
    }

    public function test_a_worker_cannot_reach_the_employer_or_admin_portal(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker->user)->get('/employer')->assertForbidden();
        $this->actingAs($worker->user)->get('/admin')->assertForbidden();
        $this->actingAs($worker->user)->get('/admin/audit')->assertForbidden();
    }
}
