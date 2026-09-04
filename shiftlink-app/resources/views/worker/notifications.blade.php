@php
    $grouped = $notifications->getCollection()->groupBy(function ($n) {
        if ($n->created_at->isToday()) return 'TODAY';
        if ($n->created_at->isYesterday()) return 'YESTERDAY';
        return 'EARLIER';
    });

    $tones = [
        'shieldcheck' => ['--ok-bg', '--ok-fg'],
        'checkc' => ['--ok-bg', '--ok-fg'],
        'xc' => ['--err-bg', '--err-fg'],
        'target' => ['--teal-050', '--teal-700'],
        'msg' => ['--info-bg', '--info-fg'],
        'clock' => ['--warn-bg', '--warn-fg'],
        'cal' => ['--warn-bg', '--warn-fg'],
        'inbox' => ['--navy-050', '--navy-700'],
        'star' => ['--gold-050', '--gold-600'],
        'money' => ['--teal-050', '--teal-700'],
    ];
@endphp
<x-layouts.worker title="Notifications" active="home">
    @push('head')
        <style>
            .device{background:#fff}
            .scroll{flex:1;overflow-y:auto;display:flex;flex-direction:column}
            .nt{display:flex;gap:12px;padding:13px 16px;border-bottom:1px solid var(--line-2);align-items:flex-start;color:inherit}
            .nt.unread{background:#F5FAFA}
            .nt .ni{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex:none}
            .nt .ni svg{width:16px;height:16px}
            .nt .nm2{flex:1;min-width:0}
            .nt .nt2{font-size:13px;font-weight:650;color:var(--ink);line-height:1.35}
            .nt .nb2{font-size:12.5px;color:var(--ink-2);margin-top:3px;line-height:1.45}
            .nt .ntm{font-size:11px;color:var(--ink-4);margin-top:5px}
            .nt .dotu{width:7px;height:7px;border-radius:50%;background:var(--teal-600);flex:none;margin-top:6px}
            .daylab{font-size:11px;font-weight:700;color:var(--ink-3);letter-spacing:.06em;padding:12px 16px 6px;background:#FBFCFE;border-bottom:1px solid var(--line-2)}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar">
            <a class="bk" href="{{ route('worker.dashboard') }}" aria-label="Back"><x-ic name="chevleft" /></a>
            <h1>Notifications</h1>
            @if($unread)
                <form method="POST" action="{{ route('worker.notifications.read') }}">
                    @csrf
                    <button class="fs12-5 fw6 c-teal" type="submit" style="background:none;border:0;cursor:pointer;font-family:inherit">Mark all read</button>
                </form>
            @endif
        </div>
    </div>

    <div class="scroll">
        @forelse($grouped as $label => $items)
            <div class="daylab">{{ $label }}</div>

            @foreach($items as $notification)
                @php
                    $data = $notification->data;
                    $icon = $data['icon'] ?? 'bell';
                    $tone = $tones[$icon] ?? ['--navy-050', '--navy-700'];
                    $url = $data['action_url'] ?? null;
                @endphp
                <a class="nt {{ $notification->read_at ? '' : 'unread' }}" @if($url) href="{{ $url }}" @endif>
                    <span class="ni" style="background:var({{ $tone[0] }});color:var({{ $tone[1] }})"><x-ic :name="$icon" /></span>
                    <div class="nm2">
                        <div class="nt2">{{ $data['title'] ?? 'Notification' }}</div>
                        <div class="nb2">{{ $data['body'] ?? '' }}</div>
                        <div class="ntm">
                            {{ $notification->created_at->isToday() || $notification->created_at->isYesterday()
                                ? $notification->created_at->format('H:i')
                                : $notification->created_at->format('j M · H:i') }}
                        </div>
                    </div>
                    @unless($notification->read_at)<span class="dotu"></span>@endunless
                </a>
            @endforeach
        @empty
            <div class="empty" style="padding:48px 24px">
                <span class="ei"><x-ic name="bell" /></span>
                <h4 style="font-size:15px">No notifications yet</h4>
                <p style="font-size:12.5px">Matched shifts, application updates, booking confirmations and attendance approvals appear here.</p>
                <a class="btn btn-sm btn-outline mt14" href="{{ route('worker.account') }}">Notification settings</a>
            </div>
        @endforelse

        @if($notifications->hasPages())
            <div style="padding:12px 16px">{{ $notifications->onEachSide(0)->links('pagination.portal', ['unit' => 'notifications']) }}</div>
        @endif
    </div>
</x-layouts.worker>
