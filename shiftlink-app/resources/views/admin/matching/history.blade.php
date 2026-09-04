<x-layouts.admin title="Matching History" active="history"
    :crumbs="['Admin Portal', 'Matching Rules', 'History']" search="Search matching history">

    <div class="page-head">
        <div>
            <h1>Matching history</h1>
            <p class="psub">Every calculation the engine has performed, kept so that any percentage an employer or worker was shown can be explained afterwards. History is append-only and is never edited.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.matching.rules') }}"><x-ic name="sliders" />Matching rules</a>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('admin.matching.history') }}">
            <div class="input-icon" style="width:190px">
                <x-ic name="file" />
                <input class="input" type="search" name="request" value="{{ $filters['request'] ?? '' }}" placeholder="Request reference">
            </div>
            <div class="input-icon" style="width:190px">
                <x-ic name="user" />
                <input class="input" type="search" name="worker" value="{{ $filters['worker'] ?? '' }}" placeholder="Worker name">
            </div>
            <select class="select" name="trigger" style="width:170px">
                <option value="">Any trigger</option>
                @foreach($triggers as $trigger)
                    <option value="{{ $trigger }}" @selected(($filters['trigger'] ?? '') === $trigger)>{{ ucfirst(str_replace('_', ' ', $trigger)) }}</option>
                @endforeach
            </select>
            <select class="select" name="min_score" style="width:150px">
                <option value="">Any score</option>
                @foreach([40, 60, 75, 90] as $min)
                    <option value="{{ $min }}" @selected((string) ($filters['min_score'] ?? '') === (string) $min)>{{ $min }}% and above</option>
                @endforeach
            </select>
            <button class="btn btn-sm btn-navy" type="submit"><x-ic name="filter" />Apply</button>
            @if(array_filter($filters))
                <a class="btn btn-sm btn-outline" href="{{ route('admin.matching.history') }}">Clear</a>
            @endif
            <div class="sp"></div>
            <span class="fs12-5 c-3">Weighting: {{ collect($weights)->map(fn ($v, $k) => ucfirst($k).' '.$v.'%')->implode(' &middot; ') }}</span>
        </form>

        @if($entries->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="history" /></span>
                <h4>No calculations match these filters</h4>
                <p>Matching runs when a request is approved or edited, and when a worker changes their skills, availability, location or documents.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Calculated</th><th>Worker</th><th>Staffing request</th><th>Trigger</th>
                            <th class="num">S</th><th class="num">E</th><th class="num">A</th>
                            <th class="num">L</th><th class="num">D</th><th class="num">R</th>
                            <th class="num">Total</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr>
                                <td class="tzs">
                                    {{ $entry->calculated_at?->format('j M Y') }}<br>
                                    <span class="c-3">{{ $entry->calculated_at?->format('H:i') }}</span>
                                </td>
                                <td>
                                    <a class="row-link" href="{{ route('admin.users.show', $entry->workerProfile->user) }}">{{ $entry->workerProfile->user->name }}</a>
                                </td>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $entry->staffingRequest->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $entry->staffingRequest->reference }} &middot; {{ $entry->staffingRequest->employer->name }}</span>
                                </td>
                                <td><span class="badge b-neutral">{{ ucfirst(str_replace('_', ' ', $entry->trigger)) }}</span></td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->skills_score, 1), '0'), '.') }}</td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->experience_score, 1), '0'), '.') }}</td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->availability_score, 1), '0'), '.') }}</td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->location_score, 1), '0'), '.') }}</td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->documents_score, 1), '0'), '.') }}</td>
                                <td class="num tnum">{{ rtrim(rtrim(number_format($entry->rating_score, 1), '0'), '.') }}</td>
                                <td class="num">
                                    <span class="matchpill {{ $entry->total_score >= 75 ? '' : ($entry->total_score >= 50 ? 'mid' : 'low') }}">{{ round($entry->total_score) }}%</span>
                                </td>
                                <td class="t-r">
                                    <a class="btn btn-sm btn-outline" href="{{ route('admin.matching.history.show', $entry) }}">Explain</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">S skills &middot; E experience &middot; A availability &middot; L location &middot; D documents &middot; R rating. Each column is out of its own weight.</span>
                {{ $entries->onEachSide(1)->links('pagination.portal', ['unit' => 'calculations']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
