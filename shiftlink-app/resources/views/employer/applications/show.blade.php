@php
    use App\Enums\ApplicationStatus;
    $c = fn (ApplicationStatus $s) => (int) ($counts[$s->value] ?? 0);
    $canManage = auth()->user()->can('manageApplications', $request);
@endphp
<x-layouts.employer title="Application Shortlist" active="applications"
    :crumbs="['Employer Portal', 'Applications', $request->title]" search="Search applicants">

    <div class="page-head">
        <div>
            <h1>Application shortlist</h1>
            <p class="psub">
                {{ $request->title }} &middot; {{ $request->branch?->name ?? $request->location->name }} &middot;
                {{ $request->work_date->format('D j M Y') }}, {{ $request->timeRange() }} &middot;
                {{ $request->headcount }} {{ Str::plural('worker', $request->headcount) }} needed &middot;
                {{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}
            </p>
        </div>
        <div class="page-act">
            @can('viewCandidates', $request)
                <a class="btn btn-outline" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Candidate matches</a>
            @endcan
            @can('book', $request)
                @unless($request->isFull())
                    <a class="btn btn-primary" href="{{ route('employer.bookings.confirm', $request) }}">
                        <x-ic name="users" />Confirm Team ({{ $shortlistedCount }})
                    </a>
                @endunless
            @endcan
        </div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('employer.applications.show', [$request, 'tab' => 'all']) }}" class="{{ $tab === 'all' ? 'on' : '' }}">
                    All applicants <span class="cnt">{{ collect($counts)->sum() }}</span>
                </a>
                <a href="{{ route('employer.applications.show', [$request, 'tab' => 'shortlisted']) }}" class="{{ $tab === 'shortlisted' ? 'on' : '' }}">
                    Shortlisted &amp; confirmed <span class="cnt">{{ $c(ApplicationStatus::Shortlisted) + $c(ApplicationStatus::Confirmed) }}</span>
                </a>
                <a href="{{ route('employer.applications.show', [$request, 'tab' => 'declined']) }}" class="{{ $tab === 'declined' ? 'on' : '' }}">
                    Closed <span class="cnt">{{ $c(ApplicationStatus::NotSelected) + $c(ApplicationStatus::Withdrawn) + $c(ApplicationStatus::Cancelled) }}</span>
                </a>
            </div>
        </div>

        @if($applications->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="inbox" /></span>
                <h4>No applicants in this view</h4>
                <p>
                    @if($request->isPublished())
                        Workers apply from the ShiftLink TZ worker app. You can also invite matched candidates directly from Candidate matches.
                    @else
                        This request has not been published yet, so workers cannot see or apply to it.
                    @endif
                </p>
                @can('viewCandidates', $request)
                    @if($request->isPublished())
                        <a class="btn btn-primary" href="{{ route('employer.matches.show', $request) }}"><x-ic name="target" />Review candidate matches</a>
                    @endif
                @endcan
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Candidate</th><th>Match</th><th>Applied on</th><th>Experience</th>
                            <th>Verification</th><th>Rating</th><th>Status</th><th></th>
                        </tr>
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
                                    @if($application->match_score !== null)
                                        <span class="score">{{ (int) round($application->match_score) }}<span class="p">%</span></span>
                                    @else
                                        <span class="c-3">—</span>
                                    @endif
                                </td>
                                <td class="tzs">{{ $application->applied_at->format('j M Y') }}</td>
                                <td>{{ round($worker->total_experience_months / 12, 1) }} {{ Str::plural('year', round($worker->total_experience_months / 12, 1)) }}</td>
                                <td>
                                    <span class="badge {{ $worker->verification_status->badge() }}">
                                        <x-ic :name="$worker->isVerified() ? 'check' : 'clock'" />{{ $worker->verification_status->shortLabel() }}
                                    </span>
                                </td>
                                <td>
                                    @if($worker->rating_count)
                                        <span class="rate-inline">{{ number_format((float) $worker->rating_average, 1) }} &#9733;</span>
                                    @else
                                        <span class="c-3">New</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                                <td class="t-r">
                                    <div class="f g6 je">
                                        <a class="row-link" href="{{ route('employer.candidates.show', [$request, $worker]) }}">View</a>
                                        @if($canManage && $application->status->isOpen())
                                            @if($application->isShortlisted())
                                                <form method="POST" action="{{ route('employer.applications.unshortlist', $application) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline" type="submit">Remove</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('employer.applications.shortlist', $application) }}">
                                                    @csrf
                                                    <button class="btn btn-sm btn-primary" type="submit">Shortlist</button>
                                                </form>
                                            @endif
                                            <button class="btn btn-sm btn-outline" type="button" data-open="decline-{{ $application->id }}">Decline</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">A shortlist is not a booking. Workers are only booked when you confirm the team.</span>
                {{ $applications->onEachSide(1)->links('pagination.portal', ['unit' => 'applicants']) }}
            </div>
        @endif
    </div>

    @if($canManage)
        @push('dialogs')
            @foreach($applications as $application)
                @continue(! $application->status->isOpen())
                <div class="scrim" id="decline-{{ $application->id }}" role="dialog" aria-modal="true">
                    <div class="modal">
                        <form method="POST" action="{{ route('employer.applications.status', $application) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ ApplicationStatus::NotSelected->value }}">
                            <div class="modal-head">
                                <div>
                                    <h3>Decline {{ $application->workerProfile->user->name }}?</h3>
                                    <div class="ms">{{ $request->title }} &middot; {{ $request->reference }}</div>
                                </div>
                                <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                            </div>
                            <div class="modal-body">
                                <p class="fs13 c-2 lh16 mb14">The worker is notified that they were not selected. They can still apply to your other shifts.</p>
                                <div class="field">
                                    <label class="label" for="reason-{{ $application->id }}">Reason <span class="c-3 fw5">(optional, shared with the worker)</span></label>
                                    <textarea class="textarea" id="reason-{{ $application->id }}" name="reason" style="min-height:64px" maxlength="500"></textarea>
                                </div>
                            </div>
                            <div class="modal-foot">
                                <button class="btn btn-outline" type="button" data-close>Cancel</button>
                                <button class="btn btn-danger-solid" type="submit">Decline applicant</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        @endpush
    @endif
</x-layouts.employer>
