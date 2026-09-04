@php
    use App\Enums\ApplicationStatus;

    $request = $application->staffingRequest;
    $steps = [
        [ApplicationStatus::Applied, 'Applied', $application->applied_at->isToday()
            ? 'Today at '.$application->applied_at->format('H:i')
            : $application->applied_at->format('j M').' at '.$application->applied_at->format('H:i')],
        [ApplicationStatus::UnderReview, 'Under review', 'The employer checks your profile against the shift'],
        [ApplicationStatus::Shortlisted, 'Shortlisted', 'You may be messaged with questions about the shift'],
        [ApplicationStatus::Confirmed, 'Confirmed', 'You receive the booking and the shift instructions'],
    ];
    $reached = [
        ApplicationStatus::Applied->value => 1,
        ApplicationStatus::UnderReview->value => 2,
        ApplicationStatus::Shortlisted->value => 3,
        ApplicationStatus::Confirmed->value => 4,
    ][$application->status->value] ?? 1;
@endphp
<x-layouts.worker title="Application Submitted" active="apps">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .body2{flex:1;overflow-y:auto;padding:20px 16px;display:flex;flex-direction:column;gap:14px}
            .body2 > *{flex:none}
            .okhero{text-align:center;padding:14px 0 4px}
            .okhero .oi{width:78px;height:78px;border-radius:50%;background:var(--ok-bg);color:var(--ok-fg);display:flex;align-items:center;justify-content:center;margin:0 auto 16px;border:6px solid #EFF8F3}
            .okhero .oi svg{width:38px;height:38px;stroke-width:2}
            .stepr{display:flex;gap:12px;padding:11px 0;border-bottom:1px solid var(--line-2)}
            .stepr:last-child{border-bottom:0}
            .stepr .sd{width:22px;height:22px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-size:10.5px;font-weight:700}
            .stepr .sd.on{background:var(--teal-600);color:#fff}
            .stepr .sd.off{background:#EEF2F7;color:var(--ink-4)}
            .stepr .st2{font-size:13px;font-weight:600;color:var(--ink)}
            .stepr .ss2{font-size:11.5px;color:var(--ink-3);margin-top:2px;line-height:1.4}
            .stepr.off .st2{color:var(--ink-3);font-weight:550}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar">
            <a class="bk" href="{{ route('worker.shift.show', $request) }}" aria-label="Close"><x-ic name="x" /></a>
            <h1>Application sent</h1>
        </div>
    </div>

    <div class="body2">

        <div class="okhero">
            <span class="oi"><x-ic name="check" /></span>
            <h2 style="font-size:20px;letter-spacing:-.022em">Application submitted</h2>
            <p class="fs13 c-2 mt8 lh16" style="padding:0 8px">
                {{ $request->employer->name }} has received your application.
                You will be notified as soon as they review it.
            </p>
        </div>

        <div class="wcard">
            <div class="f as jb g10">
                <div class="fl1">
                    <div class="fw65" style="font-size:14.5px">{{ $request->title }}</div>
                    <div class="fs12-5 c-2 mt2">{{ $request->employer->name }} &middot; {{ $request->area ?: $request->location->name }}</div>
                </div>
                @if($score)
                    <span class="matchpill"><x-ic name="target" />{{ $score->percentage() }}%</span>
                @endif
            </div>
            <div class="f g6 mt10">
                <span class="mini-tag"><x-ic name="cal" />{{ $request->work_date->format('D j M') }}</span>
                <span class="mini-tag"><x-ic name="clock" />{{ $request->timeRange() }}</span>
            </div>
            <div class="f ac jb mt12" style="padding-top:11px;border-top:1px solid var(--line-2)">
                <x-pay :amount="$request->pay_amount" :basis="$request->pay_basis" class="fs15 fw75" />
                <span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
            </div>
        </div>

        <div class="wcard">
            <div class="fs13-5 fw65 mb4">What happens next</div>
            @foreach($steps as $i => [$status, $label, $detail])
                @php($done = $i < $reached)
                <div class="stepr {{ $done ? '' : 'off' }}">
                    <span class="sd {{ $done ? 'on' : 'off' }}">
                        @if($done)<x-ic name="check" w="12" />@else{{ $i + 1 }}@endif
                    </span>
                    <div>
                        <div class="st2">{{ $label }}</div>
                        <div class="ss2">{{ $detail }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="alert a-info"><x-ic name="bell" />
            <div class="fs12-5 lh15">
                Keep notifications on so you do not miss the employer's decision.
                This shift is on {{ $request->work_date->format('l j F') }}, so a decision is usually made before then.
            </div>
        </div>

        <div style="margin-top:auto" class="fc g8">
            <a class="btn btn-primary btn-block btn-lg" href="{{ route('worker.applications') }}">View my applications</a>
            <a class="btn btn-outline btn-block" href="{{ route('worker.recommended') }}">Find more shifts</a>
        </div>

    </div>
</x-layouts.worker>
