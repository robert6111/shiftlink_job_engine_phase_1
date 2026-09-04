<x-layouts.employer title="Talent Pool" active="talent" :crumbs="['Employer Portal', 'Talent Pool']" search="Search talent pool">

    @push('head')
        <style>
            .tp-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
            .tp{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);box-shadow:var(--sh-1);display:flex;flex-direction:column}
            .tp-h{display:flex;gap:12px;padding:16px 18px 14px;align-items:flex-start}
            .tp-h h4{font-size:14.5px;font-weight:650}
            .tp-b{padding:0 18px 14px;flex:1}
            .tpr{display:flex;justify-content:space-between;gap:10px;font-size:12.5px;padding:5px 0;border-bottom:1px solid var(--line-2)}
            .tpr:last-child{border-bottom:0}
            .tpr span:first-child{color:var(--ink-3)}
            .tpr span:last-child{color:var(--ink);font-weight:600;text-align:right}
            .tp-f{padding:12px 18px;border-top:1px solid var(--line-2);background:#FBFCFE;display:flex;gap:8px;border-radius:0 0 var(--r-lg) var(--r-lg)}
            @media (max-width:1200px){.tp-grid{grid-template-columns:repeat(2,1fr)}}
            @media (max-width:760px){.tp-grid{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Talent pool</h1>
            <p class="psub">Workers who have completed shifts for {{ $employer->name }}. Invite them directly to future temporary shifts instead of starting a new search.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('employer.matches.index') }}"><x-ic name="target" />Candidate matches</a>
        </div>
    </div>

    <div class="alert a-neutral mb20"><x-ic name="info" />
        <div>
            <span class="at">Repeat temporary staffing only</span>
            The talent pool exists so you can re-book people who already worked well for you. It is not a permanent recruitment database, and it never contains a worker's documents or identity numbers.
        </div>
    </div>

    <div class="card mb20">
        <form class="toolbar" style="border-bottom:0" method="GET" action="{{ route('employer.talent.index') }}">
            <div class="input-icon" style="width:280px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name">
            </div>
            <button class="btn btn-sm btn-navy" type="submit">Search</button>
            @if(request('q'))<a class="btn btn-sm btn-outline" href="{{ route('employer.talent.index') }}">Clear</a>@endif
            <div class="sp"></div>
            <span class="fs12-5 c-3">{{ $entries->total() }} {{ Str::plural('worker', $entries->total()) }} saved</span>
        </form>
    </div>

    @if($entries->total() === 0)
        <div class="card">
            <div class="empty">
                <span class="ei"><x-ic name="users" /></span>
                <h4>Your talent pool is empty</h4>
                <p>Once a worker completes a shift for your company and you approve their attendance, you can save them here and invite them straight back for future shifts.</p>
                <a class="btn btn-outline" href="{{ route('employer.bookings.index', ['status' => 'completed']) }}">See completed bookings</a>
            </div>
        </div>
    @else
        <div class="tp-grid">
            @foreach($entries as $entry)
                @php($worker = $entry->workerProfile)
                <div class="tp">
                    <div class="tp-h">
                        <span class="av av-lg av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                        <div class="fl1">
                            <div class="f ac g8 wrapf">
                                <h4>{{ $worker->user->name }}</h4>
                                <span class="badge {{ $worker->verification_status->badge() }}">
                                    <x-ic :name="$worker->isVerified() ? 'shieldcheck' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                                </span>
                            </div>
                            <div class="fs12-5 c-3 mt3">{{ $worker->headline ?: 'Flexible worker' }} &middot; {{ $worker->area ?: $worker->location?->name }}</div>
                            @if($worker->rating_count)
                                <div class="rate-inline mt6">
                                    <x-stars :value="(float) $worker->rating_average" size="13px" />
                                    {{ number_format((float) $worker->rating_average, 1) }}
                                    <span class="c-3 fw5">({{ $entry->engagements_count }} {{ Str::plural('shift', $entry->engagements_count) }} with you)</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="tp-b">
                        @if($worker->skills->isNotEmpty())
                            <div class="f wrapf g6 mb10">
                                @foreach($worker->skills->take(3) as $skill)
                                    <span class="mini-tag">{{ $skill->name }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="tpr"><span>Previous engagements</span><span>{{ $entry->engagements_count }} completed</span></div>
                        <div class="tpr"><span>Last worked</span><span>{{ $entry->last_worked_on?->format('j M Y') ?? '—' }}</span></div>
                        <div class="tpr"><span>Your rating</span><span>{{ $entry->average_rating ? number_format((float) $entry->average_rating, 1).' ★' : 'Not rated' }}</span></div>
                        <div class="tpr"><span>Saved by</span><span>{{ $entry->addedBy->name }}</span></div>
                        @if($entry->notes)
                            <div class="tpr"><span>Note</span><span>{{ Str::limit($entry->notes, 40) }}</span></div>
                        @endif
                    </div>
                    <div class="tp-f">
                        @if(auth()->user()->hasEmployerPermission(\App\Enums\Permission::SendMessages))
                            <form method="POST" action="{{ route('employer.messages.start', $worker) }}" class="fl1">
                                @csrf
                                <button class="btn btn-sm btn-outline btn-block" type="submit"><x-ic name="msg" />Message</button>
                            </form>
                        @endif
                        @can('delete', $entry)
                            <form method="POST" action="{{ route('employer.talent.destroy', $entry) }}" class="fl1">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline btn-block" type="submit">Remove</button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>

        @if($entries->hasPages())
            <div class="card mt16"><div class="card-foot">{{ $entries->onEachSide(1)->links('pagination.portal', ['unit' => 'workers']) }}</div></div>
        @endif
    @endif

    @if($eligible->isNotEmpty() && auth()->user()->hasEmployerPermission(\App\Enums\Permission::ManageTalentPool))
        <div class="card mt20">
            <div class="card-head">
                <div><h3>Workers you can add</h3><div class="sub">Completed a shift for your company and not saved yet</div></div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Worker</th><th>Location</th><th class="num">Completed shifts</th><th>Rating</th><th></th></tr></thead>
                    <tbody>
                        @foreach($eligible as $worker)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                                        <span class="nm">{{ $worker->user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $worker->area ?: $worker->location?->name }}</td>
                                <td class="num">{{ $worker->engagements_count }}</td>
                                <td>{{ $worker->rating_count ? number_format((float) $worker->rating_average, 1).' ★' : 'New' }}</td>
                                <td class="t-r">
                                    <form method="POST" action="{{ route('employer.talent.store') }}">
                                        @csrf
                                        <input type="hidden" name="worker_profile_id" value="{{ $worker->id }}">
                                        <button class="btn btn-sm btn-primary" type="submit"><x-ic name="bookmark" />Add to pool</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.employer>
