@php
    use App\Enums\EmployerStatus;
    $c = fn (string $v) => (int) ($counts[$v] ?? 0);
@endphp
<x-layouts.admin title="Employer Approvals" active="employers"
    :crumbs="['Admin Portal', 'Employer Approvals']" search="Search companies">

    <div class="page-head">
        <div>
            <h1>Employer approval queue</h1>
            <p class="psub">Review company identity, contact person and location. An unapproved company cannot publish staffing requests or book workers.</p>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat {{ $c(EmployerStatus::Pending->value) ? 'attn' : '' }}">
            <div class="sl"><x-ic name="clock" />Awaiting approval</div>
            <div class="sv">{{ $c(EmployerStatus::Pending->value) }}</div>
            <div class="sm">Cannot publish requests yet</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Approved</div>
            <div class="sv">{{ $c(EmployerStatus::Approved->value) }}</div>
            <div class="sm">Operating on the platform</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="refresh" />Correction requested</div>
            <div class="sv">{{ $c(EmployerStatus::CorrectionRequested->value) }}</div>
            <div class="sm">Waiting on the company</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="ban" />Rejected or suspended</div>
            <div class="sv">{{ $c(EmployerStatus::Rejected->value) + $c(EmployerStatus::Suspended->value) }}</div>
            <div class="sm">Reason recorded on each</div>
        </div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('admin.employers.index', ['status' => 'all']) }}" class="{{ $status === 'all' ? 'on' : '' }}">
                    All <span class="cnt">{{ collect($counts)->sum() }}</span>
                </a>
                @foreach($statuses as $value => $label)
                    <a href="{{ route('admin.employers.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ $c($value) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('admin.employers.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="sp"></div>
            <div class="input-icon" style="width:250px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search company or registration number">
            </div>
            <button class="btn btn-sm btn-navy" type="submit">Search</button>
            @if(request('q'))<a class="btn btn-sm btn-outline" href="{{ route('admin.employers.index', ['status' => $status]) }}">Clear</a>@endif
        </form>

        @if($employers->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="building" /></span>
                <h4>Nothing in this queue</h4>
                <p>Companies appear here as soon as they register. Approving a company is what allows it to publish staffing requests and book workers.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Company</th><th>Industry</th><th>Location</th><th>Contact person</th><th class="num">Documents</th><th>Registered</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($employers as $employer)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-sq av-1">{{ $employer->initials() }}</span>
                                        <span>
                                            <span class="nm">{{ $employer->name }}</span>
                                            <span class="mt">{{ $employer->registration_number ?? 'No registration number' }} &middot; {{ $employer->staffing_requests_count }} {{ Str::plural('request', $employer->staffing_requests_count) }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $employer->category?->name ?? '—' }}</td>
                                <td>{{ $employer->location?->name ?? '—' }}</td>
                                <td>
                                    {{ $employer->contact_person_name }}<br>
                                    <span class="c-3">{{ $employer->contact_person_email }}</span>
                                </td>
                                <td class="num">{{ $employer->documents_count }}</td>
                                <td class="tzs">{{ $employer->created_at->format('j M Y') }}</td>
                                <td><span class="badge {{ $employer->status->badge() }}">{{ $employer->status->label() }}</span></td>
                                <td class="t-r">
                                    <a class="btn btn-sm {{ $employer->status === EmployerStatus::Pending ? 'btn-primary' : 'btn-outline' }}"
                                       href="{{ route('admin.employers.show', $employer) }}">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Approval and rejection decisions are recorded with the reviewer, the time and the reason.</span>
                {{ $employers->onEachSide(1)->links('pagination.portal', ['unit' => 'companies']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
