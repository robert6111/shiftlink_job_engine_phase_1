@php
    use App\Enums\UserStatus;
@endphp
<x-layouts.admin title="User Management" active="users"
    :crumbs="['Admin Portal', 'User Management']" search="Search users">

    <div class="page-head">
        <div>
            <h1>User management</h1>
            <p class="psub">Every account on the platform. Accounts are never deleted — bookings, attendance and earnings are transactional history — so a problem account is suspended or blocked with a recorded reason instead.</p>
        </div>
    </div>

    <div class="stats s4">
        <div class="stat">
            <div class="sl"><x-ic name="users" />Total accounts</div>
            <div class="sv">{{ number_format($counts['total']) }}</div>
            <div class="sm">{{ $counts['admins'] }} administrator{{ $counts['admins'] === 1 ? '' : 's' }}</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="user" />Workers</div>
            <div class="sv">{{ number_format($counts['workers']) }}</div>
            <div class="sm">Looking for flexible work</div>
        </div>
        <div class="stat">
            <div class="sl"><x-ic name="building" />Employer users</div>
            <div class="sv">{{ number_format($counts['employers']) }}</div>
            <div class="sm">Across all companies</div>
        </div>
        <div class="stat {{ $counts['suspended'] ? 'attn' : '' }}">
            <div class="sl"><x-ic name="ban" />Restricted</div>
            <div class="sv">{{ number_format($counts['suspended']) }}</div>
            <div class="sm">Suspended or blocked</div>
        </div>
    </div>

    <div class="card">
        <form class="toolbar" method="GET" action="{{ route('admin.users.index') }}">
            <select class="select" name="role" style="width:160px">
                <option value="">All roles</option>
                @foreach($roles as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="select" name="status" style="width:170px">
                <option value="">Any status</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="sp"></div>
            <div class="input-icon" style="width:260px">
                <x-ic name="search" />
                <input class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email or phone">
            </div>
            <button class="btn btn-sm btn-navy" type="submit"><x-ic name="filter" />Apply</button>
            @if(array_filter($filters))<a class="btn btn-sm btn-outline" href="{{ route('admin.users.index') }}">Clear</a>@endif
        </form>

        @if($users->total() === 0)
            <div class="empty">
                <span class="ei"><x-ic name="users" /></span>
                <h4>No accounts match these filters</h4>
                <p>Try a different role or status, or clear the search.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Account</th><th>Role</th><th>Belongs to</th><th>Contact</th><th>Joined</th><th>Last sign-in</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($users as $account)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ ($account->id % 4) + 1 }}">{{ $account->initials() }}</span>
                                        <span>
                                            <span class="nm">{{ $account->name }}</span>
                                            <span class="mt">{{ $account->email }}</span>
                                        </span>
                                    </div>
                                </td>
                                <td><span class="badge {{ $account->role->badge() }}">{{ $account->role->label() }}</span></td>
                                <td>
                                    @if($account->isWorker())
                                        <span class="c-3">{{ $account->workerProfile?->location?->name ?? 'No location set' }}</span>
                                    @elseif($account->isEmployer())
                                        {{ $account->currentEmployer()?->name ?? 'No company' }}
                                    @else
                                        <span class="c-3">Platform staff</span>
                                    @endif
                                </td>
                                <td class="tzs">{{ \App\Support\Phone::format($account->phone) }}</td>
                                <td class="tzs">{{ $account->created_at->format('j M Y') }}</td>
                                <td class="tzs">{{ $account->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td>
                                    <span class="badge {{ $account->status->badge() }}">{{ $account->status->label() }}</span>
                                    @if($account->suspension_reason)
                                        <br><span class="c-3" style="font-size:11px">{{ Str::limit($account->suspension_reason, 40) }}</span>
                                    @endif
                                </td>
                                <td class="t-r">
                                    <a class="btn btn-sm btn-outline" href="{{ route('admin.users.show', $account) }}">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-foot f ac jb wrapf g12">
                <span class="fs12-5 c-3">Suspending or blocking an account always requires a reason and is written to the audit log.</span>
                {{ $users->onEachSide(1)->links('pagination.portal', ['unit' => 'accounts']) }}
            </div>
        @endif
    </div>
</x-layouts.admin>
