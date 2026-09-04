@php
    use App\Enums\EmployerStatus;
    $allChecks = collect($autoChecks)->filter()->count();
@endphp
<x-layouts.admin :title="'Employer — '.$employer->name" active="employers"
    :crumbs="['Admin Portal', 'Employer Approvals', $employer->name]" search="Search companies">

    @push('head')
        <style>
            .chk{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid var(--line-2);font-size:13px;color:var(--ink-2)}
            .chk:last-child{border-bottom:0}
            .chk .auto{margin-left:auto;flex:none}
            @media (max-width:1000px){.cols{grid-template-columns:1fr !important}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>{{ $employer->name }}</h1>
                <span class="badge {{ $employer->status->badge() }} badge-lg"><x-ic name="building" />{{ $employer->status->label() }}</span>
            </div>
            <p class="psub">
                Registered {{ $employer->created_at->format('j F Y') }} &middot;
                {{ $employer->location?->name ?? 'No city' }} &middot;
                {{ $employer->staffing_requests_count }} staffing {{ Str::plural('request', $employer->staffing_requests_count) }} &middot;
                {{ $employer->bookings_count }} {{ Str::plural('booking', $employer->bookings_count) }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.employers.index') }}"><x-ic name="chevleft" />Back to queue</a>
            @if($employer->status !== EmployerStatus::Approved)
                <button class="btn btn-danger" type="button" data-open="reject-employer"><x-ic name="x" />Reject</button>
                <button class="btn btn-outline" type="button" data-open="correct-employer"><x-ic name="refresh" />Request Correction</button>
                <button class="btn btn-primary" type="button" data-open="approve-employer"><x-ic name="check" />Approve Company</button>
            @else
                <button class="btn btn-outline" type="button" data-open="suspend-employer" style="color:var(--err-fg);border-color:var(--err-bd)">
                    <x-ic name="ban" />Suspend company
                </button>
            @endif
        </div>
    </div>

    <div class="cols" style="grid-template-columns:1fr 380px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Approval checklist</h3><span class="fs12-5 c-3">{{ $allChecks }} of {{ count($checklist) }} automatically satisfied</span></div>
                <div class="card-body">
                    @foreach($checklist as $key => $label)
                        <label class="chk">
                            <input type="checkbox" style="width:16px;height:16px" form="approve-employer-form"
                                   name="checklist[{{ $key }}]" value="1" @checked($autoChecks[$key] ?? false)>
                            {{ $label }}
                            <span class="auto">
                                @if($autoChecks[$key] ?? false)
                                    <span class="badge b-ok"><x-ic name="check" />Present</span>
                                @else
                                    <span class="badge b-warn"><x-ic name="alert" />Missing</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Company details</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Registered name</dt><dd>{{ $employer->name }}</dd>
                        <dt>Trading name</dt><dd>{{ $employer->trading_name ?: '—' }}</dd>
                        <dt>Registration number</dt><dd>{{ $employer->registration_number ?: 'Not supplied' }}</dd>
                        <dt>TIN</dt><dd>{{ $employer->tin ?: 'Not supplied' }}</dd>
                        <dt>Industry</dt><dd>{{ $employer->category?->name ?? '—' }}</dd>
                        <dt>Company size</dt><dd>{{ $employer->company_size ?: '—' }}</dd>
                        <dt>Established</dt><dd>{{ $employer->established_year ?: '—' }}</dd>
                        <dt>Website</dt><dd>{{ $employer->website ?: '—' }}</dd>
                        <dt>City</dt><dd>{{ $employer->location?->name ?? '—' }}</dd>
                        <dt>Address</dt><dd>{{ $employer->address ?: 'Not supplied' }}</dd>
                        <dt>Flexible work only</dt>
                        <dd>
                            @if($employer->flexible_work_only_confirmed)
                                <span class="badge b-ok"><x-ic name="check" />Confirmed at registration</span>
                            @else
                                <span class="badge b-err">Not confirmed</span>
                            @endif
                        </dd>
                    </dl>
                    @if($employer->about)
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb6">Company description</div>
                            <p class="fs13 lh16 c-2">{{ $employer->about }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Business documents</h3><span class="badge b-neutral">{{ $employer->documents->count() }}</span></div>
                @if($employer->documents->isEmpty())
                    <div class="card-body fs13 c-3">No business documents have been uploaded yet.</div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Document</th><th>Uploaded by</th><th>Uploaded</th><th>Size</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($employer->documents as $document)
                                    <tr>
                                        <td class="strong">{{ $document->typeLabel() }}</td>
                                        <td>{{ $document->uploader?->name }}</td>
                                        <td class="tzs">{{ $document->created_at->format('j M Y') }}</td>
                                        <td>{{ $document->sizeForHumans() }}</td>
                                        <td><span class="badge {{ $document->status->badge() }}">{{ $document->status->label() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head"><h3>Branches</h3><span class="badge b-neutral">{{ $employer->branches->count() }}</span></div>
                @if($employer->branches->isEmpty())
                    <div class="card-body fs13 c-3">No branches recorded.</div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Branch</th><th>Location</th><th>Contact</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($employer->branches as $branch)
                                    <tr>
                                        <td class="strong">{{ $branch->name }}</td>
                                        <td>{{ $branch->area ? $branch->area.', ' : '' }}{{ $branch->location?->name }}</td>
                                        <td>{{ $branch->contact_phone ?: '—' }}</td>
                                        <td><span class="badge {{ $branch->is_active ? 'b-ok' : 'b-neutral' }}">{{ $branch->is_active ? 'Active' : 'Inactive' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head"><h3>Decision history</h3></div>
                <div class="card-body">
                    @if($employer->verifications->isEmpty() && $history->isEmpty())
                        <p class="fs13 c-3">No decisions recorded yet.</p>
                    @else
                        <ul class="tl">
                            @foreach($employer->verifications as $verification)
                                <li>
                                    <div class="tt">{{ ucfirst(str_replace('_', ' ', $verification->decision)) }}{{ $verification->notes ? ' — '.$verification->notes : '' }}</div>
                                    <div class="tm">{{ $verification->created_at->format('j M Y, H:i') }} &middot; {{ $verification->reviewer?->name ?? 'System' }}</div>
                                </li>
                            @endforeach
                            @foreach($history as $entry)
                                <li class="mut">
                                    <div class="tt">{{ $entry->summary ?? \App\Enums\AuditAction::label($entry->action) }}</div>
                                    <div class="tm">{{ $entry->created_at->format('j M Y, H:i') }} &middot; {{ $entry->user?->name ?? 'System' }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Contact person</h3></div>
                <div class="card-body">
                    <div class="f ac g12 mb14">
                        <span class="av av-lg av-{{ $employer->owner?->avatarTone() ?? 1 }}">{{ $employer->owner?->initials() ?? '—' }}</span>
                        <div>
                            <div class="fs15 fw65">{{ $employer->contact_person_name }}</div>
                            <div class="fs12-5 c-3 mt2">{{ $employer->contact_person_role ?: 'Role not stated' }}</div>
                        </div>
                    </div>
                    <dl class="dl tight">
                        <dt>Email</dt><dd>{{ $employer->contact_person_email }}</dd>
                        <dt>Phone</dt><dd>{{ \App\Support\Phone::format($employer->contact_person_phone) }}</dd>
                        <dt>Account</dt>
                        <dd>{!! $employer->owner?->email_verified_at ? '<span class="badge b-ok">Email verified</span>' : '<span class="badge b-neutral">Email unverified</span>' !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Team</h3><span class="badge b-neutral">{{ $employer->teamMembers->count() }}</span></div>
                <div>
                    @foreach($employer->teamMembers as $member)
                        <div class="list-item">
                            <span class="av av-sm av-{{ $member->user->avatarTone() }}">{{ $member->user->initials() }}</span>
                            <div class="li-main">
                                <div class="li-t">{{ $member->user->name }}</div>
                                <div class="li-s">{{ $member->user->email }}</div>
                            </div>
                            <div class="li-r"><span class="badge b-neutral">{{ $member->role->label() }}</span></div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($employer->review_notes)
                <div class="alert a-warn"><x-ic name="info" />
                    <div><span class="at">Last decision note</span>{{ $employer->review_notes }}</div>
                </div>
            @endif

            <div class="alert a-neutral"><x-ic name="ban" />
                <div class="fs12-5 lh15">
                    Approving a company lets it publish staffing requests. Flexible work only: any request describing permanent employment is caught separately in request moderation.
                </div>
            </div>

        </div>
    </div>

    @push('dialogs')
        @if($employer->status !== EmployerStatus::Approved)
            <div class="scrim" id="approve-employer" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.employers.decide', $employer) }}" id="approve-employer-form">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <div class="modal-head">
                            <div><h3>Approve {{ $employer->name }}?</h3><div class="ms">The company can then publish staffing requests and book workers</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-ok mb16"><x-ic name="shieldcheck" />
                                <div>Pending business documents are approved with the company. The decision, your name and the time are written to the audit log, and the company is notified.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="approve-employer-notes">Note <span class="c-3 fw5">(optional)</span></label>
                                <textarea class="textarea" id="approve-employer-notes" name="notes" style="min-height:60px" maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit"><x-ic name="check" />Approve company</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="scrim" id="reject-employer" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.employers.decide', $employer) }}">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <div class="modal-head">
                            <div><h3>Reject {{ $employer->name }}?</h3><div class="ms">The company cannot publish staffing requests</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-err mb16"><x-ic name="alert" />
                                <div>The company is notified with the reason you give. Existing bookings are not cancelled automatically.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="reject-employer-notes">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="reject-employer-notes" name="notes" style="min-height:76px" maxlength="1000" required></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-danger-solid" type="submit"><x-ic name="x" />Reject company</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="scrim" id="correct-employer" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.employers.decide', $employer) }}">
                        @csrf
                        <input type="hidden" name="decision" value="request_correction">
                        <div class="modal-head">
                            <div><h3>Request a correction</h3><div class="ms">{{ $employer->name }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="field">
                                <label class="label" for="correct-employer-notes">What should the company correct? <span class="req">*</span></label>
                                <textarea class="textarea" id="correct-employer-notes" name="notes" style="min-height:76px" maxlength="1000" required
                                          placeholder="e.g. Upload a legible copy of the business registration certificate."></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-navy" type="submit"><x-ic name="send" />Send correction request</button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div class="scrim" id="suspend-employer" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.employers.decide', $employer) }}">
                        @csrf
                        <input type="hidden" name="decision" value="suspend">
                        <div class="modal-head">
                            <div><h3>Suspend {{ $employer->name }}?</h3><div class="ms">The company loses the ability to publish requests and book workers</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-err mb16"><x-ic name="alert" />
                                <div>Existing bookings and attendance records are kept. The company is notified with the reason.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="suspend-employer-notes">Reason <span class="req">*</span></label>
                                <textarea class="textarea" id="suspend-employer-notes" name="notes" style="min-height:76px" maxlength="1000" required></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-danger-solid" type="submit"><x-ic name="ban" />Suspend company</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endpush
</x-layouts.admin>
