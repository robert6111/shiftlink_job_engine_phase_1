@php
    use App\Enums\UserStatus;
    $activeAdmins = $admins->where('status', UserStatus::Active)->count();
@endphp
<x-layouts.admin title="Administrator Accounts" active="adminusers"
    :crumbs="['Admin Portal', 'Administrator Accounts']" search="Search administrators">

    <div class="page-head">
        <div>
            <h1>Administrator accounts</h1>
            <p class="psub">Who can approve companies, verify workers, moderate requests and resolve disputes. Every action these accounts take is written to the audit log against their name.</p>
        </div>
        <div class="page-act">
            <button class="btn btn-primary" type="button" data-open="add-admin"><x-ic name="plus" />Add administrator</button>
        </div>
    </div>

    @if(session('status') && str_contains(session('status'), 'Temporary password'))
        <div class="alert a-warn mb20"><x-ic name="key" />
            <div>
                <span class="at">Copy this password now — it is shown once and never again</span>
                <code style="font-size:13px">{{ Str::after(session('status'), 'shown once: ') }}</code><br>
                Only a hash is stored. Ask the new administrator to change it on their first sign-in.
            </div>
        </div>
    @endif

    <div class="cols" style="grid-template-columns:1fr 340px">

        <div class="card">
            <div class="card-head">
                <h3>Administrators</h3>
                <span class="fs12-5 c-3">{{ $activeAdmins }} active of {{ $admins->count() }}</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Name</th><th>Email</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach($admins as $admin)
                            <tr>
                                <td>
                                    <div class="who">
                                        <span class="av av-sm av-{{ $admin->avatarTone() }}">{{ $admin->initials() }}</span>
                                        <span>
                                            <span class="nm">{{ $admin->name }}</span>
                                            <span class="mt">Joined {{ $admin->created_at->format('j M Y') }}@if($admin->id === auth()->id()) &middot; you @endif</span>
                                        </span>
                                    </div>
                                </td>
                                <td>{{ $admin->email }}</td>
                                <td class="tzs">{{ $admin->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td><span class="badge {{ $admin->status->badge() }}">{{ $admin->status->label() }}</span></td>
                                <td class="t-r">
                                    <button class="btn btn-sm btn-outline" type="button" data-open="edit-admin-{{ $admin->id }}">Edit</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-foot">
                <span class="fs12-5 c-3">At least one administrator must stay active. The platform refuses a change that would leave none.</span>
            </div>
        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Recent administrator activity</h3></div>
                <div class="card-body">
                    @if($activity->isEmpty())
                        <p class="fs13 c-3">No administrator actions have been recorded yet.</p>
                    @else
                        <ul class="tl">
                            @foreach($activity as $entry)
                                <li class="{{ $loop->index > 4 ? 'mut' : '' }}">
                                    <div class="tt">{{ $entry->summary ?? \App\Enums\AuditAction::label($entry->action) }}</div>
                                    <div class="tm">{{ $entry->created_at->diffForHumans() }} &middot; {{ $entry->user?->name }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <a class="btn btn-outline btn-block mt12" href="{{ route('admin.audit.index') }}"><x-ic name="logs" />Full audit log</a>
                </div>
            </div>

            <div class="alert a-info"><x-ic name="shield" />
                <div class="fs12-5 lh15">
                    Administrator accounts are not deleted. An administrator who leaves is made inactive so the record of what they did stays attached to a real name.
                </div>
            </div>

        </div>
    </div>

    @push('dialogs')
        <div class="scrim" id="add-admin" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('admin.admin-users.store') }}">
                    @csrf
                    <div class="modal-head">
                        <div><h3>Add an administrator</h3><div class="ms">This account will be able to approve, reject and suspend</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="field">
                            <label class="label" for="admin-name">Full name <span class="req">*</span></label>
                            <input class="input @error('name') is-error @enderror" id="admin-name" name="name" value="{{ old('name') }}" maxlength="120" required>
                            @error('name')<span class="err-msg">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label class="label" for="admin-email">Email <span class="req">*</span></label>
                            <input class="input @error('email') is-error @enderror" id="admin-email" name="email" type="email" value="{{ old('email') }}" maxlength="190" required>
                            @error('email')<span class="err-msg">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label class="label" for="admin-phone">Phone <span class="c-3 fw5">(optional)</span></label>
                            <input class="input @error('phone') is-error @enderror" id="admin-phone" name="phone" value="{{ old('phone') }}" placeholder="+255 7XX XXX XXX" maxlength="20">
                            @error('phone')<span class="err-msg">{{ $message }}</span>@enderror
                        </div>
                        <div class="alert a-warn"><x-ic name="key" />
                            <div class="fs12-5 lh15">
                                A strong password is generated and shown to you once on the next screen. Only its hash is stored, so it cannot be retrieved afterwards.
                            </div>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-primary" type="submit"><x-ic name="plus" />Create administrator</button>
                    </div>
                </form>
            </div>
        </div>

        @foreach($admins as $admin)
            <div class="scrim" id="edit-admin-{{ $admin->id }}" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.admin-users.update', $admin) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-head">
                            <div><h3>Edit administrator</h3><div class="ms">{{ $admin->email }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="field">
                                <label class="label" for="edit-name-{{ $admin->id }}">Full name <span class="req">*</span></label>
                                <input class="input" id="edit-name-{{ $admin->id }}" name="name" value="{{ $admin->name }}" maxlength="120" required>
                            </div>
                            <div class="field">
                                <label class="label" for="edit-status-{{ $admin->id }}">Status</label>
                                <select class="select" id="edit-status-{{ $admin->id }}" name="status" @disabled($admin->id === auth()->id())>
                                    @foreach($statuses as $value => $label)
                                        <option value="{{ $value }}" @selected($admin->status->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if($admin->id === auth()->id())
                                    <span class="hint">You cannot change the status of your own account.</span>
                                    <input type="hidden" name="status" value="{{ $admin->status->value }}">
                                @endif
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit"><x-ic name="check" />Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endpush
</x-layouts.admin>
