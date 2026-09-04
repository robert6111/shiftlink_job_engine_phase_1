<x-layouts.employer title="Candidate Matches" active="matches" :crumbs="['Employer Portal', 'Candidate Matches']" search="Search requests">

    <div class="page-head">
        <div>
            <h1>Candidate matches</h1>
            <p class="psub">Choose a staffing request to see its ranked candidates, each with the reasons behind the score.</p>
        </div>
        @can('create', \App\Models\StaffingRequest::class)
            <div class="page-act">
                <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
            </div>
        @endcan
    </div>

    <div class="card">
        <div class="card-head">
            <div><h3>Requests currently matching</h3><div class="sub">Published requests with workers still to book</div></div>
            <a class="btn btn-sm btn-outline" href="{{ route('employer.requests.index') }}">All requests</a>
        </div>

        @if($requests->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="target" /></span>
                <h4>Nothing is matching right now</h4>
                <p>Matching starts as soon as a staffing request is approved by ShiftLink TZ moderation. Post a request and ranked, verified candidates appear here.</p>
                @can('create', \App\Models\StaffingRequest::class)
                    <a class="btn btn-primary" href="{{ route('employer.requests.create') }}"><x-ic name="plus" />Post Staffing Request</a>
                @endcan
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Role</th><th>Date &amp; time</th><th class="num">Candidates</th><th class="num">Applicants</th><th>Filled</th><th>Pay</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $item)
                            <tr>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $item->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $item->reference }} &middot; {{ $item->location->name }}</span>
                                </td>
                                <td class="tzs">{{ $item->work_date->format('D j M') }} &middot; {{ $item->timeRange() }}</td>
                                <td class="num strong">{{ $item->matching_scores_count }}</td>
                                <td class="num">{{ $item->applications_count }}</td>
                                <td>
                                    <div class="f ac g8">
                                        <span class="meter" style="width:56px"><i style="width:{{ $item->headcount > 0 ? round(($item->positions_filled / $item->headcount) * 100) : 0 }}%"></i></span>
                                        <span class="fs12 fw6 c-1">{{ $item->positions_filled }}/{{ $item->headcount }}</span>
                                    </div>
                                </td>
                                <td class="tzs strong">{{ \App\Support\Money::amount($item->pay_amount) }} <span class="c-3 fw5">{{ $item->pay_basis->suffix() }}</span></td>
                                <td><span class="badge {{ $item->status->badge() }}">{{ $item->status->label() }}</span></td>
                                <td class="t-r"><a class="row-link" href="{{ route('employer.matches.show', $item) }}">Review</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">
                    Every score is the sum of six factors totalling {{ array_sum(config('shiftlink.matching.weights')) }}. Open a request to see each candidate's breakdown.
                </span>
                {{ $requests->onEachSide(1)->links('pagination.portal', ['unit' => 'requests']) }}
            </div>
        @endif
    </div>
</x-layouts.employer>
