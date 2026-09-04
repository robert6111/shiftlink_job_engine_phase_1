<x-layouts.employer title="Messages" active="messages" :crumbs="['Employer Portal', 'Messages']" search="Search messages">

    <div class="page-head">
        <div>
            <h1>Messages</h1>
            <p class="psub">Conversations with workers who applied to, or were booked on, your staffing requests.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h3>Conversations</h3><div class="sub">Newest activity first</div></div>
            <span class="badge b-neutral">{{ $conversations->total() }}</span>
        </div>

        @if($conversations->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="msg" /></span>
                <h4>No conversations yet</h4>
                <p>Start a conversation from a candidate profile, a booking or your talent pool. Messaging is only possible with workers who have a real relationship with your company.</p>
                <a class="btn btn-outline" href="{{ route('employer.matches.index') }}"><x-ic name="target" />Candidate matches</a>
            </div>
        @else
            <div>
                @foreach($conversations as $conversation)
                    @php
                        $unread = $conversation->unreadCountFor(auth()->user());
                        $last = $conversation->latestMessage;
                    @endphp
                    <a class="list-item" href="{{ route('employer.messages.show', $conversation) }}">
                        <span class="av av-sm av-{{ $conversation->workerProfile->user->avatarTone() }}">{{ $conversation->workerProfile->user->initials() }}</span>
                        <div class="li-main">
                            <div class="li-t">
                                {{ $conversation->workerProfile->user->name }}
                                @if($conversation->booking_id)<span class="badge b-ok" style="margin-left:6px">Booked</span>@endif
                            </div>
                            <div class="li-s">{{ $conversation->staffingRequest?->title ?? $conversation->subject }}</div>
                            @if($last)<div class="li-s">{{ $last->user->name }}: {{ Str::limit(strip_tags($last->body), 80) }}</div>@endif
                        </div>
                        <div class="li-r">
                            <div class="fs12 c-3">
                                {{ $conversation->last_message_at?->diffForHumans() ?? 'No messages' }}
                            </div>
                            @if($unread)<span class="badge b-teal mt4">{{ $unread }} new</span>@endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Conversations are private to your company and the worker.</span>
                {{ $conversations->onEachSide(1)->links('pagination.portal', ['unit' => 'conversations']) }}
            </div>
        @endif
    </div>
</x-layouts.employer>
