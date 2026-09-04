@php
    use App\Enums\ComplaintStatus;
    $kindLabels = [
        \App\Models\ComplaintUpdate::KIND_NOTE => ['Note', 'b-neutral'],
        \App\Models\ComplaintUpdate::KIND_STATUS => ['Case updated', 'b-info'],
        \App\Models\ComplaintUpdate::KIND_ASSIGNMENT => ['Assignment', 'b-teal'],
        \App\Models\ComplaintUpdate::KIND_RESOLUTION => ['Resolution', 'b-ok'],
    ];
@endphp
<x-layouts.admin :title="'Case '.$complaint->reference" active="complaints"
    :crumbs="['Admin Portal', 'Dispute Resolution', $complaint->reference]" search="Search cases">

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>{{ $complaint->subject }}</h1>
                <span class="badge {{ $complaint->status->badge() }} badge-lg">{{ $complaint->status->label() }}</span>
                <span class="badge {{ $complaint->priority->badge() }} badge-lg">{{ $complaint->priority->label() }} priority</span>
            </div>
            <p class="psub">
                {{ $complaint->reference }} &middot; {{ $complaint->category->label() }} &middot;
                raised {{ $complaint->created_at->format('j F Y, H:i') }} by {{ $complaint->complainant->name }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.complaints.index') }}"><x-ic name="chevleft" />Back to cases</a>
            <button class="btn btn-outline" type="button" data-open="assign-case"><x-ic name="user" />Assign</button>
            @if($complaint->isOpen())
                <button class="btn btn-primary" type="button" data-open="resolve-case"><x-ic name="scale" />Resolve case</button>
            @endif
        </div>
    </div>

    @if(! $complaint->isOpen())
        <div class="alert a-ok mb20"><x-ic name="checkc" />
            <div>
                <span class="at">Resolved: {{ $outcomes[$complaint->resolution_outcome] ?? $complaint->resolution_outcome }}</span>
                Decided by {{ $complaint->resolver?->name }} on {{ $complaint->resolved_at?->format('j F Y, H:i') }}.
                @if($complaint->resolution)<br>{{ $complaint->resolution }}@endif
            </div>
        </div>
    @elseif(! $complaint->assignee)
        <div class="alert a-warn mb20"><x-ic name="alert" />
            <div><span class="at">This case is not assigned</span>Assign it to a named administrator so there is a person accountable for the decision.</div>
        </div>
    @endif

    <div class="cols" style="grid-template-columns:1fr 350px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>What was reported</h3></div>
                <div class="card-body">
                    <p class="fs13 lh16 c-2">{!! nl2br(e($complaint->description)) !!}</p>

                    @if($complaint->evidence->isNotEmpty())
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb8">Evidence supplied ({{ $complaint->evidence->count() }})</div>
                            @foreach($complaint->evidence as $file)
                                <div class="list-item">
                                    <span class="av av-sm av-sq av-2"><x-ic name="clip" /></span>
                                    <div class="fl1">
                                        <div class="fs13 fw65">{{ $file->original_name }}</div>
                                        <div class="fs12 c-3 mt2">
                                            {{ strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION)) }} &middot;
                                            {{ number_format($file->size_bytes / 1024) }} KB &middot;
                                            uploaded by {{ $file->uploader?->name ?? 'Unknown' }}
                                        </div>
                                    </div>
                                    <a class="btn btn-sm btn-outline" href="{{ route('complaints.evidence', [$complaint, $file]) }}">
                                        <x-ic name="eye" />View
                                    </a>
                                </div>
                            @endforeach
                            <div class="alert a-neutral mt12"><x-ic name="lock" />
                                <div class="fs12-5 lh15">Evidence is stored privately and served only through an authorisation check. Every view is written to the audit log.</div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h3>Case history</h3>
                    <span class="fs12-5 c-3">{{ $complaint->updates->count() }} {{ Str::plural('entry', $complaint->updates->count()) }}</span>
                </div>
                <div class="card-body">
                    @if($complaint->updates->isEmpty())
                        <p class="fs13 c-3">Nothing has been added to this case yet.</p>
                    @else
                        <ul class="tl">
                            @foreach($complaint->updates as $update)
                                @php([$kindLabel, $kindTone] = $kindLabels[$update->kind] ?? ['Update', 'b-neutral'])
                                <li>
                                    <div class="tt f ac g7 wrapf">
                                        <span class="badge {{ $kindTone }}">{{ $kindLabel }}</span>
                                        {{ $update->body }}
                                    </div>
                                    <div class="tm">{{ $update->created_at->format('j M Y, H:i') }} &middot; {{ $update->user?->name ?? 'System' }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Add a note</h3></div>
                <form method="POST" action="{{ route('admin.complaints.note', $complaint) }}">
                    @csrf
                    <div class="card-body">
                        <div class="field">
                            <label class="label" for="note-body">Note <span class="req">*</span></label>
                            <textarea class="textarea @error('body') is-error @enderror" id="note-body" name="body" style="min-height:90px" maxlength="2000" required
                                      placeholder="What you established, who you spoke to, and what happens next.">{{ old('body') }}</textarea>
                            @error('body')<span class="err-msg">{{ $message }}</span>@enderror
                            <span class="hint">Notes are visible to administrators only and are part of the permanent case record.</span>
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label class="label" for="note-status">Move the case to</label>
                                <select class="select" id="note-status" name="status">
                                    <option value="">Leave as {{ strtolower($complaint->status->label()) }}</option>
                                    @foreach($statuses as $value => $label)
                                        @continue($value === ComplaintStatus::Resolved->value)
                                        <option value="{{ $value }}" @selected($complaint->status->value === $value && false)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="hint">Resolving a case is done through the resolve action, which requires an outcome.</span>
                            </div>
                            <div class="field">
                                <label class="label" for="note-priority">Change priority</label>
                                <select class="select" id="note-priority" name="priority">
                                    <option value="">Leave as {{ strtolower($complaint->priority->label()) }}</option>
                                    @foreach($priorities as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-foot t-r">
                        <button class="btn btn-primary" type="submit"><x-ic name="send" />Add note</button>
                    </div>
                </form>
            </div>

        </div>

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Parties</h3></div>
                <div class="card-body">
                    <div class="list-item">
                        <span class="av av-sm av-{{ $complaint->complainant->avatarTone() }}">{{ $complaint->complainant->initials() }}</span>
                        <div class="fl1">
                            <div class="fs13 fw65">{{ $complaint->complainant->name }}</div>
                            <div class="fs12 c-3 mt2">Complainant &middot; {{ $complaint->complainant->role->label() }}</div>
                        </div>
                        <a class="btn btn-sm btn-outline" href="{{ route('admin.users.show', $complaint->complainant) }}">Open</a>
                    </div>
                    @if($complaint->respondent)
                        <div class="list-item">
                            <span class="av av-sm av-{{ $complaint->respondent->avatarTone() }}">{{ $complaint->respondent->initials() }}</span>
                            <div class="fl1">
                                <div class="fs13 fw65">{{ $complaint->respondent->name }}</div>
                                <div class="fs12 c-3 mt2">Respondent &middot; {{ $complaint->respondent->role->label() }}</div>
                            </div>
                            <a class="btn btn-sm btn-outline" href="{{ route('admin.users.show', $complaint->respondent) }}">Open</a>
                        </div>
                    @endif
                </div>
            </div>

            @if($complaint->booking)
                <div class="card">
                    <div class="card-head"><h3>Shift in question</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Booking</dt><dd class="tzs">{{ $complaint->booking->reference }}</dd>
                            <dt>Role</dt><dd>{{ $complaint->booking->staffingRequest->title }}</dd>
                            <dt>Company</dt><dd>{{ $complaint->booking->employer->name }}</dd>
                            <dt>Worker</dt><dd>{{ $complaint->booking->workerProfile->user->name }}</dd>
                            <dt>Date</dt><dd>{{ $complaint->booking->staffingRequest->work_date->format('j M Y') }}</dd>
                            <dt>Location</dt><dd>{{ $complaint->booking->staffingRequest->location->name }}</dd>
                            <dt>Agreed pay</dt>
                            <dd class="tzs">{{ \App\Support\Money::rate($complaint->booking->pay_amount, $complaint->booking->pay_basis) }}</dd>
                            <dt>Booking status</dt><dd><span class="badge {{ $complaint->booking->status->badge() }}">{{ $complaint->booking->status->label() }}</span></dd>
                        </dl>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-head"><h3>Case handling</h3></div>
                <div class="card-body">
                    <dl class="dl tight">
                        <dt>Assigned to</dt><dd>{{ $complaint->assignee?->name ?? 'Nobody yet' }}</dd>
                        <dt>Raised</dt><dd>{{ $complaint->created_at->format('j M Y, H:i') }}</dd>
                        <dt>Open for</dt><dd>{{ $complaint->created_at->diffForHumans(null, true) }}</dd>
                        @if($complaint->resolved_at)
                            <dt>Resolved</dt><dd>{{ $complaint->resolved_at->format('j M Y, H:i') }}</dd>
                            <dt>Outcome</dt><dd>{{ $outcomes[$complaint->resolution_outcome] ?? '—' }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="alert a-info"><x-ic name="info" />
                <div class="fs12-5 lh15">
                    ShiftLink TZ does not hold or move money in Phase 1. A payment dispute is recorded and decided here, but any transfer between the parties happens outside the platform.
                </div>
            </div>

        </div>
    </div>

    @push('dialogs')
        <div class="scrim" id="assign-case" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('admin.complaints.assign', $complaint) }}">
                    @csrf
                    <div class="modal-head">
                        <div><h3>Assign this case</h3><div class="ms">{{ $complaint->reference }}</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="field">
                            <label class="label" for="assign-to">Administrator</label>
                            <select class="select" id="assign-to" name="assigned_to">
                                <option value="">Unassigned</option>
                                @foreach($admins as $admin)
                                    <option value="{{ $admin->id }}" @selected($complaint->assigned_to === $admin->id)>{{ $admin->name }}</option>
                                @endforeach
                            </select>
                            <span class="hint">An open case that is assigned moves to "Under review" automatically.</span>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-primary" type="submit"><x-ic name="check" />Save assignment</button>
                    </div>
                </form>
            </div>
        </div>

        @if($complaint->isOpen())
            <div class="scrim" id="resolve-case" role="dialog" aria-modal="true">
                <div class="modal wide">
                    <form method="POST" action="{{ route('admin.complaints.resolve', $complaint) }}">
                        @csrf
                        <div class="modal-head">
                            <div><h3>Resolve this dispute</h3><div class="ms">{{ $complaint->reference }} &middot; {{ $complaint->subject }}</div></div>
                            <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert a-warn mb16"><x-ic name="alert" />
                                <div>
                                    <span class="at">A resolution closes the case</span>
                                    The outcome and reason become part of the permanent record and are visible to both parties. Make sure both sides have been heard.
                                </div>
                            </div>

                            <div class="field">
                                <label class="label" for="resolve-outcome">Outcome <span class="req">*</span></label>
                                <select class="select" id="resolve-outcome" name="resolution_outcome" required>
                                    <option value="">Choose an outcome</option>
                                    @foreach($outcomes as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="field">
                                <label class="label" for="resolve-body">What was decided and why <span class="req">*</span></label>
                                <textarea class="textarea" id="resolve-body" name="resolution" style="min-height:100px" maxlength="3000" required
                                          placeholder="State the finding, the evidence it rests on, and anything either party must do."></textarea>
                            </div>

                            <label class="check">
                                <input type="checkbox" name="notify_parties" value="1" checked>
                                <span>Notify both parties of the outcome</span>
                            </label>
                        </div>
                        <div class="modal-foot">
                            <button class="btn btn-outline" type="button" data-close>Cancel</button>
                            <button class="btn btn-primary" type="submit"><x-ic name="scale" />Record resolution</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endpush
</x-layouts.admin>
