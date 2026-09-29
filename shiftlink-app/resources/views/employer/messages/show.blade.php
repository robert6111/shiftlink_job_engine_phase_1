@php
    $grouped = $messages->groupBy(fn ($m) => $m->created_at->toDateString());
    $worker = $conversation->workerProfile;
    $shift = $conversation->staffingRequest;
    $canSend = auth()->user()->can('send', $conversation);
@endphp
<x-layouts.employer :title="'Messages — '.$worker->user->name" active="messages"
    :crumbs="['Employer Portal', 'Messages', $worker->user->name]" search="Search messages">

    @push('head')
        <style>
            .mlayout{display:grid;grid-template-columns:320px 1fr;min-height:520px;background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden}
            .mlist{border-right:1px solid var(--line);display:flex;flex-direction:column;min-height:0;max-height:70vh;overflow-y:auto}
            .mlist-h{padding:14px 16px;border-bottom:1px solid var(--line-2)}
            .mconv{display:flex;gap:11px;padding:12px 16px;border-bottom:1px solid var(--line-2);align-items:flex-start;color:inherit}
            .mconv.on{background:var(--teal-050);box-shadow:inset 2px 0 0 var(--teal-600)}
            .mconv .cm{flex:1;min-width:0}
            .mconv .cn{font-size:13px;font-weight:650;color:var(--ink)}
            .mconv .cs{font-size:11.5px;color:var(--ink-4);margin-top:1px}
            .mconv .cp{font-size:12px;color:var(--ink-3);margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
            .mconv .cr{flex:none;text-align:right}
            .mconv .cb{min-width:18px;height:18px;border-radius:9px;background:var(--teal-600);color:#fff;font-size:10px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;padding:0 5px;margin-top:5px}
            .mpane{display:flex;flex-direction:column;min-height:0}
            .mpane-h{padding:12px 20px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px}
            .mthread{flex:1;padding:20px;background:#F7F9FC;display:flex;flex-direction:column;gap:10px;overflow-y:auto;max-height:56vh}
            .thread-more{align-self:center;font-size:11.5px;font-weight:600;color:var(--brand);background:#fff;border:1px solid var(--line);padding:5px 12px;border-radius:12px;text-decoration:none}
            .daytag{align-self:center;font-size:11px;font-weight:600;color:var(--ink-3);background:#E7ECF3;padding:3px 11px;border-radius:10px}
            .mrow{display:flex;flex-direction:column;max-width:62%}
            .mrow.out{align-self:flex-end;align-items:flex-end}
            .mtime{font-size:10.5px;color:var(--ink-4);margin-top:3px}
            .mcomp{padding:12px 20px;border-top:1px solid var(--line);display:flex;align-items:center;gap:10px}
            .mcomp .ci{flex:1;height:40px;border:1px solid var(--line);border-radius:20px;background:#F7F9FC;padding:0 16px;font-size:13.5px;color:var(--ink)}
            @media (max-width:900px){.mlayout{grid-template-columns:1fr}.mlist{display:none}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Messages</h1>
            <p class="psub">Conversation with {{ $worker->user->name }}@if($shift) about {{ $shift->title }}@endif.</p>
        </div>
    </div>

    <div class="mlayout">
        <div class="mlist">
            <div class="mlist-h">
                <div class="f ac jb mb10"><h2 style="font-size:16px">Conversations</h2></div>
            </div>
            @foreach($conversations as $item)
                @php($unread = $item->unreadCountFor(auth()->user()))
                <a class="mconv {{ $item->id === $conversation->id ? 'on' : '' }}" href="{{ route('employer.messages.show', $item) }}">
                    <span class="av av-sm av-{{ $item->workerProfile->user->avatarTone() }}">{{ $item->workerProfile->user->initials() }}</span>
                    <div class="cm">
                        <div class="cn">{{ $item->workerProfile->user->name }}</div>
                        <div class="cs">{{ $item->staffingRequest?->title ?? $item->subject }}</div>
                        <div class="cp">{{ $item->latestMessage ? Str::limit(strip_tags($item->latestMessage->body), 40) : 'No messages yet' }}</div>
                    </div>
                    <div class="cr">
                        <div class="fs11 c-4">{{ $item->last_message_at?->format('j M') }}</div>
                        @if($unread)<div class="cb">{{ $unread }}</div>@endif
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mpane">
            <div class="mpane-h">
                <span class="av av-sm av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                <div class="fl1">
                    <div class="fs13-5 fw65">{{ $worker->user->name }}</div>
                    <div class="fs11-5 c-3" style="font-size:11.5px">
                        {{ $worker->area ?: $worker->location?->name }}
                        @if($shift) &middot; {{ $shift->title }} &middot; {{ $shift->work_date->format('D j M') }} @endif
                    </div>
                </div>
                @if($shift)
                    <a class="btn btn-sm btn-outline" href="{{ route('employer.requests.show', $shift) }}">Open request</a>
                @endif
            </div>

            <div class="mthread">
                @if($olderBefore)
                    <a class="thread-more" href="{{ route('employer.messages.show', [$conversation, 'before' => $olderBefore]) }}">
                        View earlier messages
                    </a>
                @endif

                @unless($atNewest)
                    <a class="thread-more" href="{{ route('employer.messages.show', $conversation) }}">
                        Back to the latest messages
                    </a>
                @endunless

                @forelse($grouped as $date => $dayMessages)
                    @php($day = \Illuminate\Support\Carbon::parse($date))
                    <div class="daytag">{{ $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->format('l j F')) }}</div>
                    @foreach($dayMessages as $message)
                        @php($mine = $message->user->isEmployer())
                        <div class="mrow {{ $mine ? 'out' : '' }}">
                            <div class="msg-bubble {{ $mine ? 'msg-out' : 'msg-in' }}">{!! nl2br(e($message->body)) !!}</div>
                            <div class="mtime">{{ $message->created_at->format('H:i') }} &middot; {{ $message->user->name }}</div>
                        </div>
                    @endforeach
                @empty
                    <div class="empty" style="padding:40px 20px">
                        <span class="ei"><x-ic name="msg" /></span>
                        <h4 style="font-size:14.5px">No messages yet</h4>
                        <p style="font-size:12.5px">Send the first message about this shift.</p>
                    </div>
                @endforelse
            </div>

            @if($canSend)
                <form class="mcomp" method="POST" action="{{ route('employer.messages.store', $conversation) }}">
                    @csrf
                    <input class="ci" type="text" name="body" placeholder="Type a message to {{ Str::before($worker->user->name, ' ') }}…" maxlength="2000" required aria-label="Message">
                    <button class="btn btn-primary" type="submit" style="width:40px;height:40px;padding:0;border-radius:50%" aria-label="Send"><x-ic name="send" /></button>
                </form>
            @else
                <div class="mcomp"><span class="fs12-5 c-3">Your team role does not include sending messages.</span></div>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                var t = document.querySelector('.mthread');
                if (t) t.scrollTop = t.scrollHeight;
            })();
        </script>
    @endpush
</x-layouts.employer>
