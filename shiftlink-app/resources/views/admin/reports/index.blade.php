@php
    $periods = [
        'month' => 'This month',
        'last_month' => 'Last month',
        'quarter' => 'This quarter',
        'year' => 'This year',
        'all' => 'All time',
    ];
    $fill = fn ($requested, $filled) => $requested > 0 ? round(($filled / $requested) * 100) : 0;
@endphp
<x-layouts.admin title="Platform Reports" active="reports"
    :crumbs="['Admin Portal', 'Reports']" search="Search reports">

    @push('head')
        <style>
            .rgrid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}
            @media (max-width:1100px){.rgrid{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Platform reports</h1>
            <p class="psub">Every figure on this page is a live count from the database for the period shown. Nothing is projected, estimated or rounded up.</p>
        </div>
        <div class="page-act">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="f ac g10">
                <select class="select" name="period" style="width:160px" onchange="this.form.submit()">
                    @foreach($periods as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-sm btn-navy" type="submit">Apply</button></noscript>
            </form>
        </div>
    </div>

    <div class="alert a-info mb20"><x-ic name="info" />
        <div>
            <span class="at">{{ $periods[$period] }}: {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}</span>
            Counts described as "in period" use the date the record was created, published, confirmed or approved, whichever is the meaningful date for that record. Totals without a period qualifier are current platform totals.
        </div>
    </div>

    <div class="stats s4 mb20">
        <div class="stat">
            <div class="sl"><x-ic name="users" />Registered workers</div>
            <div class="sv">{{ number_format($people['registered_workers']) }}</div>
            <div class="sm">{{ number_format($people['new_workers']) }} joined in period</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="building" />Registered employers</div>
            <div class="sv">{{ number_format($people['registered_employers']) }}</div>
            <div class="sm">{{ number_format($people['approved_employers']) }} approved</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="file" />Requests in period</div>
            <div class="sv">{{ number_format($staffing['requests_created']) }}</div>
            <div class="sm">{{ number_format($staffing['live_now']) }} live now</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Bookings confirmed</div>
            <div class="sv">{{ number_format($staffing['bookings']) }}</div>
            <div class="sm">{{ number_format($staffing['completed_bookings']) }} completed</div>
        </div>
    </div>

    <div class="rgrid">

        <div class="card">
            <div class="card-head"><h3>People</h3></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Registered workers</dt><dd class="tzs">{{ number_format($people['registered_workers']) }}</dd>
                    <dt>Joined in period</dt><dd class="tzs">{{ number_format($people['new_workers']) }}</dd>
                    <dt>Identity verified</dt><dd class="tzs">{{ number_format($people['verified_workers']) }}</dd>
                    <dt>Awaiting verification</dt><dd class="tzs">{{ number_format($people['pending_verification']) }}</dd>
                    <dt>Ready for matching</dt>
                    <dd class="tzs">{{ number_format($people['match_ready_workers']) }}
                        <span class="c-3 fw5">of {{ number_format($people['registered_workers']) }}</span></dd>
                    <dt>Registered companies</dt><dd class="tzs">{{ number_format($people['registered_employers']) }}</dd>
                    <dt>Companies joined in period</dt><dd class="tzs">{{ number_format($people['new_employers']) }}</dd>
                    <dt>Approved companies</dt><dd class="tzs">{{ number_format($people['approved_employers']) }}</dd>
                    <dt>Awaiting approval</dt><dd class="tzs">{{ number_format($people['pending_employers']) }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Staffing activity in period</h3></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Requests created</dt><dd class="tzs">{{ number_format($staffing['requests_created']) }}</dd>
                    <dt>Requests published</dt><dd class="tzs">{{ number_format($staffing['requests_published']) }}</dd>
                    <dt>Requests rejected in moderation</dt><dd class="tzs">{{ number_format($staffing['requests_rejected']) }}</dd>
                    <dt>Requests completed</dt><dd class="tzs">{{ number_format($staffing['requests_completed']) }}</dd>
                    <dt>Workers requested</dt><dd class="tzs">{{ number_format($staffing['workers_requested']) }}</dd>
                    <dt>Positions filled</dt>
                    <dd class="tzs">{{ number_format($staffing['workers_booked']) }}
                        <span class="c-3 fw5">{{ $fill($staffing['workers_requested'], $staffing['workers_booked']) }}% of requested</span></dd>
                    <dt>Applications received</dt><dd class="tzs">{{ number_format($staffing['applications']) }}</dd>
                    <dt>Bookings confirmed</dt><dd class="tzs">{{ number_format($staffing['bookings']) }}</dd>
                    <dt>Bookings completed</dt><dd class="tzs">{{ number_format($staffing['completed_bookings']) }}</dd>
                    <dt>Bookings cancelled</dt><dd class="tzs">{{ number_format($staffing['cancelled_bookings']) }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Attendance and tracked amounts</h3></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Attendance approved in period</dt><dd class="tzs">{{ number_format($attendance['approved']) }}</dd>
                    <dt>Awaiting approval now</dt><dd class="tzs">{{ number_format($attendance['awaiting']) }}</dd>
                    <dt>Corrections requested now</dt><dd class="tzs">{{ number_format($attendance['corrections']) }}</dd>
                    <dt>Approved hours</dt><dd class="tzs">{{ \App\Support\Money::hours($attendance['approved_hours']) }}</dd>
                    <dt>Worker earnings tracked</dt><dd class="tzs strong">{{ \App\Support\Money::amount($attendance['tracked_earnings']) }}</dd>
                    <dt>Employer cost tracked</dt><dd class="tzs strong">{{ \App\Support\Money::amount($attendance['tracked_costs']) }}</dd>
                </dl>
                <div class="alert a-warn mt14"><x-ic name="wallet" />
                    <div class="fs12-5 lh15">
                        These are amounts the platform has <b>recorded</b> from approved attendance. ShiftLink TZ does not process payments in Phase 1 and holds no money, so nothing here represents a transfer that the platform made.
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Matching</h3></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Current stored scores</dt><dd class="tzs">{{ number_format($matching['stored_scores']) }}</dd>
                    <dt>Calculations in period</dt><dd class="tzs">{{ number_format($matching['calculations']) }}</dd>
                    <dt>Average current score</dt>
                    <dd class="tzs">{{ $matching['average_score'] ? number_format((float) $matching['average_score'], 1).'%' : 'No scores yet' }}</dd>
                    <dt>At or above the {{ config('shiftlink.matching.recommendation_threshold') }}% threshold</dt>
                    <dd class="tzs">{{ number_format($matching['above_threshold']) }}</dd>
                    <dt>Applications with a recorded score</dt><dd class="tzs">{{ number_format($matching['applications_from_matches']) }}</dd>
                    <dt>Average score when applying</dt>
                    <dd class="tzs">{{ $matching['average_applied_score'] ? number_format((float) $matching['average_applied_score'], 1).'%' : '—' }}</dd>
                </dl>
                <a class="btn btn-outline btn-block mt12" href="{{ route('admin.matching.rules') }}"><x-ic name="sliders" />Matching rules</a>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Requests by location</h3></div>
            <div class="card-body">
                @if($byLocation->isEmpty())
                    <p class="fs13 c-3">No staffing requests were created in this period.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Location</th><th class="num">Requests</th><th class="num">Workers wanted</th><th class="num">Filled</th><th class="num">Fill rate</th></tr></thead>
                            <tbody>
                                @foreach($byLocation as $row)
                                    <tr>
                                        <td>{{ $row->location?->name ?? 'Unspecified' }}</td>
                                        <td class="num tnum">{{ number_format($row->requests) }}</td>
                                        <td class="num tnum">{{ number_format((int) $row->requested) }}</td>
                                        <td class="num tnum">{{ number_format((int) $row->filled) }}</td>
                                        <td class="num tnum">{{ $fill((int) $row->requested, (int) $row->filled) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Requests by work category</h3></div>
            <div class="card-body">
                @if($byCategory->isEmpty())
                    <p class="fs13 c-3">No staffing requests were created in this period.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Category</th><th class="num">Requests</th><th class="num">Workers wanted</th><th class="num">Filled</th><th class="num">Fill rate</th></tr></thead>
                            <tbody>
                                @foreach($byCategory as $row)
                                    <tr>
                                        <td>{{ $row->category?->name ?? 'Unspecified' }}</td>
                                        <td class="num tnum">{{ number_format($row->requests) }}</td>
                                        <td class="num tnum">{{ number_format((int) $row->requested) }}</td>
                                        <td class="num tnum">{{ number_format((int) $row->filled) }}</td>
                                        <td class="num tnum">{{ $fill((int) $row->requested, (int) $row->filled) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Requests by work type</h3></div>
            <div class="card-body">
                @if($byWorkType->isEmpty())
                    <p class="fs13 c-3">No staffing requests were created in this period.</p>
                @else
                    @php($maxType = $byWorkType->max('requests') ?: 1)
                    @foreach($byWorkType as $row)
                        <div class="bar-row" style="margin-bottom:9px">
                            <span class="bl">{{ $row->workType?->name ?? 'Unspecified' }}</span>
                            <span class="meter"><i style="width:{{ ($row->requests / $maxType) * 100 }}%"></i></span>
                            <span class="bv">{{ number_format($row->requests) }}</span>
                        </div>
                    @endforeach
                    <div class="alert a-neutral mt14"><x-ic name="ban" />
                        <div class="fs12-5 lh15">ShiftLink TZ handles flexible work only. Permanent employment is not a work type on this platform and never appears in these figures.</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Applications and cases</h3></div>
            <div class="card-body">
                <div class="fs13 fw65 mb8">Applications in period by status</div>
                @if($applicationsByStatus->isEmpty())
                    <p class="fs13 c-3">No applications were made in this period.</p>
                @else
                    @php($maxApp = $applicationsByStatus->max() ?: 1)
                    @foreach($applicationsByStatus as $statusValue => $count)
                        <div class="bar-row" style="margin-bottom:9px">
                            <span class="bl">{{ $statuses[$statusValue] ?? $statusValue }}</span>
                            <span class="meter"><i style="width:{{ ($count / $maxApp) * 100 }}%"></i></span>
                            <span class="bv">{{ number_format($count) }}</span>
                        </div>
                    @endforeach
                @endif

                <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                    <div class="fs13 fw65 mb8">Dispute cases</div>
                    <dl class="dl tight">
                        <dt>Raised in period</dt><dd class="tzs">{{ number_format($complaints['raised']) }}</dd>
                        <dt>Open now</dt><dd class="tzs">{{ number_format($complaints['open']) }}</dd>
                        <dt>Resolved in period</dt><dd class="tzs">{{ number_format($complaints['resolved']) }}</dd>
                    </dl>
                    @if($complaints['by_category']->isNotEmpty())
                        <div class="f wrapf g7 mt10">
                            @foreach($complaints['by_category'] as $categoryValue => $count)
                                <span class="chip">{{ \App\Enums\ComplaintCategory::tryFrom($categoryValue)?->label() ?? $categoryValue }} &middot; {{ $count }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <div class="alert a-neutral mt20"><x-ic name="shield" />
        <div class="fs12-5 lh15">
            No figure on this page is published anywhere on the public website. ShiftLink TZ does not advertise platform statistics it cannot substantiate.
        </div>
    </div>
</x-layouts.admin>
