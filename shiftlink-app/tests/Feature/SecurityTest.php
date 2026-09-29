<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Matching\MatchingService;
use App\Services\Staffing\ApplicationService;
use App\Services\Staffing\BookingService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * Security behaviour required by the Phase 1 scope: horizontal authorisation,
 * CSRF, upload validation, private document access, suspended accounts and
 * what a response is allowed to disclose.
 */
class SecurityTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    // -----------------------------------------------------------------
    // Horizontal privilege escalation
    // -----------------------------------------------------------------

    public function test_employer_a_cannot_open_employer_b_records_by_changing_the_url(): void
    {
        $mine = $this->employer(['name' => 'Company A Ltd']);
        $theirs = $this->employer(['name' => 'Company B Ltd']);

        $theirRequest = $this->staffingRequest($theirs, ['title' => 'Company B Private Role']);
        $worker = $this->worker();

        $application = app(ApplicationService::class)->apply($worker, $theirRequest, null);
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::Shortlisted, $theirs->owner);

        $booking = app(BookingService::class)
            ->confirmTeam($theirRequest, [$application->id], $theirs->owner)
            ->first();

        $paths = [
            '/employer/requests/'.$theirRequest->reference,
            '/employer/requests/'.$theirRequest->reference.'/edit',
            '/employer/requests/'.$theirRequest->reference.'/matches',
            '/employer/requests/'.$theirRequest->reference.'/applications',
            '/employer/requests/'.$theirRequest->reference.'/candidates/'.$worker->id,
            '/employer/bookings/'.$booking->reference,
        ];

        foreach ($paths as $path) {
            $status = $this->actingAs($mine->owner)->get($path)->getStatusCode();

            $this->assertContains($status, [403, 404], 'Cross-company access was allowed at '.$path);
        }
    }

    public function test_employer_a_cannot_act_on_employer_b_records(): void
    {
        $mine = $this->employer();
        $theirs = $this->employer();

        $theirRequest = $this->staffingRequest($theirs);
        $worker = $this->worker();
        $application = app(ApplicationService::class)->apply($worker, $theirRequest, null);

        $this->actingAs($mine->owner)
            ->post('/employer/applications/'.$application->id.'/shortlist')
            ->assertForbidden();

        $this->actingAs($mine->owner)
            ->post('/employer/requests/'.$theirRequest->reference.'/confirm', ['applications' => [$application->id]])
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Applied, $application->fresh()->status);
    }

    public function test_worker_a_cannot_open_worker_b_private_records(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $mine = $this->worker();
        $theirs = $this->worker();

        $application = app(ApplicationService::class)->apply($theirs, $request, null);
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::Shortlisted, $employer->owner);
        $booking = app(BookingService::class)->confirmTeam($request, [$application->id], $employer->owner)->first();

        $theirDocument = $theirs->documents()->firstOrFail();

        $this->actingAs($mine->user)
            ->get('/worker/bookings/'.$booking->reference)
            ->assertForbidden();

        $status = $this->actingAs($mine->user)
            ->get('/worker/documents/'.$theirDocument->id.'/download')
            ->getStatusCode();

        $this->assertContains($status, [403, 404]);
    }

    public function test_worker_a_cannot_withdraw_worker_b_application(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $mine = $this->worker();
        $theirs = $this->worker();

        $application = app(ApplicationService::class)->apply($theirs, $request, null);

        $this->actingAs($mine->user)
            ->post('/worker/applications/'.$application->id.'/withdraw')
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Applied, $application->fresh()->status);
    }

    public function test_a_worker_cannot_check_in_to_someone_elses_booking(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);

        $mine = $this->worker();
        $theirs = $this->worker();

        $application = app(ApplicationService::class)->apply($theirs, $request, null);
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::Shortlisted, $employer->owner);
        $booking = app(BookingService::class)->confirmTeam($request, [$application->id], $employer->owner)->first();

        $this->actingAs($mine->user)
            ->post('/worker/bookings/'.$booking->reference.'/check-in')
            ->assertForbidden();
    }

    public function test_an_employer_cannot_approve_attendance_on_another_companys_booking(): void
    {
        $mine = $this->employer();
        $theirs = $this->employer();

        $request = $this->staffingRequest($theirs);
        $worker = $this->worker();

        $application = app(ApplicationService::class)->apply($worker, $request, null);
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::Shortlisted, $theirs->owner);
        $booking = app(BookingService::class)->confirmTeam($request, [$application->id], $theirs->owner)->first();

        $this->actingAs($mine->owner)
            ->post('/employer/attendance/'.$booking->attendance->id.'/approve', ['approved_hours' => 8])
            ->assertForbidden();
    }

    // -----------------------------------------------------------------
    // Role separation
    // -----------------------------------------------------------------

    public function test_no_worker_or_employer_can_reach_the_admin_audit_log(): void
    {
        $worker = $this->worker();
        $employer = $this->employer();

        foreach ([$worker->user, $employer->owner] as $user) {
            $this->actingAs($user)->get('/admin/audit')->assertForbidden();
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->get('/admin/settings')->assertForbidden();
            $this->actingAs($user)->get('/admin/admin-users')->assertForbidden();
        }
    }

    public function test_an_administrator_cannot_use_the_worker_or_employer_portal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/worker')->assertForbidden();
        $this->actingAs($admin)->get('/employer')->assertForbidden();
    }

    // -----------------------------------------------------------------
    // Invalid identifiers
    // -----------------------------------------------------------------

    public function test_an_invalid_identifier_returns_not_found_rather_than_an_error(): void
    {
        $admin = $this->admin();
        $employer = $this->employer();

        $paths = [
            '/shifts/SR-DOES-NOT-EXIST',
            '/admin/users/999999',
            '/admin/employers/999999',
            '/admin/verifications/999999',
            '/admin/moderation/SR-DOES-NOT-EXIST',
        ];

        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertNotFound();
        }

        $this->actingAs($employer->owner)->get('/employer/requests/SR-DOES-NOT-EXIST')->assertNotFound();
    }

    // -----------------------------------------------------------------
    // CSRF
    // -----------------------------------------------------------------

    public function test_csrf_protection_guards_every_state_changing_web_request(): void
    {
        // The framework deliberately skips token checking inside the test
        // runner, so the middleware is exercised directly instead of relying on
        // a behaviour that is switched off here.
        $middleware = new class(app(), app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $request = Request::create('http://localhost/worker/shifts/SR-TEST/apply', 'POST');
        $request->setLaravelSession(app('session.store'));

        $this->expectException(TokenMismatchException::class);

        $middleware->handle($request, fn () => response('should not be reached'));
    }

    public function test_the_csrf_middleware_is_registered_on_the_web_group(): void
    {
        $groups = app(Kernel::class)->getMiddlewareGroups();

        $this->assertContains(
            PreventRequestForgery::class,
            $groups['web'],
            'Every web request must pass through CSRF protection.'
        );
    }

    public function test_every_form_in_the_application_carries_a_csrf_token(): void
    {
        $employer = $this->employer();
        $worker = $this->worker();
        $admin = $this->admin();

        $pages = [
            [$worker->user, '/worker/profile'], [$worker->user, '/complaints/new'],
            [$employer->owner, '/employer/requests/create'], [$employer->owner, '/employer/company'],
            [$admin, '/admin/settings'], [$admin, '/admin/admin-users'],
            [null, '/login'],
        ];

        foreach ($pages as [$user, $path]) {
            if ($user) {
                $response = $this->actingAs($user)->get($path);
            } else {
                auth()->logout();
                $response = $this->get($path);
            }

            $this->assertSame(200, $response->getStatusCode(), 'Expected 200 at '.$path);
            $body = $response->getContent();

            preg_match_all('/<form\b[^>]*method=["\']post["\'][^>]*>(.*?)<\/form>/is', $body, $forms);

            foreach ($forms[0] as $form) {
                $this->assertStringContainsString(
                    'name="_token"',
                    $form,
                    'A POST form without a CSRF token was rendered on '.$path
                );
            }
        }
    }

    // -----------------------------------------------------------------
    // Private documents
    // -----------------------------------------------------------------

    public function test_a_worker_document_is_never_served_from_the_public_directory(): void
    {
        $worker = $this->worker();
        $document = $worker->documents()->firstOrFail();

        $this->assertStringNotContainsString('public', $document->file_path);
        $this->assertFileDoesNotExist(public_path($document->file_path));
        $this->assertMatchesRegularExpression(
            '~^worker-documents/\d+/[0-9a-f-]{36}\.[a-z0-9]+$~',
            $document->file_path,
            'A document path must be private and randomised.'
        );
    }

    public function test_the_file_path_and_document_number_are_hidden_from_serialisation(): void
    {
        $worker = $this->worker();
        $document = $worker->documents()->firstOrFail();

        $array = $document->toArray();

        $this->assertArrayNotHasKey('file_path', $array);
        $this->assertArrayNotHasKey('reference_number', $array);
    }

    public function test_an_employer_cannot_download_a_worker_document(): void
    {
        $employer = $this->employer();
        $worker = $this->worker();
        $document = $worker->documents()->firstOrFail();

        $status = $this->actingAs($employer->owner)
            ->get('/worker/documents/'.$document->id.'/download')
            ->getStatusCode();

        $this->assertContains($status, [403, 404]);
    }

    // -----------------------------------------------------------------
    // Uploads
    // -----------------------------------------------------------------

    public function test_an_executable_upload_is_rejected(): void
    {
        Storage::fake('local');

        $worker = $this->worker();

        $this->actingAs($worker->user)
            ->post('/worker/documents', [
                'type' => DocumentType::NationalId->value,
                'reference_number' => '19900101-12345-00001-11',
                'document' => UploadedFile::fake()->create('payload.php', 40, 'application/x-httpd-php'),
            ])
            ->assertSessionHasErrors('document');
    }

    public function test_an_oversized_upload_is_rejected(): void
    {
        Storage::fake('local');

        $worker = $this->worker();
        $maxKb = (int) config('shiftlink.uploads.documents.max_kb');

        $this->actingAs($worker->user)
            ->post('/worker/documents', [
                'type' => DocumentType::NationalId->value,
                'reference_number' => '19900101-12345-00001-11',
                'document' => UploadedFile::fake()->create('huge.pdf', $maxKb + 512, 'application/pdf'),
            ])
            ->assertSessionHasErrors('document');
    }

    public function test_an_accepted_upload_is_stored_privately_under_a_random_name(): void
    {
        Storage::fake('local');

        $worker = $this->worker();

        $this->actingAs($worker->user)->post('/worker/documents', [
            'type' => DocumentType::Cv->value,
            'reference_number' => '123456789',
            'document' => UploadedFile::fake()->create('cv.pdf', 60, 'application/pdf'),
        ])->assertRedirect();

        $document = $worker->documents()
            ->where('type', DocumentType::Cv->value)
            ->firstOrFail();

        $this->assertStringNotContainsString('cv.pdf', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
    }

    // -----------------------------------------------------------------
    // Accounts
    // -----------------------------------------------------------------

    public function test_a_password_is_stored_only_as_a_hash(): void
    {
        $worker = $this->worker(['password' => 'a-known-password']);

        $stored = User::find($worker->user_id)->getAuthPassword();

        $this->assertNotSame('a-known-password', $stored);
        $this->assertTrue(Hash::check('a-known-password', $stored));
        $this->assertArrayNotHasKey('password', $worker->user->toArray());
    }

    public function test_a_suspended_account_cannot_use_the_platform(): void
    {
        $worker = $this->worker();

        $worker->user->forceFill([
            'status' => UserStatus::Suspended->value,
            'suspension_reason' => 'Under review.',
            'suspended_at' => now(),
        ])->save();

        $this->actingAs($worker->user->fresh())
            ->get('/worker')
            ->assertRedirect(route('auth.login'));

        $this->assertGuest();
    }

    public function test_sign_in_fails_with_the_wrong_password_and_says_nothing_useful(): void
    {
        $worker = $this->worker(['password' => 'correct-horse']);

        $response = $this->post('/login', [
            'identifier' => $worker->user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();

        $errors = session('errors')->all();

        foreach ($errors as $message) {
            $this->assertStringNotContainsStringIgnoringCase('no account', $message);
            $this->assertStringNotContainsStringIgnoringCase('does not exist', $message);
        }
    }

    public function test_a_post_login_redirect_cannot_leave_the_site(): void
    {
        config(['app.url' => 'https://shiftlink.test']);

        $worker = $this->worker(['password' => 'correct-horse']);
        $home = route($worker->user->role->homeRoute());

        $offSite = [
            // Shares a prefix with APP_URL, but is a different host entirely.
            'https://shiftlink.test.attacker.example/steal',
            'https://attacker.example/steal',
            // Protocol relative: a browser reads this as another origin.
            '//attacker.example/steal',
            // Same host, downgraded scheme.
            'http://shiftlink.test/worker',
        ];

        foreach ($offSite as $target) {
            $this->post('/login', [
                'identifier' => $worker->user->email,
                'password' => 'correct-horse',
                'redirect' => $target,
            ])->assertRedirect($home);

            $this->post('/logout');
        }
    }

    public function test_a_post_login_redirect_inside_this_site_is_still_honoured(): void
    {
        config(['app.url' => 'https://shiftlink.test']);

        $worker = $this->worker(['password' => 'correct-horse']);

        $this->post('/login', [
            'identifier' => $worker->user->email,
            'password' => 'correct-horse',
            'redirect' => '/worker/earnings',
        ])->assertRedirect('/worker/earnings');

        $this->post('/logout');

        $this->post('/login', [
            'identifier' => $worker->user->email,
            'password' => 'correct-horse',
            'redirect' => 'https://shiftlink.test/worker/earnings',
        ])->assertRedirect('https://shiftlink.test/worker/earnings');
    }

    public function test_the_otp_throttle_counts_each_destination_separately(): void
    {
        // Three attempts a minute for one destination, and a different
        // address is not punished for them.
        foreach (range(1, 3) as $attempt) {
            $this->post('/forgot-password', ['email' => 'first@example.test'])
                ->assertStatus(302);
        }

        $this->post('/forgot-password', ['email' => 'first@example.test'])
            ->assertStatus(429);

        $this->post('/forgot-password', ['email' => 'second@example.test'])
            ->assertStatus(302);
    }

    // -----------------------------------------------------------------
    // Disclosure
    // -----------------------------------------------------------------

    public function test_no_page_discloses_a_secret_or_a_server_path(): void
    {
        $admin = $this->admin();
        $employer = $this->employer();
        $worker = $this->worker();

        $pages = [
            [$admin, '/admin'], [$admin, '/admin/status'], [$admin, '/admin/settings'],
            [$employer->owner, '/employer'], [$worker->user, '/worker'], [null, '/'],
        ];

        foreach ($pages as [$user, $path]) {
            if ($user) {
                $response = $this->actingAs($user)->get($path);
            } else {
                auth()->logout();
                $response = $this->get($path);
            }

            $this->assertSame(200, $response->getStatusCode(), 'Expected 200 at '.$path);
            $body = $response->getContent();

            $this->assertStringNotContainsString(config('app.key'), $body);
            $this->assertStringNotContainsString('SQLSTATE', $body);
            $this->assertStringNotContainsString(base_path(), $body);
            $this->assertStringNotContainsString('DB_PASSWORD', $body);
            $this->assertStringNotContainsString('$2y$', $body);
        }
    }

    public function test_every_error_page_is_branded_and_discloses_nothing(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view('errors.'.$code)->render();

            $this->assertStringContainsString('Error '.$code, $html);
            $this->assertStringContainsString('ShiftLink', $html);

            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString(base_path(), $html);
            $this->assertStringNotContainsString('Stack trace', $html);
            $this->assertStringNotContainsString('vendor/laravel', $html);
        }
    }

    public function test_an_unknown_url_returns_the_branded_not_found_page(): void
    {
        $this->get('/definitely-not-a-real-page')
            ->assertNotFound()
            ->assertSee('That page could not be found');
    }

    public function test_a_public_shift_page_does_not_disclose_worker_identities(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        app(MatchingService::class)->recalculateForRequest($request, 'test');
        app(ApplicationService::class)->apply($worker, $request, 'Available.');

        $body = $this->get('/shifts/'.$request->reference)->assertOk()->getContent();

        $this->assertStringNotContainsString($worker->user->name, $body);
        $this->assertStringNotContainsString((string) $worker->user->phone, $body);
        $this->assertStringNotContainsString((string) $worker->user->email, $body);
    }
}
