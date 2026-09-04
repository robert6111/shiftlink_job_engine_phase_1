@php
    $periods = [
        'month' => 'This month',
        'last_month' => 'Last month',
        'quarter' => 'This quarter',
        'year' => 'This year',
        'all' => 'All time',
    ];
    $talentIds = $employer->talentPool()->pluck('worker_profile_id');
@endphp
<x-layouts.employer title="Reports &amp; Insights" active="reports" :crumbs="['Employer Portal', 'Reports & Insights']" search="Search reports">

    <div class="page-head">
        <div>
            <h1>Reports &amp; insights</h1>
            <p class="psub">
                Staffing activity for {{ $employer->name }} &middot;
                {{ $from->format('j M Y') }} – {{ $to->format('j M Y') }}
            </p>
        </div>
        <div class="page-act">
            <form method="GET" action="{{ route('employer.reports.index') }}">
                <select class="select" name="period" data-autosubmit style="width:170px" aria-label="Reporting period">
                    @foreach($periods as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="stats s5">
        <div class="stat"><div class="sl"><x-ic name="briefcase" />Staffing requests</div><div class="sv">{{ $summary['requests_created'] }}</div><div class="sm">Created this period</div></div>
        <div class="stat"><div class="sl"><x-ic name="checkc" />Workers booked</div><div class="sv">{{ $summary['workers_booked'] }}</div><div class="sm">{{ $summary['fill_rate'] }}% fill rate</div></div>
        <div class="stat"><div class="sl"><x-ic name="users" />Bookings</div><div class="sv">{{ $summary['bookings'] }}</div><div class="sm">{{ $summary['completion_rate'] }}% completed</div></div>
        <div class="stat"><div class="sl"><x-ic name="clock" />Approved hours</div><div class="sv">{{ number_format($summary['approved_hours'], 1) }}</div><div class="sm">From approved attendance</div></div>
        <div class="stat">
            <div class="sl"><x-ic name="star" />Average rating you gave</div>
            <div class="sv">{{ $ratingSummary['average_given'] ? number_format((float) $ratingSummary['average_given'], 1) : '—' }}</div>
            <div class="sm">From {{ $ratingSummary['given'] }} rated {{ Str::plural('shift', $ratingSummary['given']) }}</div>
        </div>
    </div>

    <div class="cols c-1-1 mb16">

        <div class="card">
            <div class="card-head"><div><h3>Requests by category</h3><div class="sub">Filled versus requested this period</div></div></div>
            @if($byCategory->isEmpty())
                <div class="empty" style="padding:34px 20px"><span class="ei"><x-ic name="briefcase" /></span><h4 style="font-size:14.5px">No requests in this period</h4><p style="font-size:12.5px">Change the period, or post a staffing request to start building a record.</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Category</th><th class="num">Requests</th><th class="num">Requested</th><th class="num">Filled</th><th class="num">Fill rate</th></tr></thead>
                        <tbody>
                            @foreach($byCategory as $row)
                                <tr>
                                    <td class="strong">{{ $row->category?->name ?? 'Uncategorised' }}</td>
                                    <td class="num">{{ $row->requests }}</td>
                                    <td class="num">{{ $row->requested }}</td>
                                    <td class="num">{{ $row->filled }}</td>
                                    <td class="num">{{ $row->requested > 0 ? round(($row->filled / $row->requested) * 100).'%' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div><h3>Applications by status</h3><div class="sub">Applications received this period</div></div></div>
            @if($applicationsByStatus->isEmpty())
                <div class="empty" style="padding:34px 20px"><span class="ei"><x-ic name="inbox" /></span><h4 style="font-size:14.5px">No applications in this period</h4><p style="font-size:12.5px">Applications appear once a published request starts receiving them.</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Status</th><th class="num">Applications</th><th>Share</th></tr></thead>
                        <tbody>
                            @php($totalApps = max(1, $applicationsByStatus->sum()))
                            @foreach($statuses as $value => $label)
                                @php($n = (int) ($applicationsByStatus[$value] ?? 0))
                                @continue($n === 0)
                                <tr>
                                    <td class="strong">{{ $label }}</td>
                                    <td class="num">{{ $n }}</td>
                                    <td><div class="f ac g8"><span class="meter" style="width:110px"><i style="width:{{ round(($n / $totalApps) * 100) }}%"></i></span><span class="fs12 c-3">{{ round(($n / $totalApps) * 100) }}%</span></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-foot">
                    <div class="f ac jb wrapf g10">
                        <span class="fs12-5 c-3">{{ $summary['no_shows'] }} no-{{ Str::plural('show', $summary['no_shows']) }} recorded this period.</span>
                        <a class="fs12-5 fw6 c-teal" href="{{ route('employer.attendance.index') }}">Open approval queue</a>
                    </div>
                </div>
            @endif
        </div>

    </div>

    <div class="cols c-1-1 mb16">

        <div class="card">
            <div class="card-head"><div><h3>Cost by staffing request</h3><div class="sub">Based on approved attendance</div></div></div>
            @if($byRequest->isEmpty())
                <div class="empty" style="padding:34px 20px"><span class="ei"><x-ic name="wallet" /></span><h4 style="font-size:14.5px">No costs in this period</h4><p style="font-size:12.5px">Costs are recorded as soon as you approve the attendance for a completed booking.</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Request</th><th>Pay basis</th><th class="num">Units approved</th><th class="num">Cost</th></tr></thead>
                        <tbody>
                            @foreach($byRequest as $row)
                                @continue(! $row->cost_total)
                                <tr>
                                    <td class="strong">{{ $row->title }} &middot; <span class="c-3">{{ $row->reference }}</span></td>
                                    <td class="tzs">{{ \App\Support\Money::rate($row->pay_amount, $row->pay_basis) }}</td>
                                    <td class="num">
                                        @if($row->pay_basis->isHourly())
                                            {{ \App\Support\Money::hours((float) $row->hours_total) }}
                                        @else
                                            {{ $row->booked_count }} {{ $row->pay_basis === \App\Enums\PayBasis::PerDay ? 'days' : 'shifts' }}
                                        @endif
                                    </td>
                                    <td class="num strong tzs">{{ \App\Support\Money::amount((int) $row->cost_total) }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td class="strong" style="color:var(--ink)">Total approved cost</td>
                                <td></td><td></td>
                                <td class="num strong tzs" style="font-size:14px">{{ \App\Support\Money::amount($summary['total_cost']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head">
                <div><h3>Worker performance</h3><div class="sub">Most-booked workers this period</div></div>
                <a class="btn btn-sm btn-outline" href="{{ route('employer.talent.index') }}">Talent pool</a>
            </div>
            @if($topWorkers->isEmpty())
                <div class="empty" style="padding:34px 20px"><span class="ei"><x-ic name="users" /></span><h4 style="font-size:14.5px">No completed shifts yet</h4><p style="font-size:12.5px">Worker performance appears once bookings complete and attendance is approved.</p></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Worker</th><th class="num">Shifts</th><th class="num">Rating</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($topWorkers as $row)
                                @php($worker = $row->workerProfile)
                                <tr>
                                    <td>
                                        <div class="who">
                                            <span class="av av-xs av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                                            <span class="nm" style="font-size:13px">{{ $worker->user->name }}</span>
                                        </div>
                                    </td>
                                    <td class="num">{{ $row->shifts }}</td>
                                    <td class="num">{{ $worker->rating_count ? number_format((float) $worker->rating_average, 1) : '—' }}</td>
                                    <td>
                                        @if($talentIds->contains($worker->id))
                                            <span class="badge b-gold">Talent pool</span>
                                        @else
                                            <span class="badge b-neutral">Not saved</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>

    <div class="alert a-neutral"><x-ic name="info" />
        <div class="fs12-5 lh15">
            Every figure on this page is queried from your company's own records. Costs come from approved attendance and keep the pay basis each booking was made on.
        </div>
    </div>
</x-layouts.employer>
