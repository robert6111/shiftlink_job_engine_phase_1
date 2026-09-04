@php
    $overall = collect($services)->contains(fn ($s) => $s['status'] === \App\Services\System\SystemHealth::DOWN)
        ? ['b-err', 'Service unavailable']
        : (collect($services)->contains(fn ($s) => $s['status'] === \App\Services\System\SystemHealth::DEGRADED)
            ? ['b-warn', 'Degraded']
            : ['b-ok', 'Operational']);
@endphp
<x-layouts.admin title="Platform Overview" active="overview" :crumbs="['Admin Portal', 'Platform Overview']" search="Search users, companies, cases">

    @push('head')
        <style>
            .status-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line-2);font-size:13px}
            .status-row:last-child{border-bottom:0}
            .status-row .sn{flex:1;color:var(--ink-2)}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Platform overview</h1>
            <p class="psub">{{ now()->format('l j F Y, H:i') }} &middot; Operational items requiring administrator attention.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.overview') }}"><x-ic name="refresh" />Refresh</a>
        </div>
    </div>

    <div class="stats">
        @foreach($queues as $queue)
            <div class="stat {{ $queue['count'] > 0 ? ($queue['key'] === 'complaints' ? 'urgent' : 'attn') : '' }}">
                <div class="sl"><x-ic :name="$queue['icon']" />{{ $queue['label'] }}</div>
                <div class="sv">{{ $queue['count'] }}</div>
                <div class="sm">
                    @if($queue['count'] && $queue['oldest'])
                        Oldest waiting {{ \Illuminate\Support\Carbon::parse($queue['oldest'])->diffForHumans(null, true) }}
                    @else
                        Nothing waiting
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="cols c-2-1">

        <div class="fc g16">

            <div class="card">
                <div class="card-head">
                    <div><h3>Priority queues</h3><div class="sub">Work waiting for an administrator</div></div>
                    <span class="fs12-5 c-3">Updated {{ now()->format('H:i') }}</span>
                </div>
                <div style="padding:14px 18px">
                    @foreach($queues as $queue)
                        @php
                            $tone = match ($queue['key']) {
                                'verifications' => ['--teal-050', '--teal-700', ''],
                                'employers' => ['--navy-050', '--navy-700', ''],
                                'moderation' => ['--gold-050', '--gold-600', ''],
                                default => ['--err-bg', '--err-fg', 'border-color:var(--err-bd);background:#FFFBFB'],
                            };
                        @endphp
                        <div class="queue" style="{{ $queue['count'] ? $tone[2] : '' }}{{ $loop->last ? ';margin-bottom:0' : '' }}">
                            <span class="qi" style="background:var({{ $tone[0] }});color:var({{ $tone[1] }})"><x-ic :name="$queue['icon']" /></span>
                            <div class="fl1">
                                <div class="qt">{{ $queue['label'] }}</div>
                                <div class="qs">{{ $queue['sub'] }}</div>
                            </div>
                            <div class="qn"><b>{{ $queue['count'] }}</b><span>waiting</span></div>
                            <a class="btn btn-sm {{ $loop->first ? 'btn-primary' : 'btn-outline' }}" style="margin-left:14px" href="{{ $queue['url'] }}">Open queue</a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <div><h3>Oldest items waiting</h3><div class="sub">Ordered by how long they have been in a queue</div></div>
                </div>
                @if($oldest->isEmpty())
                    <div class="empty" style="padding:36px 24px">
                        <span class="ei"><x-ic name="checkc" /></span>
                        <h4>Every queue is clear</h4>
                        <p>No worker verification, employer approval, staffing request or dispute is waiting for an administrator.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Item</th><th>Type</th><th>Submitted</th><th>Waiting</th><th>Assigned to</th><th></th></tr></thead>
                            <tbody>
                                @foreach($oldest as $item)
                                    @php($days = $item['submitted']?->diffInDays(now()) ?? 0)
                                    <tr>
                                        <td class="strong">{{ $item['label'] }}</td>
                                        <td><span class="badge {{ $item['badge'] }}">{{ $item['type'] }}</span></td>
                                        <td class="tzs">{{ $item['submitted']?->format('j M Y, H:i') }}</td>
                                        <td class="{{ $days >= 4 ? 'c-err fw6' : ($days >= 2 ? 'c-warn fw6' : 'c-2') }}">
                                            {{ $item['submitted']?->diffForHumans(null, true) }}
                                        </td>
                                        <td class="{{ $item['assignee'] ? '' : 'c-3' }}">{{ $item['assignee'] ?? 'Unassigned' }}</td>
                                        <td class="t-r"><a class="row-link" href="{{ $item['url'] }}">{{ $item['action'] }}</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head">
                    <h3>System status</h3>
                    <span class="badge {{ $overall[0] }}"><span class="dot"></span>{{ $overall[1] }}</span>
                </div>
                <div class="card-body" style="padding:8px 18px 14px">
                    @foreach($services as $service)
                        <div class="status-row">
                            <span style="color:var({{ $service['status'] === 'operational' ? '--ok-fg' : ($service['status'] === 'down' ? '--err-fg' : ($service['status'] === 'degraded' ? '--warn-fg' : '--ink-4')) }});display:flex">
                                <x-ic :name="$service['status'] === 'operational' ? 'checkc' : ($service['status'] === 'not_configured' ? 'info' : 'alert')" w="15" />
                            </span>
                            <span class="sn">{{ $service['name'] }}</span>
                            <span class="badge {{ $service['badge'] }}">{{ $service['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="card-foot"><a class="fs12-5 fw6 c-teal" href="{{ route('admin.status') }}">Open system status</a></div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Platform totals</h3><span class="fs12-5 c-3">All time</span></div>
                <div class="card-body">
                    <dl class="dl tight">
                        <dt>Registered workers</dt><dd>{{ number_format($platform['workers']) }}</dd>
                        <dt>Verified workers</dt><dd>{{ number_format($platform['verified_workers']) }}</dd>
                        <dt>Registered employers</dt><dd>{{ number_format($platform['employers']) }}</dd>
                        <dt>Approved employers</dt><dd>{{ number_format($platform['approved_employers']) }}</dd>
                        <dt>Live staffing requests</dt><dd>{{ number_format($platform['live_requests']) }}</dd>
                        <dt>Active bookings</dt><dd>{{ number_format($platform['active_bookings']) }}</dd>
                        <dt>Shifts today</dt><dd>{{ number_format($platform['shifts_today']) }}</dd>
                        <dt>Completed this month</dt><dd>{{ number_format($platform['completed_this_month']) }}</dd>
                    </dl>
                </div>
                <div class="card-foot"><a class="fs12-5 fw6 c-teal" href="{{ route('admin.reports.index') }}">Open reports &amp; analytics</a></div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Recent admin actions</h3></div>
                <div class="card-body">
                    @if($recentActions->isEmpty())
                        <p class="fs13 c-3">Nothing recorded yet. Every significant administrator action is written to the audit trail.</p>
                    @else
                        <ul class="tl">
                            @foreach($recentActions->take(5) as $entry)
                                <li class="{{ $loop->index > 1 ? 'mut' : '' }}">
                                    <div class="tt">{{ $entry->summary ?? \App\Enums\AuditAction::label($entry->action) }}</div>
                                    <div class="tm">{{ $entry->created_at->format('j M, H:i') }} &middot; {{ $entry->user?->name ?? 'System' }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="card-foot"><a class="fs12-5 fw6 c-teal" href="{{ route('admin.audit.index') }}">Open audit log</a></div>
            </div>

        </div>
    </div>
</x-layouts.admin>
