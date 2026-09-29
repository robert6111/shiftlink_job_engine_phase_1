<?php

namespace App\Services\Messaging;

use App\Enums\NotificationEventKey;
use App\Enums\Permission;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Employer;
use App\Models\Message;
use App\Models\StaffingRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Employer-worker messaging.
 *
 * A conversation can only exist where a real platform relationship does: the
 * worker applied to, was booked by, or is in the talent pool of that company.
 * Threads are private to the two sides and never cross companies.
 */
class ConversationService
{
    public function __construct(private readonly NotificationDispatcher $notifications) {}

    public function ensureRelationship(Employer $employer, WorkerProfile $worker): void
    {
        $requestIds = $employer->staffingRequests()->select('id');

        $related = $worker->applications()->whereIn('staffing_request_id', $requestIds)->exists()
            || $worker->bookings()->where('employer_id', $employer->id)->exists()
            || $worker->talentPoolEntries()->where('employer_id', $employer->id)->exists();

        if (! $related) {
            throw new RuntimeException(
                'You can only message workers who have applied to, worked for, or been saved by your company.'
            );
        }
    }

    public function open(
        Employer $employer,
        WorkerProfile $worker,
        User $starter,
        ?StaffingRequest $request = null,
        ?Booking $booking = null,
    ): Conversation {
        $this->ensureRelationship($employer, $worker);

        return DB::transaction(function () use ($employer, $worker, $starter, $request, $booking) {
            $conversation = Conversation::firstOrCreate(
                [
                    'employer_id' => $employer->id,
                    'worker_profile_id' => $worker->id,
                    'staffing_request_id' => $request?->id,
                ],
                [
                    'booking_id' => $booking?->id,
                    'subject' => $request?->title ?? 'General enquiry',
                ]
            );

            $this->addParticipant($conversation, $worker->user, 'worker');
            $this->addParticipant($conversation, $starter, 'employer');

            // Every active company user who can read messages joins the thread.
            foreach ($employer->teamMembers()->where('is_active', true)->with('user')->get() as $member) {
                if ($member->user && in_array(Permission::ViewMessages, $member->permissions(), true)) {
                    $this->addParticipant($conversation, $member->user, 'employer');
                }
            }

            return $conversation;
        });
    }

    public function post(Conversation $conversation, User $sender, string $body): Message
    {
        if (! $conversation->includesUser($sender)) {
            throw new RuntimeException('You are not part of this conversation.');
        }

        return DB::transaction(function () use ($conversation, $sender, $body) {
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => $sender->id,
                'body' => $body,
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            ConversationParticipant::where('conversation_id', $conversation->id)
                ->where('user_id', $sender->id)
                ->update(['last_read_at' => now()]);

            return $message;
        });
    }

    public function notifyRecipients(Conversation $conversation, Message $message): void
    {
        $conversation->loadMissing(['participants.user', 'workerProfile.user', 'employer']);

        $recipients = $conversation->participants
            ->pluck('user')
            ->filter()
            ->reject(fn (User $u) => $u->id === $message->user_id);

        foreach ($recipients as $recipient) {
            $isWorker = $recipient->isWorker();

            $this->notifications->send(
                $recipient,
                $isWorker
                    ? NotificationEventKey::WorkerMessageReceived
                    : NotificationEventKey::EmployerMessageReceived,
                'New message from '.($isWorker ? $conversation->employer->name : $message->user->name),
                Str::limit(strip_tags($message->body), 140),
                $isWorker
                    ? route('worker.messages.show', $conversation)
                    : route('employer.messages.show', $conversation),
                'Open conversation',
                ['conversation_id' => $conversation->id],
            );
        }
    }

    /**
     * One screen's worth of a thread, newest last.
     *
     * A thread is never loaded whole: a long-running conversation would
     * otherwise put every message it has ever held into one response. The
     * most recent messages are shown, and $before walks back through the
     * older ones a window at a time.
     *
     * @return array{messages:Collection<int,Message>, older:?int, newest:bool}
     */
    public function window(Conversation $conversation, ?int $before = null): array
    {
        $size = (int) config('shiftlink.pagination.messages', 50);

        // One extra row, purely to find out whether an older one exists.
        $rows = $conversation->messages()
            ->with('user')
            ->when($before, fn ($q, $id) => $q->where('id', '<', $id))
            ->orderByDesc('id')
            ->limit($size + 1)
            ->get();

        $hasOlder = $rows->count() > $size;
        $messages = $rows->take($size)->reverse()->values();

        return [
            'messages' => $messages,
            'older' => $hasOlder ? $messages->first()?->id : null,
            'newest' => $before === null,
        ];
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        ConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);
    }

    private function addParticipant(Conversation $conversation, ?User $user, string $side): void
    {
        if (! $user) {
            return;
        }

        ConversationParticipant::firstOrCreate(
            ['conversation_id' => $conversation->id, 'user_id' => $user->id],
            ['side' => $side]
        );
    }
}
