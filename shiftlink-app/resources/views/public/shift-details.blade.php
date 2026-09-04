@php
    $employer = $request->employer;
    $mandatory = $request->requirements->where('is_mandatory', true);
    $optional = $request->requirements->where('is_mandatory', false);
@endphp
<x-layouts.public :title="$request->title" active="find-work"
    :description="$request->title.' — '.$request->workType->name.' work with '.$employer->name.' in '.$request->location->name.'. '.\App\Support\Money::rate($request->pay_amount, $request->pay_basis).'.'">
    @push('head')
        <style>
            .sd-head{background:#F7F9FC;border-bottom:1px solid var(--line);padding:22px 0 26px}
            .sd-layout{display:grid;grid-template-columns:1fr 340px;gap:28px;padding:26px 0 56px;align-items:start}
            .sd-sec{padding:20px 0;border-bottom:1px solid var(--line-2)}
            .sd-sec:last-child{border-bottom:0}
            .sd-sec h3{font-size:15.5px;letter-spacing:-.015em;margin-bottom:10px}
            .sd-sec p{font-size:13.5px;line-height:1.7;color:var(--ink-2)}
            .req-list li{display:flex;gap:9px;font-size:13.5px;color:var(--ink-2);padding:5px 0;line-height:1.55}
            .req-list svg{width:15px;height:15px;color:var(--ok-fg);flex:none;margin-top:2px}
            .keyfacts{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--line-2);border:1px solid var(--line-2);border-radius:var(--r);overflow:hidden}
            .kf{background:#fff;padding:13px 15px}
            .kf .k{font-size:11.5px;font-weight:650;color:var(--ink-3);letter-spacing:.03em;text-transform:uppercase;display:flex;align-items:center;gap:6px}
            .kf .k svg{width:13px;height:13px}
            .kf .v{font-size:14px;font-weight:650;margin-top:5px;color:var(--ink)}
            .apply{position:sticky;top:20px}
            @media (max-width:1000px){.sd-layout{grid-template-columns:1fr}.apply{position:static}}
            @media (max-width:560px){.keyfacts{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="sd-head">
        <div class="wrap">
            <div class="crumb mb14">
                <a href="{{ route('public.find-work') }}">Find Work</a><x-ic name="chevron" />
                <a href="{{ route('public.search', ['location' => $request->location->slug]) }}">{{ $request->location->name }}</a><x-ic name="chevron" />
                <a href="{{ route('public.search', ['category' => $request->category->slug]) }}">{{ $request->category->name }}</a><x-ic name="chevron" />
                <span class="cur">{{ $request->title }}</span>
            </div>
            <div class="f as jb g24 wrapf">
                <div>
                    <div class="f ac g10 mb6 wrapf">
                        <span class="badge b-teal badge-lg">{{ $request->workType->name }}</span>
                        <span class="badge b-neutral badge-lg">{{ $request->category->name }}</span>
                        @if($employer->isApproved())
                            <span class="badge b-ok badge-lg"><x-ic name="shieldcheck" />Verified company</span>
                        @endif
                    </div>
                    <h1 style="font-size:28px;letter-spacing:-.028em">{{ $request->title }}</h1>
                    <div class="f ac g14 mt10 fs13-5 c-2 wrapf">
                        <span class="f ac g6"><x-ic name="building" w="15" />{{ $employer->name }}</span>
                        <span class="f ac g6"><x-ic name="pin" w="15" />{{ $request->area ? $request->area.', ' : '' }}{{ $request->location->name }}</span>
                        <span class="f ac g6"><x-ic name="cal" w="15" />{{ $request->work_date->format('l j F Y') }}</span>
                    </div>
                </div>
                <div class="t-r fn">
                    <div style="font-size:26px;font-weight:750;letter-spacing:-.028em" class="tzs">
                        {{ \App\Support\Money::amount($request->pay_amount) }} <span class="fs15 fw5 c-3">{{ $request->pay_basis->suffix() }}</span>
                    </div>
                    <div class="fs12-5 c-3 mt4">Pay basis: {{ strtolower($request->pay_basis->label()) }} &middot; {{ \App\Support\Money::hours($request->scheduledHours()) }} shift</div>
                </div>
            </div>
        </div>
    </div>

    <div class="wrap">
        <div class="sd-layout">

            <div>
                <div class="keyfacts mb20">
                    <div class="kf"><div class="k"><x-ic name="cal" />Date</div><div class="v">{{ $request->work_date->format('l j F Y') }}</div></div>
                    <div class="kf"><div class="k"><x-ic name="clock" />Shift time</div><div class="v">{{ $request->timeRange() }} ({{ \App\Support\Money::hours($request->scheduledHours()) }})</div></div>
                    <div class="kf"><div class="k"><x-ic name="pin" />Location</div><div class="v">{{ $request->area ? $request->area.', ' : '' }}{{ $request->location->name }}</div></div>
                    <div class="kf"><div class="k"><x-ic name="users" />Vacancies</div><div class="v">{{ $request->positionsRemaining() }} {{ Str::plural('worker', $request->positionsRemaining()) }} needed</div></div>
                    <div class="kf"><div class="k"><x-ic name="briefcase" />Work type</div><div class="v">{{ $request->workType->name }}</div></div>
                    <div class="kf"><div class="k"><x-ic name="money" />Pay</div><div class="v"><x-pay :amount="$request->pay_amount" :basis="$request->pay_basis" /></div></div>
                </div>

                <div class="sd-sec" style="padding-top:0">
                    <h3>About this shift</h3>
                    <p>{!! nl2br(e($request->description)) !!}</p>
                </div>

                @if($mandatory->isNotEmpty() || $optional->isNotEmpty())
                    <div class="sd-sec">
                        <h3>Requirements</h3>
                        <ul class="req-list">
                            @foreach($mandatory as $requirement)
                                <li><x-ic name="checkc" />{{ $requirement->description }}</li>
                            @endforeach
                            @foreach($optional as $requirement)
                                <li><x-ic name="checkc" />{{ $requirement->description }} <span class="c-3">(an advantage, not required)</span></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($request->skills->isNotEmpty())
                    <div class="sd-sec">
                        <h3>Skills the employer is looking for</h3>
                        <div class="f wrapf g8 mt10">
                            @foreach($request->skills as $skill)
                                <span class="chip">{{ $skill->name }}@unless($skill->pivot->is_required) (advantage)@endunless</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sd-sec">
                    <h3>Instructions for the shift</h3>
                    <p>Full venue address, supervisor contact details and dress-code instructions are shared with confirmed workers once the employer confirms the team. Workers check in and out through the ShiftLink TZ app on the day of the shift.</p>
                </div>

                <div class="sd-sec">
                    <h3>About the employer</h3>
                    <div class="f ac g14 mt10">
                        <span class="av av-lg av-sq av-1">{{ $employer->initials() }}</span>
                        <div>
                            <div class="f ac g8 wrapf">
                                <span class="fs15 fw65">{{ $employer->name }}</span>
                                @if($employer->isApproved())<span class="badge b-ok"><x-ic name="shieldcheck" />Verified</span>@endif
                            </div>
                            <div class="fs13 c-3 mt3">
                                {{ $request->category->name }} &middot; {{ $request->location->name }}
                                @if($employer->rating_count > 0)
                                    &middot; {{ number_format((float) $employer->rating_average, 1) }} of 5 from {{ $employer->rating_count }} worker {{ Str::plural('rating', $employer->rating_count) }}
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($employer->about)
                        <p class="mt12">{{ $employer->about }}</p>
                    @endif
                    <p class="mt12">Company identity, contact person and location were reviewed and approved by ShiftLink TZ administrators before this staffing request was published.</p>
                </div>

                @if($similar->isNotEmpty())
                    <div class="sd-sec">
                        <h3>Similar open shifts</h3>
                        <div class="fc g10 mt10">
                            @foreach($similar as $other)
                                <a class="list-item" href="{{ route('public.shift', $other) }}">
                                    <div>
                                        <div class="fs13-5 fw65">{{ $other->title }}</div>
                                        <div class="fs12-5 c-3 mt2">{{ $other->employer->name }} · {{ $other->location->name }} · {{ $other->work_date->format('D j M') }}</div>
                                    </div>
                                    <div class="t-r">
                                        <x-pay :amount="$other->pay_amount" :basis="$other->pay_basis" class="fs13-5 fw7" />
                                        <div class="fs11-5 c-3 mt2">{{ $other->workType->name }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="apply">
                <div class="card">
                    <div class="card-body">
                        <div class="fs11 fw7 c-3" style="letter-spacing:.07em;text-transform:uppercase">Pay for this shift</div>
                        <div style="font-size:23px;font-weight:750;letter-spacing:-.026em;margin-top:6px" class="tzs">
                            {{ \App\Support\Money::amount($request->pay_amount) }} <span class="fs14 fw5 c-3">{{ $request->pay_basis->suffix() }}</span>
                        </div>
                        <div class="fs12-5 c-3 mt4">
                            @switch($request->pay_basis)
                                @case(\App\Enums\PayBasis::PerHour) Paid per approved hour worked. @break
                                @case(\App\Enums\PayBasis::PerShift) Paid per completed shift, not per hour. @break
                                @case(\App\Enums\PayBasis::PerDay) Paid per completed day, not per hour. @break
                            @endswitch
                        </div>
                        <hr style="border:0;border-top:1px solid var(--line-2);margin:16px 0">

                        @auth
                            @if(auth()->user()->isWorker())
                                <div class="fs13-5 fw65 mb8">Apply for this shift</div>
                                <div class="fs13 c-2 lh16 mb14">Open this shift in your worker app to see how well it matches your profile and to apply.</div>
                                <a class="btn btn-primary btn-block" href="{{ route('worker.shift.show', $request) }}">Open in worker app<x-ic name="arrow" /></a>
                            @else
                                <div class="fs13-5 fw65 mb8">Applications come from worker accounts</div>
                                <div class="fs13 c-2 lh16">You are signed in as {{ auth()->user()->role->label() }}. Only worker accounts apply for shifts.</div>
                            @endif
                        @else
                            <div class="fs13-5 fw65 mb8">To apply for this shift</div>
                            <div class="fs13 c-2 lh16 mb14">Applications are made from your ShiftLink TZ worker account. Create a profile or log in to apply — it takes a few minutes.</div>
                            <a class="btn btn-primary btn-block" href="{{ route('auth.register.worker', ['shift' => $request->reference]) }}">Register to Apply</a>
                            <a class="btn btn-outline btn-block mt8" href="{{ route('auth.login', ['redirect' => route('worker.shift.show', $request)]) }}">Log In</a>
                        @endauth
                    </div>
                    <div class="card-foot">
                        <div class="fs12 c-3 lh15"><b class="c-2">After you register:</b> complete your profile, upload your identity document and set your availability. The app will then show you which shifts fit your profile and why.</div>
                    </div>
                </div>

                <div class="card mt16">
                    <div class="card-head"><h3>Shift summary</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Reference</dt><dd>{{ $request->reference }}</dd>
                            <dt>Category</dt><dd>{{ $request->category->name }}</dd>
                            <dt>Work type</dt><dd>{{ $request->workType->name }}</dd>
                            <dt>Date</dt><dd>{{ $request->work_date->format('D j M Y') }}</dd>
                            <dt>Start time</dt><dd>{{ substr($request->start_time, 0, 5) }}</dd>
                            <dt>End time</dt><dd>{{ substr($request->end_time, 0, 5) }}@if($request->ends_next_day) <span class="c-3">(next day)</span>@endif</dd>
                            <dt>Vacancies</dt><dd>{{ $request->positionsRemaining() }} {{ Str::plural('worker', $request->positionsRemaining()) }}</dd>
                            <dt>Pay amount</dt><dd class="tzs">{{ \App\Support\Money::amount($request->pay_amount) }}</dd>
                            <dt>Pay basis</dt><dd>{{ $request->pay_basis->label() }}</dd>
                            <dt>Published</dt><dd>{{ $request->published_at?->format('j F Y') }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="alert a-neutral mt16"><x-ic name="shield" />
                    <div class="fs12-5 lh15">ShiftLink TZ lists flexible work only. This is a {{ strtolower($request->workType->name) }} engagement and not a permanent position.</div>
                </div>
            </div>

        </div>
    </div>
</x-layouts.public>
