@php
    use App\Services\System\SystemHealth;
@endphp
<x-layouts.admin title="System Status" active="status"
    :crumbs="['Admin Portal', 'System Status']" search="Search the admin portal">

    <div class="page-head">
        <div>
            <h1>System status</h1>
            <p class="psub">
                Checked live, {{ now()->format('j F Y, H:i') }}. Each row is an actual check against the running system.
                A service that is not integrated is reported as <b>not configured</b> — never as operational.
            </p>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Operational</div>
            <div class="sv">{{ $summary['operational'] }}</div>
            <div class="sm">Checked and responding</div>
        </div>
        <div class="stat {{ $summary['degraded'] ? 'attn' : '' }}">
            <div class="sl"><x-ic name="alert" />Degraded</div>
            <div class="sv">{{ $summary['degraded'] }}</div>
            <div class="sm">Working with a caveat</div>
        </div>
        <div class="stat {{ $summary['down'] ? 'attn' : '' }}">
            <div class="sl"><x-ic name="xc" />Unavailable</div>
            <div class="sv">{{ $summary['down'] }}</div>
            <div class="sm">Check failed</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="ban" />Not configured</div>
            <div class="sv">{{ $summary['not_configured'] }}</div>
            <div class="sm">No provider integrated</div>
        </div>
    </div>

    <div class="cols" style="grid-template-columns:1fr 340px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Service checks</h3></div>
                <div class="card-body">
                    @foreach($checks as $check)
                        <div class="list-item">
                            <span class="av av-sm av-sq av-{{ ($loop->index % 4) + 1 }}"><x-ic :name="$check['icon']" /></span>
                            <div class="fl1">
                                <div class="f ac g10 wrapf">
                                    <span class="fs13 fw65">{{ $check['name'] }}</span>
                                    <span class="badge {{ $check['badge'] }}">{{ $check['label'] }}</span>
                                </div>
                                <div class="fs12 c-3 mt2 lh15">{{ $check['detail'] }}</div>
                                @if($check['meta'])
                                    <div class="f wrapf g7 mt6">
                                        @foreach($check['meta'] as $key => $value)
                                            <span class="mini-tag">{{ $key }}: {{ $value }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card-foot">
                    <span class="fs12-5 c-3">
                        Nothing on this page is hard-coded. "Not configured" means exactly that: the integration does not exist in this deployment.
                    </span>
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3>Background jobs</h3>
                    @if($jobs['failed'])
                        <span class="badge b-warn">{{ $jobs['failed'] }} failed</span>
                    @endif
                </div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Pending jobs</dt><dd class="tzs">{{ $jobs['pending'] === null ? 'Queue table not reachable' : number_format($jobs['pending']) }}</dd>
                        <dt>Failed jobs</dt><dd class="tzs">{{ $jobs['failed'] === null ? 'Table not reachable' : number_format($jobs['failed']) }}</dd>
                    </dl>

                    @if($recentFailures->isNotEmpty())
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb8">Most recent failures</div>
                            <div class="table-wrap">
                                <table class="table">
                                    <thead><tr><th>When</th><th>Queue</th><th>Job</th></tr></thead>
                                    <tbody>
                                        @foreach($recentFailures as $failure)
                                            <tr>
                                                <td class="tzs nowrap">{{ \Illuminate\Support\Carbon::parse($failure->failed_at)->format('j M H:i') }}</td>
                                                <td>{{ $failure->queue }}</td>
                                                <td class="c-2" style="font-size:12px">
                                                    {{ Str::limit(data_get(json_decode($failure->payload, true), 'displayName', 'Unknown job'), 60) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <span class="hint">Exception details are written to the application log, not to this screen.</span>
                        </div>
                    @else
                        <p class="fs13 c-3 mt10">No failed jobs are recorded.</p>
                    @endif
                </div>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Environment</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        @foreach($environment as $label => $value)
                            <dt>{{ $label }}</dt><dd class="tzs">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>
            </div>

            @if(config('app.debug') && ! app()->isProduction())
                <div class="alert a-warn"><x-ic name="alert" />
                    <div class="fs12-5 lh15">
                        Debug mode is on. This is correct for a development environment, and it must be off in production so that stack traces, file paths and query details are never shown to a visitor.
                    </div>
                </div>
            @elseif(config('app.debug'))
                <div class="alert a-err"><x-ic name="alert" />
                    <div class="fs12-5 lh15">
                        <b>Debug mode is on in production.</b> Turn it off immediately: it exposes stack traces, filesystem paths and configuration to anyone who triggers an error.
                    </div>
                </div>
            @endif

            <div class="alert a-neutral"><x-ic name="wallet" />
                <div class="fs12-5 lh15">
                    Phase 1 records what a worker earned and what a shift cost an employer. It does not process payments, hold funds or connect to a payment provider, and no screen claims otherwise.
                </div>
            </div>

            <div class="alert a-neutral"><x-ic name="phone" />
                <div class="fs12-5 lh15">
                    One-time codes are written to the application log while no SMS provider is integrated. The verification screen is fully wired, so connecting a provider is a configuration change rather than a rebuild.
                </div>
            </div>

        </div>
    </div>
</x-layouts.admin>
