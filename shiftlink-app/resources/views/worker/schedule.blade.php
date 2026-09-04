@php
    $grouped = $bookings->getCollection()->groupBy(fn ($b) => $b->scheduled_start->toDateString());
    $week = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek()->addDays($i));
    $bookedDates = $bookings->getCollection()->map(fn ($b) => $b->scheduled_start->toDateString())->unique();
@endphp
<x-layouts.worker title="My Schedule" active="schedule">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:12px 16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .strip{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
            .strip .sd{border-radius:var(--r);border:1px solid var(--line-2);background:#fff;padding:8px 0;text-align:center}
            .strip .sd .dw{font-size:10px;font-weight:700;color:var(--ink-4);letter-spacing:.04em}
            .strip .sd .dn{font-size:15px;font-weight:700;margin-top:3px;color:var(--ink-2)}
            .strip .sd .dt{width:5px;height:5px;border-radius:50%;background:var(--teal-500);margin:4px auto 0}
            .strip .sd.on{background:var(--navy-800);border-color:var(--navy-800)}
            .strip .sd.on .dw{color:rgba(255,255,255,.62)}
            .strip .sd.on .dn{color:#fff}
            .strip .sd.on .dt{background:#7FD3CE}
            .daylab{font-size:11.5px;font-weight:700;color:var(--ink-3);letter-spacing:.05em;margin:2px 0 -2px}
            .sh{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:12px 13px;box-shadow:var(--sh-1);display:flex;gap:12px}
            .sh .tm{width:56px;flex:none;text-align:center;border-right:1px solid var(--line-2);padding-right:11px}
            .sh .tm .t1{font-size:13px;font-weight:750;color:var(--ink);font-variant-numeric:tabular-nums}
            .sh .tm .t2{font-size:11px;color:var(--ink-3);margin-top:2px;font-variant-numeric:tabular-nums}
            .sh h4{font-size:13.5px;font-weight:650;line-height:1.3}
            .sh .co{font-size:11.5px;color:var(--ink-3);margin-top:2px}
            .sh.now{border-color:var(--teal-500);box-shadow:0 0 0 3px rgba(16,156,149,.11)}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar" style="border-bottom:0">
            <h1>My schedule</h1>
            <span class="fs12-5 c-3">{{ $bookings->total() }} {{ Str::plural('shift', $bookings->total()) }}</span>
        </div>
        <div style="padding:0 16px 12px" class="w-tabs">
            <a href="{{ route('worker.schedule', ['tab' => 'upcoming']) }}" class="{{ $tab === 'upcoming' ? 'on' : '' }}">Upcoming{{ $counts['upcoming'] ? ' ('.$counts['upcoming'].')' : '' }}</a>
            <a href="{{ route('worker.schedule', ['tab' => 'current']) }}" class="{{ $tab === 'current' ? 'on' : '' }}">Current{{ $counts['current'] ? ' ('.$counts['current'].')' : '' }}</a>
            <a href="{{ route('worker.schedule', ['tab' => 'completed']) }}" class="{{ $tab === 'completed' ? 'on' : '' }}">Completed</a>
        </div>
    </div>

    <div class="scroll">

        <div class="wcard" style="padding:12px">
            <div class="f ac jb mb10">
                <span class="fs13 fw7">{{ now()->format('F Y') }}</span>
                <span class="fs12 c-3">This week</span>
            </div>
            <div class="strip">
                @foreach($week as $day)
                    <div class="sd {{ $day->isToday() ? 'on' : '' }}">
                        <div class="dw">{{ strtoupper($day->format('D')) }}</div>
                        <div class="dn">{{ $day->format('j') }}</div>
                        @if($bookedDates->contains($day->toDateString()))<div class="dt"></div>@endif
                    </div>
                @endforeach
            </div>
        </div>

        @forelse($grouped as $date => $dayBookings)
            @php($day = \Illuminate\Support\Carbon::parse($date))
            <div class="daylab">
                {{ $day->isToday() ? 'TODAY · ' : ($day->isTomorrow() ? 'TOMORROW · ' : '') }}{{ strtoupper($day->format('D j F')) }}
            </div>
            @foreach($dayBookings as $booking)
                @php($att = $booking->attendance)
                <div class="sh {{ $booking->status === \App\Enums\BookingStatus::InProgress ? 'now' : '' }}">
                    <div class="tm">
                        <div class="t1">{{ $booking->scheduled_start->format('H:i') }}</div>
                        <div class="t2">{{ $booking->scheduled_end->format('H:i') }}</div>
                    </div>
                    <div class="fl1">
                        <div class="f as jb g8">
                            <div>
                                <h4>{{ $booking->staffingRequest->title }}</h4>
                                <div class="co">{{ $booking->employer->name }} &middot; {{ $booking->staffingRequest->area ?: $booking->staffingRequest->location->name }}</div>
                            </div>
                            <span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span>
                        </div>
                        <div class="f ac jb mt10 g10">
                            <x-pay :amount="$booking->pay_amount" :basis="$booking->pay_basis" class="fs13 fw75" muted="fs11 fw5 c-3" />
                            @if($att && $att->status === \App\Enums\AttendanceStatus::CheckedIn)
                                <a class="btn btn-sm btn-primary" href="{{ route('worker.booking.show', $booking) }}">Check Out</a>
                            @elseif($att && $att->status === \App\Enums\AttendanceStatus::Scheduled && $booking->status === \App\Enums\BookingStatus::Confirmed)
                                <a class="btn btn-sm btn-primary" href="{{ route('worker.booking.show', $booking) }}">Check In</a>
                            @else
                                <a class="btn btn-sm btn-outline" href="{{ route('worker.booking.show', $booking) }}">Details</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @empty
            <div class="wcard">
                <div class="empty" style="padding:32px 12px">
                    <span class="ei"><x-ic name="cal" /></span>
                    <h4 style="font-size:15px">
                        @switch($tab)
                            @case('current') Nothing in progress @break
                            @case('completed') No completed shifts yet @break
                            @default No upcoming shifts
                        @endswitch
                    </h4>
                    <p style="font-size:12.5px">Confirmed bookings appear here automatically as soon as an employer books you.</p>
                    <a class="btn btn-sm btn-primary mt14" href="{{ route('worker.recommended') }}"><x-ic name="target" />Find shifts</a>
                </div>
            </div>
        @endforelse

        @if($bookings->hasPages())
            <div class="mt8">{{ $bookings->onEachSide(0)->links('pagination.portal', ['unit' => 'shifts']) }}</div>
        @endif

    </div>
</x-layouts.worker>
