<x-layouts.employer title="Team &amp; Permissions" active="team" :crumbs="['Employer Portal', 'Company', 'Team & Permissions']" search="Search team members">

    @push('head')
        <style>
            .permtable td:not(:first-child){text-align:center}
            .permtable th:not(:first-child){text-align:center}
            .yes{color:var(--ok-fg);display:inline-flex}
            .no{color:var(--ink-4);display:inline-flex}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <h1>Team &amp; permissions</h1>
            <p class="psub">Control who in your organisation can post staffing requests, confirm bookings, approve attendance and see cost records.</p>
        </div>
        <div class="page-act">
            <button class="btn btn-primary" type="button" data-open="add-member"><x-ic name="plus" />Invite Member</button>
        </div>
    </div>

    <x-employer.company-tabs active="team" :employer="$employer" />

    <div class="card mb16" style="border-radius:0 0 var(--r-lg) var(--r-lg)">
        <div class="toolbar">
            <div class="sp"></div>
            <span class="fs12-5 c-3">{{ $members->where('is_active', true)->count() }} active {{ Str::plural('member', $members->where('is_active', true)->count()) }}</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Team member</th><th>Role</th><th>Branch access</th><th>Permissions</th><th>Last active</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach($members as $member)
                        <tr>
                            <td>
                                <div class="who">
                                    <span class="av av-sm av-{{ $member->user->avatarTone() }}">{{ $member->user->initials() }}</span>
                                    <span>
                                        <span class="nm">{{ $member->user->name }}</span>
                                        <span class="mt">{{ $member->user->email }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="badge {{ $member->role === \App\Enums\EmployerTeamRole::CompanyAdmin ? 'b-info' : 'b-teal' }}">{{ $member->role->label() }}</span></td>
                            <td>{{ $member->branch?->name ?? 'All branches' }}</td>
                            <td class="c-2">{{ count($member->permissions()) }} of {{ count(\App\Enums\Permission::all()) }}</td>
                            <td class="tzs">{{ $member->user->last_login_at?->diffForHumans() ?? 'Never signed in' }}</td>
                            <td>
                                <span class="badge {{ $member->is_active ? 'b-ok' : 'b-neutral' }}">
                                    @if($member->is_active)<span class="dot"></span>@endif{{ $member->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="t-r">
                                <button class="row-link" type="button" data-open="member-{{ $member->id }}"
                                        style="background:none;border:0;cursor:pointer;font-family:inherit">Manage</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div><h3>Role permission matrix</h3><div class="sub">Enforced on every request, not by hiding menu links</div></div>
        </div>
        <div class="table-wrap">
            <table class="table permtable">
                <thead>
                    <tr>
                        <th>Permission</th>
                        @foreach($roles as $role)
                            <th>{{ $role->label() }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($permissionGroups as $group => $permissions)
                        <tr>
                            <td class="strong" colspan="{{ count($roles) + 1 }}" style="background:#FAFBFD">{{ $group }}</td>
                        </tr>
                        @foreach($permissions as $permission)
                            <tr>
                                <td>{{ \App\Enums\Permission::label($permission) }}</td>
                                @foreach($roles as $role)
                                    <td>
                                        @if(in_array($permission, $role->permissions(), true))
                                            <span class="yes"><x-ic name="check" w="15" /></span>
                                        @else
                                            <span class="no"><x-ic name="x" w="15" /></span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-foot">
            <div class="fs12-5 c-3 lh15">
                A branch manager additionally sees only the staffing requests, bookings and attendance belonging to their assigned branch.
            </div>
        </div>
    </div>

    @push('dialogs')
        <div class="scrim" id="add-member" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('employer.team.store') }}">
                    @csrf
                    <div class="modal-head">
                        <div><h3>Invite a team member</h3><div class="ms">They receive access to {{ $employer->name }} with the role you choose</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body fc g14">
                        <div class="field">
                            <label class="label" for="member-name">Full name <span class="req">*</span></label>
                            <input class="input" type="text" id="member-name" name="name" value="{{ old('name') }}" required maxlength="120">
                            <x-field-error name="name" />
                        </div>
                        <div class="grid-2" style="gap:12px">
                            <div class="field">
                                <label class="label" for="member-email">Work email <span class="req">*</span></label>
                                <input class="input" type="email" id="member-email" name="email" value="{{ old('email') }}" required>
                                <x-field-error name="email" />
                            </div>
                            <div class="field">
                                <label class="label" for="member-phone">Phone number</label>
                                <input class="input" type="tel" id="member-phone" name="phone" value="{{ old('phone') }}">
                                <x-field-error name="phone" />
                            </div>
                        </div>
                        <div class="field">
                            <label class="label" for="member-role">Role <span class="req">*</span></label>
                            <select class="select" id="member-role" name="role" required>
                                @foreach($roles as $role)
                                    <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            <span class="hint">{{ $roles[1]->description() }}</span>
                            <x-field-error name="role" />
                        </div>
                        <div class="field">
                            <label class="label" for="member-branch">Branch (branch managers only)</label>
                            <select class="select" id="member-branch" name="employer_branch_id">
                                <option value="">All branches</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected(old('employer_branch_id') == $branch->id)>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="employer_branch_id" />
                        </div>
                        <div class="alert a-neutral"><x-ic name="lock" />
                            <div class="fs12-5">A temporary password is generated and shown once. The member should change it on first sign-in.</div>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-primary" type="submit">Add team member</button>
                    </div>
                </form>
            </div>
        </div>

        @foreach($members as $member)
            <div class="scrim" id="member-{{ $member->id }}" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('employer.team.update', $member) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-head">
                            <div><h3>{{ $member->user->name }}</h3><div class="ms">{{ $member->user->email }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body fc g14">
                            <div class="field">
                                <label class="label" for="role-{{ $member->id }}">Role</label>
                                <select class="select" id="role-{{ $member->id }}" name="role" required>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label class="label" for="branch-{{ $member->id }}">Branch</label>
                                <select class="select" id="branch-{{ $member->id }}" name="employer_branch_id">
                                    <option value="">All branches</option>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected($member->employer_branch_id === $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <label class="check">
                                <input type="checkbox" name="is_active" value="1" style="width:16px;height:16px" @checked($member->is_active)>
                                Member is active and can sign in to the company portal
                            </label>

                            <div class="bdr p14 bg-l">
                                <div class="fs12-5 fw7 c-3 mb8" style="letter-spacing:.05em">CURRENT PERMISSIONS</div>
                                <div class="f wrapf g6">
                                    @foreach($member->permissions() as $permission)
                                        <span class="mini-tag">{{ \App\Enums\Permission::label($permission) }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit">Save member</button>
                        </div>
                    </form>
                    @if($member->user_id !== $employer->owner_user_id)
                        <form method="POST" action="{{ route('employer.team.destroy', $member) }}" style="padding:0 22px 16px">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline btn-block" type="submit" style="color:var(--err-fg);border-color:var(--err-bd)">
                                <x-ic name="trash" />Remove from team
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    @endpush
</x-layouts.employer>
