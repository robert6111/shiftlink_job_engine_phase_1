@php
    use App\Enums\ComplaintStatus;
    $c = fn (string $v) => (int) ($counts[$v] ?? 0);
    $openTotal = $c(ComplaintStatus::Open->value) + $c(ComplaintStatus::UnderReview->value) + $c(ComplaintStatus::AwaitingResponse->value);
@endphp
<x-layouts.admin title="Dispute Resolution" active="complaints"
    :crumbs="['Admin Portal', 'Dispute Resolution']" search="Search cases">

    <div class="page-head">
        <div>
            <h1>Dispute resolution</h1>
            <p class="psub">Cases raised by workers and employers about a shift. Every case is assigned to a named administrator, and every decision is recorded with an outcome and a written reason.</p>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat {{ $openTotal ? 'attn' : '' }}">
            <div class="sl"><x-ic name="alert" />Open cases</div>
            <div class="sv">{{ $openTotal }}</div>
            <div class="sm">Awaiting a decision</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="eye" />Under review</div>
            <div class="sv">{{ $c(ComplaintStatus::UnderReview->value) }}</div>
            <div class="sm">Assigned and in progress</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="msg" />Awaiting a response</div>
            <div class="sv">{{ $c(ComplaintStatus::AwaitingResponse->value) }}</div>
            <div class="sm">Waiting on one of the parties</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Resolved</div>
            <div class="sv">{{ $c(ComplaintStatus::Resolved->value) + $c(ComplaintStatus::Closed->value) }}</div>
            <div class="sm">Outcome recorded</div>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('admin.complaints.index') }}">
            <select class="select" name="status" style="width:160px">
                <option value="">Any status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="select" name="priority" style="width:140px">
                <option value="">Any priority</option>
                @foreach($priorities as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['priority'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="select" name="category" style="width:170px">
                <option value="">Any category</option>
                @foreach($categories as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="select" name="assigned" style="width:160px">
                <option value="">Anyone</option>
                <option value="me" @selected(($filters['assigned'] ?? '') === 'me')>Assigned to me</option>
                <option value="none" @selected(($filters['assigned'] ?? '') === 'none')>Unassigned</option>
            </select>
            <div class="sp"></div>
            <div class="input-icon" style="width:220px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference or subject">
            </div>
            <button class="btn btn-sm btn-navy" type="submit"><x-ic name="filter" />Apply</button>
            @if(array_filter($filters))<a class="btn btn-sm btn-outline" href="{{ route('admin.complaints.index') }}">Clear</a>@endif
        </form>

        @if($complaints->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="scale" /></span>
                <h4>No cases match these filters</h4>
                <p>Workers and employers can raise a case about a shift from the booking itself. Cases arrive here immediately.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Case</th><th>Raised by</th><th>About</th><th>Category</th><th>Priority</th><th>Assigned to</th><th>Age</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($complaints as $case)
                            <tr>
                                <td>
                                    <span class="strong" style="display:block;color:var(--ink)">{{ Str::limit($case->subject, 44) }}</span>
                                    <span class="c-3" style="font-size:11.5px">{{ $case->reference }}</span>
                                </td>
                                <td>
                                    {{ $case->complainant->name }}<br>
                                    <span class="c-3">{{ $case->complainant->role->label() }}</span>
                                </td>
                                <td>
                                    {{ $case->respondent?->name ?? 'Not specified' }}<br>
                                    <span class="c-3">{{ $case->booking?->reference ?? ($case->staffingRequest?->reference ?? 'No linked shift') }}</span>
                                </td>
                                <td><span class="badge b-neutral">{{ $case->category->label() }}</span></td>
                                <td><span class="badge {{ $case->priority->badge() }}">{{ $case->priority->label() }}</span></td>
                                <td>
                                    @if($case->assignee)
                                        {{ $case->assignee->name }}
                                    @else
                                        <span class="badge b-warn">Unassigned</span>
                                    @endif
                                </td>
                                <td class="tzs">{{ $case->created_at->diffForHumans(short: true) }}</td>
                                <td><span class="badge {{ $case->status->badge() }}">{{ $case->status->label() }}</span></td>
                                <td class="t-r">
                                    <a class="btn btn-sm {{ $case->isOpen() ? 'btn-primary' : 'btn-outline' }}" href="{{ route('admin.complaints.show', $case) }}">Open case</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Cases are ordered by priority, then by how long they have been waiting.</span>
                {{ $complaints->onEachSide(1)->links('pagination.portal', ['unit' => 'cases']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
