@php
    use App\Enums\ApplicationStatus;
    $c = fn (string $value) => (int) ($counts[$value] ?? 0);
@endphp
<x-layouts.employer title="Applications" active="applications" :crumbs="['Employer Portal', 'Applications']" search="Search applicants">

    <div class="page-head">
        <div>
            <h1>Applications</h1>
            <p class="psub">Every application across your staffing requests. Open a request to shortlist and confirm a team.</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('employer.requests.index') }}"><x-ic name="briefcase" />Staffing requests</a>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat"><div class="sl"><x-ic name="inbox" />Applied</div><div class="sv">{{ $c(ApplicationStatus::Applied->value) }}</div><div class="sm">Not yet reviewed</div></div>
        <div class="stat"><div class="sl"><x-ic name="eye" />Under review</div><div class="sv">{{ $c(ApplicationStatus::UnderReview->value) }}</div><div class="sm">Being considered</div></div>
        <div class="stat"><div class="sl"><x-ic name="check" />Shortlisted</div><div class="sv">{{ $c(ApplicationStatus::Shortlisted->value) }}</div><div class="sm">Ready to confirm</div></div>
        <div class="stat"><div class="sl"><x-ic name="users" />Confirmed</div><div class="sv">{{ $c(ApplicationStatus::Confirmed->value) }}</div><div class="sm">Booked on a shift</div></div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('employer.applications.index') }}" class="{{ $status ? '' : 'on' }}">All <span class="cnt">{{ $applications->total() }}</span></a>
                @foreach($statuses as $value => $label)
                    @continue($c($value) === 0 && $status !== $value)
                    <a href="{{ route('employer.applications.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ $c($value) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('employer.applications.index') }}">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="field" style="min-width:230px">
                <select class="select" name="request" data-autosubmit aria-label="Staffing request">
                    <option value="">All staffing requests</option>
                    @foreach($requests as $item)
                        <option value="{{ $item->reference }}" @selected(request('request') === $item->reference)>{{ $item->title }} — {{ $item->reference }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp"></div>
            @if(request()->hasAny(['request']))
                <a class="btn btn-sm btn-outline" href="{{ route('employer.applications.index', ['status' => $status]) }}">Clear</a>
            @endif
        </form>

        @if($applications->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="inbox" /></span>
                <h4>No applications yet</h4>
                <p>Workers apply from the ShiftLink TZ worker app once a staffing request is published. You can also invite matched candidates directly.</p>
                <a class="btn btn-outline" href="{{ route('employer.matches.index') }}"><x-ic name="target" />Candidate matches</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Candidate</th><th>Staffing request</th><th>Shift</th><th>Match</th><th>Applied</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $application)
                            @php($worker = $application->workerProfile)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                                        <span>
                                            <span class="nm">{{ $worker->user->name }}</span>
                                            <span class="mt">{{ $worker->area ?: $worker->location?->name }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $application->staffingRequest->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $application->staffingRequest->reference }}</span>
                                </td>
                                <td class="tzs">{{ $application->staffingRequest->work_date->format('D j M') }} &middot; {{ $application->staffingRequest->timeRange() }}</td>
                                <td>
                                    @if($application->match_score !== null)
                                        <span class="score">{{ (int) round($application->match_score) }}<span class="p">%</span></span>
                                    @else
                                        <span class="c-3">—</span>
                                    @endif
                                </td>
                                <td class="tzs">{{ $application->applied_at->format('j M') }}</td>
                                <td><span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                                <td class="t-r"><a class="row-link" href="{{ route('employer.applications.show', $application->staffingRequest) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Open a staffing request to shortlist applicants and confirm the team.</span>
                {{ $applications->onEachSide(1)->links('pagination.portal', ['unit' => 'applications']) }}
            </div>
        @endif
    </div>
</x-layouts.employer>
