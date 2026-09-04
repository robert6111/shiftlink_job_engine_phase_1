@php
    use App\Enums\ModerationStatus;
    $c = fn (string $v) => (int) ($counts[$v] ?? 0);
@endphp
<x-layouts.admin title="Staffing Request Moderation" active="moderation"
    :crumbs="['Admin Portal', 'Request Moderation']" search="Search staffing requests">

    <div class="page-head">
        <div>
            <h1>Staffing request moderation</h1>
            <p class="psub">Compliance review before a request appears in public search or enters matching. Automated screening flags permanent-employment wording, implausible rates and thin descriptions.</p>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat {{ $c(ModerationStatus::Pending->value) ? 'attn' : '' }}">
            <div class="sl"><x-ic name="clock" />Awaiting review</div>
            <div class="sv">{{ $c(ModerationStatus::Pending->value) }}</div>
            <div class="sm">Not visible to workers</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Approved</div>
            <div class="sv">{{ $c(ModerationStatus::Approved->value) }}</div>
            <div class="sm">Published and matching</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="flag" />Flagged</div>
            <div class="sv">{{ $c(ModerationStatus::Flagged->value) }}</div>
            <div class="sm">Held for a second look</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="ban" />Rejected</div>
            <div class="sv">{{ $c(ModerationStatus::Rejected->value) }}</div>
            <div class="sm">Never reached public search</div>
        </div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('admin.moderation.index', ['status' => 'all']) }}" class="{{ $status === 'all' ? 'on' : '' }}">
                    All <span class="cnt">{{ collect($counts)->sum() }}</span>
                </a>
                @foreach($statuses as $value => $label)
                    <a href="{{ route('admin.moderation.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ $c($value) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('admin.moderation.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="sp"></div>
            <div class="input-icon" style="width:250px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search role or reference">
            </div>
            <button class="btn btn-sm btn-navy" type="submit">Search</button>
            @if(request('q'))<a class="btn btn-sm btn-outline" href="{{ route('admin.moderation.index', ['status' => $status]) }}">Clear</a>@endif
        </form>

        @if($requests->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="flag" /></span>
                <h4>Nothing in this queue</h4>
                <p>Staffing requests arrive here when an employer submits one. Nothing reaches the public website until it is approved.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Request</th><th>Company</th><th>Work type</th><th>Date</th><th>Pay</th><th>Screening</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($requests as $item)
                            @php($itemFlags = $flags[$item->id] ?? [])
                            <tr>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ $item->title }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $item->reference }} &middot; submitted {{ $item->submitted_at?->diffForHumans() }}</span>
                                </td>
                                <td>
                                    {{ $item->employer->name }}<br>
                                    <span class="c-3">{{ $item->location->name }}</span>
                                </td>
                                <td><span class="badge b-neutral">{{ $item->workType->name }}</span></td>
                                <td class="tzs">{{ $item->work_date->format('D j M') }}</td>
                                <td class="tzs strong">{{ \App\Support\Money::amount($item->pay_amount) }} <span class="c-3 fw5">{{ $item->pay_basis->suffix() }}</span></td>
                                <td>
                                    @forelse($itemFlags as $flag)
                                        <span class="badge {{ $flag['tone'] }}" style="margin-bottom:3px">{{ $flag['label'] }}</span>
                                    @empty
                                        <span class="badge b-ok"><x-ic name="check" />Clean</span>
                                    @endforelse
                                </td>
                                <td><span class="badge {{ $item->moderation_status->badge() }}">{{ $item->moderation_status->label() }}</span></td>
                                <td class="t-r">
                                    <a class="btn btn-sm {{ $item->moderation_status === ModerationStatus::Pending ? 'btn-primary' : 'btn-outline' }}"
                                       href="{{ route('admin.moderation.show', $item) }}">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Screening is advisory. A human decision is always required, and it is recorded with a reason.</span>
                {{ $requests->onEachSide(1)->links('pagination.portal', ['unit' => 'requests']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
