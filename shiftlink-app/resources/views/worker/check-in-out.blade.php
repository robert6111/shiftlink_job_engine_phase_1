@php
    use App\Enums\AttendanceStatus;
    $shift = $booking->staffingRequest;
    $earning = $booking->earning;
    $approved = $attendance && $attendance->status === AttendanceStatus::Approved;
    $workerRating = $booking->ratings->firstWhere('rater_role', \App\Enums\RaterRole::Worker);
    $correction = $attendance?->adjustments->firstWhere('kind', \App\Models\AttendanceAdjustment::KIND_CORRECTION_REQUEST);
@endphp
<x-layouts.worker :title="$approved ? 'Shift completed' : 'Check-In / Check-Out'" active="schedule">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:14px}
            .scroll > *{flex:none}
            .bigclock{background:linear-gradient(158deg,#0A2342,#123256);border-radius:var(--r-lg);padding:22px 18px;text-align:center;color:#fff;position:relative;overflow:hidden}
            .bigclock::after{content:"";position:absolute;right:-70px;top:-90px;width:240px;height:240px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.28),rgba(16,156,149,0) 68%)}
            .bigclock .now{font-size:42px;font-weight:750;letter-spacing:-.035em;color:#fff;font-variant-numeric:tabular-nums;line-height:1.05;position:relative;z-index:2}
            .tstep{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line-2)}
            .tstep:last-child{border-bottom:0}
            .tstep .ti{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex:none}
            .tstep .ti svg{width:16px;height:16px}
            .tstep .tl2{flex:1}
            .tstep .tt2{font-size:13px;font-weight:600;color:var(--ink)}
            .tstep .ts2{font-size:11.5px;color:var(--ink-3);margin-top:1px}
            .tstep .tv{font-size:14px;font-weight:750;font-variant-numeric:tabular-nums;color:var(--ink)}
            .tstep.pending .tt2,.tstep.pending .tv{color:var(--ink-4)}
        </style>
    @endpush

    <x-worker.topbar :title="$approved ? 'Shift completed' : 'Check-in / Check-out'" :back="route('worker.schedule')"
        right='<span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span>' />

    <div class="scroll">

        @if($approved)
            {{-- Approved "Completed shift" state --}}
            <div class="wcard t-c" style="padding:24px 18px 20px;border-color:var(--ok-bd);background:linear-gradient(180deg,#F4FBF7,#fff)">
                <span style="width:64px;height:64px;border-radius:50%;background:var(--ok-bg);color:var(--ok-fg);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;border:5px solid #EAF6F0">
                    <x-ic name="check" w="30" style="stroke-width:2.4" /></span>
                <h3 style="font-size:17px;letter-spacing:-.018em">Your hours have been approved</h3>
                <p class="fs13 c-2 mt8 lh16">{{ $booking->employer->name }} approved your attendance for this shift. It has been added to your earnings.</p>
            </div>
        @endif

        <div class="wcard">
            <div class="f ac jb mb8">
                <span class="fs11 fw7 c-3" style="letter-spacing:.07em">{{ $approved ? 'COMPLETED SHIFT' : 'CURRENT SHIFT' }}</span>
                @if($attendance)
                    <span class="badge {{ $attendance->status->badge() }}"><span class="dot"></span>{{ $attendance->status->label() }}</span>
                @endif
            </div>
            <div class="fs16 fw7" style="letter-spacing:-.018em">{{ $shift->title }}</div>
            <div class="fs12-5 c-2 mt3">{{ $booking->employer->name }} &middot; {{ $shift->area ? $shift->area.', ' : '' }}{{ $shift->location->name }}</div>
            <div class="f g6 mt10 wrapf">
                <span class="mini-tag"><x-ic name="cal" />{{ $booking->scheduled_start->format('D j M Y') }}</span>
                <span class="mini-tag"><x-ic name="clock" />Scheduled {{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }}</span>
                <span class="mini-tag"><x-ic name="briefcase" />{{ $shift->workType->name }}</span>
            </div>
            <div class="f ac jb mt12" style="padding-top:11px;border-top:1px solid var(--line-2)">
                <span class="fs12-5 c-3">Pay for this shift</span>
                <x-pay :amount="$booking->pay_amount" :basis="$booking->pay_basis" class="fs15 fw75" />
            </div>
        </div>

        @if($booking->instructions)
            <div class="wcard">
                <div class="fs13-5 fw65 mb6">Instructions from the employer</div>
                <p class="fs12-5 c-2 lh16">{!! nl2br(e($booking->instructions)) !!}</p>
            </div>
        @endif

        @if($correction && $attendance->status === AttendanceStatus::CorrectionRequested)
            <div class="alert a-warn"><x-ic name="alert" />
                <div>
                    <span class="at">{{ $booking->employer->name }} asked about your times</span>
                    <span class="fs12-5">{{ $correction->reason }} Reply through <a class="fw6 c-teal" href="{{ route('worker.messages.index') }}">Messages</a> so the employer can approve the corrected hours.</span>
                </div>
            </div>
        @endif

        @if($attendance && $attendance->status === AttendanceStatus::CheckedIn)
            <div class="bigclock">
                <div class="fs11 fw6" style="color:rgba(255,255,255,.60);letter-spacing:.08em;position:relative;z-index:2">TIME ON SHIFT</div>
                <div class="now mt6" data-since="{{ $attendance->checked_in_at->toIso8601String() }}">
                    {{ $attendance->checked_in_at->diff(now())->format('%H:%I:%S') }}
                </div>
                <div class="fs12-5 mt6" style="color:rgba(255,255,255,.68);position:relative;z-index:2">
                    Checked in at {{ $attendance->checked_in_at->format('H:i') }} &middot; {{ $attendance->checked_in_at->format('D j F Y') }}
                </div>
            </div>

            <button class="btn btn-lg btn-block" type="button" data-open="check-out-sheet"
                    style="background:#A62520;color:#fff;border-color:#A62520;height:52px;font-size:15.5px">
                <x-ic name="clock" />Check Out
            </button>
        @elseif($attendance && $attendance->status === AttendanceStatus::Scheduled && $booking->status === \App\Enums\BookingStatus::Confirmed)
            <div class="bigclock">
                <div class="fs11 fw6" style="color:rgba(255,255,255,.60);letter-spacing:.08em;position:relative;z-index:2">SHIFT STARTS</div>
                <div class="now mt6">{{ $booking->scheduled_start->format('H:i') }}</div>
                <div class="fs12-5 mt6" style="color:rgba(255,255,255,.68);position:relative;z-index:2">
                    {{ $booking->scheduled_start->isToday() ? 'Today' : $booking->scheduled_start->format('D j F Y') }}
                    &middot; {{ $booking->scheduled_start->diffForHumans() }}
                </div>
            </div>

            <form method="POST" action="{{ route('worker.attendance.check-in', $booking) }}">
                @csrf
                <button class="btn btn-primary btn-lg btn-block" type="submit" style="height:52px;font-size:15.5px">
                    <x-ic name="clock" />Check In
                </button>
            </form>
        @endif

        <div class="wcard p0">
            <div class="p14" style="padding-bottom:2px"><h3 style="font-size:14px">Attendance record</h3></div>
            <div style="padding:0 14px 12px">
                <div class="tstep {{ $attendance?->checked_in_at ? '' : 'pending' }}">
                    <span class="ti" style="background:var({{ $attendance?->checked_in_at ? '--ok-bg' : '#F2F5F9' }});color:var({{ $attendance?->checked_in_at ? '--ok-fg' : '--ink-4' }})">
                        <x-ic :name="$attendance?->checked_in_at ? 'check' : 'clock'" />
                    </span>
                    <div class="tl2">
                        <div class="tt2">Checked in</div>
                        <div class="ts2">{{ $attendance?->checked_in_at ? 'Recorded on this device' : 'Tap Check In when you arrive' }}</div>
                    </div>
                    <span class="tv">{{ $attendance?->checked_in_at?->format('H:i') ?? '—:—' }}</span>
                </div>

                <div class="tstep {{ $attendance?->checked_out_at ? '' : 'pending' }}">
                    <span class="ti" style="background:var({{ $attendance?->checked_out_at ? '--ok-bg' : '#F2F5F9' }});color:var({{ $attendance?->checked_out_at ? '--ok-fg' : '--ink-4' }})">
                        <x-ic :name="$attendance?->checked_out_at ? 'check' : 'clock'" />
                    </span>
                    <div class="tl2">
                        <div class="tt2">Checked out</div>
                        <div class="ts2">{{ $attendance?->checked_out_at ? 'Full shift recorded' : 'Tap Check Out when you finish' }}</div>
                    </div>
                    <span class="tv">{{ $attendance?->checked_out_at?->format('H:i') ?? '—:—' }}</span>
                </div>

                @if($attendance?->break_minutes)
                    <div class="tstep">
                        <span class="ti" style="background:#F2F5F9;color:var(--ink-2)"><x-ic name="pause" /></span>
                        <div class="tl2"><div class="tt2">Break</div><div class="ts2">Deducted from recorded time</div></div>
                        <span class="tv">{{ $attendance->break_minutes }}m</span>
                    </div>
                @endif

                <div class="tstep {{ $approved ? '' : 'pending' }}">
                    <span class="ti" style="background:var({{ $approved ? '--ok-bg' : '#F2F5F9' }});color:var({{ $approved ? '--ok-fg' : '--ink-4' }})">
                        <x-ic name="shieldcheck" />
                    </span>
                    <div class="tl2">
                        <div class="tt2">Employer approval</div>
                        <div class="ts2">{{ $approved ? $attendance->approved_at->format('j M Y, H:i') : 'Required before the shift is complete' }}</div>
                    </div>
                    @if($approved)
                        <span class="badge b-ok">Approved</span>
                    @else
                        <span class="badge b-neutral">Waiting</span>
                    @endif
                </div>
            </div>
        </div>

        @if($approved && $earning)
            <div class="wcard" style="border-color:var(--teal-100);background:linear-gradient(180deg,#F3FAF9,#fff)">
                <div class="f ac jb mb8">
                    <span class="fs12-5 c-2">Pay basis</span>
                    <x-pay :amount="$earning->pay_amount" :basis="$earning->pay_basis" class="fs13 fw65" />
                </div>
                <div class="f ac jb mb8">
                    <span class="fs12-5 c-2">{{ $earning->pay_basis->isHourly() ? 'Approved hours' : 'Approved' }}</span>
                    <span class="fs13 fw65">
                        {{ $earning->pay_basis->isHourly()
                            ? \App\Support\Money::hours($earning->approved_hours)
                            : ($earning->pay_basis === \App\Enums\PayBasis::PerDay ? '1 day' : '1 shift') }}
                    </span>
                </div>
                <div class="f ac jb" style="padding-top:11px;border-top:1px solid var(--teal-100)">
                    <span class="fs13-5 fw65 c-teal">Tracked earning</span>
                    <span class="fw75 tzs c-teal" style="font-size:18px">{{ \App\Support\Money::amount($earning->gross_amount) }}</span>
                </div>
            </div>
        @endif

        @if($approved && ! $workerRating)
            <div class="wcard" style="border-color:var(--gold-100);background:linear-gradient(180deg,#FFFDF7,#fff)">
                <div class="f ac g10 mb10">
                    <span style="width:34px;height:34px;border-radius:50%;background:var(--gold-050);color:var(--gold-600);display:flex;align-items:center;justify-content:center;flex:none"><x-ic name="star" w="16" /></span>
                    <div class="fl1">
                        <div class="fs13-5 fw65">How was {{ $booking->employer->name }}?</div>
                        <div class="c-3 mt2" style="font-size:11.5px">Your rating helps other workers</div>
                    </div>
                </div>
                <button class="btn btn-primary btn-block" type="button" data-open="rate-employer"><x-ic name="star" />Rate this employer</button>
            </div>
        @elseif($workerRating)
            <div class="wcard">
                <div class="f ac jb">
                    <span class="fs12-5 c-2">You rated {{ $booking->employer->name }}</span>
                    <x-stars :value="$workerRating->score" size="15px" />
                </div>
            </div>
        @endif

        @unless($approved)
            <div class="alert a-info"><x-ic name="info" />
                <div class="fs12-5 lh15">Your employer reviews the recorded times and approves the payable hours. Once approved, this shift is added to your earnings.</div>
            </div>
        @else
            <div style="margin-top:auto">
                <a class="btn btn-outline btn-block" href="{{ route('worker.recommended') }}">Find your next shift</a>
            </div>
        @endunless

    </div>

    @push('sheets')
        @if($attendance && $attendance->status === AttendanceStatus::CheckedIn)
            <x-worker.sheet id="check-out-sheet" title="Check out of this shift"
                sub="Checked in at {{ $attendance->checked_in_at->format('H:i') }}">
                <form method="POST" action="{{ route('worker.attendance.check-out', $booking) }}">
                    @csrf
                    <div class="fc g14">
                        <div class="field">
                            <label class="label" for="break_minutes">Unpaid break taken</label>
                            <select class="select" id="break_minutes" name="break_minutes">
                                @foreach([0 => 'No break', 15 => '15 minutes', 30 => '30 minutes', 45 => '45 minutes', 60 => '1 hour', 90 => '1 hour 30 minutes'] as $mins => $label)
                                    <option value="{{ $mins }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="hint">Deducted from your recorded time before the employer approves it.</span>
                        </div>
                        <div class="field">
                            <label class="label" for="checkout_note">Note for the employer <span class="c-3 fw5">(optional)</span></label>
                            <textarea class="textarea" id="checkout_note" name="note" style="min-height:64px" maxlength="500"
                                      placeholder="Anything the employer should know about this shift."></textarea>
                        </div>
                    </div>
                    <p class="fs11 c-3 lh15 mt10">Once you check out, your times go to {{ $booking->employer->name }} for approval. You cannot change them afterwards.</p>
                    <div class="f g10 mt16">
                        <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                        <button class="btn btn-danger-solid fl1" type="submit">Check out now</button>
                    </div>
                </form>
            </x-worker.sheet>
        @endif

        @if($approved && ! $workerRating)
            {{-- Approved "Rate Employer" sheet --}}
            <x-worker.sheet id="rate-employer" title="Rate {{ $booking->employer->name }}"
                sub="{{ $shift->title }} · Completed {{ $booking->scheduled_start->format('D j F Y') }}">
                <form method="POST" action="{{ route('worker.ratings.store', $booking) }}">
                    @csrf
                    <div class="t-c mb16" style="padding:6px 0 14px;border-bottom:1px solid var(--line-2)">
                        <div class="fs12-5 c-2 mb12">How was your experience working this shift?</div>
                        <x-star-input name="score" label="Overall rating" required />
                    </div>

                    <div class="mb14">
                        <div class="f ac jb" style="padding:10px 0;border-bottom:1px solid var(--line-2)">
                            <span class="fs13 fw6 fl1">Clear instructions on the day</span>
                            <x-star-input name="communication" size="mini" label="Instructions" />
                        </div>
                        <div class="f ac jb" style="padding:10px 0">
                            <span class="fs13 fw6 fl1">Treated fairly by the team</span>
                            <x-star-input name="professionalism" size="mini" label="Fair treatment" />
                        </div>
                    </div>

                    <div class="field mb14">
                        <label class="label" for="rating_comment">Add a comment <span class="c-3 fw5">(optional)</span></label>
                        <textarea class="textarea" id="rating_comment" name="comment" style="min-height:64px" maxlength="1000">{{ old('comment') }}</textarea>
                    </div>

                    <label class="check mb14">
                        <input type="checkbox" name="would_work_again" value="1" style="width:16px;height:16px" checked>
                        <span class="fs12-5">I would work for this employer again</span>
                    </label>

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Submit Rating</button>
                    <p class="fs11 c-3 t-c mt10 lh15">Ratings are mutual and only possible after a completed booking. {{ $booking->employer->name }} can also rate you for this shift.</p>
                </form>
            </x-worker.sheet>
        @endif
    @endpush

    @push('scripts')
        <script>
            // Live shift timer. Purely cosmetic: the recorded times come from
            // the server when the worker checks in and out.
            (function () {
                var el = document.querySelector('[data-since]');
                if (!el) return;
                var start = new Date(el.getAttribute('data-since')).getTime();
                setInterval(function () {
                    var s = Math.max(0, Math.floor((Date.now() - start) / 1000));
                    var pad = function (n) { return String(n).padStart(2, '0'); };
                    el.textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor(s / 60) % 60) + ':' + pad(s % 60);
                }, 1000);
            })();
        </script>
    @endpush
</x-layouts.worker>
