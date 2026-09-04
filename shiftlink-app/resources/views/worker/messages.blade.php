<x-layouts.worker title="Messages" active="apps">
    @push('head')
        <style>
            .device{background:#fff}
            .scroll{flex:1;overflow-y:auto;display:flex;flex-direction:column}
            .conv{display:flex;gap:12px;padding:13px 16px;border-bottom:1px solid var(--line-2);align-items:flex-start;color:inherit}
            .conv .cm{flex:1;min-width:0}
            .conv .cn{font-size:13.5px;font-weight:650;color:var(--ink)}
            .conv .cp{font-size:12.5px;color:var(--ink-3);margin-top:3px;line-height:1.4;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .conv .cr{flex:none;text-align:right}
            .conv .ct{font-size:11px;color:var(--ink-4)}
            .conv .cb{min-width:19px;height:19px;border-radius:10px;background:var(--teal-600);color:#fff;font-size:10.5px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;padding:0 5px;margin-top:5px}
            .conv.unread .cp{color:var(--ink-2);font-weight:550}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar" style="border-bottom:0">
            <h1>Messages</h1>
            <span class="fs12-5 c-3">{{ $conversations->total() }}</span>
        </div>
    </div>

    <div class="scroll">

        @forelse($conversations as $conversation)
            @php
                $unread = $conversation->unreadCountFor(auth()->user());
                $last = $conversation->latestMessage;
                $booked = $conversation->booking_id !== null;
            @endphp
            <a class="conv {{ $unread ? 'unread' : '' }}" href="{{ route('worker.messages.show', $conversation) }}">
                <span class="av av-sq av-{{ ($conversation->employer_id % 4) + 1 }}">{{ $conversation->employer->initials() }}</span>
                <div class="cm">
                    <div class="f ac g6 wrapf">
                        <span class="cn">{{ $conversation->employer->name }}</span>
                        @if($booked)<span class="badge b-ok" style="height:17px;font-size:10px">Booked</span>@endif
                    </div>
                    <div class="cp">{{ $last ? Str::limit(strip_tags($last->body), 64) : ($conversation->subject ?: 'No messages yet') }}</div>
                </div>
                <div class="cr">
                    <div class="ct">
                        @if($conversation->last_message_at)
                            {{ $conversation->last_message_at->isToday()
                                ? $conversation->last_message_at->format('H:i')
                                : ($conversation->last_message_at->isYesterday() ? 'Yesterday' : $conversation->last_message_at->format('j M')) }}
                        @endif
                    </div>
                    @if($unread)<div class="cb">{{ $unread }}</div>@endif
                </div>
            </a>
        @empty
            <div class="empty" style="padding:48px 24px">
                <span class="ei"><x-ic name="msg" /></span>
                <h4 style="font-size:15px">No messages yet</h4>
                <p style="font-size:12.5px">Employers can message you about a shift you applied to or were booked for. Conversations appear here.</p>
                <a class="btn btn-sm btn-primary mt14" href="{{ route('worker.recommended') }}"><x-ic name="target" />Find shifts</a>
            </div>
        @endforelse

        @if($conversations->hasPages())
            <div style="padding:12px 16px">{{ $conversations->onEachSide(0)->links('pagination.portal', ['unit' => 'conversations']) }}</div>
        @endif

        <div style="margin-top:auto;padding:14px 16px;border-top:1px solid var(--line-2);background:#FBFCFE">
            <div class="f g9" style="gap:9px">
                <span style="color:var(--ink-3);display:flex;flex:none;margin-top:1px"><x-ic name="shield" w="14" /></span>
                <p class="c-3 lh15" style="font-size:11.5px">You can only message employers you have applied to or are booked with. Report any message that asks you for payment.</p>
            </div>
        </div>

    </div>
</x-layouts.worker>
