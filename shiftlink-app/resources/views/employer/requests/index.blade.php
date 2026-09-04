@php
    use App\Enums\StaffingRequestStatus;
    $c = fn (string $value) => (int) ($counts[$value] ?? 0);
    $live = $c(StaffingRequestStatus::Requested->value) + $c(StaffingRequestStatus::Matching->value)
        + $c(StaffingRequestStatus::PartiallyFilled->value);
@endphp
<x-layouts.employer title="Staffing Requests" active="requests" :crumbs="['Employer Portal', 'Staffing Requests']" search="Search requests">

    <div class="page-head">
        <div>
            <h1>Staffing requests</h1>
            <p class="psub">Everything your company has requested, from draft through moderation, matching, booking and completion.</p>
        </div>
        <div class="page-act">
            @can('create', \App\Models\StaffingRequest::class)
                <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
            @endcan
        </div>
    </div>

    <div class="stats s4">
        <div class="stat"><div class="sl"><x-ic name="file" />Drafts</div><div class="sv">{{ $c(StaffingRequestStatus::Draft->value) }}</div><div class="sm">Not yet submitted</div></div>
        <div class="stat"><div class="sl"><x-ic name="flag" />Awaiting moderation</div><div class="sv">{{ $c(StaffingRequestStatus::PendingModeration->value) }}</div><div class="sm">With ShiftLink TZ</div></div>
        <div class="stat"><div class="sl"><x-ic name="target" />Live and matching</div><div class="sv">{{ $live }}</div><div class="sm">Visible to workers</div></div>
        <div class="stat"><div class="sl"><x-ic name="checkc" />Completed</div><div class="sv">{{ $c(StaffingRequestStatus::Completed->value) }}</div><div class="sm">Attendance approved</div></div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('employer.requests.index') }}" class="{{ $status ? '' : 'on' }}">All <span class="cnt">{{ $requests->total() }}</span></a>
                @foreach($statuses as $value => $label)
                    @continue($c($value) === 0 && $status !== $value)
                    <a href="{{ route('employer.requests.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ $c($value) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('employer.requests.index') }}">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="sp"></div>
            <div class="input-icon" style="width:260px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search role or reference">
            </div>
            <button class="btn btn-navy btn-sm" type="submit">Search</button>
            @if(request('q'))
                <a class="btn btn-outline btn-sm" href="{{ route('employer.requests.index', ['status' => $status]) }}">Clear</a>
            @endif
        </form>

        @if($requests->total() === 0)
            {{-- Approved employer empty state --}}
            <div class="empty">
                <span class="ei"><x-ic name="briefcase" /></span>
                <h4>No staffing requests yet</h4>
                <p>Post your first staffing request with the role, date, shift time, headcount and the rate with its pay basis. ShiftLink TZ then matches verified workers and shows you exactly why each one fits.</p>
                @can('create', \App\Models\StaffingRequest::class)
                    <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
                @else
                    <span class="fs13 c-3 mt12">Your company must be approved by ShiftLink TZ before requests can be posted.</span>
                @endcan
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Role</th><th>Branch</th><th>Date &amp; time</th><th class="num">Applicants</th><th>Filled</th><th>Pay</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $item)
                            <tr>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $item->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $item->reference }} &middot; {{ $item->workType->name }}</span>
                                </td>
                                <td>{{ $item->branch?->name ?? $item->location->name }}</td>
                                <td class="tzs">{{ $item->work_date->format('D j M') }} &middot; {{ $item->timeRange() }}</td>
                                <td class="num">{{ $item->applications_count }}</td>
                                <td>
                                    <div class="f ac g8">
                                        <span class="meter" style="width:56px"><i style="width:{{ $item->headcount > 0 ? round(($item->positions_filled / $item->headcount) * 100) : 0 }}%"></i></span>
                                        <span class="fs12 fw6 c-1">{{ $item->positions_filled }}/{{ $item->headcount }}</span>
                                    </div>
                                </td>
                                <td class="tzs strong">{{ \App\Support\Money::amount($item->pay_amount) }} <span class="c-3 fw5">{{ $item->pay_basis->suffix() }}</span></td>
                                <td>
                                    <span class="badge {{ $item->status->badge() }}">{{ $item->status->label() }}</span>
                                    @if($item->moderation_status === \App\Enums\ModerationStatus::Rejected)
                                        <span class="badge b-err mt4">Rejected</span>
                                    @endif
                                </td>
                                <td class="t-r"><a class="row-link" href="{{ route('employer.requests.show', $item) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Requests become visible to workers once ShiftLink TZ moderation approves them.</span>
                {{ $requests->onEachSide(1)->links('pagination.portal', ['unit' => 'requests']) }}
            </div>
        @endif
    </div>
</x-layouts.employer>
