@php
    use App\Enums\BookingStatus;
    $c = fn (BookingStatus $s) => (int) ($counts[$s->value] ?? 0);
@endphp
<x-layouts.employer title="Bookings &amp; Shifts" active="bookings" :crumbs="['Employer Portal', 'Bookings & Shifts']" search="Search bookings">

    <div class="page-head">
        <div>
            <h1>Bookings &amp; shifts</h1>
            <p class="psub">Every booking created from your staffing requests, from confirmation through to completion.</p>
        </div>
        <div class="page-act">
            @can('create', \App\Models\StaffingRequest::class)
                <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
            @endcan
        </div>
    </div>

    <div class="stats s5">
        <div class="stat"><div class="sl"><x-ic name="cal" />Confirmed</div><div class="sv">{{ $c(BookingStatus::Confirmed) }}</div><div class="sm">Booked and upcoming</div></div>
        <div class="stat"><div class="sl"><x-ic name="play" />In progress</div><div class="sv">{{ $c(BookingStatus::InProgress) }}</div><div class="sm">Workers checked in</div></div>
        <div class="stat {{ $c(BookingStatus::AwaitingApproval) ? 'attn' : '' }}"><div class="sl"><x-ic name="clock" />Awaiting approval</div><div class="sv">{{ $c(BookingStatus::AwaitingApproval) }}</div><div class="sm">Attendance to review</div></div>
        <div class="stat"><div class="sl"><x-ic name="checkc" />Completed</div><div class="sv">{{ $c(BookingStatus::Completed) }}</div><div class="sm">Approved and closed</div></div>
        <div class="stat"><div class="sl"><x-ic name="xc" />Cancelled</div><div class="sv">{{ $c(BookingStatus::Cancelled) + $c(BookingStatus::NoShow) }}</div><div class="sm">Cancelled or no show</div></div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('employer.bookings.index') }}" class="{{ $status ? '' : 'on' }}">All bookings <span class="cnt">{{ $bookings->total() }}</span></a>
                @foreach($statuses as $value => $label)
                    <a href="{{ route('employer.bookings.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ (int) ($counts[$value] ?? 0) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('employer.bookings.index') }}">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="field" style="min-width:150px">
                <input class="input" type="date" name="from" value="{{ request('from') }}" aria-label="From date">
            </div>
            <div class="field" style="min-width:150px">
                <input class="input" type="date" name="to" value="{{ request('to') }}" aria-label="To date">
            </div>
            <div class="sp"></div>
            <div class="input-icon" style="width:240px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search worker or reference">
            </div>
            <button class="btn btn-navy btn-sm" type="submit">Apply</button>
            @if(request()->hasAny(['q', 'from', 'to']))
                <a class="btn btn-outline btn-sm" href="{{ route('employer.bookings.index', ['status' => $status]) }}">Clear</a>
            @endif
        </form>

        @if($bookings->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="cal" /></span>
                <h4>No bookings match this view</h4>
                <p>Bookings are created when you confirm a team on a staffing request. A shortlist on its own is not a booking.</p>
                <a class="btn btn-outline" href="{{ route('employer.requests.index') }}">Open staffing requests</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Booking</th><th>Worker</th><th>Branch</th><th>Date &amp; time</th>
                            <th>Pay basis</th><th class="num">Hours</th><th class="num">Cost</th><th>Status</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $booking)
                            @php
                                $att = $booking->attendance;
                                $cost = $booking->costRecord;
                                $hours = $att?->approved_hours ?? $att?->recorded_hours;
                            @endphp
                            <tr>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $booking->staffingRequest->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $booking->reference }}</span>
                                </td>
                                <td>
                                    <div class="who">
                                        <span class="av av-xs av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                                        <span class="nm" style="font-size:13px">{{ $booking->workerProfile->user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $booking->staffingRequest->branch?->name ?? $booking->staffingRequest->location->name }}</td>
                                <td class="tzs">{{ $booking->scheduled_start->format('D j M') }} &middot; {{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }}</td>
                                <td class="tzs">{{ $booking->payLabel() }}</td>
                                <td class="num">
                                    @if($booking->pay_basis->isHourly())
                                        {{ $hours !== null ? \App\Support\Money::hours($hours) : '—' }}
                                    @else
                                        {{ $booking->isCompleted() ? '1 '.($booking->pay_basis === \App\Enums\PayBasis::PerDay ? 'day' : 'shift') : '—' }}
                                    @endif
                                </td>
                                <td class="num {{ $cost ? 'strong tzs' : 'c-3' }}">{{ $cost ? $cost->amountLabel() : '—' }}</td>
                                <td>
                                    <span class="badge {{ $booking->status->badge() }}">
                                        @if($booking->status === BookingStatus::InProgress)<span class="dot"></span>@endif
                                        @if($booking->status === BookingStatus::AwaitingApproval)<x-ic name="clock" />@endif
                                        @if($booking->status === BookingStatus::Completed)<x-ic name="check" />@endif
                                        {{ $booking->status->label() }}
                                    </span>
                                </td>
                                <td class="t-r">
                                    @if($booking->status === BookingStatus::AwaitingApproval && auth()->user()->can('approve', $att))
                                        <a class="row-link" href="{{ route('employer.attendance.index') }}">Approve</a>
                                    @else
                                        <a class="row-link" href="{{ route('employer.bookings.show', $booking) }}">Open</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Cost is calculated from the pay basis and the attendance you approved.</span>
                {{ $bookings->onEachSide(1)->links('pagination.portal', ['unit' => 'bookings']) }}
            </div>
        @endif
    </div>
</x-layouts.employer>
