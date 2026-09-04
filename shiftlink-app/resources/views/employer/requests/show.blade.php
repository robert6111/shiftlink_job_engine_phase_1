@php
    use App\Enums\StaffingRequestStatus;
    use App\Enums\ModerationStatus;
    $activeBookings = $request->bookings->reject(fn ($b) => $b->status === \App\Enums\BookingStatus::Cancelled);
@endphp
<x-layouts.employer :title="$request->title" active="requests"
    :crumbs="['Employer Portal', 'Staffing Requests', $request->reference]">

    <div class="page-head">
        <div>
            <div class="f ac g8 mb6 wrapf">
                <span class="badge {{ $request->status->badge() }}">{{ $request->status->label() }}</span>
                <span class="badge {{ $request->moderation_status->badge() }}">Moderation: {{ $request->moderation_status->label() }}</span>
                <span class="badge b-neutral">{{ $request->workType->name }}</span>
            </div>
            <h1>{{ $request->title }}</h1>
            <p class="psub">
                {{ $request->reference }} &middot; created {{ $request->created_at->format('j M Y') }} by {{ $request->creator->name }}
                @if($request->published_at) &middot; published {{ $request->published_at->format('j M Y') }} @endif
            </p>
        </div>
        <div class="page-act">
            @can('update', $request)
                <a class="btn btn-outline" href="{{ route('employer.requests.edit', $request) }}"><x-ic name="pen" />Edit</a>
            @endcan
            @can('submit', $request)
                <form method="POST" action="{{ route('employer.requests.submit', $request) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit"><x-ic name="send" />Submit for moderation</button>
                </form>
            @endcan
            @can('viewCandidates', $request)
                @if($request->isPublished())
                    <a class="btn btn-primary" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Candidate matches</a>
                @endif
            @endcan
        </div>
    </div>

    @if($request->moderation_status === ModerationStatus::Rejected)
        <div class="alert a-err mb20"><x-ic name="ban" />
            <div>
                <span class="at">Rejected in moderation</span>
                {{ $request->moderation_notes ?: 'This request was not approved for publication.' }}
            </div>
        </div>
    @elseif($request->moderation_status === ModerationStatus::Pending && $request->submitted_at)
        <div class="alert a-warn mb20"><x-ic name="clock" />
            <div>
                <span class="at">Awaiting moderation</span>
                Submitted {{ $request->submitted_at->diffForHumans() }}. It becomes visible to workers once ShiftLink TZ approves it.
            </div>
        </div>
    @elseif($request->status === StaffingRequestStatus::Draft)
        <div class="alert a-info mb20"><x-ic name="info" />
            <div>
                <span class="at">This request is a draft</span>
                Nobody can see it yet. Submit it for moderation when the details are right.
            </div>
        </div>
    @endif

    <div class="stats s4">
        <div class="stat"><div class="sl"><x-ic name="users" />Workers requested</div><div class="sv">{{ $request->headcount }}</div><div class="sm">{{ $request->positionsRemaining() }} still to fill</div></div>
        <div class="stat"><div class="sl"><x-ic name="inbox" />Applications</div><div class="sv">{{ $request->applications_count }}</div><div class="sm">Across all statuses</div></div>
        <div class="stat"><div class="sl"><x-ic name="target" />Matched candidates</div><div class="sv">{{ $request->matching_scores_count }}</div><div class="sm">Scored against this request</div></div>
        <div class="stat"><div class="sl"><x-ic name="cal" />Confirmed</div><div class="sv">{{ $activeBookings->count() }}</div><div class="sm">Bookings created</div></div>
    </div>

    <div class="cols c-2-1">
        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Shift details</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Reference</dt><dd>{{ $request->reference }}</dd>
                        <dt>Category</dt><dd>{{ $request->category->name }}</dd>
                        <dt>Work type</dt><dd>{{ $request->workType->name }}</dd>
                        <dt>Location</dt><dd>{{ $request->area ? $request->area.', ' : '' }}{{ $request->location->name }}</dd>
                        <dt>Branch</dt><dd>{{ $request->branch?->name ?? 'No specific branch' }}</dd>
                        <dt>Date</dt><dd>{{ $request->work_date->format('l j F Y') }}</dd>
                        <dt>Shift time</dt><dd>{{ $request->timeRange() }} ({{ \App\Support\Money::hours($request->scheduledHours()) }})@if($request->ends_next_day) <span class="c-3">ends next day</span>@endif</dd>
                        <dt>Headcount</dt><dd>{{ $request->headcount }} {{ Str::plural('worker', $request->headcount) }}</dd>
                        <dt>Pay amount</dt><dd class="tzs">{{ \App\Support\Money::amount($request->pay_amount) }}</dd>
                        <dt>Pay basis</dt><dd>{{ $request->pay_basis->label() }}</dd>
                        <dt>Minimum experience</dt><dd>{{ $request->min_experience_months ? round($request->min_experience_months / 12, 1).' years' : 'No minimum' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Description</h3></div>
                <div class="card-body">
                    <p class="fs13-5 lh16 c-2">{!! nl2br(e($request->description)) !!}</p>
                    @if($request->instructions)
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb6">Instructions for confirmed workers</div>
                            <p class="fs13 lh16 c-2">{!! nl2br(e($request->instructions)) !!}</p>
                        </div>
                    @endif
                </div>
            </div>

            @if($activeBookings->isNotEmpty())
                <div class="card">
                    <div class="card-head">
                        <h3>Booked team</h3>
                        <a class="btn btn-sm btn-outline" href="{{ route('employer.bookings.confirmed', $request) }}">Booking summary</a>
                    </div>
                    <div>
                        @foreach($activeBookings as $booking)
                            <a class="list-item" href="{{ route('employer.bookings.show', $booking) }}">
                                <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                                <div class="li-main">
                                    <div class="li-t">{{ $booking->workerProfile->user->name }}</div>
                                    <div class="li-s">{{ $booking->reference }} &middot; confirmed {{ $booking->confirmed_at->format('j M') }}</div>
                                </div>
                                <div class="li-r"><span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span></div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="fc g16">
            <div class="card">
                <div class="card-head"><h3>Next step</h3></div>
                <div class="card-body fc g10">
                    @can('viewCandidates', $request)
                        @if($request->isPublished())
                            <a class="btn btn-outline btn-block" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Review candidate matches</a>
                        @endif
                    @endcan
                    @can('view', $request)
                        <a class="btn btn-outline btn-block" href="{{ route('employer.applications.show', $request) }}"><x-ic name="inbox" />Applicants and shortlist</a>
                    @endcan
                    @can('book', $request)
                        @unless($request->isFull())
                            <a class="btn btn-primary btn-block" href="{{ route('employer.bookings.confirm', $request) }}"><x-ic name="users" />Confirm team</a>
                        @endunless
                    @endcan
                    @can('cancel', $request)
                        <button class="btn btn-outline btn-block" type="button" data-open="cancel-request" style="color:var(--err-fg);border-color:var(--err-bd)">
                            <x-ic name="ban" />Cancel request
                        </button>
                    @endcan
                </div>
            </div>

            @if($request->skills->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h3>Skills requested</h3></div>
                    <div class="card-body">
                        <div class="f wrapf g7" style="gap:7px">
                            @foreach($request->skills as $skill)
                                <span class="chip {{ $skill->pivot->is_required ? 'sel' : '' }}">{{ $skill->name }}</span>
                            @endforeach
                        </div>
                        <p class="hint mt10">Highlighted skills are required; the rest are preferred.</p>
                    </div>
                </div>
            @endif

            @if($request->requirements->isNotEmpty())
                <div class="card">
                    <div class="card-head"><h3>Requirements</h3></div>
                    <div class="card-body">
                        @foreach($request->requirements as $requirement)
                            <div class="why"><x-ic name="checkc" />{{ $requirement->description }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($request->moderated_at)
                <div class="card">
                    <div class="card-head"><h3>Moderation</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Decision</dt><dd><span class="badge {{ $request->moderation_status->badge() }}">{{ $request->moderation_status->label() }}</span></dd>
                            <dt>Reviewed</dt><dd>{{ $request->moderated_at->format('j M Y, H:i') }}</dd>
                            @if($request->moderation_notes)
                                <dt>Note</dt><dd>{{ $request->moderation_notes }}</dd>
                            @endif
                        </dl>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @can('cancel', $request)
        @push('dialogs')
            <div class="scrim" id="cancel-request" role="dialog" aria-modal="true" aria-labelledby="cancel-request-title">
                <div class="modal">
                    <form method="POST" action="{{ route('employer.requests.cancel', $request) }}">
                        @csrf
                        <div class="modal-head">
                            <div>
                                <h3 id="cancel-request-title">Cancel this staffing request?</h3>
                                <div class="ms">{{ $request->reference }} &middot; {{ $request->title }}</div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-warn mb14"><x-ic name="alert" />
                                <div class="fs12-5">
                                    The request is removed from public search and matching immediately.
                                    @if($activeBookings->isNotEmpty())
                                        {{ $activeBookings->count() }} confirmed {{ Str::plural('booking', $activeBookings->count()) }} stay in place — cancel each booking separately if the shift is not going ahead.
                                    @endif
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="cancel-reason">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="cancel-reason" name="reason" style="min-height:70px" maxlength="500" required
                                          placeholder="Recorded on the audit trail and shown to your team."></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Keep request</button>
                            <button class="btn btn-danger-solid" type="submit">Cancel request</button>
                        </div>
                    </form>
                </div>
            </div>
        @endpush
    @endcan
</x-layouts.employer>
