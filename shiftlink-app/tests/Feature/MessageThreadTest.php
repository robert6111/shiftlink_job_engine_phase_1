<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Services\Messaging\ConversationService;
use App\Services\Staffing\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPlatform;
use Tests\TestCase;

/**
 * A thread is never loaded whole. The screen shows the most recent messages
 * and walks back through the older ones, so a long-running conversation
 * cannot put every message it has ever held into one response.
 */
class MessageThreadTest extends TestCase
{
    use BuildsPlatform, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
    }

    public function test_a_long_thread_loads_only_the_most_recent_messages(): void
    {
        $size = (int) config('shiftlink.pagination.messages');

        [$conversation, $worker] = $this->thread($size + 10);

        $response = $this->actingAs($worker->user)
            ->get('/worker/messages/'.$conversation->id)
            ->assertOk();

        $response->assertSee('Message 60');          // the newest
        $response->assertDontSee('Message 1 ');      // beyond the window
        $response->assertSee('View earlier messages');

        $this->assertCount($size, $response->viewData('messages'));
    }

    public function test_the_older_messages_are_still_reachable(): void
    {
        $size = (int) config('shiftlink.pagination.messages');

        [$conversation, $worker] = $this->thread($size + 10);

        $oldest = Message::where('conversation_id', $conversation->id)->orderBy('id')->first();
        $window = $this->actingAs($worker->user)
            ->get('/worker/messages/'.$conversation->id)
            ->viewData('messages');

        $response = $this->actingAs($worker->user)
            ->get('/worker/messages/'.$conversation->id.'?before='.$window->first()->id)
            ->assertOk();

        $response->assertSee('Message 1 ');
        $response->assertSee('Back to the latest messages');

        $this->assertTrue(
            $response->viewData('messages')->contains('id', $oldest->id),
            'Walking back must reach the first message in the thread.',
        );
    }

    /** A conversation carrying $count messages, and the worker in it. */
    private function thread(int $count): array
    {
        $employer = $this->employer();
        $request = $this->staffingRequest($employer);
        $worker = $this->worker();

        app(ApplicationService::class)->apply($worker, $request, null);

        $conversation = app(ConversationService::class)
            ->open($employer, $worker, $employer->owner, $request);

        foreach (range(1, $count) as $n) {
            Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => $employer->owner->id,
                'body' => 'Message '.$n.' about the shift.',
            ]);
        }

        return [$conversation, $worker];
    }
}
