@php
    $reasons = $entry->explanation['reasons'] ?? [];
    $notes = $entry->explanation['notes'] ?? [];
@endphp
<x-layouts.admin title="Match Explanation" active="history"
    :crumbs="['Admin Portal', 'Matching Rules', 'History', '#'.$entry->id]" search="Search matching history">

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>Why this score was {{ round($entry->total_score) }}%</h1>
                <span class="matchpill badge-lg">{{ round($entry->total_score, 2) }}%</span>
            </div>
            <p class="psub">
                Calculation #{{ $entry->id }} &middot; {{ $entry->calculated_at?->format('j F Y, H:i') }} &middot;
                triggered by {{ str_replace('_', ' ', $entry->trigger) }}
                @if($entry->run?->triggeredBy) ({{ $entry->run->triggeredBy->name }}) @endif
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.matching.history') }}"><x-ic name="chevleft" />Back to history</a>
        </div>
    </div>

    <div class="cols" style="grid-template-columns:1fr 360px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head">
                    <h3>Factor breakdown</h3>
                    <span class="fs12-5 c-3">Each factor is scored out of its own weight</span>
                </div>
                <div class="card-body">
                    <div class="match-break">
                        @foreach($entry->factors() as $factor)
                            @php($key = strtolower($factor['label']))
                            <div class="mb-row">
                                <span class="ml">{{ $factor['label'] }}</span>
                                <span class="meter"><i style="width:{{ $factor['max'] ? ($factor['score'] / $factor['max']) * 100 : 0 }}%"></i></span>
                                <span class="mv">{{ rtrim(rtrim(number_format($factor['score'], 2), '0'), '.') }}/{{ $factor['max'] }}</span>
                            </div>
                            @if(isset($notes[$key]))
                                <div class="fs12 c-3 lh15" style="margin:-4px 0 4px 111px">{{ $notes[$key] }}</div>
                            @endif
                        @endforeach
                        <div class="mb-total">
                            <span>Total</span><span></span>
                            <span class="mv">{{ rtrim(rtrim(number_format($entry->total_score, 2), '0'), '.') }}/100</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Recorded reasons</h3></div>
                <div class="card-body">
                    @forelse($reasons as $reason)
                        <div class="why"><x-ic name="checkc" />{{ $reason }}</div>
                    @empty
                        <p class="fs13 c-3">No written reasons were stored with this calculation.</p>
                    @endforelse
                </div>
                <div class="card-foot">
                    <span class="fs12-5 c-3">These are the exact reasons stored at the time of the calculation. They are not regenerated from today's data.</span>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Weighting applied</h3></div>
                <div class="card-body">
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Factor</th><th class="num">Weight</th><th class="num">Scored</th><th class="num">Share of total</th></tr></thead>
                            <tbody>
                                @foreach($entry->factors() as $factor)
                                    <tr>
                                        <td>{{ $factor['label'] }}</td>
                                        <td class="num tnum">{{ $factor['max'] }}%</td>
                                        <td class="num tnum">{{ rtrim(rtrim(number_format($factor['score'], 2), '0'), '.') }}</td>
                                        <td class="num tnum">{{ $entry->total_score > 0 ? round(($factor['score'] / $entry->total_score) * 100).'%' : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Worker</h3></div>
                <div class="card-body">
                    <div class="f ac g12 mb14">
                        <span class="av av-lg av-1">{{ $entry->workerProfile->user->initials() }}</span>
                        <div>
                            <div class="fs15 fw65">{{ $entry->workerProfile->user->name }}</div>
                            <div class="fs12-5 c-3 mt2">{{ $entry->workerProfile->location?->name ?? 'No location set' }}</div>
                        </div>
                    </div>
                    <a class="btn btn-outline btn-block" href="{{ route('admin.users.show', $entry->workerProfile->user) }}">
                        <x-ic name="user" />Open worker record
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Staffing request</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        <dt>Role</dt><dd>{{ $entry->staffingRequest->title }}</dd>
                        <dt>Reference</dt><dd class="tzs">{{ $entry->staffingRequest->reference }}</dd>
                        <dt>Company</dt><dd>{{ $entry->staffingRequest->employer->name }}</dd>
                        <dt>Location</dt><dd>{{ $entry->staffingRequest->location->name }}</dd>
                        <dt>Date</dt><dd>{{ $entry->staffingRequest->work_date->format('j M Y') }}</dd>
                        <dt>Pay</dt><dd class="tzs">{{ \App\Support\Money::rate($entry->staffingRequest->pay_amount, $entry->staffingRequest->pay_basis) }}</dd>
                    </dl>
                    <a class="btn btn-outline btn-block mt12" href="{{ route('admin.moderation.show', $entry->staffingRequest) }}">
                        <x-ic name="file" />Open request
                    </a>
                </div>
            </div>

            @if($entry->run)
                <div class="card">
                    <div class="card-head"><h3>Calculation run</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Run</dt><dd class="tzs">#{{ $entry->run->id }}</dd>
                            <dt>Trigger</dt><dd>{{ ucfirst(str_replace('_', ' ', $entry->run->trigger)) }}</dd>
                            <dt>Started by</dt><dd>{{ $entry->run->triggeredBy?->name ?? 'System' }}</dd>
                            <dt>Pairs evaluated</dt><dd class="tzs">{{ number_format($entry->run->pairs_evaluated) }}</dd>
                            <dt>Duration</dt><dd class="tzs">{{ number_format($entry->run->duration_ms) }} ms</dd>
                        </dl>
                    </div>
                </div>
            @endif

            <div class="alert a-info"><x-ic name="info" />
                <div class="fs12-5 lh15">
                    Recalculating today would use today's profile and today's request. This record preserves what was true when the score was produced.
                </div>
            </div>

        </div>
    </div>
</x-layouts.admin>
