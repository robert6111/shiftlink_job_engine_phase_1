<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\Concerns\ResolvesEmployer;
use App\Models\Conversation;
use App\Models\WorkerProfile;
use App\Services\Messaging\ConversationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class MessageController extends Controller
{
    use ResolvesEmployer;

    public function __construct(private readonly ConversationService $conversations) {}

    public function index(Request $request): View
    {
        $employer = $this->employer();

        $conversations = Conversation::query()
            ->where('employer_id', $employer->id)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['workerProfile.user', 'staffingRequest', 'latestMessage.user', 'participants'])
            ->orderByDesc('last_message_at')
            ->paginate(config('shiftlink.pagination.default'));

        return view('employer.messages.index', [
            'employer' => $employer,
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $conversation->load(['workerProfile.user', 'workerProfile.location', 'staffingRequest', 'booking']);
        $this->conversations->markRead($conversation, $request->user());

        $window = $this->conversations->window($conversation, $request->integer('before') ?: null);

        return view('employer.messages.show', [
            'employer' => $this->employer(),
            'conversation' => $conversation,
            'messages' => $window['messages'],
            'olderBefore' => $window['older'],
            'atNewest' => $window['newest'],
            'conversations' => Conversation::where('employer_id', $this->employer()->id)
                ->whereHas('participants', fn ($q) => $q->where('user_id', $request->user()->id))
                ->with(['workerProfile.user', 'latestMessage'])
                ->orderByDesc('last_message_at')
                ->limit(30)
                ->get(),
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

        return redirect()->route('employer.messages.show', $conversation);
    }

    /** Start a thread with a worker the company has a real relationship with. */
    public function start(Request $request, WorkerProfile $workerProfile): RedirectResponse
    {
        $employer = $this->employer();

        $validated = $request->validate([
            'staffing_request_id' => ['nullable', 'integer'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $staffingRequest = $validated['staffing_request_id']
            ? $employer->staffingRequests()->find($validated['staffing_request_id'])
            : null;

        try {
            $conversation = $this->conversations->open(
                $employer, $workerProfile, $request->user(), $staffingRequest
            );

            if (! empty($validated['body'])) {
                $message = $this->conversations->post($conversation, $request->user(), $validated['body']);
                $this->conversations->notifyRecipients($conversation, $message);
            }
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('employer.messages.show', $conversation);
    }
}
