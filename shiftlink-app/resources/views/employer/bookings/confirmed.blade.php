@php
    $hours = $request->scheduledHours();
    $indicativeTotal = $bookings->sum(fn ($b) => $b->indicativeCost());
    $references = $bookings->pluck('reference');
@endphp
<x-layouts.employer title="Booking Confirmed" active="bookings"
    :crumbs="['Employer Portal', 'Staffing Requests', $request->title, 'Booked']">

    <div class="page-head">
        <div>
            <h1>Team booked</h1>
            <p class="psub">
                {{ $request->title }} &middot; {{ $request->branch?->name ?? $request->location->name }} &middot;
                {{ $request->work_date->format('D j M Y') }}, {{ $request->timeRange() }} &middot;
                {{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('employer.requests.show', $request) }}">Back to request</a>
            <a class="btn btn-primary" href="{{ route('employer.bookings.index') }}"><x-ic name="cal" />All bookings</a>
        </div>
    </div>

    {{-- Approved "Booking confirmed" success state --}}
    <div class="card" style="max-width:660px;margin:0 auto">
        <div class="card-body t-c" style="padding:36px 32px 28px">
            <span style="width:60px;height:60px;border-radius:50%;background:var(--ok-bg);color:var(--ok-fg);display:flex;align-items:center;justify-content:center;margin:0 auto 18px">
                <x-ic name="checkc" w="30" />
            </span>
            <h3 style="font-size:19px">{{ $bookings->count() }} {{ Str::plural('worker', $bookings->count()) }} booked</h3>
            <p class="fs13-5 c-2 mt8 lh16" style="max-width:420px;margin:8px auto 0">
                {{ $bookings->count() }} {{ Str::plural('worker', $bookings->count()) }}
                {{ $bookings->count() === 1 ? 'has' : 'have' }} been booked for {{ $request->title }}
                at {{ $request->branch?->name ?? $request->location->name }} on
                {{ $request->work_date->format('l j F') }}, {{ $request->timeRange() }}.
                Shift instructions have been sent to each of them.
            </p>

            <div class="bdr p14 mt20" style="text-align:left">
                <div class="f ac jb mb8 g10">
                    <span class="fs13 c-2">Booking {{ Str::plural('reference', $references->count()) }}</span>
                    <span class="fs13 fw65">{{ $references->take(3)->implode(', ') }}{{ $references->count() > 3 ? ' +'.($references->count() - 3).' more' : '' }}</span>
                </div>
                <div class="f ac jb mb8">
                    <span class="fs13 c-2">Team status</span>
                    <span class="badge {{ $request->isFull() ? 'b-ok' : 'b-warn' }}">{{ $request->positions_filled }} of {{ $request->headcount }} confirmed</span>
                </div>
                <div class="f ac jb mb8">
                    <span class="fs13 c-2">Pay basis</span>
                    <span class="fs13 fw65 tzs">{{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}</span>
                </div>
                <div class="f ac jb">
                    <span class="fs13 c-2">Indicative cost, this team</span>
                    <span class="fs13 fw65 tzs">{{ \App\Support\Money::amount($indicativeTotal) }}</span>
                </div>
                <div class="c-3 mt6" style="font-size:11.5px">
                    Based on {{ \App\Support\Money::hours($hours) }} scheduled per worker. The final cost follows the attendance you approve.
                </div>
            </div>

            <div class="alert a-info mt16" style="text-align:left"><x-ic name="clock" />
                <div class="fs12-5">Workers check in and out on the day of the shift. Their attendance appears in your approval queue as soon as they check out.</div>
            </div>
        </div>

        <div class="card-body" style="border-top:1px solid var(--line-2);padding-top:0">
            <div class="fs12-5 fw7 c-3 mb10 mt16" style="letter-spacing:.05em">BOOKED TEAM</div>
            <div class="bdr">
                @forelse($bookings as $booking)
                    <a class="list-item" href="{{ route('employer.bookings.show', $booking) }}">
                        <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                        <div class="li-main">
                            <div class="li-t">{{ $booking->workerProfile->user->name }}</div>
                            <div class="li-s">{{ $booking->reference }} &middot; {{ $booking->workerProfile->area ?: $booking->workerProfile->location?->name }}</div>
                        </div>
                        <div class="li-r">
                            <div class="fs13 fw65 tzs">{{ \App\Support\Money::amount($booking->indicativeCost()) }}</div>
                            <div class="fs11 c-3">indicative cost</div>
                        </div>
                    </a>
                @empty
                    <div class="p14 fs13 c-3">No active bookings on this request.</div>
                @endforelse
            </div>
        </div>

        <div class="modal-foot" style="justify-content:center">
            <a class="btn btn-outline" href="{{ route('employer.matches.show', $request) }}">Back to matches</a>
            <a class="btn btn-primary" href="{{ route('employer.bookings.index') }}"><x-ic name="cal" />View bookings</a>
        </div>
    </div>
</x-layouts.employer>
