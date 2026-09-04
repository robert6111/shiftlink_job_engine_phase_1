<x-layouts.employer title="Search" active="dashboard" :crumbs="['Employer Portal', 'Search']">

    <div class="page-head">
        <div>
            <h1>Search results</h1>
            <p class="psub">{{ $term === '' ? 'Enter a search term to look across your requests, bookings and workers.' : 'Results for “'.$term.'” across your company records.' }}</p>
        </div>
    </div>

    @if($term === '')
        <div class="card">
            <div class="empty">
                <span class="ei"><x-ic name="search" /></span>
                <h4>Search your company records</h4>
                <p>Find a staffing request by title or reference, a booking by reference, or a worker your company has a relationship with.</p>
            </div>
        </div>
    @else
        <div class="card mb16">
            <div class="card-head"><h3>Staffing requests</h3><span class="badge b-neutral">{{ $requests->count() }}</span></div>
            @if($requests->isEmpty())
                <div class="card-body fs13 c-3">No staffing requests match that search.</div>
            @else
                <div>
                    @foreach($requests as $item)
                        <a class="list-item" href="{{ route('employer.requests.show', $item) }}">
                            <span class="av av-sm av-sq av-1"><x-ic name="briefcase" w="15" /></span>
                            <div class="li-main">
                                <div class="li-t">{{ $item->title }}</div>
                                <div class="li-s">{{ $item->reference }} &middot; {{ $item->location->name }} &middot; {{ $item->work_date->format('D j M') }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $item->status->badge() }}">{{ $item->status->label() }}</span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card mb16">
            <div class="card-head"><h3>Bookings</h3><span class="badge b-neutral">{{ $bookings->count() }}</span></div>
            @if($bookings->isEmpty())
                <div class="card-body fs13 c-3">No bookings match that search.</div>
            @else
                <div>
                    @foreach($bookings as $booking)
                        <a class="list-item" href="{{ route('employer.bookings.show', $booking) }}">
                            <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $booking->reference }}</div>
                                <div class="li-s">{{ $booking->workerProfile->user->name }} &middot; {{ $booking->staffingRequest->title }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $booking->status->badge() }}">{{ $booking->status->label() }}</span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><h3>Workers</h3><span class="badge b-neutral">{{ $workers->count() }}</span></div>
            @if($workers->isEmpty())
                <div class="card-body fs13 c-3">No workers with a relationship to your company match that search.</div>
            @else
                <div>
                    @foreach($workers as $worker)
                        <div class="list-item">
                            <span class="av av-sm av-{{ $worker->user->avatarTone() }}">{{ $worker->user->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $worker->user->name }}</div>
                                <div class="li-s">{{ $worker->area ?: $worker->location?->name }}</div>
                            </div>
                            <div class="li-r"><span class="badge {{ $worker->verification_status->badge() }}">{{ $worker->verification_status->shortLabel() }}</span></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</x-layouts.employer>
