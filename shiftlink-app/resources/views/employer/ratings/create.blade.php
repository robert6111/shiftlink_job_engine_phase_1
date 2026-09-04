@php
    $worker = $booking->workerProfile;
    $att = $booking->attendance;
@endphp
<x-layouts.employer title="Rate Worker" active="ratings" :crumbs="['Employer Portal', 'Ratings', 'Rate worker']">

    @push('head')
        <style>
            .crit{display:grid;grid-template-columns:200px 1fr auto;align-items:center;gap:16px;padding:13px 0;border-bottom:1px solid var(--line-2)}
            .crit:last-child{border-bottom:0}
            .crit .cl{font-size:13.5px;font-weight:600;color:var(--ink)}
            .crit .cd{font-size:12px;color:var(--ink-3);margin-top:2px}
            @media (max-width:900px){.cols{grid-template-columns:1fr !important}.crit{grid-template-columns:1fr}}
        </style>
    @endpush

    <form method="POST" action="{{ route('employer.ratings.store', $booking) }}">
        @csrf

        <div class="page-head">
            <div>
                <h1>Rate worker</h1>
                <p class="psub">Rating is linked to a completed booking with approved attendance. Your rating contributes to this worker's future match score.</p>
            </div>
            <div class="page-act">
                <a class="btn btn-outline" href="{{ route('employer.ratings.index') }}">Skip for now</a>
                <button class="btn btn-primary" type="submit"><x-ic name="check" />Submit Rating</button>
            </div>
        </div>

        @if(session('error'))
            <div class="alert a-err mb16"><x-ic name="xc" /><div>{{ session('error') }}</div></div>
        @endif
        @if($errors->any())
            <div class="alert a-err mb16"><x-ic name="xc" /><div>{{ $errors->first() }}</div></div>
        @endif

        <div class="cols" style="grid-template-columns:1fr 360px">

            <div class="card">
                <div class="card-head">
                    <div class="f ac g14">
                        <span class="av av-lg av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                        <div>
                            <div class="f ac g8 wrapf">
                                <span class="fs16 fw65">{{ $worker->user->name }}</span>
                                <span class="badge {{ $worker->verification_status->badge() }}">
                                    <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                                </span>
                            </div>
                            <div class="fs12-5 c-3 mt2">
                                {{ $booking->staffingRequest->title }} &middot; {{ $booking->reference }} &middot;
                                {{ $booking->scheduled_start->format('D j F Y') }}
                            </div>
                        </div>
                    </div>
                    <span class="badge b-ok badge-lg"><x-ic name="check" />Attendance approved</span>
                </div>

                <div class="card-body">
                    <div class="t-c" style="padding:8px 0 20px;border-bottom:1px solid var(--line-2)">
                        <div class="fs13-5 fw65 mb12">Overall rating for this shift</div>
                        <x-star-input name="score" label="Overall rating" required />
                        <div class="fs12-5 c-3 mt12">Select a star to set the overall rating</div>
                    </div>

                    <div class="mt16">
                        <div class="fs13-5 fw65 mb6">Rate the specific areas <span class="c-3 fw5">(optional)</span></div>

                        <div class="crit">
                            <div><div class="cl">Punctuality</div><div class="cd">Arrived and started on time</div></div>
                            <div></div>
                            <x-star-input name="punctuality" size="mini" label="Punctuality" />
                        </div>
                        <div class="crit">
                            <div><div class="cl">Professionalism</div><div class="cd">Conduct with the team and customers</div></div>
                            <div></div>
                            <x-star-input name="professionalism" size="mini" label="Professionalism" />
                        </div>
                        <div class="crit">
                            <div><div class="cl">Communication</div><div class="cd">Kept the supervisor informed</div></div>
                            <div></div>
                            <x-star-input name="communication" size="mini" label="Communication" />
                        </div>
                    </div>

                    <div class="field mt20">
                        <label class="label" for="comment">Comment <span class="c-3 fw5">(optional, visible to the worker and other employers)</span></label>
                        <textarea class="textarea" id="comment" name="comment" style="min-height:82px" maxlength="1000">{{ old('comment') }}</textarea>
                    </div>

                    <label class="check mt16">
                        <input type="checkbox" name="would_work_again" value="1" style="width:16px;height:16px" checked>
                        I would book this worker again
                    </label>

                    @can('manageTalentPool', $employer)
                        <label class="check mt10">
                            <input type="checkbox" name="add_to_talent_pool" value="1" style="width:16px;height:16px">
                            Take me to the talent pool afterwards to save this worker
                        </label>
                    @endcan
                </div>

                <div class="card-foot f je">
                    <button class="btn btn-primary" type="submit"><x-ic name="check" />Submit rating</button>
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-head"><h3>Shift record</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Booking</dt><dd>{{ $booking->reference }}</dd>
                            <dt>Role</dt><dd>{{ $booking->staffingRequest->title }}</dd>
                            <dt>Date</dt><dd>{{ $booking->scheduled_start->format('j F Y') }}</dd>
                            <dt>Scheduled</dt><dd>{{ $booking->scheduled_start->format('H:i') }}–{{ $booking->scheduled_end->format('H:i') }}</dd>
                            @if($att)
                                <dt>Recorded</dt><dd>{{ $att->checked_in_at?->format('H:i') }}–{{ $att->checked_out_at?->format('H:i') }}</dd>
                                <dt>Approved hours</dt><dd>{{ $att->approvedHoursLabel() }}</dd>
                            @endif
                            <dt>Pay basis</dt><dd class="tzs">{{ $booking->payLabel() }}</dd>
                        </dl>
                    </div>
                </div>

                <div class="alert a-neutral mt16"><x-ic name="star" />
                    <div class="fs12-5 lh15">
                        Worker ratings feed the rating factor in matching, worth {{ config('shiftlink.matching.weights.rating') }} of
                        {{ array_sum(config('shiftlink.matching.weights')) }} points. Ratings can only ever be given on a completed booking, one per side.
                    </div>
                </div>
            </div>

        </div>
    </form>
</x-layouts.employer>
