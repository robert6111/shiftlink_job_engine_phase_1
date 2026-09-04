@php
    use App\Enums\DocumentStatus;
    use App\Enums\VerificationStatus;
    $primary = $documents->first(fn ($d) => $d->type->isIdentity()) ?? $documents->first();
    $waiting = $profile->verification_submitted_at?->diffInDays(now()) ?? 0;
    $rejectionReasons = [
        'Document image is not readable',
        'Name does not match the profile',
        'Document has expired',
        'Part of the document is cut off',
        'Wrong document type submitted',
        'Suspected altered or duplicate document',
    ];
@endphp
<x-layouts.admin :title="'Verification — '.$profile->user->name" active="verifications"
    :crumbs="['Admin Portal', 'Worker Verifications', $profile->user->name]" search="Search workers">

    @push('head')
        <style>
            .docview{background:#20303F;border-radius:var(--r);min-height:220px;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden;padding:28px}
            .docview .placeholder{text-align:center;color:rgba(255,255,255,.72)}
            .docview .placeholder svg{width:34px;height:34px;margin:0 auto 10px}
            .chk{display:flex;align-items:flex-start;gap:10px;padding:9px 0;border-bottom:1px solid var(--line-2);font-size:13px;color:var(--ink-2)}
            .chk:last-child{border-bottom:0}
            @media (max-width:1000px){.cols{grid-template-columns:1fr !important}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>{{ $profile->user->name }}</h1>
                <span class="badge {{ $profile->verification_status->badge() }} badge-lg">
                    <x-ic :name="$profile->isVerified() ? 'shieldcheck' : 'clock'" />{{ $profile->verification_status->label() }}
                </span>
                @if($profile->verification_status === VerificationStatus::Pending && $waiting >= 2)
                    <span class="badge b-err badge-lg">Waiting {{ $profile->verification_submitted_at->diffForHumans(null, true) }}</span>
                @endif
            </div>
            <p class="psub">
                WRK-{{ str_pad($profile->id, 5, '0', STR_PAD_LEFT) }} &middot;
                {{ $profile->verification_submitted_at ? 'Submitted '.$profile->verification_submitted_at->format('j F Y, H:i') : 'Not submitted' }} &middot;
                {{ $profile->location?->name ?? 'No city set' }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.verifications.index') }}"><x-ic name="chevleft" />Back to queue</a>
            @if($profile->verification_status !== VerificationStatus::Verified)
                <button class="btn btn-danger" type="button" data-open="reject-verification"><x-ic name="x" />Reject</button>
                <button class="btn btn-outline" type="button" data-open="request-correction"><x-ic name="refresh" />Request Correction</button>
                <button class="btn btn-primary" type="button" data-open="approve-verification"><x-ic name="check" />Approve Verification</button>
            @endif
        </div>
    </div>

    <div class="cols" style="grid-template-columns:1fr 380px">

        <div class="fc g16">

            @if($primary)
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h3>Submitted document</h3>
                            <div class="sub">
                                {{ $primary->displayName() }} &middot; uploaded {{ $primary->created_at->format('j M Y, H:i') }} &middot;
                                {{ strtoupper(pathinfo($primary->original_name, PATHINFO_EXTENSION)) }}, {{ $primary->sizeForHumans() }}
                            </div>
                        </div>
                        <div class="f g8">
                            <a class="btn btn-sm btn-outline" href="{{ route('admin.documents.download', $primary) }}"><x-ic name="download" />Open document</a>
                            <span class="badge b-neutral"><x-ic name="lock" />Access logged</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="docview">
                            <div class="placeholder">
                                <span style="display:flex;justify-content:center"><x-ic name="filetext" /></span>
                                <div class="fs13 fw6">Secure document viewer</div>
                                <div class="fs12" style="color:rgba(255,255,255,.5);margin-top:4px">
                                    The file is streamed from private storage through an authorised download and is never cached publicly.
                                </div>
                                <a class="btn btn-sm btn-primary mt16" href="{{ route('admin.documents.download', $primary) }}"><x-ic name="download" />Open securely</a>
                            </div>
                        </div>
                        <div class="grid-3 mt16">
                            <div class="bdr p12">
                                <div class="fs11 fw7 c-3" style="letter-spacing:.05em">DOCUMENT TYPE</div>
                                <div class="fs13-5 fw65 mt4">{{ $primary->type->label() }}</div>
                            </div>
                            <div class="bdr p12">
                                <div class="fs11 fw7 c-3" style="letter-spacing:.05em">DOCUMENT NUMBER</div>
                                <div class="fs13-5 fw65 mt4">{{ $primary->masked_reference ?? 'Not supplied' }}</div>
                            </div>
                            <div class="bdr p12">
                                <div class="fs11 fw7 c-3" style="letter-spacing:.05em">EXPIRY</div>
                                <div class="fs13-5 fw65 mt4">{{ $primary->expires_on?->format('j M Y') ?? 'Not stated' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="empty">
                        <span class="ei"><x-ic name="filetext" /></span>
                        <h4>No documents uploaded</h4>
                        <p>This worker has not uploaded any identity documents yet, so there is nothing to review.</p>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head"><h3>Review checklist</h3><span class="fs12-5 c-3">Confirm before approving</span></div>
                <div class="card-body">
                    <label class="chk"><input type="checkbox" style="width:16px;height:16px" form="approve-form" name="checklist[legible]" value="1">Document is legible and not cropped</label>
                    <label class="chk"><input type="checkbox" style="width:16px;height:16px" form="approve-form" name="checklist[name]" value="1">Name on the document matches the profile name</label>
                    <label class="chk"><input type="checkbox" style="width:16px;height:16px" form="approve-form" name="checklist[dob]" value="1">Date of birth matches the profile{{ $profile->date_of_birth ? ' ('.$profile->date_of_birth->format('j F Y').')' : '' }}</label>
                    <label class="chk"><input type="checkbox" style="width:16px;height:16px" form="approve-form" name="checklist[valid]" value="1">Document is within its validity period</label>
                    <label class="chk"><input type="checkbox" style="width:16px;height:16px" form="approve-form" name="checklist[type]" value="1">Correct document type for identity verification</label>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>All documents on this account</h3><span class="badge b-neutral">{{ $documents->count() }}</span></div>
                @if($documents->isEmpty())
                    <div class="card-body fs13 c-3">No documents uploaded.</div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Document</th><th>Submitted</th><th>Reviewed by</th><th>Reviewed on</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach($documents as $document)
                                    <tr>
                                        <td class="strong">{{ $document->displayName() }}</td>
                                        <td class="tzs">{{ $document->created_at->format('j M Y') }}</td>
                                        <td class="{{ $document->reviewer ? '' : 'c-3' }}">{{ $document->reviewer?->name ?? '—' }}</td>
                                        <td class="tzs {{ $document->reviewed_at ? '' : 'c-3' }}">{{ $document->reviewed_at?->format('j M Y') ?? '—' }}</td>
                                        <td><span class="badge {{ $document->status->badge() }}">{{ $document->status->label() }}</span></td>
                                        <td class="t-r">
                                            <div class="f g6 je">
                                                <a class="row-link" href="{{ route('admin.documents.download', $document) }}">Open</a>
                                                <button class="row-link" type="button" data-open="doc-{{ $document->id }}"
                                                        style="background:none;border:0;cursor:pointer;font-family:inherit">Review</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head"><h3>Audit trail for this worker</h3></div>
                <div class="card-body">
                    @if($history->isEmpty())
                        <p class="fs13 c-3">No recorded actions yet.</p>
                    @else
                        <ul class="tl">
                            @foreach($history as $entry)
                                <li class="{{ $loop->index > 2 ? 'mut' : '' }}">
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
                <div class="card-head"><h3>Worker profile</h3></div>
                <div class="card-body">
                    <div class="f ac g12 mb14">
                        <span class="av av-lg av-{{ $profile->user->avatarTone() }}">{{ $profile->user->initials() }}</span>
                        <div>
                            <div class="fs15 fw65">{{ $profile->user->name }}</div>
                            <div class="fs12-5 c-3 mt2">Joined {{ $profile->user->created_at->format('j F Y') }}</div>
                        </div>
                    </div>
                    <dl class="dl tight">
                        <dt>Phone</dt><dd>{{ \App\Support\Phone::format($profile->user->phone) }} {!! $profile->user->phone_verified_at ? '<span class="badge b-ok">Verified</span>' : '<span class="badge b-neutral">Unverified</span>' !!}</dd>
                        <dt>Email</dt><dd>{{ $profile->user->email ?? 'Not supplied' }}</dd>
                        <dt>Date of birth</dt><dd>{{ $profile->date_of_birth?->format('j F Y') ?? 'Not supplied' }}</dd>
                        <dt>City</dt><dd>{{ $profile->location?->name ?? 'Not set' }}</dd>
                        <dt>Area</dt><dd>{{ $profile->area ?: 'Not set' }}</dd>
                        <dt>Skills</dt><dd>{{ $profile->skills->count() }} recorded</dd>
                        <dt>Experience</dt><dd>{{ round($profile->total_experience_months / 12, 1) }} years</dd>
                        <dt>Availability</dt><dd>{{ $profile->availabilities->count() }} blocks</dd>
                        <dt>Shifts completed</dt><dd>{{ $profile->shifts_completed }}</dd>
                        <dt>Rating</dt><dd>{{ $profile->rating_count ? number_format((float) $profile->rating_average, 1).' from '.$profile->rating_count : 'No ratings' }}</dd>
                    </dl>
                </div>
            </div>

            @if($profile->verification_notes)
                <div class="alert a-warn"><x-ic name="info" />
                    <div><span class="at">Previous decision note</span>{{ $profile->verification_notes }}</div>
                </div>
            @endif

            <div class="alert a-neutral"><x-ic name="lock" />
                <div class="fs12-5 lh15">
                    Opening a document is recorded in the audit log with your name. Employers never see the file or the document number — only the verification status.
                </div>
            </div>

        </div>
    </div>

    @if($profile->verification_status !== VerificationStatus::Verified)
        @push('dialogs')
            <div class="scrim" id="approve-verification" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.verifications.decide', $profile) }}" id="approve-form">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <div class="modal-head">
                            <div>
                                <h3>Approve this verification?</h3>
                                <div class="ms">{{ $profile->user->name }} &middot; WRK-{{ str_pad($profile->id, 5, '0', STR_PAD_LEFT) }}</div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-ok mb16"><x-ic name="shieldcheck" />
                                <div>The worker is marked verified, their pending documents are approved with them, and their match scores are recalculated because documents are a matching factor.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="approve-reason">Reviewer note <span class="c-3 fw5">(optional)</span></label>
                                <textarea class="textarea" id="approve-reason" name="reason" style="min-height:60px" maxlength="1000"></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit"><x-ic name="check" />Approve verification</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Approved "Reject verification" modal --}}
            <div class="scrim" id="reject-verification" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.verifications.decide', $profile) }}">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <div class="modal-head">
                            <div>
                                <h3>Reject this verification?</h3>
                                <div class="ms">
                                    {{ $profile->user->name }} &middot; WRK-{{ str_pad($profile->id, 5, '0', STR_PAD_LEFT) }}
                                    @if($primary) &middot; {{ $primary->displayName() }} submitted {{ $primary->created_at->format('j F Y') }} @endif
                                </div>
                            </div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-err mb16"><x-ic name="alert" />
                                <div>The worker will not be matched to shifts that require a verified identity until an acceptable document is submitted and approved. They receive the reason you give below.</div>
                            </div>
                            <div class="field mb16">
                                <label class="label" for="reject-reason">Rejection reason <span class="req">*</span></label>
                                <select class="select" id="reject-reason" name="reason" required>
                                    @foreach($rejectionReasons as $reason)
                                        <option value="{{ $reason }}">{{ $reason }}</option>
                                    @endforeach
                                </select>
                                <span class="hint">Shown to the worker in the app and in their notification.</span>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-danger-solid" type="submit"><x-ic name="x" />Reject verification</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="scrim" id="request-correction" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.verifications.decide', $profile) }}">
                        @csrf
                        <input type="hidden" name="decision" value="request_correction">
                        <div class="modal-head">
                            <div><h3>Request a correction</h3><div class="ms">{{ $profile->user->name }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-warn mb16"><x-ic name="refresh" />
                                <div>The worker is asked to submit a replacement document. Their verification returns to "Not submitted" so they can upload again.</div>
                            </div>
                            <div class="field">
                                <label class="label" for="correction-reason">What should the worker correct? <span class="req">*</span></label>
                                <textarea class="textarea" id="correction-reason" name="reason" style="min-height:76px" maxlength="1000" required
                                          placeholder="e.g. The photograph of your NIDA card is blurred and the number cannot be read. Please upload a clear, well-lit photograph showing the whole card."></textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-navy" type="submit"><x-ic name="send" />Send correction request</button>
                        </div>
                    </form>
                </div>
            </div>
        @endpush
    @endif

    @push('dialogs')
        @foreach($documents as $document)
            <div class="scrim" id="doc-{{ $document->id }}" role="dialog" aria-modal="true">
                <div class="modal">
                    <form method="POST" action="{{ route('admin.documents.review', $document) }}">
                        @csrf
                        <div class="modal-head">
                            <div><h3>Review {{ $document->displayName() }}</h3><div class="ms">Uploaded {{ $document->created_at->format('j F Y') }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body fc g14">
                            <div class="field">
                                <label class="label" for="doc-status-{{ $document->id }}">Decision <span class="req">*</span></label>
                                <select class="select" id="doc-status-{{ $document->id }}" name="status" required>
                                    @foreach($statuses as $case)
                                        <option value="{{ $case->value }}" @selected($document->status === $case)>{{ $case->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label class="label" for="doc-notes-{{ $document->id }}">Note</label>
                                <textarea class="textarea" id="doc-notes-{{ $document->id }}" name="notes" style="min-height:60px" maxlength="1000">{{ $document->review_notes }}</textarea>
                            </div>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit">Record decision</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endpush
</x-layouts.admin>
