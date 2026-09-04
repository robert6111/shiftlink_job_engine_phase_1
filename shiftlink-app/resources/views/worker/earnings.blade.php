@php
    $periodLabel = match ($period) {
        'last_month' => now()->subMonthNoOverflow()->format('F Y'),
        'all' => 'All time',
        default => now()->format('F Y'),
    };
@endphp
<x-layouts.worker title="Earnings" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:12px 16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .earn{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:12px 13px;box-shadow:var(--sh-1)}
            .earn .eh{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
            .earn h4{font-size:13.5px;font-weight:650;line-height:1.3}
            .earn .ec{font-size:11.5px;color:var(--ink-3);margin-top:2px}
            .erow{display:flex;justify-content:space-between;gap:10px;font-size:12px;color:var(--ink-2);padding:3px 0}
            .erow b{color:var(--ink);font-weight:650;font-variant-numeric:tabular-nums;text-align:right}
            .etot{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:9px;padding-top:9px;border-top:1px solid var(--line-2)}
        </style>
    @endpush

    <div class="w-head grad" style="padding-bottom:16px">
        <x-partials.statusbar />
        <div class="f ac jb mb14">
            <h1>Earnings</h1>
            <span class="fs12 c-w5">{{ $periodLabel }}</span>
        </div>
        <div style="background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.14);border-radius:var(--r);padding:13px 14px">
            <div class="fw6" style="font-size:10.5px;color:rgba(255,255,255,.60);letter-spacing:.06em">
                TOTAL EARNINGS TRACKED · {{ strtoupper($periodLabel) }}
            </div>
            <div class="fw75 c-w mt4 tzs" style="font-size:29px;letter-spacing:-.03em">{{ \App\Support\Money::amount($summary['tracked_total']) }}</div>
            <div class="mt4" style="font-size:11.5px;color:rgba(255,255,255,.62)">
                From {{ $summary['shifts'] }} approved {{ Str::plural('shift', $summary['shifts']) }}
            </div>
        </div>
        <div class="w-kpis mt10">
            <div class="w-kpi"><div class="k">SHIFTS</div><div class="v">{{ $summary['shifts'] }}</div></div>
            <div class="w-kpi"><div class="k">HOURS</div><div class="v">{{ \App\Support\Money::hours($summary['hours']) }}</div></div>
            <div class="w-kpi"><div class="k">AWAITING</div><div class="v">{{ $summary['awaiting'] }}</div></div>
        </div>
    </div>

    <div class="scroll">

        <div class="w-tabs">
            <a href="{{ route('worker.earnings', ['period' => 'month']) }}" class="{{ $period === 'month' ? 'on' : '' }}">This month</a>
            <a href="{{ route('worker.earnings', ['period' => 'last_month']) }}" class="{{ $period === 'last_month' ? 'on' : '' }}">Last month</a>
            <a href="{{ route('worker.earnings', ['period' => 'all']) }}" class="{{ $period === 'all' ? 'on' : '' }}">All time</a>
        </div>

        @foreach($awaiting as $record)
            @php($booking = $record->booking)
            <div class="earn">
                <div class="eh">
                    <div class="fl1">
                        <h4>{{ $booking->staffingRequest->title }}</h4>
                        <div class="ec">{{ $booking->employer->name }} &middot; {{ $record->planned_start->format('D j M Y') }}</div>
                    </div>
                    <span class="badge {{ $record->status->badge() }}">{{ $record->status->label() }}</span>
                </div>
                <div class="mt10">
                    <div class="erow"><span>Pay basis</span><b>{{ \App\Support\Money::rate($booking->pay_amount, $booking->pay_basis) }}</b></div>
                    <div class="erow"><span>Recorded hours</span><b>{{ \App\Support\Money::hours($record->recorded_hours) }}</b></div>
                    <div class="erow"><span>Approved hours</span><b class="c-3">Pending employer</b></div>
                </div>
                <div class="etot">
                    <span class="fs12 c-3">Estimated earning</span>
                    <span class="fs15 fw75 tzs c-3">
                        {{ \App\Support\Money::amount(\App\Support\Money::shiftValue($booking->pay_amount, $booking->pay_basis, $record->recorded_hours)) }}
                    </span>
                </div>
            </div>
        @endforeach

        @forelse($earnings as $earning)
            @php($booking = $earning->booking)
            <div class="earn">
                <div class="eh">
                    <div class="fl1">
                        <h4>{{ $booking->staffingRequest->title }}</h4>
                        <div class="ec">{{ $booking->employer->name }} &middot; {{ $booking->scheduled_start->format('D j M Y') }}</div>
                    </div>
                    <span class="badge {{ $earning->status->badge() }}">{{ $earning->status->label() }}</span>
                </div>
                <div class="mt10">
                    <div class="erow"><span>Pay basis</span><b>{{ $earning->rateLabel() }}</b></div>
                    @if($earning->pay_basis->isHourly())
                        <div class="erow"><span>Approved hours</span><b>{{ \App\Support\Money::hours($earning->approved_hours) }}</b></div>
                    @else
                        <div class="erow">
                            <span>{{ $earning->pay_basis === \App\Enums\PayBasis::PerDay ? 'Days worked' : 'Shifts completed' }}</span>
                            <b>1 {{ $earning->pay_basis === \App\Enums\PayBasis::PerDay ? 'day' : 'shift' }}</b>
                        </div>
                    @endif
                    <div class="erow"><span>Approved on</span><b>{{ $earning->approved_at?->format('j M Y') ?? '—' }}</b></div>
                </div>
                <div class="etot">
                    <span class="fs12 c-3">Tracked earning</span>
                    <span class="fs15 fw75 tzs">{{ $earning->amountLabel() }}</span>
                </div>
            </div>
        @empty
            @if($awaiting->isEmpty())
                <div class="wcard">
                    <div class="empty" style="padding:32px 12px">
                        <span class="ei"><x-ic name="wallet" /></span>
                        <h4 style="font-size:15px">No earnings tracked yet</h4>
                        <p style="font-size:12.5px">Once an employer approves your attendance for a completed shift, the amount is recorded here.</p>
                        <a class="btn btn-sm btn-primary mt14" href="{{ route('worker.recommended') }}"><x-ic name="target" />Find shifts</a>
                    </div>
                </div>
            @endif
        @endforelse

        @if($earnings->hasPages())
            <div>{{ $earnings->onEachSide(0)->links('pagination.portal', ['unit' => 'records']) }}</div>
        @endif

        <div class="f g9" style="gap:9px;padding:0 2px">
            <span style="color:var(--ink-3);display:flex;flex:none;margin-top:1px"><x-ic name="info" w="14" /></span>
            <p class="c-3 lh15" style="font-size:11.5px">ShiftLink TZ tracks what you have earned per shift. Payment itself is arranged with the employer — the platform does not pay workers and applies no tax or deductions.</p>
        </div>

    </div>
</x-layouts.worker>
