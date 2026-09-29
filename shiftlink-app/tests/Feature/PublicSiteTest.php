<?php

namespace Tests\Feature;

use App\Enums\ModerationStatus;
use App\Services\Matching\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * The public website. Discovery-first, and never personalised: an anonymous
 * visitor must not receive recommendations, match percentages or a feed.
 */
class PublicSiteTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_the_public_pages_load(): void
    {
        foreach (['/', '/find-work', '/hire-workers', '/how-it-works', '/industries', '/pricing', '/help', '/get-started'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_find_work_is_discovery_first_and_shows_no_listings_before_a_search(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['title' => 'Unique Discovery Marker Role']);

        $response = $this->get('/find-work');

        $response->assertOk();
        $response->assertDontSee('Unique Discovery Marker Role');
    }

    public function test_listings_appear_once_the_visitor_searches(): void
    {
        $employer = $this->employer();
        $this->staffingRequest($employer, ['title' => 'Unique Discovery Marker Role']);

        $this->get('/find-work/results?category=events')
            ->assertOk()
            ->assertSee('Unique Discovery Marker Role');
    }

    public function test_an_anonymous_visitor_never_sees_a_match_percentage(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        app(MatchingService::class)->recalculateForRequest($request, 'test');

        foreach (['/', '/find-work', '/find-work/results?category=events', '/shifts/'.$request->reference] as $path) {
            $body = $this->get($path)->assertOk()->getContent();

            $this->assertStringNotContainsString('% match', $body);
            $this->assertStringNotContainsString('Recommended for you', $body);
            $this->assertStringNotContainsString('matchpill', $body);
        }
    }

    public function test_a_shift_page_shows_pay_with_its_basis(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, ['pay_amount' => 45000]);

        $this->get('/shifts/'.$request->reference)
            ->assertOk()
            ->assertSee('TZS 45,000')
            ->assertSee('/ shift');
    }

    public function test_an_unpublished_request_is_not_publicly_reachable(): void
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer, [
            'moderation_status' => ModerationStatus::Pending,
            'title' => 'Not Yet Moderated Role',
        ]);

        $this->get('/shifts/'.$request->reference)->assertNotFound();
        $this->get('/find-work/results?category=events')->assertDontSee('Not Yet Moderated Role');
    }

    public function test_every_search_filter_combination_returns_a_page(): void
    {
        $employer = $this->employer();
        $this->staffingRequest($employer);

        $queries = [
            '', '?q=event', '?q=zzzz-nothing-matches-this',
            '?category=events', '?location=dar-es-salaam', '?work_type=shift-based',
            '?pay_basis=per_hour', '?pay_min=1000&pay_max=100000',
            '?q=event&category=events&location=dar-es-salaam&work_type=shift-based&pay_basis=per_shift',
            '?date_from='.now()->toDateString().'&date_to='.now()->addMonth()->toDateString(),
        ];

        foreach ($queries as $query) {
            $this->get('/find-work/results'.$query)
                ->assertOk('Search failed for /find-work/results'.$query);
        }
    }

    public function test_a_search_with_no_matches_shows_the_approved_empty_state(): void
    {
        $employer = $this->employer();
        $this->staffingRequest($employer);

        $this->get('/find-work/results?q=zzzz-nothing-matches-this')
            ->assertOk()
            ->assertSee('No shifts');
    }

    public function test_pricing_never_states_a_currency_amount(): void
    {
        $body = $this->get('/pricing')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression(
            '/TZS\s*[\d,]{3,}/',
            $body,
            'Commercial pricing has not been approved; no TZS amount may appear on the pricing page.'
        );
        $this->assertMatchesRegularExpression('/contact us/i', $body,
            'A plan without an approved price must invite the reader to contact ShiftLink TZ.');
    }

    public function test_the_public_site_offers_only_the_six_approved_work_types(): void
    {
        $body = $this->get('/find-work')->assertOk()->getContent();

        foreach (['Temporary', 'Part-time', 'Casual', 'Shift-based', 'Seasonal', 'Internship'] as $type) {
            $this->assertStringContainsString($type, $body);
        }

        // A permanent work type must not be selectable anywhere.
        $this->assertDoesNotMatchRegularExpression(
            '/<option[^>]*>[^<]*permanent[^<]*<\/option>/i',
            $body,
            'Permanent employment must never be offered as a filter option.'
        );

        // The word may appear only where the site states that permanent work is
        // out of scope, never as something on offer.
        preg_match_all('/[^<>]{0,60}permanent[^<>]{0,60}/i', $body, $mentions);

        foreach ($mentions[0] as $mention) {
            $this->assertMatchesRegularExpression(
                '/\b(no|not|never|only)\b/i',
                $mention,
                'Permanent work may only be mentioned to say it is out of scope: '.trim($mention)
            );
        }
    }

    public function test_the_progressive_web_app_manifest_and_service_worker_are_served(): void
    {
        $this->get('/worker/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('short_name', 'ShiftLink');

        // The service worker is a static file served by the web server.
        $this->assertFileExists(public_path('service-worker.js'));
    }

    public function test_a_signed_out_visitor_is_sent_to_sign_in_for_a_portal_page(): void
    {
        $this->get('/worker')->assertRedirect('/login');
        $this->get('/employer')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }
}
