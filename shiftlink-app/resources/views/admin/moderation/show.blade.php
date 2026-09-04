@php
    use App\Enums\ModerationStatus;
@endphp
<x-layouts.admin :title="'Moderation — '.$request->title" active="moderation"
    :crumbs="['Admin Portal', 'Request Moderation', $request->reference]" search="Search staffing requests">

    @push('head')
        <style>
            @media (max-width:1000px){.cols{grid-template-columns:1fr !important}}
        </style>
    @endpush

    <div class="page-head">
        <div>
            <div class="f ac g10 mb6 wrapf">
                <h1>{{ $request->title }}</h1>
                <span class="badge {{ $request->moderation_status->badge() }} badge-lg">{{ $request->moderation_status->label() }}</span>
                <span class="badge b-neutral badge-lg">{{ $request->workType->name }}</span>
            </div>
            <p class="psub">
                {{ $request->reference }} &middot; {{ $request->employer->name }} &middot;
                submitted {{ $request->submitted_at?->format('j F Y, H:i') }} &middot;
                created by {{ $request->creator->name }}
            </p>
        </div>
        <div class="page-act">
            <a class="btn btn-outline" href="{{ route('admin.moderation.index') }}"><x-ic name="chevleft" />Back to queue</a>
            <button class="btn btn-danger" type="button" data-open="reject-request"><x-ic name="ban" />Reject</button>
            <button class="btn btn-outline" type="button" data-open="flag-request"><x-ic name="flag" />Flag</button>
            <button class="btn btn-primary" type="button" data-open="approve-request"><x-ic name="check" />Approve &amp; Publish</button>
        </div>
    </div>

    @if($flags)
        <div class="alert {{ collect($flags)->contains(fn ($f) => $f['tone'] === 'b-err') ? 'a-err' : 'a-warn' }} mb20">
            <x-ic name="alert" />
            <div>
                <span class="at">Automated screening raised {{ count($flags) }} {{ Str::plural('point', count($flags)) }}</span>
                <ul style="margin-top:6px;list-style:disc;padding-left:18px">
                    @foreach($flags as $flag)
                        <li style="font-size:12.5px;line-height:1.55"><b>{{ $flag['label'] }}</b> — {{ $flag['detail'] }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @else
        <div class="alert a-ok mb20"><x-ic name="checkc" />
            <div><span class="at">Automated screening found nothing</span>No permanent-employment wording, the rate is plausible for its pay basis, and the description is substantial.</div>
        </div>
    @endif

    <div class="cols" style="grid-template-columns:1fr 380px">

        <div class="fc g16">

            <div class="card">
                <div class="card-head"><h3>Request as workers would see it</h3></div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>Role</dt><dd>{{ $request->title }}</dd>
                        <dt>Category</dt><dd>{{ $request->category->name }}</dd>
                        <dt>Work type</dt><dd>{{ $request->workType->name }}</dd>
                        <dt>Location</dt><dd>{{ $request->area ? $request->area.', ' : '' }}{{ $request->location->name }}</dd>
                        <dt>Branch</dt><dd>{{ $request->branch?->name ?? 'No specific branch' }}</dd>
                        <dt>Date</dt><dd>{{ $request->work_date->format('l j F Y') }}</dd>
                        <dt>Shift time</dt><dd>{{ $request->timeRange() }} ({{ \App\Support\Money::hours($request->scheduledHours()) }})</dd>
                        <dt>Headcount</dt><dd>{{ $request->headcount }} {{ Str::plural('worker', $request->headcount) }}</dd>
                        <dt>Pay</dt><dd class="tzs strong">{{ \App\Support\Money::rate($request->pay_amount, $request->pay_basis) }}</dd>
                        <dt>Minimum experience</dt><dd>{{ $request->min_experience_months ? round($request->min_experience_months / 12, 1).' years' : 'No minimum' }}</dd>
                    </dl>

                    <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                        <div class="fs13 fw65 mb6">Description</div>
                        <p class="fs13 lh16 c-2">{!! nl2br(e($request->description)) !!}</p>
                    </div>

                    @if($request->instructions)
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb6">Instructions for confirmed workers</div>
                            <p class="fs13 lh16 c-2">{!! nl2br(e($request->instructions)) !!}</p>
                        </div>
                    @endif

                    @if($request->skills->isNotEmpty())
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb8">Skills</div>
                            <div class="f wrapf g7" style="gap:7px">
                                @foreach($request->skills as $skill)
                                    <span class="chip {{ $skill->pivot->is_required ? 'sel' : '' }}">{{ $skill->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($request->requirements->isNotEmpty())
                        <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                            <div class="fs13 fw65 mb6">Requirements</div>
                            @foreach($request->requirements as $requirement)
                                <div class="why"><x-ic name="checkc" />{{ $requirement->description }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Moderation history</h3></div>
                <div class="card-body">
                    @if($history->isEmpty())
                        <p class="fs13 c-3">No recorded actions for this request yet.</p>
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
                <div class="card-head"><h3>Company</h3></div>
                <div class="card-body">
                    <div class="f ac g12 mb14">
                        <span class="av av-lg av-sq av-1">{{ $request->employer->initials() }}</span>
                        <div>
                            <div class="fs15 fw65">{{ $request->employer->name }}</div>
                            <div class="fs12-5 c-3 mt2">{{ $request->employer->location?->name }}</div>
                        </div>
                    </div>
                    <dl class="dl tight">
                        <dt>Status</dt><dd><span class="badge {{ $request->employer->status->badge() }}">{{ $request->employer->status->label() }}</span></dd>
                        <dt>Registration</dt><dd>{{ $request->employer->registration_number ?: 'Not supplied' }}</dd>
                        <dt>Contact</dt><dd>{{ $request->employer->contact_person_name }}</dd>
                    </dl>
                    <a class="btn btn-outline btn-block mt12" href="{{ route('admin.employers.show', $request->employer) }}">
                        <x-ic name="building" />Open company record
                    </a>
                </div>
            </div>

            <div class="alert a-neutral"><x-ic name="ban" />
                <div class="fs12-5 lh15">
                    Permanent employment is out of scope. Reject any request that describes a permanent position, a monthly or annual salary, or an open-ended contract.
                </div>
            </div>

            @if($request->moderated_at)
                <div class="card">
                    <div class="card-head"><h3>Last decision</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Decision</dt><dd><span class="badge {{ $request->moderation_status->badge() }}">{{ $request->moderation_status->label() }}</span></dd>
                            <dt>Reviewer</dt><dd>{{ $request->moderator?->name }}</dd>
                            <dt>Reviewed</dt><dd>{{ $request->moderated_at->format('j M Y, H:i') }}</dd>
                            @if($request->moderation_notes)<dt>Note</dt><dd>{{ $request->moderation_notes }}</dd>@endif
                        </dl>
                    </div>
                </div>
            @endif

        </div>
    </div>

    @push('dialogs')
        <div class="scrim" id="approve-request" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('admin.moderation.decide', $request) }}">
                    @csrf
                    <input type="hidden" name="decision" value="{{ ModerationStatus::Approved->value }}">
                    <div class="modal-head">
                        <div><h3>Approve and publish this request?</h3><div class="ms">{{ $request->reference }} &middot; {{ $request->title }}</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert a-ok mb16"><x-ic name="checkc" />
                            <div>The request becomes visible on the public website and enters matching immediately. The employer is notified.</div>
                        </div>
                        @if($flags)
                            <div class="alert a-warn mb16"><x-ic name="alert" />
                                <div>Automated screening raised {{ count($flags) }} {{ Str::plural('point', count($flags)) }}. Confirm you have reviewed them before approving.</div>
                            </div>
                        @endif
                        <div class="field">
                            <label class="label" for="approve-mod-notes">Note <span class="c-3 fw5">(optional)</span></label>
                            <textarea class="textarea" id="approve-mod-notes" name="notes" style="min-height:60px" maxlength="1000"></textarea>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-primary" type="submit"><x-ic name="check" />Approve and publish</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="scrim" id="reject-request" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('admin.moderation.decide', $request) }}">
                    @csrf
                    <input type="hidden" name="decision" value="{{ ModerationStatus::Rejected->value }}">
                    <div class="modal-head">
                        <div><h3>Reject this staffing request?</h3><div class="ms">{{ $request->reference }} &middot; {{ $request->employer->name }}</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert a-err mb16"><x-ic name="ban" />
                            <div>The request never reaches the public website or matching. The employer is notified with the reason you give.</div>
                        </div>
                        <div class="field">
                            <label class="label" for="reject-mod-notes">Reason <span class="req">*</span></label>
                            <textarea class="textarea" id="reject-mod-notes" name="notes" style="min-height:76px" maxlength="1000" required
                                      placeholder="e.g. This request describes a permanent position with a monthly salary. ShiftLink TZ supports flexible work only."></textarea>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-danger-solid" type="submit"><x-ic name="ban" />Reject request</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="scrim" id="flag-request" role="dialog" aria-modal="true">
            <div class="modal">
                <form method="POST" action="{{ route('admin.moderation.decide', $request) }}">
                    @csrf
                    <input type="hidden" name="decision" value="{{ ModerationStatus::Flagged->value }}">
                    <div class="modal-head">
                        <div><h3>Flag for a second look</h3><div class="ms">{{ $request->reference }}</div></div>
                        <button class="btn-icon" type="button" data-close aria-label="Close"><x-ic name="x" /></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert a-warn mb16"><x-ic name="flag" />
                            <div>The request stays unpublished and out of matching while it is flagged.</div>
                        </div>
                        <div class="field">
                            <label class="label" for="flag-mod-notes">Why is this flagged? <span class="req">*</span></label>
                            <textarea class="textarea" id="flag-mod-notes" name="notes" style="min-height:76px" maxlength="1000" required></textarea>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button class="btn btn-outline" type="button" data-close>Cancel</button>
                        <button class="btn btn-navy" type="submit"><x-ic name="flag" />Flag request</button>
                    </div>
                </form>
            </div>
        </div>
    @endpush
</x-layouts.admin>
