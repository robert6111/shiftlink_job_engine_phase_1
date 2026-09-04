@php
    $requiredSkillIds = $request->skills->where('pivot.is_required', true)->pluck('id')->all();
    $completedWithUs = $history->where('status', \App\Enums\BookingStatus::Completed);
    $verifiedDocs = $documentSummary->where('status', \App\Enums\DocumentStatus::Verified);
@endphp
<x-layouts.employer title="Candidate Profile" active="matches"
    :crumbs="['Employer Portal', 'Candidate matches', $worker->user->name]" search="Search candidates">

    @push('head')
        <style>
            .phead{display:flex;gap:20px;align-items:flex-start;padding:22px;border-bottom:1px solid var(--line-2)}
            .psec{padding:20px 22px;border-bottom:1px solid var(--line-2)}
            .psec:last-child{border-bottom:0}
            .psec h3{font-size:14px;font-weight:650;margin-bottom:12px}
            .xp{display:flex;gap:13px;padding:12px 0;border-bottom:1px solid var(--line-2)}
            .xp:last-child{border-bottom:0;padding-bottom:0}
            .xp .xi{width:34px;height:34px;border-radius:var(--r-sm);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;flex:none}
            .xp .xi svg{width:16px;height:16px}
            .avail-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
            .ag{border:1px solid var(--line-2);border-radius:var(--r-sm);padding:8px 4px;text-align:center;background:#fff}
            .ag .d{font-size:10.5px;font-weight:700;color:var(--ink-4);letter-spacing:.04em}
            .ag .b{font-size:11px;color:var(--ink-3);margin-top:4px;line-height:1.3}
            .ag.on{background:var(--teal-050);border-color:var(--teal-100)}
            .ag.on .d{color:var(--teal-700)}
            .ag.on .b{color:var(--teal-700);font-weight:600}
            .rvw{padding:11px 0;border-bottom:1px solid var(--line-2)}
            .rvw:last-child{border-bottom:0}
            @media (max-width:1000px){.cols{grid-template-columns:1fr !important}.phead{flex-wrap:wrap}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Candidate profile</h1>
            <p class="psub">
                Reviewed for {{ $request->title }} &middot; {{ $request->branch?->name ?? $request->location->name }} &middot;
                {{ $request->work_date->format('D j M Y') }}, {{ $request->timeRange() }}
            </p>
        </div>
        <div class="page-act">
            @if(auth()->user()->hasEmployerPermission(\App\Enums\Permission::SendMessages))
                <form method="POST" action="{{ route('employer.messages.start', $worker) }}">
                    @csrf
                    <input type="hidden" name="staffing_request_id" value="{{ $request->id }}">
                    <button class="btn btn-outline" type="submit"><x-ic name="msg" />Message</button>
                </form>
            @endif
            @if(auth()->user()->hasEmployerPermission(\App\Enums\Permission::ManageTalentPool) && ! $inTalentPool && $completedWithUs->isNotEmpty())
                <form method="POST" action="{{ route('employer.talent.store') }}">
                    @csrf
                    <input type="hidden" name="worker_profile_id" value="{{ $worker->id }}">
                    <button class="btn btn-outline" type="submit"><x-ic name="bookmark" />Add to Talent Pool</button>
                </form>
            @endif
            @can('manageApplications', $request)
                @if($application && $application->status->isOpen() && ! $application->isShortlisted())
                    <form method="POST" action="{{ route('employer.applications.shortlist', $application) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit"><x-ic name="check" />Shortlist Candidate</button>
                    </form>
                @elseif(! $application)
                    <form method="POST" action="{{ route('employer.candidates.invite', [$request, $worker]) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit"><x-ic name="send" />Invite to apply</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="cols" style="grid-template-columns:1fr 340px">

        <div class="card">
            <div class="phead">
                <span class="av av-xl av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                <div class="fl1">
                    <div class="f ac g10 wrapf">
                        <h2 style="font-size:20px;letter-spacing:-.022em">{{ $worker->user->name }}</h2>
                        <span class="badge {{ $worker->verification_status->badge() }} badge-lg">
                            <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->isVerified() ? 'Verified worker' : $worker->verification_status->label() }}
                        </span>
                        @if($completedWithUs->isNotEmpty())
                            <span class="badge b-gold badge-lg"><x-ic name="star" />Worked with you before</span>
                        @endif
                        @if($inTalentPool)<span class="badge b-teal badge-lg"><x-ic name="bookmark" />In your talent pool</span>@endif
                    </div>
                    <div class="f ac g14 mt8 fs13 c-2 wrapf">
                        @if($worker->headline)<span class="f ac g6"><x-ic name="briefcase" w="14" />{{ $worker->headline }}</span>@endif
                        <span class="f ac g6"><x-ic name="pin" w="14" />{{ $worker->area ? $worker->area.', ' : '' }}{{ $worker->location?->name }}</span>
                        @if($worker->rating_count)
                            <span class="rate-inline">
                                <x-stars :value="(float) $worker->rating_average" size="13px" />
                                {{ number_format((float) $worker->rating_average, 1) }}
                                <span class="c-3 fw5">({{ $worker->shifts_completed }} shifts)</span>
                            </span>
                        @else
                            <span class="fs12-5 c-3">No ratings yet</span>
                        @endif
                    </div>
                    @if($worker->bio)
                        <p class="fs13 c-2 mt12 lh16" style="max-width:560px">{{ $worker->bio }}</p>
                    @endif
                </div>
                @if($score)
                    <div class="t-c fn">
                        <x-score-ring :pct="$score->percentage()" :size="72" :stroke="6" />
                        <div class="fs12 c-3 mt6">Match for this request</div>
                    </div>
                @endif
            </div>

            <div class="psec">
                <h3>Skills</h3>
                <div class="f wrapf g7" style="gap:7px">
                    @forelse($worker->skills as $skill)
                        <span class="chip {{ in_array($skill->id, $requiredSkillIds) ? 'sel' : '' }}">
                            @if(in_array($skill->id, $requiredSkillIds))<x-ic name="check" />@endif{{ $skill->name }}
                        </span>
                    @empty
                        <span class="fs13 c-3">No skills recorded.</span>
                    @endforelse
                </div>
                <p class="hint mt10">Highlighted skills are the ones required by this staffing request.</p>
            </div>

            <div class="psec">
                <h3>Experience</h3>
                @forelse($worker->experiences as $experience)
                    <div class="xp">
                        <span class="xi"><x-ic :name="$experience->category?->icon ?? 'briefcase'" /></span>
                        <div class="fl1">
                            <div class="f ac jb g10">
                                <span class="fs13-5 fw65">{{ $experience->role_title }}</span>
                                <span class="fs12 c-3">{{ $experience->months() }} {{ Str::plural('month', $experience->months()) }}</span>
                            </div>
                            <div class="fs12-5 c-3 mt2">{{ $experience->organisation ?: 'Organisation not stated' }}</div>
                            @if($experience->summary)<div class="fs12-5 c-2 mt4">{{ $experience->summary }}</div>@endif
                        </div>
                    </div>
                @empty
                    <p class="fs13 c-3">No experience recorded on this profile.</p>
                @endforelse
            </div>

            <div class="psec">
                <h3>Availability the week of this shift</h3>
                <div class="avail-grid">
                    @foreach($week as $day)
                        <div class="ag {{ $day['open'] ? 'on' : '' }}">
                            <div class="d">{{ strtoupper($day['date']->format('D')) }}</div>
                            <div class="b">{{ $day['label'] }}</div>
                        </div>
                    @endforeach
                </div>
                @if($score)
                    <p class="hint mt10">{{ $score->factorNote('availability') ?? 'Availability contributes '.round($score->availability_score).' of '.$weights['availability'].' match points.' }}</p>
                @endif
            </div>

            <div class="psec">
                <h3>Feedback from other employers</h3>
                @forelse($feedback as $rating)
                    <div class="rvw">
                        <div class="f ac jb g10">
                            <span class="fs13 fw65">{{ $rating->employer->name }}</span>
                            <x-stars :value="$rating->score" size="13px" />
                        </div>
                        @if($rating->comment)<p class="fs12-5 c-2 mt5 lh15">{{ $rating->comment }}</p>@endif
                        <div class="c-4 mt4" style="font-size:11.5px">{{ $rating->booking->staffingRequest->title }} &middot; {{ $rating->created_at->format('j M Y') }}</div>
                    </div>
                @empty
                    <p class="fs13 c-3">No employer feedback yet. Ratings appear once a booking is completed and its attendance approved.</p>
                @endforelse
            </div>
        </div>

        <div>
            @if($score)
                <div class="card">
                    <div class="card-head"><h3>Match breakdown</h3><a class="fs12-5 fw6 c-teal" href="{{ route('public.help') }}#matching">How is this calculated?</a></div>
                    <div class="card-body">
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
                    </div>
                </div>
            @endif

            <div class="card mt16">
                <div class="card-head"><h3>Verification</h3></div>
                <div class="card-body">
                    <div class="f ac jb mb10">
                        <span class="fs13 c-2">Identity</span>
                        <span class="badge {{ $worker->verification_status->badge() }}">{{ $worker->verification_status->shortLabel() }}</span>
                    </div>
                    <div class="f ac jb mb10">
                        <span class="fs13 c-2">Phone number</span>
                        <span class="badge {{ $worker->user->phone_verified_at ? 'b-ok' : 'b-neutral' }}">
                            {{ $worker->user->phone_verified_at ? 'Verified' : 'Not verified' }}
                        </span>
                    </div>
                    @forelse($verifiedDocs as $doc)
                        <div class="f ac jb mb10">
                            <span class="fs13 c-2">{{ $doc->type->label() }}</span>
                            <span class="badge b-ok"><x-ic name="check" />Verified</span>
                        </div>
                    @empty
                        <div class="fs13 c-3">No verified documents on this profile yet.</div>
                    @endforelse
                </div>
                <div class="card-foot">
                    <div class="f ac g8 fs12 c-3"><x-ic name="lock" w="14" />Document contents and numbers are not shared with employers.</div>
                </div>
            </div>

            <div class="card mt16">
                <div class="card-head"><h3>History with your company</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        <dt>Shifts worked</dt><dd>{{ $completedWithUs->count() }} completed</dd>
                        <dt>Bookings</dt><dd>{{ $history->count() }} total</dd>
                        <dt>Last worked</dt><dd>{{ $completedWithUs->first()?->scheduled_start->format('j M Y') ?? 'Never' }}</dd>
                        <dt>Your rating</dt><dd>{{ $ownRating ? number_format((float) $ownRating, 1).' ★' : 'Not rated yet' }}</dd>
                        <dt>Talent pool</dt><dd>
                            @if($inTalentPool)<span class="badge b-gold">Saved</span>@else<span class="c-3">Not saved</span>@endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

    </div>
</x-layouts.employer>
