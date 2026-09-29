@php
    $grouped = $messages->groupBy(fn ($m) => $m->created_at->toDateString());
    $booking = $conversation->booking;
    $shift = $conversation->staffingRequest ?? $booking?->staffingRequest;
@endphp
<x-layouts.worker :title="$conversation->employer->name" active="apps">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .thread{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:9px}
            .thread > *{flex:none}
            .thread-more{align-self:center;font-size:11.5px;font-weight:600;color:var(--brand);background:#fff;border:1px solid var(--line);padding:5px 12px;border-radius:12px;text-decoration:none}
            .daytag{align-self:center;font-size:11px;font-weight:600;color:var(--ink-3);background:#E7ECF3;padding:3px 10px;border-radius:10px}
            .mrow{display:flex;flex-direction:column;max-width:100%}
            .mtime{font-size:10.5px;color:var(--ink-4);margin-top:3px}
            .mrow.out{align-items:flex-end}
            .composer{flex:none;padding:10px 12px 14px;background:#fff;border-top:1px solid var(--line);display:flex;align-items:center;gap:9px}
            .composer .cin{flex:1;height:40px;border:1px solid var(--line);border-radius:20px;background:#F7F9FC;padding:0 15px;font-size:13.5px;color:var(--ink)}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar">
            <a class="bk" href="{{ route('worker.messages.index') }}" aria-label="Back"><x-ic name="chevleft" /></a>
            <span class="av av-sm av-{{ ($conversation->employer_id % 4) + 1 }}">{{ $conversation->employer->initials() }}</span>
            <div class="fl1">
                <div class="fs13-5 fw65">{{ $conversation->employer->name }}</div>
                <div class="fs11 c-3">
                    {{ $shift?->title ?? $conversation->subject }}
                    @if($shift) &middot; {{ $shift->work_date->format('D j M') }} @endif
                </div>
            </div>
        </div>
    </div>

    <div class="thread">
        @if($olderBefore)
            <a class="thread-more" href="{{ route('worker.messages.show', [$conversation, 'before' => $olderBefore]) }}">
                View earlier messages
            </a>
        @endif

        @unless($atNewest)
            <a class="thread-more" href="{{ route('worker.messages.show', $conversation) }}">
                Back to the latest messages
            </a>
        @endunless

        @forelse($grouped as $date => $dayMessages)
            @php($day = \Illuminate\Support\Carbon::parse($date))
            <div class="daytag">{{ $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->format('l j F')) }}</div>

            @foreach($dayMessages as $message)
                @php($mine = $message->user_id === auth()->id())
                <div class="mrow {{ $mine ? 'out' : '' }}">
                    <div class="msg-bubble {{ $mine ? 'msg-out' : 'msg-in' }}">{!! nl2br(e($message->body)) !!}</div>
                    <div class="mtime">
                        {{ $message->created_at->format('H:i') }}
                        @unless($mine) &middot; {{ $message->user->name }} @endunless
                    </div>
                </div>
            @endforeach
        @empty
            <div class="empty" style="padding:36px 16px">
                <span class="ei"><x-ic name="msg" /></span>
                <h4 style="font-size:14px">No messages yet</h4>
                <p style="font-size:12.5px">Send the first message about this shift.</p>
            </div>
        @endforelse

        @if($shift)
            <div style="margin-top:auto">
                <div class="wcard" style="padding:11px 12px;background:#FBFCFE">
                    <div class="f ac g10">
                        <span style="width:30px;height:30px;border-radius:var(--r-sm);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;flex:none"><x-ic name="briefcase" w="15" /></span>
                        <div class="fl1">
                            <div class="fs12-5 fw65">{{ $shift->title }}@if($booking) &middot; {{ $booking->status->label() }} @endif</div>
                            <div class="fs11 c-3 mt2">
                                {{ $shift->work_date->format('D j M') }} &middot; {{ $shift->timeRange() }} &middot;
                                {{ \App\Support\Money::rate($shift->pay_amount, $shift->pay_basis) }}
                            </div>
                        </div>
                        <a class="btn btn-sm btn-outline" href="{{ $booking ? route('worker.booking.show', $booking) : route('worker.shift.show', $shift) }}">Open</a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <form class="composer" method="POST" action="{{ route('worker.messages.store', $conversation) }}">
        @csrf
        <input class="cin" type="text" name="body" placeholder="Type a message…" maxlength="2000" required aria-label="Message">
        <button class="btn btn-primary" type="submit" style="width:40px;height:40px;padding:0;border-radius:50%" aria-label="Send"><x-ic name="send" /></button>
    </form>

    @push('scripts')
        <script>
            // Open a conversation at the newest message.
            (function () {
                var t = document.querySelector('.thread');
                if (t) t.scrollTop = t.scrollHeight;
            })();
        </script>
    @endpush
</x-layouts.worker>
