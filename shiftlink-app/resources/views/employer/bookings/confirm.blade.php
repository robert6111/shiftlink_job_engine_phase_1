@php
    $hours = $request->scheduledHours();
    $indicativeEach = \App\Support\Money::shiftValue($request->pay_amount, $request->pay_basis, $hours);
    $shortlisted = $applications->where('status', \App\Enums\ApplicationStatus::Shortlisted);
@endphp
<x-layouts.employer title="Confirm Team" active="bookings"
    :crumbs="['Employer Portal', 'Staffing Requests', $request->title, 'Confirm team']" search="Search workers">

    @push('head')
        <style>
            .wsel{display:flex;align-items:center;gap:12px;padding:12px 18px;border-bottom:1px solid var(--line-2)}
            .wsel:last-child{border-bottom:0}
            .flowbar{display:flex;align-items:center;background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:14px 18px;margin-bottom:18px;overflow-x:auto}
            .fb{flex:1;display:flex;align-items:center;gap:11px;min-width:120px}
            .fb .n{width:26px;height:26px;border-radius:50%;font-size:11.5px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none;background:var(--ok-bg);color:var(--ok-fg);border:1px solid var(--ok-bd)}
            .fb.cur .n{background:var(--teal-600);color:#fff;border-color:var(--teal-600)}
            .fb.next .n{background:#fff;color:var(--ink-4);border:1px solid var(--line)}
            .fb .t{font-size:12.5px;font-weight:650;color:var(--ink-2);white-space:nowrap}
            .fb.cur .t{color:var(--navy-800)}
            .fb.next .t{color:var(--ink-4)}
            .fb .ln{flex:1;height:1px;background:var(--line);margin:0 14px;min-width:12px}
            @media (max-width:1000px){.cols{grid-template-columns:1fr !important}.wsel{flex-wrap:wrap}}
        </style>
    @endpush

    <form method="POST" action="{{ route('employer.bookings.store', $request) }}" id="confirm-form">
        @csrf

        <div class="page-head">
            <div>
                <h1>Confirm team &amp; send shift instructions</h1>
                <p class="psub">Confirming creates a booking for each worker and sends them the instructions below.</p>
            </div>
            <div class="page-act">
                <a class="btn btn-outline" href="{{ route('employer.applications.show', $request) }}">Back to shortlist</a>
                <button class="btn btn-primary" type="button" data-open="confirm-team"><x-ic name="send" />Confirm &amp; Send Instructions</button>
            </div>
        </div>

        <div class="flowbar">
            <div class="fb"><span class="n"><x-ic name="check" w="13" /></span><span class="t">Requested</span><span class="ln"></span></div>
            <div class="fb"><span class="n"><x-ic name="check" w="13" /></span><span class="t">Matching</span><span class="ln"></span></div>
            <div class="fb cur"><span class="n">3</span><span class="t">Confirm team</span><span class="ln"></span></div>
            <div class="fb next"><span class="n">4</span><span class="t">Upcoming shift</span><span class="ln"></span></div>
            <div class="fb next"><span class="n">5</span><span class="t">Attendance approval</span><span class="ln"></span></div>
            <div class="fb next" style="flex:none"><span class="n">6</span><span class="t">Completed</span></div>
        </div>

        @if(session('error'))
            <div class="alert a-err mb16"><x-ic name="xc" /><div>{{ session('error') }}</div></div>
        @endif
        @error('applications')
            <div class="alert a-err mb16"><x-ic name="xc" /><div>{{ $message }}</div></div>
        @enderror

        <div class="cols" style="grid-template-columns:1fr 400px">

            <div class="card">
                <div class="card-head">
                    <div>
                        <h3>Select workers to confirm</h3>
                        <div class="sub">{{ $alreadyBooked->count() }} already booked &middot; {{ $request->headcount }} requested &middot; {{ $remaining }} still to fill</div>
                    </div>
                    <a class="btn btn-sm btn-outline" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Find more</a>
                </div>

                @forelse($applications as $application)
                    @php($worker = $application->workerProfile)
                    <label class="wsel">
                        <input type="checkbox" name="applications[]" value="{{ $application->id }}" style="width:17px;height:17px;flex:none"
                               @checked($application->isShortlisted())>
                        <span class="av av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                        <div class="fl1">
                            <div class="f ac g8 wrapf">
                                <span class="fs13-5 fw65">{{ $worker->user->name }}</span>
                                <span class="badge {{ $worker->verification_status->badge() }}">
                                    <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                                </span>
                                <span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span>
                            </div>
                            <div class="fs12 c-3 mt2">
                                {{ round($worker->total_experience_months / 12, 1) }} {{ Str::plural('year', round($worker->total_experience_months / 12, 1)) }} experience
                                &middot; {{ $worker->area ?: $worker->location?->name }}
                                @if($worker->rating_count) &middot; {{ number_format((float) $worker->rating_average, 1) }} &#9733; @endif
                            </div>
                        </div>
                        @if($application->match_score !== null)
                            <span class="score" style="font-size:15px">{{ (int) round($application->match_score) }}<span class="p">%</span></span>
                        @endif
                        <div class="t-r" style="width:160px">
                            <div class="fs13 fw65 tzs">{{ \App\Support\Money::amount($request->pay_amount) }} <span class="c-3 fw5">{{ $request->pay_basis->suffix() }}</span></div>
                            <div class="c-3" style="font-size:11.5px">{{ \App\Support\Money::hours($hours) }} scheduled</div>
                        </div>
                    </label>
                @empty
                    <div class="empty">
                        <span class="ei"><x-ic name="users" /></span>
                        <h4>Nobody is ready to confirm</h4>
                        <p>Confirm a team from workers who have applied. Invite matched candidates or shortlist applicants first.</p>
                        <a class="btn btn-primary" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Review candidate matches</a>
                    </div>
                @endforelse

                @if($applications->isNotEmpty())
                    <div class="card-body" style="border-top:1px solid var(--line-2)">
                        <h3 style="font-size:14px;margin-bottom:14px">Shift instructions</h3>
                        <div class="field">
                            <label class="label" for="instructions">Instructions sent with the booking</label>
                            <textarea class="textarea" id="instructions" name="instructions" style="min-height:96px" maxlength="3000"
                                      placeholder="Venue and gate, arrival time, dress code, supervisor name and number, break arrangements.">{{ old('instructions', $request->instructions) }}</textarea>
                            <span class="hint">Shared only with the workers you confirm. They see it in the worker app straight away.</span>
                            <x-field-error name="instructions" />
                        </div>
                    </div>
                @endif
            </div>

            <div>
                <div class="card">
                    <div class="card-head"><h3>Shift summary</h3><span class="badge {{ $request->status->badge() }}">{{ $request->status->label() }}</span></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Role</dt><dd>{{ $request->title }}</dd>
                            <dt>Reference</dt><dd>{{ $request->reference }}</dd>
                            <dt>Branch</dt><dd>{{ $request->branch?->name ?? $request->location->name }}</dd>
                            <dt>Date</dt><dd>{{ $request->work_date->format('l j F Y') }}</dd>
                            <dt>Shift time</dt><dd>{{ $request->timeRange() }} ({{ \App\Support\Money::hours($hours) }})</dd>
                            <dt>Pay basis</dt><dd class="tzs">{{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}</dd>
                            <dt>Team so far</dt><dd>{{ $request->positions_filled }} of {{ $request->headcount }}</dd>
                        </dl>
                    </div>
                    <div class="card-foot">
                        <div class="fs12 c-3 lh15">
                            Indicative cost per worker: <b class="c-1 tzs">{{ \App\Support\Money::amount($indicativeEach) }}</b>
                            @if($request->pay_basis->isHourly())
                                ({{ \App\Support\Money::hours($hours) }} × {{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }})
                            @endif
                            . The final cost follows the attendance you approve.
                        </div>
                    </div>
                </div>

                @if($alreadyBooked->isNotEmpty())
                    <div class="card mt16">
                        <div class="card-head"><h3>Already booked</h3><span class="badge b-ok">{{ $alreadyBooked->count() }}</span></div>
                        <div>
                            @foreach($alreadyBooked as $booking)
                                <a class="list-item" href="{{ route('employer.bookings.show', $booking) }}">
                                    <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                                    <div class="li-main">
                                        <div class="li-t">{{ $booking->workerProfile->user->name }}</div>
                                        <div class="li-s">{{ $booking->reference }}</div>
                                    </div>
                                    <div class="li-r"><span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span></div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="alert a-neutral mt16"><x-ic name="info" />
                    <div class="fs12-5 lh15">A shortlist is not a booking. A booking record, an attendance record and a worker notification are created only when you confirm.</div>
                </div>
            </div>

        </div>
    </form>

    @if($applications->isNotEmpty())
        {{-- Approved "Confirm Team" modal --}}
        @push('dialogs')
            <div class="scrim" id="confirm-team" role="dialog" aria-modal="true" aria-labelledby="confirm-team-title">
                <div class="modal">
                    <div class="modal-head">
                        <div>
                            <h3 id="confirm-team-title">Confirm this team?</h3>
                            <div class="ms">{{ $request->title }} &middot; {{ $request->branch?->name ?? $request->location->name }} &middot; {{ $request->work_date->format('l j F Y') }}, {{ $request->timeRange() }}</div>
                        </div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert a-warn mb16"><x-ic name="alert" />
                            <div>Confirming creates a booking for each selected worker and sends them the shift instructions immediately. Cancelling a confirmed booking afterwards is recorded against your company.</div>
                        </div>

                        <div class="bdr p14 bg-l">
                            <div class="f ac jb mb8"><span class="fs13 c-2">Pay basis</span><span class="fs13 fw65 tzs">{{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}</span></div>
                            <div class="f ac jb mb8"><span class="fs13 c-2">Scheduled hours per worker</span><span class="fs13 fw65">{{ \App\Support\Money::hours($hours) }}</span></div>
                            <div class="f ac jb mb8"><span class="fs13 c-2">Places remaining</span><span class="fs13 fw65">{{ $remaining }} of {{ $request->headcount }}</span></div>
                            <div class="f ac jb" style="padding-top:10px;border-top:1px solid var(--line)">
                                <span class="fs13 fw65">Indicative cost per worker</span>
                                <span class="fs16 fw75 tzs">{{ \App\Support\Money::amount($indicativeEach) }}</span>
                            </div>
                            <div class="c-3 mt4" style="font-size:11.5px">
                                @if($request->pay_basis->isHourly())
                                    {{ \App\Support\Money::hours($hours) }} × {{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }} per worker.
                                @else
                                    The agreed {{ strtolower($request->pay_basis->label()) }} amount per worker.
                                @endif
                                Final cost follows approved attendance.
                            </div>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-primary" type="submit" form="confirm-form"><x-ic name="check" />Confirm selected workers</button>
                    </div>
                </div>
            </div>
        @endpush
    @endif
</x-layouts.employer>
