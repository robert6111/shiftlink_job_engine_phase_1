@php
    $total = array_sum($weights);
    $verifiedAvailable = $candidates->getCollection()
        ->filter(fn ($s) => $s->workerProfile->isVerified() && $s->availability_score > 0)->count();
@endphp
<x-layouts.employer title="Candidate Matches" active="matches"
    :crumbs="['Employer Portal', 'Staffing Requests', $request->title, 'Candidate matches']" search="Search candidates">

    @push('head')
        <style>
            .cand{display:grid;grid-template-columns:auto 1fr auto;gap:16px;padding:16px 18px;border-bottom:1px solid var(--line-2);align-items:flex-start}
            .cand:last-child{border-bottom:0}
            .cand .cinfo h4{font-size:15px;font-weight:650;letter-spacing:-.012em}
            .cand .cmeta{display:flex;flex-wrap:wrap;gap:6px;margin-top:9px}
            .cand .creas{display:flex;flex-wrap:wrap;gap:14px;margin-top:10px}
            .cand .creas span{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-2)}
            .cand .creas svg{width:13px;height:13px;color:var(--ok-fg);flex:none}
            .cand .cact{display:flex;flex-direction:column;align-items:flex-end;gap:8px;flex:none}
            .rankno{position:absolute;top:-6px;left:-6px;width:20px;height:20px;border-radius:50%;background:var(--navy-800);color:#fff;font-size:10.5px;font-weight:700;display:flex;align-items:center;justify-content:center;border:2px solid #fff}
            @media (max-width:900px){.cand{grid-template-columns:auto 1fr}.cand .cact{grid-column:1/-1;align-items:stretch;flex-direction:row;justify-content:space-between;flex-wrap:wrap}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Candidate matches</h1>
            <p class="psub">
                {{ $request->title }} &middot; {{ $request->branch?->name ?? $request->location->name }} &middot;
                {{ $request->work_date->format('D j M Y') }}, {{ $request->timeRange() }} &middot;
                {{ $request->headcount }} {{ Str::plural('worker', $request->headcount) }} needed &middot;
                {{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('employer.applications.show', $request) }}"><x-ic name="inbox" />Applicants</a>
            @can('book', $request)
                @unless($request->isFull())
                    <a class="btn btn-primary" href="{{ route('employer.bookings.confirm', $request) }}"><x-ic name="users" />Confirm Team</a>
                @endunless
            @endcan
        </div>
    </div>

    <div class="stats">
        <div class="stat"><div class="sl"><x-ic name="target" />Matched candidates</div><div class="sv">{{ $candidates->total() }}</div><div class="sm">Scored against this request</div></div>
        <div class="stat"><div class="sl"><x-ic name="shieldcheck" />Verified &amp; available</div><div class="sv">{{ $verifiedAvailable }}</div><div class="sm">On this page</div></div>
        <div class="stat"><div class="sl"><x-ic name="users" />Already confirmed</div><div class="sv">{{ $request->positions_filled }}</div><div class="sm">of {{ $request->headcount }} requested</div></div>
        <div class="stat {{ $request->positionsRemaining() ? 'attn' : '' }}"><div class="sl"><x-ic name="briefcase" />Still to fill</div><div class="sv">{{ $request->positionsRemaining() }}</div><div class="sm">Positions open</div></div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('employer.matches.show', $request) }}">
            <div class="field" style="min-width:150px">
                <select class="select" name="min_score" data-autosubmit aria-label="Minimum match score">
                    <option value="">Any match score</option>
                    @foreach([50, 60, 70, 80, 90] as $min)
                        <option value="{{ $min }}" @selected((int) ($filters['min_score'] ?? 0) === $min)>{{ $min }}% and above</option>
                    @endforeach
                </select>
            </div>
            <label class="check"><input type="checkbox" name="verified" value="1" data-autosubmit style="width:16px;height:16px" @checked($filters['verified'])> Verified only</label>
            <label class="check"><input type="checkbox" name="available" value="1" data-autosubmit style="width:16px;height:16px" @checked($filters['available'])> Available at the shift time</label>
            <label class="check"><input type="checkbox" name="applied" value="1" data-autosubmit style="width:16px;height:16px" @checked($filters['applied'])> Applied already</label>
            <div class="sp"></div>
            <span class="fs12-5 c-3">Showing {{ $candidates->count() }} of {{ $candidates->total() }} candidates</span>
            @if(array_filter($filters))
                <a class="btn btn-sm btn-outline" href="{{ route('employer.matches.show', $request) }}">Clear</a>
            @endif
        </form>

        @forelse($candidates as $score)
            @php
                $worker = $score->workerProfile;
                $rank = ($candidates->firstItem() ?? 1) + $loop->index;
                $applied = $appliedWorkerIds->contains($worker->id);
                $booked = $bookedWorkerIds->contains($worker->id);
                $notes = $score->explanation['notes'] ?? [];
            @endphp
            <div class="cand">
                <div class="rel" style="flex:none">
                    <span class="av av-lg av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                    <span class="rankno">{{ $rank }}</span>
                </div>

                <div class="cinfo">
                    <div class="f ac g10 wrapf">
                        <h4>{{ $worker->user->name }}</h4>
                        <span class="badge {{ $worker->verification_status->badge() }}">
                            <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                        </span>
                        @if($worker->rating_count)
                            <span class="rate-inline"><x-stars :value="(float) $worker->rating_average" size="13px" />{{ number_format((float) $worker->rating_average, 1) }}</span>
                        @endif
                        @if($booked)<span class="badge b-ok"><x-ic name="check" />Booked on this shift</span>@endif
                        @if($applied && ! $booked)<span class="badge b-info">Applied</span>@endif
                    </div>

                    <div class="cmeta">
                        <span class="mini-tag"><x-ic name="briefcase" />{{ round($worker->total_experience_months / 12, 1) }} {{ Str::plural('year', round($worker->total_experience_months / 12, 1)) }} experience</span>
                        <span class="mini-tag"><x-ic name="clock" />{{ $notes['availability'] ?? 'Availability scored' }}</span>
                        <span class="mini-tag"><x-ic name="pin" />{{ $worker->area ?: $worker->location?->name }}</span>
                        <span class="mini-tag"><x-ic name="filetext" />{{ $notes['documents'] ?? $worker->verification_status->label() }}</span>
                    </div>

                    <div class="creas">
                        @forelse(collect($score->reasons())->take(4) as $reason)
                            <span><x-ic name="check" />{{ $reason }}</span>
                        @empty
                            <span style="color:var(--warn-fg)">
                                <span style="color:var(--warn-fg);display:flex"><x-ic name="alert" w="13" /></span>
                                Partial match — open the breakdown to see which factors scored low
                            </span>
                        @endforelse
                    </div>
                </div>

                <div class="cact">
                    <div class="f ac g10">
                        <x-score-ring :pct="$score->percentage()" :size="54" :stroke="5" />
                        <div class="t-r">
                            <div class="fs12 c-3">Match score</div>
                            <button class="fs12-5 fw6 c-teal" type="button" data-open="why-{{ $score->id }}"
                                    style="background:none;border:0;padding:0;cursor:pointer;font-family:inherit">Why {{ $score->percentage() }}%?</button>
                        </div>
                    </div>
                    <div class="f g8 wrapf je">
                        <a class="btn btn-sm btn-outline" href="{{ route('employer.candidates.show', [$request, $worker]) }}"><x-ic name="user" />Profile</a>
                        @can('manageApplications', $request)
                            @unless($applied || $booked)
                                <form method="POST" action="{{ route('employer.candidates.invite', [$request, $worker]) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit"><x-ic name="send" />Invite</button>
                                </form>
                            @endunless
                        @endcan
                    </div>
                </div>
            </div>

            {{-- Approved "Why this match?" modal, built from the stored factor scores --}}
            @push('dialogs')
                <div class="scrim" id="why-{{ $score->id }}" role="dialog" aria-modal="true" aria-labelledby="why-{{ $score->id }}-title">
                    <div class="modal wide">
                        <div class="modal-head">
                            <div>
                                <h3 id="why-{{ $score->id }}-title">Why is {{ $worker->user->name }} a {{ $score->percentage() }}% match?</h3>
                                <div class="ms">{{ $request->title }} &middot; {{ $request->reference }} &middot; calculated {{ $score->calculated_at->format('j F Y, H:i') }}</div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="f ac g16 mb18" style="padding-bottom:18px;border-bottom:1px solid var(--line-2)">
                                <x-score-ring :pct="$score->percentage()" :size="66" :stroke="6" />
                                <div class="fl1">
                                    <div class="fs14 fw65">Total score {{ round($score->total_score) }} out of {{ $total }}</div>
                                    <div class="fs12-5 c-3 mt3">Scored against the six approved matching factors. The same breakdown is shown to the worker.</div>
                                </div>
                            </div>

                            <div class="match-break mb18">
                                @foreach($score->factors() as $factor)
                                    <div class="mb-row">
                                        <span class="ml">{{ $factor['label'] }}</span>
                                        <span class="meter"><i style="width:{{ $factor['max'] > 0 ? round(($factor['score'] / $factor['max']) * 100) : 0 }}%"></i></span>
                                        <span class="mv">{{ round($factor['score']) }} / {{ $factor['max'] }}</span>
                                    </div>
                                @endforeach
                                <div class="mb-total"><span>Total</span><span></span><span class="mv">{{ round($score->total_score) }} / {{ $total }}</span></div>
                            </div>

                            <div class="fs12-5 fw7 c-3 mb8 mt20" style="letter-spacing:.05em">WHY EACH FACTOR SCORED THIS WAY</div>
                            @foreach($score->factors() as $factor)
                                <div class="why">
                                    <x-ic name="checkc" />
                                    <span>
                                        <b>{{ $factor['label'] }} {{ round($factor['score']) }}/{{ $factor['max'] }}</b>
                                        @if($score->factorNote($factor['key'])) &mdash; {{ $score->factorNote($factor['key']) }} @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Close</button>
                            <a class="btn btn-outline" href="{{ route('employer.candidates.show', [$request, $worker]) }}"><x-ic name="user" />View full profile</a>
                            @can('manageApplications', $request)
                                @unless($applied || $booked)
                                    <form method="POST" action="{{ route('employer.candidates.invite', [$request, $worker]) }}">
                                        @csrf
                                        <button class="btn btn-primary" type="submit"><x-ic name="check" />Invite {{ Str::before($worker->user->name, ' ') }}</button>
                                    </form>
                                @endunless
                            @endcan
                        </div>
                    </div>
                </div>
            @endpush
        @empty
            <div class="empty">
                <span class="ei"><x-ic name="target" /></span>
                <h4>No candidates match these filters</h4>
                <p>
                    @if($request->isPublished())
                        Matching runs against workers with a complete profile and availability that covers this shift.
                        Widening the filters, or the shift window, usually returns more people.
                    @else
                        This request has not been published yet, so no matching has run. Submit it for moderation to start matching.
                    @endif
                </p>
                <a class="btn btn-outline" href="{{ route('employer.matches.show', $request) }}"><x-ic name="refresh" />Clear filters</a>
            </div>
        @endforelse

        <div class="card-foot f ac jb wrapf g12">
            <span class="fs12-5 c-3">
                Scores are calculated from skills {{ $weights['skills'] }}, experience {{ $weights['experience'] }},
                availability {{ $weights['availability'] }}, location {{ $weights['location'] }},
                documents {{ $weights['documents'] }} and rating {{ $weights['rating'] }} — {{ $total }} in total.
            </span>
            {{ $candidates->onEachSide(1)->links('pagination.portal', ['unit' => 'candidates']) }}
        </div>
    </div>

    @if($confirmation = session('booking_confirmation'))
        @push('dialogs')
            {{-- The approved Booking Confirmed state: shown over this screen
                 immediately after a team is confirmed. --}}
            <div class="scrim is-open" id="team-confirmed" role="dialog" aria-modal="true" aria-labelledby="team-confirmed-title">
                <div class="modal">
                    <div class="modal-body t-c" style="padding-top:26px">
                        <span style="width:52px;height:52px;border-radius:50%;background:var(--ok-bg);color:var(--ok-fg);display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
                            <x-ic name="checkc" w="26" />
                        </span>
                        <h3 id="team-confirmed-title" style="font-size:19px;letter-spacing:-.02em">Team confirmed</h3>
                        <p class="fs13 c-2 lh16 mt8" style="max-width:400px;margin-left:auto;margin-right:auto">
                            {{ $confirmation['count'] }} {{ Str::plural('worker', $confirmation['count']) }}
                            {{ $confirmation['count'] === 1 ? 'has' : 'have' }} been booked for {{ $request->title }} at
                            {{ $request->branch?->name ?? $request->location->name }} on
                            {{ $request->work_date->format('l j F') }}, {{ $request->timeRange() }}.
                            Shift instructions have been sent to each of them.
                        </p>

                        <dl class="dl tight mt20" style="text-align:left">
                            <dt>Booking {{ Str::plural('reference', count($confirmation['references'])) }}</dt>
                            <dd class="tzs">{{ implode(', ', $confirmation['references']) }}</dd>
                            <dt>Team status</dt>
                            <dd>
                                <span class="badge {{ $confirmation['filled'] >= $confirmation['headcount'] ? 'b-ok' : 'b-gold' }}">
                                    {{ $confirmation['filled'] }} of {{ $confirmation['headcount'] }} confirmed
                                </span>
                            </dd>
                            <dt>Pay basis</dt>
                            <dd class="tzs strong">{{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}</dd>
                            <dt>Indicative cost, this team</dt>
                            <dd class="tzs strong">{{ \App\Support\Money::amount($confirmation['indicative_cost']) }}</dd>
                        </dl>

                        <div class="alert a-info mt16" style="text-align:left"><x-ic name="info" />
                            <div class="fs12-5 lh15">
                                Workers check in and out on the day of the shift. Their attendance appears in your
                                approval queue as soon as they check out.
                            </div>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Back to matches</button>
                        <a class="btn btn-primary" href="{{ route('employer.bookings.confirmed', $request) }}">
                            <x-ic name="cal" />View booking
                        </a>
                    </div>
                </div>
            </div>
        @endpush
    @endif
</x-layouts.employer>
