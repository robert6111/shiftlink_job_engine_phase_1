@php
    $grouped = $notifications->getCollection()->groupBy(function ($n) {
        if ($n->created_at->isToday()) return 'TODAY · '.strtoupper($n->created_at->format('l j F Y'));
        if ($n->created_at->isYesterday()) return 'YESTERDAY · '.strtoupper($n->created_at->format('l j F Y'));
        return strtoupper($n->created_at->format('l j F Y'));
    });
    $tones = [
        'shieldcheck' => ['--ok-bg', '--ok-fg'], 'checkc' => ['--ok-bg', '--ok-fg'],
        'xc' => ['--err-bg', '--err-fg'], 'target' => ['--teal-050', '--teal-700'],
        'msg' => ['--info-bg', '--info-fg'], 'clock' => ['--warn-bg', '--warn-fg'],
        'cal' => ['--warn-bg', '--warn-fg'], 'inbox' => ['--navy-050', '--navy-700'],
        'star' => ['--gold-050', '--gold-600'], 'flag' => ['--gold-050', '--gold-600'],
        'scale' => ['--err-bg', '--err-fg'], 'building' => ['--navy-050', '--navy-700'],
    ];
@endphp
<x-layouts.admin title="Notifications" active="notifications" :crumbs="['Admin Portal', 'Notifications']" search="Search notifications">

    @push('head')
        <style>
            .nrow{display:flex;gap:14px;padding:15px 20px;border-bottom:1px solid var(--line-2);align-items:flex-start;color:inherit}
            .nrow:last-child{border-bottom:0}
            .nrow.unread{background:#F6FAFA}
            .nrow .ni{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex:none}
            .nrow .ni svg{width:17px;height:17px}
            .nrow .nm2{flex:1;min-width:0}
            .nrow .nt2{font-size:13.5px;font-weight:650;color:var(--ink)}
            .nrow .nb2{font-size:13px;color:var(--ink-2);margin-top:4px;line-height:1.5}
            .nrow .nr{flex:none;text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:8px}
            .nrow .ntm{font-size:11.5px;color:var(--ink-4)}
            .daysep{padding:10px 20px;background:#FBFCFE;border-bottom:1px solid var(--line-2);font-size:11px;font-weight:700;color:var(--ink-3);letter-spacing:.06em}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Notifications</h1>
            <p class="psub">Verifications, company approvals, moderation and disputes needing an administrator.</p>
        </div>
        <div class="page-act">
            @if($unread)
                <form method="POST" action="{{ route('admin.notifications.read') }}">
                    @csrf
                    <button class="btn btn-outline" type="submit"><x-ic name="check" />Mark all as read</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        @forelse($grouped as $label => $items)
            <div class="daysep">{{ $label }}</div>
            @foreach($items as $notification)
                @php
                    $data = $notification->data;
                    $icon = $data['icon'] ?? 'bell';
                    $tone = $tones[$icon] ?? ['--navy-050', '--navy-700'];
                @endphp
                <a class="nrow {{ $notification->read_at ? '' : 'unread' }}" @if(! empty($data['action_url'])) href="{{ $data['action_url'] }}" @endif>
                    <span class="ni" style="background:var({{ $tone[0] }});color:var({{ $tone[1] }})"><x-ic :name="$icon" /></span>
                    <div class="nm2">
                        <div class="nt2">{{ $data['title'] ?? 'Notification' }}</div>
                        <div class="nb2">{{ $data['body'] ?? '' }}</div>
                    </div>
                    <div class="nr">
                        <span class="ntm">{{ $notification->created_at->format('H:i') }}</span>
                        @unless($notification->read_at)<span class="badge b-teal">New</span>@endunless
                    </div>
                </a>
            @endforeach
        @empty
            <div class="empty">
                <span class="ei"><x-ic name="bell" /></span>
                <h4>Nothing needs your attention</h4>
                <p>Worker verifications, company registrations, staffing requests awaiting moderation and new dispute cases all appear here.</p>
            </div>
        @endforelse

        @if($notifications->hasPages())
            <div class="card-foot">{{ $notifications->onEachSide(1)->links('pagination.portal', ['unit' => 'notifications']) }}</div>
        @endif
    </div>
</x-layouts.admin>
