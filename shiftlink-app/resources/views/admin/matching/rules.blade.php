<x-layouts.admin title="Matching Rules" active="rules"
    :crumbs="['Admin Portal', 'Matching Rules']" search="Search matching history">

    @push('head')
        <style>
            .wgrid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}
            .wcell{border:1px solid var(--line-2);border-radius:var(--r-md);padding:14px 15px;background:#fff}
            .wcell .wh{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px}
            .wcell .wn{display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:650;color:var(--ink)}
            .wcell .wn svg{width:15px;height:15px;color:var(--teal-600)}
            .wcell .wp{font-size:19px;font-weight:750;color:var(--teal-700);font-variant-numeric:tabular-nums}
            .wcell p{font-size:12px;color:var(--ink-3);line-height:1.55;margin-top:9px}
            @media (max-width:900px){.wgrid{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Matching rules</h1>
            <p class="psub">The approved Phase 1 weighting. Matching is deterministic and explainable: the same worker and the same request always produce the same score, and every score is stored with the reasons behind it.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.matching.history') }}"><x-ic name="history" />Matching history</a>
        </div>
    </div>

    @unless($editable)
        <div class="alert a-info mb20"><x-ic name="lock" />
            <div>
                <span class="at">These weights are fixed for Phase 1</span>
                They were approved as part of the Phase 1 scope, and changing one would change every score already stored and shown to employers. This screen is for inspection. A weight change is a scoped change request, not a setting.
            </div>
        </div>
    @endunless

    <div class="cols" style="grid-template-columns:1fr 340px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head">
                    <h3>Factor weights</h3>
                    <span class="badge {{ $total === 100 ? 'b-ok' : 'b-err' }} badge-lg">Total {{ $total }}%</span>
                </div>
                <div class="card-body">
                    <div class="wgrid">
                        @foreach($factors as $key => $factor)
                            <div class="wcell">
                                <div class="wh">
                                    <span class="wn"><x-ic :name="$factor['icon']" />{{ $factor['label'] }}</span>
                                    <span class="wp">{{ $weights[$key] }}%</span>
                                </div>
                                <div class="meter"><i style="width:{{ ($weights[$key] / max($total, 1)) * 100 }}%"></i></div>
                                <p>{{ $factor['description'] }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="match-break mt20" style="padding-top:16px;border-top:1px solid var(--line-2)">
                        @foreach($factors as $key => $factor)
                            <div class="mb-row">
                                <span class="ml">{{ $factor['label'] }}</span>
                                <span class="meter"><i style="width:{{ ($weights[$key] / max($total, 1)) * 100 }}%"></i></span>
                                <span class="mv">{{ $weights[$key] }}%</span>
                            </div>
                        @endforeach
                        <div class="mb-total">
                            <span>Total</span><span></span><span class="mv">{{ $total }}%</span>
                        </div>
                    </div>
                </div>
                @if($total !== 100)
                    <div class="card-foot">
                        <span class="badge b-err"><x-ic name="alert" />The configured weights do not sum to 100. Scores cannot be trusted until this is corrected in configuration.</span>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head"><h3>How a score is produced</h3></div>
                <div class="card-body">
                    <ol class="steps-list">
                        <li><b>A trigger occurs.</b> A request is approved or edited, a worker updates their profile, skills, availability or documents, or an administrator asks for a recalculation.</li>
                        <li><b>Candidate pairs are selected.</b> Only approved, published requests that are still open are scored, and only against workers whose profile holds enough information to be scored honestly.</li>
                        <li><b>Each factor is scored independently</b> out of its own weight, with a short written reason recorded alongside it.</li>
                        <li><b>The six factor scores are added</b> and capped at 100. There is no additional adjustment, no learned model and no randomness.</li>
                        <li><b>The result is stored</b> as the current score, and appended to matching history so any figure an employer saw can be explained later.</li>
                    </ol>

                    <div class="alert a-neutral mt16"><x-ic name="info" />
                        <div class="fs12-5 lh15">
                            A worker who is not signed in never receives a score. Personalised matching begins only once a worker has an account and enough profile data — skills, a location and availability — to be scored fairly.
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Thresholds and constants</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Recommendation threshold</dt>
                        <dd>{{ $settings['recommendation_threshold'] }}% — below this a match is not surfaced to a worker as a recommendation, though an employer can still see the candidate in a full candidate list.</dd>
                        <dt>Location falloff</dt>
                        <dd>{{ $settings['location_falloff_km'] }} km beyond the travel radius a worker set, after which the location factor reaches zero.</dd>
                        <dt>Experience target</dt>
                        <dd>{{ $settings['experience_target_years'] }} years, used where a staffing request states no minimum of its own.</dd>
                        <dt>No-rating baseline</dt>
                        <dd>A worker with no ratings receives 60% of the rating weight, so a new worker is neither rewarded nor punished for having no history.</dd>
                        <dt>Booking conflict</dt>
                        <dd>A worker already confirmed on an overlapping shift scores zero on availability and so cannot reach a recommendable total.</dd>
                    </dl>
                </div>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Engine activity</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        <dt>Stored scores</dt><dd class="tzs">{{ number_format($stats['stored_scores']) }}</dd>
                        <dt>Calculations recorded</dt><dd class="tzs">{{ number_format($stats['calculations']) }}</dd>
                        <dt>Runs today</dt><dd class="tzs">{{ number_format($stats['runs_today']) }}</dd>
                        <dt>Average current score</dt>
                        <dd class="tzs">{{ $stats['average_score'] ? number_format((float) $stats['average_score'], 1).'%' : 'No scores yet' }}</dd>
                        <dt>Last run</dt>
                        <dd>
                            @if($stats['last_run'])
                                {{ $stats['last_run']->created_at->diffForHumans() }}<br>
                                <span class="c-3 fs12">{{ $stats['last_run']->pairs_evaluated }} pairs in {{ $stats['last_run']->duration_ms }} ms &middot; {{ str_replace('_', ' ', $stats['last_run']->trigger) }}</span>
                            @else
                                Never
                            @endif
                        </dd>
                    </dl>
                    <a class="btn btn-outline btn-block mt12" href="{{ route('admin.matching.history') }}">
                        <x-ic name="history" />Inspect calculations
                    </a>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>What matching does not do</h3></div>
                <div class="card-body">
                    <div class="why"><x-ic name="ban" />No machine learning, no training data and no model that changes on its own.</div>
                    <div class="why"><x-ic name="ban" />No hidden boost for paying employers. The weighting is the whole calculation.</div>
                    <div class="why"><x-ic name="ban" />No automatic booking. A score is a suggestion; a person always decides.</div>
                    <div class="why"><x-ic name="ban" />No scoring of anonymous visitors, and no personalised feed on the public site.</div>
                    <div class="why"><x-ic name="ban" />No use of a worker's document contents. Only verification status contributes.</div>
                </div>
            </div>

            <div class="alert a-warn"><x-ic name="alert" />
                <div class="fs12-5 lh15">
                    A score explains fit against the stated requirements. It is not a judgement of a person, and it is never the only basis for a booking decision.
                </div>
            </div>

        </div>
    </div>
</x-layouts.admin>
