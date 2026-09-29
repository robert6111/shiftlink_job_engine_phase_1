<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\Conversation;
use App\Services\Messaging\ConversationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class MessageController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly ConversationService $conversations) {}

    public function index(): View
    {
        $profile = $this->profile();

        $conversations = Conversation::query()
            ->where('worker_profile_id', $profile->id)
            ->with(['employer', 'staffingRequest', 'latestMessage.user', 'participants'])
            ->orderByDesc('last_message_at')
            ->paginate(config('shiftlink.pagination.default'));

        return view('worker.messages', [
            'profile' => $profile,
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $conversation->load(['employer', 'staffingRequest.location', 'booking']);
        $this->conversations->markRead($conversation, $request->user());

        $window = $this->conversations->window($conversation, $request->integer('before') ?: null);

        return view('worker.conversation', [
            'profile' => $this->profile(),
            'conversation' => $conversation,
            'messages' => $window['messages'],
            'olderBefore' => $window['older'],
            'atNewest' => $window['newest'],
        ]);
    }

    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('send', $conversation);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $message = $this->conversations->post($conversation, $request->user(), $validated['body']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->conversations->notifyRecipients($conversation, $message);

        return redirect()->route('worker.messages.show', $conversation);
    }
}
