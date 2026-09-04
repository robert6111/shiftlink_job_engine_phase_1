@php
    $ladder = [
        \App\Enums\ApplicationStatus::Applied,
        \App\Enums\ApplicationStatus::UnderReview,
        \App\Enums\ApplicationStatus::Shortlisted,
        \App\Enums\ApplicationStatus::Confirmed,
    ];
@endphp
<x-layouts.worker title="My Applications" active="apps">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:12px 16px;display:flex;flex-direction:column;gap:11px}
            .scroll > *{flex:none}
            .appc{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:13px 14px;box-shadow:var(--sh-1)}
            .appc .ah{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
            .appc h4{font-size:14px;font-weight:650;line-height:1.3}
            .appc .ac2{font-size:12px;color:var(--ink-3);margin-top:3px}
            .appc .af{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:11px;padding-top:10px;border-top:1px solid var(--line-2)}
            .stepline{display:flex;align-items:center;gap:4px;margin-top:10px}
            .stepline i{height:3px;flex:1;border-radius:2px;background:var(--line);font-style:normal}
            .stepline i.on{background:var(--teal-600)}
            .stepline i.err{background:var(--err-bd)}
            .steplbl{display:flex;justify-content:space-between;font-size:10px;color:var(--ink-4);margin-top:5px;font-weight:600;letter-spacing:.02em}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar" style="border-bottom:0">
            <h1>My applications</h1>
            <span class="fs12-5 c-3">{{ $applications->total() }} total</span>
        </div>
        <div style="padding:0 16px 12px" class="w-tabs">
            <a href="{{ route('worker.applications', ['tab' => 'open']) }}" class="{{ $tab === 'open' ? 'on' : '' }}">Open</a>
            <a href="{{ route('worker.applications', ['tab' => 'confirmed']) }}" class="{{ $tab === 'confirmed' ? 'on' : '' }}">Confirmed</a>
            <a href="{{ route('worker.applications', ['tab' => 'closed']) }}" class="{{ $tab === 'closed' ? 'on' : '' }}">Closed</a>
        </div>
    </div>

    <div class="scroll">

        @forelse($applications as $application)
            @php
                $shift = $application->staffingRequest;
                $reached = array_search($application->status, $ladder, true);
                $failed = in_array($application->status, [
                    \App\Enums\ApplicationStatus::NotSelected,
                    \App\Enums\ApplicationStatus::Withdrawn,
                    \App\Enums\ApplicationStatus::Cancelled,
                ], true);
                $booking = $application->booking;
            @endphp
            <div class="appc" @if($failed) style="opacity:.9" @endif>
                <div class="ah">
                    <div class="fl1">
                        <h4>{{ $shift->title }}</h4>
                        <div class="ac2">{{ $shift->employer->name }} &middot; {{ $shift->area ?: $shift->location->name }}</div>
                    </div>
                    <span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
                </div>

                <div class="f g6 mt8">
                    <span class="mini-tag"><x-ic name="cal" />{{ $shift->work_date->format('D j M') }}</span>
                    <span class="mini-tag"><x-ic name="clock" />{{ $shift->timeRange() }}</span>
                </div>

                @unless($failed)
                    <div class="stepline">
                        @foreach($ladder as $i => $step)
                            <i class="{{ $reached !== false && $i <= $reached ? 'on' : '' }}"></i>
                        @endforeach
                    </div>
                    <div class="steplbl">
                        @foreach($ladder as $i => $step)
                            <span class="{{ $reached === $i ? 'c-teal' : '' }}">{{ $step->label() }}</span>
                        @endforeach
                    </div>
                @endunless

                <div class="af">
                    @if($failed)
                        <span class="fs13 c-3">
                            {{ $application->status_reason ?: ($application->status === \App\Enums\ApplicationStatus::Withdrawn ? 'You withdrew this application' : 'The team was filled by the employer') }}
                        </span>
                        <a class="btn btn-sm btn-outline" href="{{ route('public.search', ['category' => $shift->category->slug]) }}">Similar shifts</a>
                    @else
                        <x-pay :amount="$shift->pay_amount" :basis="$shift->pay_basis" class="fs14 fw75" muted="fs11 fw5 c-3" />
                        <div class="f g6">
                            @if($booking)
                                <a class="btn btn-sm btn-outline" href="{{ route('worker.booking.show', $booking) }}">View booking</a>
                            @else
                                <a class="btn btn-sm btn-outline" href="{{ route('worker.shift.show', $shift) }}">View shift</a>
                                @if($application->status->isOpen())
                                    <button class="btn btn-sm btn-outline" type="button" data-open="withdraw-{{ $application->id }}">Withdraw</button>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @if($application->status->isOpen() && ! $booking)
                @push('sheets')
                    <x-worker.sheet id="withdraw-{{ $application->id }}" title="Withdraw application?"
                        sub="{{ $shift->title }} · {{ $shift->employer->name }}">
                        <p class="fs13 c-2 lh16">The employer will see that you withdrew. You can apply again while the shift is still open, but your place in the queue is not kept.</p>
                        <form method="POST" action="{{ route('worker.applications.withdraw', $application) }}" class="f g10 mt16">
                            @csrf
                            <button class="btn btn-outline fl1" type="button" data-close>Keep it</button>
                            <button class="btn btn-danger-solid fl1" type="submit">Withdraw</button>
                        </form>
                    </x-worker.sheet>
                @endpush
            @endif
        @empty
            <div class="wcard">
                <div class="empty" style="padding:32px 12px">
                    <span class="ei"><x-ic name="inbox" /></span>
                    <h4 style="font-size:15px">
                        @switch($tab)
                            @case('confirmed') No confirmed applications yet @break
                            @case('closed') Nothing closed yet @break
                            @default No open applications
                        @endswitch
                    </h4>
                    <p style="font-size:12.5px">
                        @if($tab === 'open')
                            Applications you send appear here so you can follow each one from Applied through to Confirmed.
                        @else
                            Applications move here once they reach a final decision.
                        @endif
                    </p>
                    <a class="btn btn-sm btn-primary mt14" href="{{ route('worker.recommended') }}"><x-ic name="target" />Find shifts</a>
                </div>
            </div>
        @endforelse

        @if($applications->hasPages())
            <div class="mt8">{{ $applications->onEachSide(0)->links('pagination.portal', ['unit' => 'applications']) }}</div>
        @endif

    </div>
</x-layouts.worker>
