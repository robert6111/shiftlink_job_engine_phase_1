@php
    use App\Enums\UserStatus;
    $self = $user->id === auth()->id();
@endphp
<x-layouts.admin :title="$user->name" active="users"
    :crumbs="['Admin Portal', 'User Management', $user->name]" search="Search users">

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>{{ $user->name }}</h1>
                <span class="badge {{ $user->status->badge() }} badge-lg">{{ $user->status->label() }}</span>
                <span class="badge {{ $user->role->badge() }} badge-lg">{{ $user->role->label() }}</span>
            </div>
            <p class="psub">Account #{{ $user->id }} &middot; joined {{ $user->created_at->format('j F Y') }} &middot; last signed in {{ $user->last_login_at?->format('j M Y, H:i') ?? 'never' }}</p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.users.index') }}"><x-ic name="chevleft" />Back to users</a>
            @if($self)
                <span class="badge b-neutral badge-lg"><x-ic name="info" />This is your own account</span>
            @elseif($user->status === UserStatus::Active)
                <button class="btn btn-outline" type="button" data-open="suspend-user"><x-ic name="pause" />Suspend</button>
                <button class="btn btn-danger" type="button" data-open="block-user"><x-ic name="ban" />Block</button>
            @else
                <button class="btn btn-primary" type="button" data-open="reinstate-user"><x-ic name="check" />Reinstate</button>
                @if($user->status === UserStatus::Suspended)
                    <button class="btn btn-danger" type="button" data-open="block-user"><x-ic name="ban" />Block</button>
                @endif
            @endif
        </div>
    </div>

    @if($user->status !== UserStatus::Active)
        <div class="alert {{ $user->status === UserStatus::Blocked ? 'a-err' : 'a-warn' }} mb20"><x-ic name="ban" />
            <div>
                <span class="at">This account cannot sign in</span>
                Marked {{ strtolower($user->status->label()) }} {{ $user->suspended_at?->diffForHumans() }}
                @if($user->suspendedBy) by {{ $user->suspendedBy->name }} @endif.
                @if($user->suspension_reason)<br>Reason: {{ $user->suspension_reason }}@endif
            </div>
        </div>
    @endif

    <div class="cols" style="grid-template-columns:1fr 340px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Account</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Full name</dt><dd>{{ $user->name }}</dd>
                        <dt>Email</dt><dd>{{ $user->email }} @if($user->email_verified_at)<span class="badge b-ok">Verified</span>@else<span class="badge b-warn">Unverified</span>@endif</dd>
                        <dt>Phone</dt><dd class="tzs">{{ \App\Support\Phone::format($user->phone) }} @if($user->phone_verified_at)<span class="badge b-ok">Verified</span>@else<span class="badge b-neutral">Not verified</span>@endif</dd>
                        <dt>Role</dt><dd>{{ $user->role->label() }}</dd>
                        <dt>Created</dt><dd>{{ $user->created_at->format('j F Y, H:i') }}</dd>
                        <dt>Last sign-in</dt><dd>{{ $user->last_login_at?->format('j F Y, H:i') ?? 'Never signed in' }}</dd>
                    </dl>
                    <div class="alert a-neutral mt16"><x-ic name="lock" />
                        <div class="fs12-5 lh15">
                            Passwords are stored only as a hash and can never be read or shown here. If this person cannot sign in, they use the password reset flow themselves.
                        </div>
                    </div>
                </div>
            </div>

            @if($user->isWorker() && $user->workerProfile)
                <div class="card">
                    <div class="card-head">
                        <h3>Worker profile</h3>
                        <a class="btn btn-sm btn-outline" href="{{ route('admin.verifications.show', $user->workerProfile) }}">Verification record</a>
                    </div>
                    <div class="card-body">
                        <dl class="dl">
                            <dt>Location</dt><dd>{{ $user->workerProfile->location?->name ?? 'Not set' }}</dd>
                            <dt>Travel radius</dt><dd>{{ $user->workerProfile->max_travel_km ? $user->workerProfile->max_travel_km.' km' : 'Not set' }}</dd>
                            <dt>Experience</dt><dd>{{ $user->workerProfile->total_experience_months ? $user->workerProfile->experienceYears().' years' : 'Not recorded' }}</dd>
                            <dt>Verification</dt><dd><span class="badge {{ $user->workerProfile->verification_status->badge() }}">{{ $user->workerProfile->verification_status->label() }}</span></dd>
                            <dt>Ready for matching</dt>
                            <dd>
                                @php($missing = $user->workerProfile->missingProfileRequirements())
                                @if($missing === [])
                                    <span class="badge b-ok"><x-ic name="check" />Yes</span>
                                @else
                                    <span class="badge b-warn">Not yet</span>
                                    <span class="c-3 fs12">{{ implode('; ', $missing) }}</span>
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            @endif

            @if($user->isEmployer() && $user->currentEmployer())
                <div class="card">
                    <div class="card-head">
                        <h3>Company membership</h3>
                        <a class="btn btn-sm btn-outline" href="{{ route('admin.employers.show', $user->currentEmployer()) }}">Company record</a>
                    </div>
                    <div class="card-body">
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Company</th><th>Team role</th><th>Status</th><th>Joined</th></tr></thead>
                                <tbody>
                                    @foreach($user->teamMemberships as $membership)
                                        <tr>
                                            <td>{{ $membership->employer->name }}</td>
                                            <td><span class="badge b-neutral">{{ $membership->role->label() }}</span></td>
                                            <td><span class="badge {{ $membership->employer->status->badge() }}">{{ $membership->employer->status->label() }}</span></td>
                                            <td class="tzs">{{ $membership->created_at->format('j M Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head">
                    <h3>Recent activity</h3>
                    <span class="fs12-5 c-3">Last {{ $activity->count() }} audit entries</span>
                </div>
                <div class="card-body">
                    @if($activity->isEmpty())
                        <p class="fs13 c-3">Nothing has been recorded against this account yet.</p>
                    @else
                        <ul class="tl">
                            @foreach($activity as $entry)
                                <li class="{{ $loop->index > 4 ? 'mut' : '' }}">
                                    <div class="tt">{{ $entry->summary ?? \App\Enums\AuditAction::label($entry->action) }}</div>
                                    <div class="tm">{{ $entry->created_at->format('j M Y, H:i') }} &middot; {{ $entry->user_id === $user->id ? 'by this account' : 'by '.($entry->user?->name ?? 'system') }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-body t-c">
                    <span class="av av-xl av-{{ $user->avatarTone() }}" style="margin:0 auto 12px">{{ $user->initials() }}</span>
                    <div class="fs15 fw65">{{ $user->name }}</div>
                    <div class="fs12-5 c-3 mt2">{{ $user->role->label() }}</div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>At a glance</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        @foreach($stats as $label => $value)
                            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>
            </div>

            <div class="alert a-info"><x-ic name="info" />
                <div class="fs12-5 lh15">
                    Accounts are not deleted. Bookings, attendance records and earnings are transactional history and must remain intact for the people on both sides of them.
                </div>
            </div>

        </div>
    </div>

    @push('dialogs')
        @unless($self)
            <div class="scrim" id="suspend-user" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ UserStatus::Suspended->value }}">
                        <div class="modal-head">
                            <div><h3>Suspend this account?</h3><div class="ms">{{ $user->name }} &middot; {{ $user->email }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-warn mb16"><x-ic name="alert" />
                                <div>
                                    <span class="at">What suspension does</span>
                                    The person is signed out and cannot sign in again. Existing bookings, attendance and earnings are untouched, and the account can be reinstated at any time.
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="suspend-reason">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="suspend-reason" name="reason" style="min-height:76px" maxlength="500" required
                                          placeholder="Recorded in the audit log and shown to the person if they try to sign in."></textarea>
                                <span class="hint">Be specific. This is the record of why the restriction was applied.</span>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-danger-solid" type="submit"><x-ic name="pause" />Suspend account</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="scrim" id="block-user" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ UserStatus::Blocked->value }}">
                        <div class="modal-head">
                            <div><h3>Block this account?</h3><div class="ms">{{ $user->name }} &middot; {{ $user->email }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-err mb16"><x-ic name="ban" />
                                <div>
                                    <span class="at">Blocking is the strongest restriction</span>
                                    Use it for serious or repeated breaches. As with suspension the account is retained, because its history belongs to other people too.
                                </div>
                            </div>
                            <div class="field">
                                <label class="label" for="block-reason">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="block-reason" name="reason" style="min-height:76px" maxlength="500" required></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-danger-solid" type="submit"><x-ic name="ban" />Block account</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="scrim" id="reinstate-user" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.users.status', $user) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ UserStatus::Active->value }}">
                        <div class="modal-head">
                            <div><h3>Reinstate this account?</h3><div class="ms">{{ $user->name }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-ok mb16"><x-ic name="checkc" />
                                <div>The person can sign in again immediately. The reason recorded for the original restriction stays in the audit log.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="reinstate-reason">Note <span class="c-3 fw5">(optional)</span></label>
                                <textarea class="textarea" id="reinstate-reason" name="reason" style="min-height:60px" maxlength="500"></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit"><x-ic name="check" />Reinstate account</button>
                        </div>
                    </form>
                </div>
            </div>
        @endunless
    @endpush
</x-layouts.admin>
