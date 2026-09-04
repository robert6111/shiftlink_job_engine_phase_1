@php
    $weights = config('shiftlink.matching.weights');
    $mandatory = $request->requirements->where('is_mandatory', true);
    $justApplied = session('applied') && $application;
@endphp
<x-layouts.worker :title="$request->title" active="shifts">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .sd-top{background:linear-gradient(158deg,#0A2342,#123256);color:#fff;flex:none;padding:0 16px 16px}
            .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .kv{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--line-2);font-size:13px}
            .kv:last-child{border-bottom:0}
            .kv .ki{width:28px;height:28px;border-radius:var(--r-sm);background:#F2F5F9;color:var(--ink-2);display:flex;align-items:center;justify-content:center;flex:none}
            .kv .ki svg{width:14px;height:14px}
            .kv .kk{color:var(--ink-3);flex:1}
            .kv .kvv{font-weight:650;color:var(--ink);text-align:right}
            .rq{display:flex;gap:8px;font-size:12.5px;color:var(--ink-2);padding:4px 0;line-height:1.5}
            .rq svg{width:14px;height:14px;color:var(--ok-fg);flex:none;margin-top:2px}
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
        </style>
    @endpush

    @if($justApplied)
        {{-- Approved "Application submitted" state --}}
        <div style="background:#fff;flex:none">
            <x-partials.statusbar dark />
            <div class="w-topbar">
                <a class="bk" href="{{ route('worker.recommended') }}" aria-label="Close"><x-ic name="x" /></a>
                <h1>Application sent</h1>
            </div>
        </div>

        <div class="scroll" style="padding:20px 16px;gap:14px">
            <div class="okhero">
                <span class="oi"><x-ic name="check" /></span>
                <h2 style="font-size:20px;letter-spacing:-.022em">Application submitted</h2>
                <p class="fs13 c-2 mt8 lh16" style="padding:0 8px">{{ $request->employer->name }} has received your application. You will be notified as soon as they review it.</p>
            </div>

            <div class="wcard">
                <div class="f as jb g10">
                    <div class="fl1">
                        <div class="fw65" style="font-size:14.5px">{{ $request->title }}</div>
                        <div class="fs12-5 c-2 mt2">{{ $request->employer->name }} &middot; {{ $request->area ?: $request->location->name }}</div>
                    </div>
                    @if($score)<span class="matchpill"><x-ic name="target" />{{ $score->percentage() }}%</span>@endif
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
                <div class="stepr">
                    <span class="sd on"><x-ic name="check" w="12" /></span>
                    <div><div class="st2">Applied</div><div class="ss2">{{ $application->applied_at->format('j M') }} at {{ $application->applied_at->format('H:i') }}</div></div>
                </div>
                <div class="stepr off">
                    <span class="sd off">2</span>
                    <div><div class="st2">Under review</div><div class="ss2">The employer checks your profile against the shift</div></div>
                </div>
                <div class="stepr off">
                    <span class="sd off">3</span>
                    <div><div class="st2">Shortlisted</div><div class="ss2">You may be messaged with questions about the shift</div></div>
                </div>
                <div class="stepr off">
                    <span class="sd off">4</span>
                    <div><div class="st2">Confirmed</div><div class="ss2">You receive the booking and the shift instructions</div></div>
                </div>
            </div>

            <div class="alert a-info"><x-ic name="bell" />
                <div class="fs12-5 lh15">Keep notifications on so you do not miss the employer's decision. This shift starts on {{ $request->work_date->format('l j F') }}.</div>
            </div>

            <div style="margin-top:auto" class="fc g8">
                <a class="btn btn-primary btn-block btn-lg" href="{{ route('worker.applications') }}">View my applications</a>
                <a class="btn btn-outline btn-block" href="{{ route('worker.recommended') }}">Find more shifts</a>
            </div>
        </div>
    @else
        <div class="sd-top">
            <x-partials.statusbar />
            <div class="f ac jb mb12">
                <a href="{{ url()->previous() }}" style="width:32px;height:32px;border-radius:50%;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;color:#fff" aria-label="Back"><x-ic name="chevleft" w="16" /></a>
            </div>
            <div class="f as jb g12">
                <div class="fl1">
                    <div class="f g6 mb8 wrapf">
                        <span class="badge b-teal" style="background:rgba(127,211,206,.16);border-color:rgba(127,211,206,.30);color:#A8DFDB">{{ $request->workType->name }}</span>
                        <span class="badge b-teal" style="background:rgba(255,255,255,.10);border-color:rgba(255,255,255,.18);color:rgba(255,255,255,.82)">{{ $request->category->name }}</span>
                    </div>
                    <h1 style="font-size:21px;color:#fff;letter-spacing:-.024em;line-height:1.2">{{ $request->title }}</h1>
                    <div class="fs12-5 c-w7 mt6">{{ $request->employer->name }} &middot; {{ $request->area ? $request->area.', ' : '' }}{{ $request->location->name }}</div>
                </div>
                @if($score)
                    <span class="matchpill" style="background:rgba(127,211,206,.18);border-color:rgba(127,211,206,.34);color:#A8DFDB;height:26px;font-size:13px"><x-ic name="target" />{{ $score->percentage() }}%</span>
                @endif
            </div>
            <div style="background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.14);border-radius:var(--r);padding:11px 13px;margin-top:14px" class="f ac jb">
                <div>
                    <div class="c-w5 fw6" style="font-size:10.5px;letter-spacing:.05em">PAY FOR THIS SHIFT</div>
                    <div class="fw75 c-w mt2 tzs" style="font-size:18px">{{ \App\Support\Money::amount($request->pay_amount) }} <span class="fs12 fw5 c-w5">{{ $request->pay_basis->suffix() }}</span></div>
                </div>
                <div class="t-r">
                    <div class="c-w5 fw6" style="font-size:10.5px;letter-spacing:.05em">VACANCIES</div>
                    <div class="fs15 fw7 c-w mt2">{{ $request->positionsRemaining() }} of {{ $request->headcount }} left</div>
                </div>
            </div>
        </div>

        <div class="scroll">

            @if($application)
                <div class="alert {{ $application->status->isFinal() && $application->status !== \App\Enums\ApplicationStatus::Confirmed ? 'a-neutral' : 'a-ok' }}">
                    <x-ic name="inbox" />
                    <div>
                        <span class="at">You applied on {{ $application->applied_at->format('j M Y') }}</span>
                        <span class="fs12-5">Status: {{ $application->status->label() }}.</span>
                    </div>
                </div>
            @endif

            <div class="wcard">
                <div class="kv"><span class="ki"><x-ic name="cal" /></span><span class="kk">Date</span><span class="kvv">{{ $request->work_date->format('D j M Y') }}</span></div>
                <div class="kv"><span class="ki"><x-ic name="clock" /></span><span class="kk">Shift time</span><span class="kvv">{{ $request->timeRange() }} ({{ \App\Support\Money::hours($request->scheduledHours()) }})</span></div>
                <div class="kv"><span class="ki"><x-ic name="pin" /></span><span class="kk">Location</span><span class="kvv">{{ $request->area ?: $request->location->name }}</span></div>
                <div class="kv"><span class="ki"><x-ic name="briefcase" /></span><span class="kk">Work type</span><span class="kvv">{{ $request->workType->name }}</span></div>
                <div class="kv"><span class="ki"><x-ic name="money" /></span><span class="kk">Pay basis</span><span class="kvv">{{ $request->pay_basis->label() }}</span></div>
                @if($request->min_experience_months > 0)
                    <div class="kv"><span class="ki"><x-ic name="target" /></span><span class="kk">Experience wanted</span><span class="kvv">{{ round($request->min_experience_months / 12, 1) }} {{ Str::plural('year', round($request->min_experience_months / 12, 1)) }}</span></div>
                @endif
            </div>

            @if($score)
                {{-- Approved "Why this match?" breakdown, from the stored factor scores. --}}
                <div class="wcard" style="border-color:var(--teal-100);background:linear-gradient(180deg,#F3FAF9,#fff)">
                    <div class="f ac jb mb10">
                        <span class="fs13 fw7 c-teal">Why this match?</span>
                        <span class="score" style="font-size:16px">{{ $score->percentage() }}<span class="p">%</span></span>
                    </div>
                    <div class="match-break">
                        @foreach($score->factors() as $factor)
                            <div class="mb-row">
                                <span class="ml">{{ $factor['label'] }}</span>
                                <span class="meter"><i style="width:{{ $factor['max'] > 0 ? round(($factor['score'] / $factor['max']) * 100) : 0 }}%"></i></span>
                                <span class="mv">{{ round($factor['score']) }} / {{ $factor['max'] }}</span>
                            </div>
                        @endforeach
                        <div class="mb-total"><span>Total</span><span></span><span class="mv">{{ round($score->total_score) }} / {{ array_sum($weights) }}</span></div>
                    </div>
                    @if($score->reasons())
                        <div class="mt12" style="padding-top:10px;border-top:1px dashed var(--line)">
                            @foreach($score->reasons() as $reason)
                                <div class="rq"><x-ic name="checkc" />{{ $reason }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @elseif(! $profile->isMatchReady())
                <div class="alert a-info"><x-ic name="info" />
                    <div class="fs12-5 lh15">Finish your profile to see how well this shift matches you and why.
                        <a class="fw6 c-teal" href="{{ route('worker.recommended') }}">Finish profile</a></div>
                </div>
            @endif

            <div class="wcard">
                <div class="fs13-5 fw65 mb8">About this shift</div>
                <p class="fs12-5 c-2 lh16">{!! nl2br(e($request->description)) !!}</p>
            </div>

            @if($mandatory->isNotEmpty())
                <div class="wcard">
                    <div class="fs13-5 fw65 mb6">Requirements</div>
                    @foreach($mandatory as $requirement)
                        <div class="rq"><x-ic name="checkc" />{{ $requirement->description }}</div>
                    @endforeach
                </div>
            @endif

            @if($request->skills->isNotEmpty())
                @php($mySkillIds = $profile->skills->pluck('id')->all())
                <div class="wcard">
                    <div class="fs13-5 fw65 mb8">Skills requested</div>
                    <div class="f wrapf g6">
                        @foreach($request->skills as $skill)
                            <span class="chip {{ in_array($skill->id, $mySkillIds) ? 'sel' : '' }}">{{ $skill->name }}</span>
                        @endforeach
                    </div>
                    <p class="hint mt8">Highlighted skills are already on your profile.</p>
                </div>
            @endif

            <div class="wcard">
                <div class="fs13-5 fw65 mb8">Instructions</div>
                <p class="fs12-5 c-2 lh16">The full venue address, supervisor contact and arrival time are sent to you once the employer confirms the team. Check in and out on this app on the day of the shift.</p>
            </div>

            <div class="wcard">
                <div class="fs13-5 fw65 mb8">About the employer</div>
                <div class="f ac g12">
                    <span class="av av-sq av-1">{{ $request->employer->initials() }}</span>
                    <div class="fl1">
                        <div class="f ac g8 wrapf">
                            <span class="fs13-5 fw65">{{ $request->employer->name }}</span>
                            @if($request->employer->isApproved())<span class="badge b-ok"><x-ic name="shieldcheck" />Verified</span>@endif
                        </div>
                        @if($request->employer->rating_count > 0)
                            <div class="fs12 c-3 mt2">{{ number_format((float) $request->employer->rating_average, 1) }} of 5 from {{ $request->employer->rating_count }} worker {{ Str::plural('rating', $request->employer->rating_count) }}</div>
                        @else
                            <div class="fs12 c-3 mt2">No worker ratings yet</div>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <x-worker.footer-action>
            @if($canApply)
                <div class="f ac jb mb10">
                    <span class="fs13 c-2">Shift starts {{ $request->startsAt()->diffForHumans() }}</span>
                    <span class="badge {{ $request->positionsRemaining() <= 2 ? 'b-warn' : 'b-neutral' }}">{{ $request->positionsRemaining() }} {{ Str::plural('spot', $request->positionsRemaining()) }} left</span>
                </div>
                <button class="btn btn-primary btn-block btn-lg" type="button" data-open="apply-sheet">Apply for Shift</button>
            @elseif($application)
                <a class="btn btn-outline btn-block btn-lg" href="{{ route('worker.applications') }}">View my applications</a>
            @elseif(! $request->acceptsApplications())
                <div class="alert a-neutral" style="margin:0"><x-ic name="info" />
                    <div class="fs12-5 lh15">This shift is no longer accepting applications.</div>
                </div>
            @else
                <a class="btn btn-outline btn-block btn-lg" href="{{ route('worker.profile.edit') }}">Finish your profile to apply</a>
            @endif
        </x-worker.footer-action>

        @if($canApply)
            @push('sheets')
                <x-worker.sheet id="apply-sheet" title="Apply for this shift"
                    sub="{{ $request->title }} · {{ $request->work_date->format('D j M') }} · {{ $request->timeRange() }}">
                    <form method="POST" action="{{ route('worker.shift.apply', $request) }}">
                        @csrf
                        <div class="wcard mb14" style="background:#F7F9FC">
                            <div class="f ac jb">
                                <span class="fs12-5 c-2">You will be paid</span>
                                <x-pay :amount="$request->pay_amount" :basis="$request->pay_basis" class="fs14 fw75" />
                            </div>
                        </div>
                        <div class="field">
                            <label class="label" for="cover_note">Message to the employer <span class="c-3 fw5">(optional)</span></label>
                            <textarea class="textarea" id="cover_note" name="cover_note" style="min-height:76px" maxlength="1000"
                                      placeholder="Anything the employer should know about your availability or experience.">{{ old('cover_note') }}</textarea>
                        </div>
                        <p class="fs11 c-3 lh15 mt10">Applying shares your profile summary, skills, experience and verification status with {{ $request->employer->name }}. Your documents and identity numbers are never shared.</p>
                        <div class="f g10 mt16">
                            <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary fl1" type="submit">Send application</button>
                        </div>
                    </form>
                </x-worker.sheet>
            @endpush
        @endif
    @endif
</x-layouts.worker>
