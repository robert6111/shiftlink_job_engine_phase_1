<x-layouts.employer title="Ratings" active="ratings" :crumbs="['Employer Portal', 'Ratings']" search="Search ratings">

    <div class="page-head">
        <div>
            <h1>Ratings</h1>
            <p class="psub">Mutual ratings on completed bookings. You rate the worker; the worker rates your company.</p>
        </div>
        <div class="page-act">
            <span class="badge b-neutral badge-lg">
                <x-ic name="star" />
                {{ $employer->rating_count ? number_format((float) $employer->rating_average, 1).' from '.$employer->rating_count.' worker '.Str::plural('rating', $employer->rating_count) : 'No worker ratings yet' }}
            </span>
        </div>
    </div>

    <div class="card mb16">
        <div class="card-head">
            <div><h3>Waiting for your rating</h3><div class="sub">Completed bookings with approved attendance</div></div>
            @if($awaiting->total())<span class="badge b-gold">{{ $awaiting->total() }} pending</span>@endif
        </div>

        @if($awaiting->total() === 0)
            <div class="empty" style="padding:36px 24px">
                <span class="ei"><x-ic name="checkc" /></span>
                <h4 style="font-size:15px">Nothing waiting</h4>
                <p style="font-size:12.5px">Every completed booking has been rated. New ones appear here as soon as you approve their attendance.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Worker</th><th>Staffing request</th><th>Shift date</th><th>Pay basis</th><th></th></tr></thead>
                    <tbody>
                        @foreach($awaiting as $booking)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ $booking->workerProfile->user->avatarTone() }}">{{ $booking->workerProfile->user->initials() }}</span>
                                        <span class="nm">{{ $booking->workerProfile->user->name }}</span>
                                    </div>
                                </td>
                                <td>{{ $booking->staffingRequest->title }} &middot; <span class="c-3">{{ $booking->reference }}</span></td>
                                <td class="tzs">{{ $booking->scheduled_start->format('j M Y') }}</td>
                                <td class="tzs">{{ $booking->payLabel() }}</td>
                                <td class="t-r"><a class="btn btn-sm btn-primary" href="{{ route('employer.ratings.create', $booking) }}"><x-ic name="star" />Rate</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-foot">{{ $awaiting->onEachSide(1)->links('pagination.portal', ['unit' => 'bookings']) }}</div>
        @endif
    </div>

    <div class="cols c-1-1">
        <div class="card">
            <div class="card-head"><div><h3>Ratings you gave</h3><div class="sub">Most recent first</div></div></div>
            @if($given->isEmpty())
                <div class="empty" style="padding:32px 20px"><span class="ei"><x-ic name="star" /></span><h4 style="font-size:14.5px">No ratings given yet</h4><p style="font-size:12.5px">Rate a worker after a completed shift so future employers can see how they performed.</p></div>
            @else
                <div>
                    @foreach($given as $rating)
                        <div class="list-item">
                            <span class="av av-sm av-{{ $rating->workerProfile->user->avatarTone() }}">{{ $rating->workerProfile->user->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $rating->workerProfile->user->name }}</div>
                                <div class="li-s">{{ $rating->booking->staffingRequest->title }} &middot; {{ $rating->created_at->format('j M Y') }}</div>
                                @if($rating->comment)<div class="li-s">&ldquo;{{ Str::limit($rating->comment, 90) }}&rdquo;</div>@endif
                            </div>
                            <div class="li-r"><x-stars :value="$rating->score" size="14px" /></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div><h3>What workers said about you</h3><div class="sub">Ratings workers gave your company</div></div></div>
            @if($received->isEmpty())
                <div class="empty" style="padding:32px 20px"><span class="ei"><x-ic name="msg" /></span><h4 style="font-size:14.5px">No worker ratings yet</h4><p style="font-size:12.5px">Workers can rate your company once a booking is completed and its attendance approved.</p></div>
            @else
                <div>
                    @foreach($received as $rating)
                        <div class="list-item">
                            <span class="av av-sm av-{{ $rating->workerProfile->user->avatarTone() }}">{{ $rating->workerProfile->user->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $rating->workerProfile->user->name }}</div>
                                <div class="li-s">{{ $rating->booking->staffingRequest->title }} &middot; {{ $rating->created_at->format('j M Y') }}</div>
                                @if($rating->comment)<div class="li-s">&ldquo;{{ Str::limit($rating->comment, 90) }}&rdquo;</div>@endif
                            </div>
                            <div class="li-r"><x-stars :value="$rating->score" size="14px" /></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.employer>
