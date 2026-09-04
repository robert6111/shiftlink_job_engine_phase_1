@php
    use App\Enums\VerificationStatus;
    $c = fn (string $v) => (int) ($counts[$v] ?? 0);
@endphp
<x-layouts.admin title="Worker Verifications" active="verifications"
    :crumbs="['Admin Portal', 'Worker Verifications']" search="Search workers">

    <div class="page-head">
        <div>
            <h1>Worker verification queue</h1>
            <p class="psub">Review submitted identity documents, CVs and certificates. Every decision is recorded with the reviewer, timestamp and reason.</p>
        </div>
    </div>

    <div class="stats">
        <div class="stat {{ $c(VerificationStatus::Pending->value) ? 'attn' : '' }}">
            <div class="sl"><x-ic name="clock" />Pending review</div>
            <div class="sv">{{ $c(VerificationStatus::Pending->value) }}</div>
            <div class="sm">Documents submitted and waiting</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="checkc" />Verified</div>
            <div class="sv">{{ $c(VerificationStatus::Verified->value) }}</div>
            <div class="sm">Approved workers</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="xc" />Rejected</div>
            <div class="sv">{{ $c(VerificationStatus::Rejected->value) }}</div>
            <div class="sm">Reason recorded on each</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="user" />Not submitted</div>
            <div class="sv">{{ $c(VerificationStatus::Unverified->value) }}</div>
            <div class="sm">No documents uploaded yet</div>
        </div>
    </div>

    <div class="card">
        <div style="padding:0 18px">
            <div class="tabs">
                <a href="{{ route('admin.verifications.index', ['status' => 'all']) }}" class="{{ $status === 'all' ? 'on' : '' }}">
                    All <span class="cnt">{{ collect($counts)->sum() }}</span>
                </a>
                @foreach($statuses as $value => $label)
                    <a href="{{ route('admin.verifications.index', ['status' => $value]) }}" class="{{ $status === $value ? 'on' : '' }}">
                        {{ $label }} <span class="cnt">{{ $c($value) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <form class="toolbar" method="GET" action="{{ route('admin.verifications.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="sp"></div>
            <div class="input-icon" style="width:240px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search name or phone">
            </div>
            <button class="btn btn-sm btn-navy" type="submit">Search</button>
            @if(request('q'))<a class="btn btn-sm btn-outline" href="{{ route('admin.verifications.index', ['status' => $status]) }}">Clear</a>@endif
        </form>

        @if($profiles->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="shieldcheck" /></span>
                <h4>Nothing in this queue</h4>
                <p>Worker verifications appear here as soon as a worker submits their identity documents for review.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Worker</th><th>Contact</th><th class="num">Documents</th><th>Submitted on</th><th>Waiting</th><th>Reviewer</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($profiles as $profile)
                            @php($days = $profile->verification_submitted_at?->diffInDays(now()) ?? 0)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ $profile->user->avatarTone() }}">{{ $profile->user->initials() }}</span>
                                        <span>
                                            <span class="nm">{{ $profile->user->name }}</span>
                                            <span class="mt">WRK-{{ str_pad($profile->id, 5, '0', STR_PAD_LEFT) }} &middot; {{ $profile->location?->name ?? 'No city set' }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    {{ \App\Support\Phone::format($profile->user->phone) }}
                                    @if($profile->user->email)<br><span class="c-3">{{ $profile->user->email }}</span>@endif
                                </td>
                                <td class="num">
                                    {{ $profile->documents_count }}
                                    @if($profile->pending_documents_count)
                                        <span class="badge b-warn" style="margin-left:4px">{{ $profile->pending_documents_count }} new</span>
                                    @endif
                                </td>
                                <td class="tzs">{{ $profile->verification_submitted_at?->format('j M Y, H:i') ?? '—' }}</td>
                                <td class="{{ $days >= 4 ? 'c-err fw6' : ($days >= 2 ? 'c-warn fw6' : 'c-2') }}">
                                    {{ $profile->verification_submitted_at?->diffForHumans(null, true) ?? '—' }}
                                </td>
                                <td class="{{ $profile->verified_by ? '' : 'c-3' }}">{{ $profile->verifiedBy?->name ?? 'Unassigned' }}</td>
                                <td><span class="badge {{ $profile->verification_status->badge() }}">{{ $profile->verification_status->shortLabel() }}</span></td>
                                <td class="t-r">
                                    <a class="btn btn-sm {{ $profile->verification_status === VerificationStatus::Pending ? 'btn-primary' : 'btn-outline' }}"
                                       href="{{ route('admin.verifications.show', $profile) }}">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Documents are stored privately and only opened through this queue. Every decision is written to the audit log.</span>
                {{ $profiles->onEachSide(1)->links('pagination.portal', ['unit' => 'workers']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
