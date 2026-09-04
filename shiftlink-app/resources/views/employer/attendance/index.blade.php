@php
    use App\Enums\AttendanceStatus;
    $minutesText = function (?int $minutes): string {
        if ($minutes === null) return '';
        $abs = abs($minutes);
        if ($abs === 0) return 'exactly on time';
        $unit = $abs < 60 ? $abs.' '.\Illuminate\Support\Str::plural('minute', $abs) : round($abs / 60, 1).' hours';
        return $minutes < 0 ? $unit.' early' : $unit.' late';
    };
@endphp
<x-layouts.employer title="Attendance Approval" active="attendance"
    :crumbs="['Employer Portal', 'Attendance Approval']" search="Search worker or booking">

    @push('head')
        <style>
            .att{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);margin-bottom:14px;box-shadow:var(--sh-1)}
            .att-h{display:flex;align-items:center;gap:14px;padding:14px 18px;border-bottom:1px solid var(--line-2)}
            .times{display:grid;grid-template-columns:repeat(4,1fr) auto;gap:0;align-items:stretch}
            .tcell{padding:16px 18px;border-right:1px solid var(--line-2)}
            .tcell:last-of-type{border-right:0}
            .tcell .tk{font-size:11px;font-weight:700;color:var(--ink-3);letter-spacing:.055em;text-transform:uppercase;display:flex;align-items:center;gap:6px}
            .tcell .tk svg{width:13px;height:13px}
            .tcell .tv{font-size:21px;font-weight:750;letter-spacing:-.026em;margin-top:7px;font-variant-numeric:tabular-nums;line-height:1.1}
            .tcell .tn{font-size:11.5px;color:var(--ink-3);margin-top:5px}
            .tcell.ok .tv{color:var(--ok-fg)}
            .tcell.warn .tv{color:var(--warn-fg)}
            .tcell.res{background:#FAFBFD;border-left:1px solid var(--line-2);display:flex;flex-direction:column;justify-content:center;gap:8px;min-width:250px}
            @media (max-width:1100px){.times{grid-template-columns:1fr 1fr}.tcell.res{grid-column:1/-1;border-left:0;border-top:1px solid var(--line-2)}}
            @media (max-width:600px){.times{grid-template-columns:1fr}.att-h{flex-wrap:wrap}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Attendance &amp; timesheet approval</h1>
            <p class="psub">Compare the scheduled shift against the recorded check-in and check-out, then approve the payable hours or request a correction.</p>
        </div>
    </div>

    <div class="card mb20">
        <form class="toolbar" style="border-bottom:0" method="GET" action="{{ route('employer.attendance.index') }}">
            <div class="segbar">
                <a href="{{ route('employer.attendance.index', ['tab' => 'awaiting']) }}" class="{{ $tab === 'awaiting' ? 'on' : '' }}">Awaiting approval ({{ $counts['awaiting'] }})</a>
                <a href="{{ route('employer.attendance.index', ['tab' => 'in_progress']) }}" class="{{ $tab === 'in_progress' ? 'on' : '' }}">On shift ({{ $counts['in_progress'] }})</a>
                <a href="{{ route('employer.attendance.index', ['tab' => 'corrections']) }}" class="{{ $tab === 'corrections' ? 'on' : '' }}">Correction requested ({{ $counts['corrections'] }})</a>
                <a href="{{ route('employer.attendance.index', ['tab' => 'approved']) }}" class="{{ $tab === 'approved' ? 'on' : '' }}">Approved ({{ $counts['approved'] }})</a>
            </div>
            <div class="sp"></div>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="input-icon" style="width:230px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search worker">
            </div>
            <button class="btn btn-sm btn-navy" type="submit">Search</button>
        </form>
    </div>

    @forelse($records as $record)
        @php
            $booking = $record->booking;
            $worker = $record->workerProfile;
            $inDiff = $record->checked_in_at ? $record->planned_start->diffInMinutes($record->checked_in_at, false) : null;
            $outDiff = $record->checked_out_at ? $record->planned_end->diffInMinutes($record->checked_out_at, false) : null;
            $payable = $record->approved_hours ?? $record->recorded_hours;
            $amount = $payable !== null
                ? \App\Support\Money::shiftValue($booking->pay_amount, $booking->pay_basis, $payable)
                : null;
        @endphp
        <div class="att">
            <div class="att-h">
                <span class="av av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                <div class="fl1">
                    <div class="f ac g8 wrapf">
                        <span class="fs14 fw65">{{ $worker->user->name }}</span>
                        <span class="badge {{ $worker->verification_status->badge() }}">
                            <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                        </span>
                        <span class="badge {{ $record->status->badge() }}">{{ $record->status->label() }}</span>
                    </div>
                    <div class="fs12-5 c-3 mt2">
                        {{ $booking->staffingRequest->title }} &middot; {{ $booking->reference }} &middot;
                        {{ $booking->staffingRequest->branch?->name ?? $booking->staffingRequest->location->name }} &middot;
                        {{ $record->planned_start->format('D j F Y') }}
                    </div>
                </div>
                <div class="t-r">
                    <div class="fs12-5 c-3">Pay basis</div>
                    <div class="fs13-5 fw65 tzs">{{ $booking->payLabel() }}</div>
                </div>
            </div>

            <div class="times">
                <div class="tcell">
                    <div class="tk"><x-ic name="cal" />Scheduled</div>
                    <div class="tv">{{ $record->planned_start->format('H:i') }}–{{ $record->planned_end->format('H:i') }}</div>
                    <div class="tn">{{ \App\Support\Money::hours($record->plannedHours()) }} scheduled</div>
                </div>
                <div class="tcell {{ $inDiff === null ? '' : ($inDiff > 10 ? 'warn' : 'ok') }}">
                    <div class="tk"><x-ic name="clock" />Check-in</div>
                    <div class="tv">{{ $record->checked_in_at?->format('H:i') ?? '—:—' }}</div>
                    <div class="tn">{{ $inDiff === null ? 'Not checked in' : $minutesText($inDiff) }}</div>
                </div>
                <div class="tcell {{ $outDiff === null ? '' : ($outDiff < -10 ? 'warn' : 'ok') }}">
                    <div class="tk"><x-ic name="clock" />Check-out</div>
                    <div class="tv">{{ $record->checked_out_at?->format('H:i') ?? '—:—' }}</div>
                    <div class="tn">{{ $outDiff === null ? 'Not checked out' : $minutesText($outDiff) }}</div>
                </div>
                <div class="tcell">
                    <div class="tk"><x-ic name="checkc" />{{ $record->isApproved() ? 'Approved hours' : 'Payable hours' }}</div>
                    <div class="tv">{{ \App\Support\Money::hours($payable) }}</div>
                    <div class="tn">{{ $record->break_minutes ? 'After '.$record->break_minutes.' min unpaid break' : 'No break recorded' }}</div>
                </div>
                <div class="tcell res">
                    <div class="f ac jb g10">
                        <span class="fs12-5 c-3">{{ $record->isApproved() ? 'Approved amount' : 'Amount to approve' }}</span>
                        <span class="fs16 fw75 tzs">{{ $amount !== null ? \App\Support\Money::amount($amount) : '—' }}</span>
                    </div>
                    @can('approve', $record)
                        <div class="f g8">
                            <button class="btn btn-sm btn-outline" type="button" data-open="correct-{{ $record->id }}"><x-ic name="alert" />Request Correction</button>
                            <button class="btn btn-sm btn-primary fl1" type="button" data-open="approve-{{ $record->id }}"><x-ic name="check" />Approve</button>
                        </div>
                    @else
                        <div class="fs12 c-3">
                            @if($record->isApproved())
                                Approved by {{ $record->approver?->name }} on {{ $record->approved_at->format('j M Y') }}
                            @else
                                Waiting for the worker to check out.
                            @endif
                        </div>
                    @endcan
                </div>
            </div>
        </div>

        @can('approve', $record)
            @push('dialogs')
                {{-- Approved "Approve attendance" modal --}}
                <div class="scrim" id="approve-{{ $record->id }}" role="dialog" aria-modal="true">
                    <div class="modal">
                        <form method="POST" action="{{ route('employer.attendance.approve', $record) }}">
                            @csrf
                            <div class="modal-head">
                                <div>
                                    <h3>Approve attendance for {{ $worker->user->name }}?</h3>
                                    <div class="ms">{{ $booking->staffingRequest->title }} &middot; {{ $booking->reference }} &middot; {{ $record->planned_start->format('D j F Y') }}</div>
                                </div>
                                <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                            </div>
                            <div class="modal-body">
                                <div class="grid-2 mb16">
                                    <div class="bdr p14">
                                        <div class="fs11 fw7 c-3" style="letter-spacing:.05em">SCHEDULED</div>
                                        <div class="fs18 fw75 mt6 tnum">{{ $record->planned_start->format('H:i') }}&ndash;{{ $record->planned_end->format('H:i') }}</div>
                                        <div class="fs12 c-3 mt3">{{ \App\Support\Money::hours($record->plannedHours()) }} scheduled</div>
                                    </div>
                                    <div class="bdr p14">
                                        <div class="fs11 fw7 c-3" style="letter-spacing:.05em">RECORDED</div>
                                        <div class="fs18 fw75 mt6 tnum c-ok">{{ $record->checked_in_at?->format('H:i') }}&ndash;{{ $record->checked_out_at?->format('H:i') }}</div>
                                        <div class="fs12 c-3 mt3">Captured on the worker app</div>
                                    </div>
                                </div>

                                <div class="bdr p14 bg-l mb16">
                                    <div class="f ac jb mb8"><span class="fs13 c-2">Recorded duration</span><span class="fs13 fw65 tnum">{{ \App\Support\Money::hours($record->recorded_hours) }}</span></div>
                                    <div class="f ac jb mb8"><span class="fs13 c-2">Unpaid break</span><span class="fs13 fw65 tnum">{{ $record->break_minutes }} minutes</span></div>
                                    <div class="f ac jb" style="padding-top:10px;border-top:1px solid var(--line)">
                                        <span class="fs13 fw65">Payable hours recorded</span><span class="fs15 fw75 tnum">{{ \App\Support\Money::hours($record->recorded_hours) }}</span>
                                    </div>
                                </div>

                                @if($booking->pay_basis->isHourly())
                                    <div class="field mb16">
                                        <label class="label" for="approved-hours-{{ $record->id }}">Payable hours to approve <span class="req">*</span></label>
                                        <input class="input" type="number" step="0.25" min="0" max="24"
                                               id="approved-hours-{{ $record->id }}" name="approved_hours"
                                               value="{{ $record->recorded_hours }}" required>
                                        <span class="hint">Any change from the recorded time is stored with your name and the reason.</span>
                                    </div>
                                @else
                                    <input type="hidden" name="approved_hours" value="{{ $record->recorded_hours }}">
                                    <div class="alert a-neutral mb16"><x-ic name="money" />
                                        <div class="fs12-5">
                                            This shift is paid {{ strtolower($booking->pay_basis->label()) }}, so the agreed
                                            {{ \App\Support\Money::rate($booking->pay_amount, $booking->pay_basis) }} applies regardless of the hours recorded.
                                            The hours are still stored for reporting.
                                        </div>
                                    </div>
                                @endif

                                <div class="field mb16">
                                    <label class="label" for="approve-notes-{{ $record->id }}">Note <span class="c-3 fw5">(optional)</span></label>
                                    <input class="input" type="text" id="approve-notes-{{ $record->id }}" name="notes" maxlength="1000"
                                           placeholder="e.g. Times confirmed against the site log">
                                </div>

                                <div class="bdr p14" style="border-color:var(--teal-100);background:var(--teal-050)">
                                    <div class="f ac jb">
                                        <span class="fs13 fw65 c-teal">Amount to approve</span>
                                        <span class="fs18 fw75 tzs c-teal">{{ $amount !== null ? \App\Support\Money::amount($amount) : '—' }}</span>
                                    </div>
                                    <div class="fs12 c-teal mt4" style="opacity:.85">
                                        @if($booking->pay_basis->isHourly())
                                            {{ \App\Support\Money::hours($record->recorded_hours) }} &times; {{ \App\Support\Money::rate($booking->pay_amount, $booking->pay_basis) }}
                                        @else
                                            The agreed {{ \App\Support\Money::rate($booking->pay_amount, $booking->pay_basis) }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="modal-foot">
                                <button class="btn btn-outline" type="button" data-close>Cancel</button>
                                <button class="btn btn-primary" type="submit"><x-ic name="check" />Approve attendance</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Approved "Request attendance correction" modal --}}
                <div class="scrim" id="correct-{{ $record->id }}" role="dialog" aria-modal="true">
                    <div class="modal">
                        <form method="POST" action="{{ route('employer.attendance.correction', $record) }}">
                            @csrf
                            <div class="modal-head">
                                <div>
                                    <h3>Request an attendance correction</h3>
                                    <div class="ms">{{ $worker->user->name }} &middot; {{ $booking->staffingRequest->title }} &middot; {{ $booking->reference }} &middot; {{ $record->planned_start->format('D j F Y') }}</div>
                                </div>
                                <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert a-warn mb16"><x-ic name="alert" />
                                    <div>The worker is notified and can respond. The booking stays in <b>Awaiting attendance approval</b> until the issue is settled, and nothing is recorded as approved in the meantime.</div>
                                </div>
                                <div class="bdr p14 mb16">
                                    <div class="f ac jb mb8"><span class="fs13 c-2">Scheduled</span><span class="fs13 fw65 tnum">{{ $record->planned_start->format('H:i') }} &ndash; {{ $record->planned_end->format('H:i') }}</span></div>
                                    <div class="f ac jb mb8"><span class="fs13 c-2">Recorded check-in</span><span class="fs13 fw65 tnum">{{ $record->checked_in_at?->format('H:i') ?? '—' }} &middot; {{ $minutesText($inDiff) }}</span></div>
                                    <div class="f ac jb"><span class="fs13 c-2">Recorded check-out</span><span class="fs13 fw65 tnum">{{ $record->checked_out_at?->format('H:i') ?? '—' }} &middot; {{ $minutesText($outDiff) }}</span></div>
                                </div>
                                <div class="field mb16">
                                    <label class="label" for="correct-reason-{{ $record->id }}">What should be corrected? <span class="req">*</span></label>
                                    <textarea class="textarea" id="correct-reason-{{ $record->id }}" name="reason" style="min-height:76px" maxlength="1000" required
                                              placeholder="e.g. Gate log shows arrival at 08:05, not 08:34. Please confirm the actual arrival time."></textarea>
                                    <span class="hint">This message is sent to the worker and stored on the booking.</span>
                                </div>
                                @if($booking->pay_basis->isHourly())
                                    <div class="field">
                                        <label class="label" for="proposed-{{ $record->id }}">Hours you believe are correct <span class="c-3 fw5">(optional)</span></label>
                                        <input class="input" type="number" step="0.25" min="0" max="24" id="proposed-{{ $record->id }}" name="proposed_hours">
                                    </div>
                                @endif
                            </div>
                            <div class="modal-foot">
                                <button class="btn btn-outline" type="button" data-close>Cancel</button>
                                <button class="btn btn-navy" type="submit"><x-ic name="send" />Send correction request</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endpush
        @endcan
    @empty
        <div class="card">
            <div class="empty">
                <span class="ei"><x-ic name="clock" /></span>
                <h4>
                    @switch($tab)
                        @case('approved') No approved attendance yet @break
                        @case('corrections') No corrections outstanding @break
                        @case('in_progress') Nobody is on shift right now @break
                        @default Nothing is waiting for approval
                    @endswitch
                </h4>
                <p>Attendance arrives here as soon as a worker checks out of a shift. Approving it creates the worker's tracked earning and your cost record.</p>
                <a class="btn btn-outline" href="{{ route('employer.bookings.index') }}">Open bookings</a>
            </div>
        </div>
    @endforelse

    @if($records->hasPages())
        <div class="card"><div class="card-foot">{{ $records->onEachSide(1)->links('pagination.portal', ['unit' => 'records']) }}</div></div>
    @endif
</x-layouts.employer>
