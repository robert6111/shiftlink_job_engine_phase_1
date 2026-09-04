@php
    $att = $booking->attendance;
    $worker = $booking->workerProfile;
    $shift = $booking->staffingRequest;
    $employerRating = $booking->ratings->firstWhere('rater_role', \App\Enums\RaterRole::Employer);
    $workerRating = $booking->ratings->firstWhere('rater_role', \App\Enums\RaterRole::Worker);
@endphp
<x-layouts.employer :title="'Booking '.$booking->reference" active="bookings"
    :crumbs="['Employer Portal', 'Bookings & Shifts', $booking->reference]">

    <div class="page-head">
        <div>
            <div class="f ac g8 mb6 wrapf">
                <span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span>
                @if($att)<span class="badge {{ $att->status->badge() }}">Attendance: {{ $att->status->label() }}</span>@endif
            </div>
            <h1>{{ $shift->title }}</h1>
            <p class="psub">
                {{ $booking->reference }} &middot; {{ $worker->user->name }} &middot;
                {{ $booking->scheduled_start->format('D j M Y') }}, {{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }}
            </p>
        </div>
        <div class="page-act">
            @can('rateAsEmployer', $booking)
                <a class="btn btn-primary" href="{{ route('employer.ratings.create', $booking) }}"><x-ic name="star" />Rate worker</a>
            @endcan
            @can('cancel', $booking)
                <button class="btn btn-outline" type="button" data-open="cancel-booking" style="color:var(--err-fg);border-color:var(--err-bd)">
                    <x-ic name="ban" />Cancel booking
                </button>
            @endcan
        </div>
    </div>

    <div class="cols c-2-1">
        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Booking</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Reference</dt><dd>{{ $booking->reference }}</dd>
                        <dt>Staffing request</dt><dd><a class="c-teal fw6" href="{{ route('employer.requests.show', $shift) }}">{{ $shift->reference }} — {{ $shift->title }}</a></dd>
                        <dt>Branch</dt><dd>{{ $shift->branch?->name ?? $shift->location->name }}</dd>
                        <dt>Scheduled</dt><dd>{{ $booking->scheduled_start->format('l j F Y') }}, {{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }} ({{ \App\Support\Money::hours($booking->scheduledHours()) }})</dd>
                        <dt>Pay basis</dt><dd class="tzs">{{ $booking->payLabel() }}</dd>
                        <dt>Confirmed</dt><dd>{{ $booking->confirmed_at->format('j M Y, H:i') }} by {{ $booking->confirmedBy->name }}</dd>
                        @if($booking->cancelled_at)
                            <dt>Cancelled</dt><dd>{{ $booking->cancelled_at->format('j M Y, H:i') }} — {{ $booking->cancel_reason }}</dd>
                        @endif
                    </dl>
                    @if($booking->instructions)
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb6">Instructions sent to the worker</div>
                            <p class="fs13 lh16 c-2">{!! nl2br(e($booking->instructions)) !!}</p>
                        </div>
                    @endif
                </div>
            </div>

            @if($att)
                <div class="card">
                    <div class="card-head">
                        <h3>Attendance</h3>
                        @can('approve', $att)
                            <a class="btn btn-sm btn-primary" href="{{ route('employer.attendance.index') }}"><x-ic name="clock" />Open approval queue</a>
                        @endcan
                    </div>
                    <div class="card-body">
                        <dl class="dl">
                            <dt>Scheduled</dt><dd>{{ $att->planned_start->format('H:i') }} – {{ $att->planned_end->format('H:i') }}</dd>
                            <dt>Checked in</dt><dd>{{ $att->checked_in_at?->format('H:i') ?? 'Not yet' }}</dd>
                            <dt>Checked out</dt><dd>{{ $att->checked_out_at?->format('H:i') ?? 'Not yet' }}</dd>
                            <dt>Break</dt><dd>{{ $att->break_minutes ? $att->break_minutes.' minutes' : 'None recorded' }}</dd>
                            <dt>Recorded time</dt><dd>{{ $att->recordedHoursLabel() }}</dd>
                            <dt>Approved hours</dt><dd>{{ $att->approved_hours !== null ? $att->approvedHoursLabel() : 'Not approved yet' }}</dd>
                            @if($att->approved_at)
                                <dt>Approved by</dt><dd>{{ $att->approver?->name }} on {{ $att->approved_at->format('j M Y, H:i') }}</dd>
                            @endif
                            @if($att->approval_notes)
                                <dt>Note</dt><dd>{{ $att->approval_notes }}</dd>
                            @endif
                        </dl>

                        @if($att->adjustments->isNotEmpty())
                            <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                                <div class="fs13 fw65 mb8">Attendance history</div>
                                <ul class="tl">
                                    @foreach($att->adjustments as $adjustment)
                                        <li>
                                            <div class="tt">{{ ucfirst(str_replace('_', ' ', $adjustment->kind)) }} — {{ $adjustment->reason }}</div>
                                            <div class="tm">{{ $adjustment->created_at->format('j M Y, H:i') }} &middot; {{ $adjustment->requester->name }}</div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @if($booking->costRecord)
                <div class="card">
                    <div class="card-head"><h3>Cost record</h3><span class="badge {{ $booking->costRecord->status->badge() }}">{{ $booking->costRecord->status->label() }}</span></div>
                    <div class="card-body">
                        <dl class="dl">
                            <dt>Pay basis</dt><dd class="tzs">{{ $booking->costRecord->rateLabel() }}</dd>
                            <dt>Approved hours</dt><dd>{{ \App\Support\Money::hours($booking->costRecord->approved_hours) }}</dd>
                            <dt>Cost</dt><dd class="tzs strong">{{ $booking->costRecord->amountLabel() }}</dd>
                            <dt>Invoice</dt><dd>{{ $booking->costRecord->invoice?->reference ?? 'Not invoiced' }}</dd>
                        </dl>
                        <p class="fs12 c-3 mt12 lh15">Phase 1 tracks cost. ShiftLink TZ does not process payments; the amount is settled with the worker directly.</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="fc g16">
            <div class="card">
                <div class="card-head"><h3>Worker</h3></div>
                <div class="card-body">
                    <div class="f ac g12 mb14">
                        <span class="av av-lg av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                        <div class="fl1">
                            <div class="fs14 fw65">{{ $worker->user->name }}</div>
                            <div class="fs12 c-3 mt2">{{ $worker->area ?: $worker->location?->name }}</div>
                            <div class="f ac g6 mt4">
                                <span class="badge {{ $worker->verification_status->badge() }}">{{ $worker->verification_status->shortLabel() }}</span>
                                @if($worker->rating_count)
                                    <span class="rate-inline">{{ number_format((float) $worker->rating_average, 1) }} &#9733;</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <a class="btn btn-outline btn-block" href="{{ route('employer.candidates.show', [$shift, $worker]) }}"><x-ic name="user" />Open profile</a>
                    @if(auth()->user()->hasEmployerPermission(\App\Enums\Permission::SendMessages))
                        <form method="POST" action="{{ route('employer.messages.start', $worker) }}" class="mt8">
                            @csrf
                            <input type="hidden" name="staffing_request_id" value="{{ $shift->id }}">
                            <button class="btn btn-outline btn-block" type="submit"><x-ic name="msg" />Message worker</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Ratings</h3></div>
                <div class="card-body">
                    <div class="f ac jb mb10">
                        <span class="fs13 c-2">You rated the worker</span>
                        @if($employerRating)
                            <x-stars :value="$employerRating->score" size="14px" />
                        @else
                            <span class="badge b-neutral">Not yet</span>
                        @endif
                    </div>
                    <div class="f ac jb">
                        <span class="fs13 c-2">Worker rated you</span>
                        @if($workerRating)
                            <x-stars :value="$workerRating->score" size="14px" />
                        @else
                            <span class="badge b-neutral">Not yet</span>
                        @endif
                    </div>
                    @if($workerRating?->comment)
                        <p class="fs12-5 c-2 mt12 lh15">&ldquo;{{ $workerRating->comment }}&rdquo;</p>
                    @endif
                    <p class="fs12 c-3 mt12 lh15">Ratings become available only once the booking is completed and its attendance approved.</p>
                </div>
            </div>
        </div>
    </div>

    @can('cancel', $booking)
        @push('dialogs')
            <div class="scrim" id="cancel-booking" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('employer.bookings.cancel', $booking) }}">
                        @csrf
                        <div class="modal-head">
                            <div>
                                <h3>Cancel this booking?</h3>
                                <div class="ms">{{ $booking->reference }} &middot; {{ $worker->user->name }} &middot; {{ $booking->scheduled_start->format('D j M, H:i') }}</div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-warn mb14"><x-ic name="alert" />
                                <div class="fs12-5">The worker is notified immediately and the place reopens on the staffing request. Cancellations are recorded on the audit trail.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="booking-cancel-reason">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="booking-cancel-reason" name="reason" style="min-height:70px" maxlength="500" required></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Keep booking</button>
                            <button class="btn btn-danger-solid" type="submit">Cancel booking</button>
                        </div>
                    </form>
                </div>
            </div>
        @endpush
    @endcan
</x-layouts.employer>
