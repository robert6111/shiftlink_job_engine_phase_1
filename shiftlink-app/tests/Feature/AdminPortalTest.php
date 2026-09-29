<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\EmployerStatus;
use App\Enums\ModerationStatus;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\MatchingScoreHistory;
use App\Models\NotificationEvent;
use App\Models\SystemSetting;
use App\Services\Matching\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

class AdminPortalTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_an_administrator_reaches_every_portal_screen(): void
    {
        $admin = $this->admin();
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker(['verification' => VerificationStatus::Pending]);

        app(MatchingService::class)->recalculateForRequest($request, 'test');
        $history = MatchingScoreHistory::firstOrFail();

        $paths = [
            '/admin', '/admin/search?q=a', '/admin/notifications',
            '/admin/verifications', '/admin/verifications/'.$worker->id,
            '/admin/employers', '/admin/employers/'.$employer->id,
            '/admin/moderation', '/admin/moderation/'.$request->reference,
            '/admin/matching/rules', '/admin/matching/history',
            '/admin/matching/history/'.$history->id,
            '/admin/users', '/admin/users/'.$worker->user_id,
            '/admin/complaints', '/admin/reports', '/admin/notification-events',
            '/admin/audit', '/admin/settings', '/admin/admin-users', '/admin/status',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }

    public function test_an_administrator_approves_a_worker_verification_and_it_is_audited(): void
    {
        $admin = $this->admin();
        $worker = $this->worker(['verification' => VerificationStatus::Pending]);

        $this->actingAs($admin)->post('/admin/verifications/'.$worker->id.'/decide', [
            'decision' => 'approve',
            'reason' => 'National ID confirmed against the register.',
        ])->assertRedirect();

        $worker = $worker->fresh();

        $this->assertSame(VerificationStatus::Verified, $worker->verification_status);
        $this->assertNotNull($worker->verified_at);
        $this->assertSame($admin->id, $worker->verified_by);

        $this->assertTrue(
            AuditLog::where('user_id', $admin->id)
                ->where('action', AuditAction::WorkerVerificationApproved)->exists(),
            'An approval must be written to the audit log.'
        );
    }

    public function test_a_rejection_requires_a_reason(): void
    {
        $admin = $this->admin();
        $worker = $this->worker(['verification' => VerificationStatus::Pending]);

        $this->actingAs($admin)
            ->post('/admin/verifications/'.$worker->id.'/decide', ['decision' => 'reject'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(VerificationStatus::Pending, $worker->fresh()->verification_status);
    }

    public function test_an_administrator_approves_a_company_and_it_can_then_post(): void
    {
        $admin = $this->admin();
        $employer = $this->employer([], EmployerStatus::Pending);

        $this->assertFalse($employer->isApproved());

        $this->actingAs($admin)->post('/admin/employers/'.$employer->id.'/decide', [
            'decision' => 'approve',
            'notes' => 'Registration number confirmed.',
        ])->assertRedirect();

        $this->assertTrue($employer->fresh()->isApproved());
        $this->actingAs($employer->owner)->get('/employer/requests/create')->assertOk();
    }

    public function test_moderation_publishes_a_request_and_rejection_keeps_it_hidden(): void
    {
        $admin = $this->admin();
        $employer = $this->employer();

        $approved = $this->staffingRequest($employer, [
            'moderation_status' => ModerationStatus::Pending,
            'title' => 'Approved After Moderation',
        ]);
        $rejected = $this->staffingRequest($employer, [
            'moderation_status' => ModerationStatus::Pending,
            'title' => 'Rejected At Moderation',
        ]);

        $this->actingAs($admin)->post('/admin/moderation/'.$approved->reference.'/decide', [
            'decision' => ModerationStatus::Approved->value,
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/moderation/'.$rejected->reference.'/decide', [
            'decision' => ModerationStatus::Rejected->value,
            'notes' => 'The description describes permanent employment.',
        ])->assertRedirect();

        $this->assertTrue($approved->fresh()->isPublished());
        $this->assertFalse($rejected->fresh()->isPublished());

        $this->get('/shifts/'.$approved->reference)->assertOk();
        $this->get('/shifts/'.$rejected->reference)->assertNotFound();
    }

    public function test_moderation_flags_permanent_employment_wording_for_review(): void
    {
        $admin = $this->admin();
        $employer = $this->employer();

        $request = $this->staffingRequest($employer, [
            'moderation_status' => ModerationStatus::Pending,
            'description' => 'This is a permanent position with a monthly salary once probation ends.',
        ]);

        $this->actingAs($admin)
            ->get('/admin/moderation/'.$request->reference)
            ->assertOk()
            ->assertSee('Permanent-employment wording');
    }

    public function test_an_administrator_can_suspend_and_reinstate_an_account(): void
    {
        $admin = $this->admin();
        $worker = $this->worker();

        $this->actingAs($admin)->post('/admin/users/'.$worker->user_id.'/status', [
            'status' => UserStatus::Suspended->value,
            'reason' => 'Repeated no-shows without notice.',
        ])->assertRedirect();

        $user = $worker->user->fresh();

        $this->assertSame(UserStatus::Suspended, $user->status);
        $this->assertSame('Repeated no-shows without notice.', $user->suspension_reason);
        $this->assertSame($admin->id, $user->suspended_by);

        // A suspended account is signed out on its next request.
        $this->actingAs($user)->get('/worker')->assertRedirect();

        $this->actingAs($admin)->post('/admin/users/'.$worker->user_id.'/status', [
            'status' => UserStatus::Active->value,
        ])->assertRedirect();

        $this->assertSame(UserStatus::Active, $worker->user->fresh()->status);
    }

    public function test_a_restriction_always_requires_a_reason(): void
    {
        $admin = $this->admin();
        $worker = $this->worker();

        $this->actingAs($admin)
            ->post('/admin/users/'.$worker->user_id.'/status', ['status' => UserStatus::Suspended->value])
            ->assertSessionHasErrors('reason');

        $this->assertSame(UserStatus::Active, $worker->user->fresh()->status);
    }

    public function test_an_administrator_cannot_suspend_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users/'.$admin->id.'/status', [
            'status' => UserStatus::Suspended->value,
            'reason' => 'Testing.',
        ]);

        $this->assertSame(UserStatus::Active, $admin->fresh()->status);
    }

    public function test_the_last_active_administrator_cannot_be_deactivated(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        // Leave only one active administrator.
        $this->actingAs($admin)->post('/admin/users/'.$other->id.'/status', [
            'status' => UserStatus::Suspended->value,
            'reason' => 'Left the organisation.',
        ]);

        $this->assertSame(UserStatus::Suspended, $other->fresh()->status);

        // The remaining administrator cannot be removed by the other one either.
        $this->actingAs($other)->post('/admin/users/'.$admin->id.'/status', [
            'status' => UserStatus::Suspended->value,
            'reason' => 'Attempt to leave no administrator.',
        ]);

        $this->assertSame(UserStatus::Active, $admin->fresh()->status);
    }

    public function test_the_matching_rules_screen_shows_the_approved_weights_and_offers_no_editing(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/admin/matching/rules')->assertOk();

        $response->assertSee('30%');
        $response->assertSee('18%');
        $response->assertSee('14%');
        $response->assertSee('10%');
        $response->assertSee('Total 100%');
        $response->assertSee('fixed for Phase 1');

        // No form on the page can change a weight.
        $this->assertStringNotContainsString('name="weights', $response->getContent());
    }

    public function test_the_system_status_screen_does_not_claim_uninstalled_services_work(): void
    {
        config()->set('shiftlink.channels.sms', null);
        config()->set('shiftlink.channels.whatsapp', null);
        config()->set('shiftlink.payments.gateway', null);

        $body = $this->actingAs($this->admin())->get('/admin/status')->assertOk()->getContent();

        foreach (['SMS gateway', 'WhatsApp gateway', 'Payment gateway'] as $service) {
            $this->assertStringContainsString($service, $body);
        }

        $this->assertStringContainsString('Not configured', $body);
        $this->assertStringContainsString('does not move money', $body);
    }

    public function test_a_channel_with_no_provider_cannot_be_switched_on(): void
    {
        config()->set('shiftlink.channels.sms', null);

        $admin = $this->admin();
        $event = NotificationEvent::firstOrFail();

        $this->actingAs($admin)->put('/admin/notification-events/'.$event->key, [
            'is_enabled' => 1,
            'channels' => ['database', 'sms'],
        ])->assertRedirect();

        $this->assertNotContains('sms', $event->fresh()->channels);
        $this->assertContains('database', $event->fresh()->channels);
    }

    public function test_settings_marked_fixed_cannot_be_changed(): void
    {
        $admin = $this->admin();
        $fixed = SystemSetting::where('is_editable', false)->firstOrFail();
        $original = $fixed->value;

        $this->actingAs($admin)->put('/admin/settings', [
            'settings' => [$fixed->key => 'tampered value'],
        ])->assertRedirect();

        $this->assertSame($original, $fixed->fresh()->value);
    }

    public function test_the_audit_log_never_records_a_password_or_a_document_path(): void
    {
        $admin = $this->admin();
        $worker = $this->worker(['verification' => VerificationStatus::Pending]);

        $this->actingAs($admin)->post('/admin/verifications/'.$worker->id.'/decide', [
            'decision' => 'approve',
            'reason' => 'Checked.',
        ]);

        foreach (AuditLog::all() as $entry) {
            $serialised = json_encode([$entry->summary, $entry->before_values, $entry->after_values]);

            $this->assertStringNotContainsString('password', strtolower((string) $serialised));
            $this->assertStringNotContainsString('$2y$', (string) $serialised);
            $this->assertStringNotContainsString('worker-documents/', (string) $serialised);
        }
    }
}
