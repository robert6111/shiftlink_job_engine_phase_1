@php
    $toneMap = [
        'warn' => ['--gold-050', '--gold-600', 'var(--gold-100)', '#FFFDF8'],
        'info' => ['--info-bg', '--info-fg', 'var(--line)', '#fff'],
        'gold' => ['--teal-050', '--teal-700', 'var(--line)', '#fff'],
        'err' => ['--err-bg', '--err-fg', 'var(--err-bd)', '#FFFBFB'],
    ];
@endphp
<x-layouts.employer title="Employer Dashboard" active="dashboard" :crumbs="['Employer Portal', 'Dashboard']">

    <div class="page-head">
        <div>
            <h1>Welcome back, {{ $employer->name }}</h1>
            <p class="psub">{{ now()->format('l j F Y') }} &middot; Here is what needs your attention today.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('employer.bookings.index') }}"><x-ic name="cal" />View Bookings</a>
            @can('create', \App\Models\StaffingRequest::class)
                <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
            @endcan
        </div>
    </div>

    @unless($employer->isApproved())
        <div class="alert a-warn mb20"><x-ic name="shield" />
            <div>
                <span class="at">Your company is {{ strtolower($employer->status->label()) }}</span>
                You can complete your company profile and upload business documents now. Publishing staffing requests,
                booking workers and approving attendance become available once ShiftLink TZ approves the company.
                @if($employer->review_notes) <br><b>Reviewer note:</b> {{ $employer->review_notes }} @endif
            </div>
        </div>
    @endunless

    <div class="stats s5">
        <div class="stat">
            <div class="sl"><x-ic name="briefcase" />Active staffing requests</div>
            <div class="sv">{{ $stats['active_requests'] }}</div>
            <div class="sm">{{ $stats['still_filling'] }} still filling</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="inbox" />Pending applications</div>
            <div class="sv">{{ $stats['pending_applications'] }}</div>
            <div class="sm">Awaiting your review</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="users" />Confirmed workers</div>
            <div class="sv">{{ $stats['confirmed_workers'] }}</div>
            <div class="sm">Booked and not yet completed</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="cal" />Upcoming shifts</div>
            <div class="sv">{{ $stats['upcoming_shifts'] }}</div>
            <div class="sm">
                @if($todaysShifts->isNotEmpty())
                    Next starts {{ $todaysShifts->first()->scheduled_start->format('H:i') }} today
                @else
                    Nothing scheduled today
                @endif
            </div>
        </div>
        <div class="stat {{ $stats['pending_attendance'] ? 'attn' : '' }}">
            <div class="sl"><x-ic name="clock" />Attendance to approve</div>
            <div class="sv">{{ $stats['pending_attendance'] }}</div>
            <div class="sm">
                @if($stats['pending_attendance'])<span class="c-gold fw6">Action needed</span>@else Nothing waiting @endif
            </div>
        </div>
    </div>

    <div class="cols c-2-1">

        <div class="fc g16">

            <div class="card">
                <div class="card-head">
                    <div><h3>Needs your attention</h3><div class="sub">Items waiting on someone in your team</div></div>
                </div>
                <div style="padding:14px 18px">
                    @forelse($attention as $item)
                        @php($tone = $toneMap[$item['tone']] ?? $toneMap['info'])
                        <div class="queue {{ $loop->last ? '' : '' }}"
                             style="border-color:{{ $tone[2] }};background:{{ $tone[3] }};{{ $loop->last ? 'margin-bottom:0' : '' }}">
                            <span class="qi" style="background:var({{ $tone[0] }});color:var({{ $tone[1] }})"><x-ic :name="$item['icon']" /></span>
                            <div>
                                <div class="qt">{{ $item['label'] }}</div>
                                <div class="qs">{{ $item['action'] }}</div>
                            </div>
                            @if($item['count'] !== null)
                                <div class="qn"><b>{{ $item['count'] }}</b><span>{{ Str::plural('item', $item['count']) }}</span></div>
                            @endif
                            <a class="btn btn-sm {{ $loop->first ? 'btn-primary' : 'btn-outline' }}" style="margin-left:14px" href="{{ $item['url'] }}">Open</a>
                        </div>
                    @empty
                        <div class="empty" style="padding:32px 16px">
                            <span class="ei"><x-ic name="checkc" /></span>
                            <h4>Nothing is waiting on you</h4>
                            <p>Every application has been reviewed and every completed shift has approved attendance.</p>
                            @can('create', \App\Models\StaffingRequest::class)
                                <a class="btn btn-sm btn-primary mt12" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post a staffing request</a>
                            @endcan
                        </div>
                    @endforelse

                    @if($ratingsPending > 0)
                        <div class="queue" style="margin-bottom:0;border-color:var(--gold-100);background:#FFFDF8">
                            <span class="qi" style="background:var(--gold-050);color:var(--gold-600)"><x-ic name="star" /></span>
                            <div><div class="qt">Workers waiting to be rated</div><div class="qs">Completed shifts with approved attendance</div></div>
                            <div class="qn"><b>{{ $ratingsPending }}</b><span>{{ Str::plural('worker', $ratingsPending) }}</span></div>
                            <a class="btn btn-sm btn-outline" style="margin-left:14px" href="{{ route('employer.ratings.index') }}">Rate</a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <div><h3>Recent staffing requests</h3></div>
                    <a class="btn btn-sm btn-outline" href="{{ route('employer.requests.index') }}">All requests</a>
                </div>
                @if($recentRequests->isEmpty())
                    {{-- Approved employer empty state --}}
                    <div class="empty">
                        <span class="ei"><x-ic name="briefcase" /></span>
                        <h4>No staffing requests yet</h4>
                        <p>Post your first staffing request with the role, date, shift time, headcount and the rate with its pay basis. ShiftLink TZ then matches verified workers and shows you why each one fits.</p>
                        @can('create', \App\Models\StaffingRequest::class)
                            <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
                        @else
                            <span class="fs13 c-3 mt12">Your company must be approved before requests can be posted.</span>
                        @endcan
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Role</th><th>Branch</th><th>Date &amp; time</th><th>Filled</th><th>Pay</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach($recentRequests as $request)
                                    <tr>
                                        <td class="strong">{{ $request->title }}</td>
                                        <td>{{ $request->branch?->name ?? $request->location->name }}</td>
                                        <td class="tzs">{{ $request->work_date->format('D j M') }} &middot; {{ $request->timeRange() }}</td>
                                        <td>
                                            <div class="f ac g8">
                                                <span class="meter" style="width:56px"><i style="width:{{ $request->headcount > 0 ? round(($request->positions_filled / $request->headcount) * 100) : 0 }}%"></i></span>
                                                <span class="fs12 fw6 c-1">{{ $request->positions_filled }}/{{ $request->headcount }}</span>
                                            </div>
                                        </td>
                                        <td class="tzs strong">{{ \App\Support\Money::amount($request->pay_amount) }} <span class="c-3 fw5">{{ $request->pay_basis->suffix() }}</span></td>
                                        <td><span class="badge {{ $request->status->badge() }}">{{ $request->status->label() }}</span></td>
                                        <td class="t-r"><a class="row-link" href="{{ route('employer.requests.show', $request) }}">Open</a></td>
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
                    <h3>Today's shifts</h3>
                    @if($todaysShifts->isNotEmpty())<span class="badge b-teal">{{ $todaysShifts->count() }} today</span>@endif
                </div>
                @if($todaysShifts->isEmpty())
                    <div class="empty" style="padding:28px 18px">
                        <span class="ei"><x-ic name="cal" /></span>
                        <h4 style="font-size:14px">No shifts today</h4>
                        <p style="font-size:12.5px">Confirmed bookings for today appear here with their live attendance status.</p>
                    </div>
                @else
                    <div>
                        @foreach($todaysShifts as $booking)
                            @php($att = $booking->attendance)
                            <a class="list-item" href="{{ route('employer.bookings.show', $booking) }}">
                                <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                                <div class="li-main">
                                    <div class="li-t">{{ $booking->workerProfile->user->name }}</div>
                                    <div class="li-s">{{ $booking->staffingRequest->title }}</div>
                                    <div class="li-s">{{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }}</div>
                                </div>
                                <div class="li-r">
                                    @if($att?->checked_in_at && ! $att->checked_out_at)
                                        <span class="badge b-ok"><span class="dot"></span>Checked in {{ $att->checked_in_at->format('H:i') }}</span>
                                    @elseif($att?->checked_out_at)
                                        <span class="badge {{ $att->status->badge() }}">{{ $att->status->label() }}</span>
                                    @else
                                        <span class="badge b-neutral">Starts {{ $booking->scheduled_start->format('H:i') }}</span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <div class="card-foot"><a class="fs12-5 fw6 c-teal" href="{{ route('employer.attendance.index') }}">Open attendance board</a></div>
                @endif
            </div>

            <div class="card">
                <div class="card-head"><h3>Company status</h3></div>
                <div class="card-body">
                    <div class="f ac jb mb12">
                        <span class="fs13 c-2">Verification</span>
                        <span class="badge {{ $employer->status->badge() }}"><x-ic name="shieldcheck" />{{ $employer->status->label() }}</span>
                    </div>
                    <div class="f ac jb mb12">
                        <span class="fs13 c-2">Branches</span>
                        <span class="fs13 fw65">{{ $company['branches'] }} active</span>
                    </div>
                    <div class="f ac jb mb12">
                        <span class="fs13 c-2">Team members</span>
                        <span class="fs13 fw65">{{ $company['team'] }} {{ Str::plural('user', $company['team']) }}</span>
                    </div>
                    <div class="f ac jb">
                        <span class="fs13 c-2">Requests published</span>
                        <span class="fs13 fw65">{{ $company['requests_published'] }}</span>
                    </div>
                </div>
                <div class="card-foot"><a class="fs12-5 fw6 c-teal" href="{{ route('employer.company.edit') }}">Company profile</a></div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Recent activity</h3></div>
                <div class="card-body">
                    @if($activity->isEmpty())
                        <p class="fs13 c-3">Nothing recorded yet. Actions your team takes are written to an audit trail and summarised here.</p>
                    @else
                        <ul class="tl">
                            @foreach($activity as $entry)
                                <li class="{{ $loop->index > 1 ? 'mut' : '' }}">
                                    <div class="tt">{{ $entry->summary ?? \App\Enums\AuditAction::label($entry->action) }}</div>
                                    <div class="tm">{{ $entry->created_at->diffForHumans() }} &middot; by {{ $entry->user?->name ?? 'System' }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-layouts.employer>
