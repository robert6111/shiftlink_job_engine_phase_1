@php
    $me = auth()->user();
    $isWorker = $me->isWorker();
    $otherParty = $complaint->complainant_id === $me->id ? $complaint->respondent : $complaint->complainant;
    $iRaisedIt = $complaint->complainant_id === $me->id;
    $outcomes = \App\Http\Controllers\Admin\ComplaintController::OUTCOMES;
    $kindLabels = [
        \App\Models\ComplaintUpdate::KIND_NOTE => 'Message',
        \App\Models\ComplaintUpdate::KIND_STATUS => 'Case updated',
        \App\Models\ComplaintUpdate::KIND_ASSIGNMENT => 'Assignment',
        \App\Models\ComplaintUpdate::KIND_RESOLUTION => 'Outcome',
    ];
@endphp

@if($isWorker)

    <x-layouts.worker :title="'Case '.$complaint->reference" active="account">
        @push('head')
            <style>
                .device{background:#F4F6FA}
                .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:12px}
                .scroll > *{flex:none}
                .cu{padding:11px 0;border-bottom:1px solid var(--line-2)}
                .cu:last-child{border-bottom:0}
                .cu .cb{font-size:12.5px;color:var(--ink-2);line-height:1.55;margin-top:4px}
                .cu .cm{font-size:11px;color:var(--ink-4);margin-top:5px}
            </style>
        @endpush

        <x-worker.topbar :title="$complaint->reference" :back="route('complaints.create')" />

        <div class="scroll">

            <div class="wcard">
                <div class="f ac g10 wrapf mb8">
                    <span class="badge {{ $complaint->status->badge() }}">{{ $complaint->status->label() }}</span>
                    <span class="badge b-neutral">{{ $complaint->category->label() }}</span>
                </div>
                <div class="fs15 fw7 lh14">{{ $complaint->subject }}</div>
                <div class="fs11-5 c-3 mt6">
                    Raised {{ $complaint->created_at->format('j M Y') }}
                    {{ $iRaisedIt ? 'by you' : 'by '.$complaint->complainant->name }}
                </div>
                <p class="fs12-5 c-2 lh15 mt10">{!! nl2br(e($complaint->description)) !!}</p>
            </div>

            @if(! $complaint->isOpen())
                <div class="wcard" style="border-color:var(--ok-bd,#BBE5D5);background:linear-gradient(180deg,#F6FCF9,#fff)">
                    <div class="fs13 fw7 mb6">Outcome</div>
                    <div class="fs12-5 fw65 c-2">{{ $outcomes[$complaint->resolution_outcome] ?? 'Recorded' }}</div>
                    @if($complaint->resolution)
                        <p class="fs12-5 c-2 lh15 mt8">{{ $complaint->resolution }}</p>
                    @endif
                    <div class="fs11 c-4 mt8">Decided {{ $complaint->resolved_at?->format('j M Y') }}</div>
                </div>
            @else
                <div class="wcard">
                    <div class="why"><x-ic name="clock" />ShiftLink TZ is reviewing this case. You will be notified when there is an outcome.</div>
                </div>
            @endif

            @if($complaint->evidence->isNotEmpty())
                <div class="wcard">
                    <div class="fs13 fw7 mb10">Evidence ({{ $complaint->evidence->count() }})</div>
                    @foreach($complaint->evidence as $file)
                        <a class="w-listrow" href="{{ route('complaints.evidence', [$complaint, $file]) }}">
                            <span class="av av-sm av-sq av-2"><x-ic name="clip" /></span>
                            <span class="fl1">
                                <span class="fs12-5 fw65" style="display:block">{{ Str::limit($file->original_name, 28) }}</span>
                                <span class="fs11 c-3">{{ number_format($file->size_bytes / 1024) }} KB</span>
                            </span>
                            <x-ic name="chevron" />
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="wcard">
                <div class="fs13 fw7 mb6">Case history</div>
                @foreach($complaint->updates as $update)
                    <div class="cu">
                        <span class="badge b-neutral">{{ $kindLabels[$update->kind] ?? 'Update' }}</span>
                        <div class="cb">{{ $update->body }}</div>
                        <div class="cm">{{ $update->created_at->format('j M Y, H:i') }} &middot; {{ $update->user_id === $me->id ? 'you' : ($update->user?->name ?? 'ShiftLink TZ') }}</div>
                    </div>
                @endforeach
            </div>

            @if($complaint->isOpen())
                <form class="wcard" method="POST" action="{{ route('complaints.reply', $complaint) }}">
                    @csrf
                    <div class="field" style="margin-bottom:10px">
                        <label class="label" for="reply">Add to this case</label>
                        <textarea class="textarea @error('body') is-error @enderror" id="reply" name="body" style="min-height:90px" maxlength="2000" required
                                  placeholder="Anything else the reviewer should know.">{{ old('body') }}</textarea>
                        @error('body')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <button class="btn btn-primary btn-block" type="submit"><x-ic name="send" />Send</button>
                </form>
            @endif

        </div>
    </x-layouts.worker>

@else

    <x-layouts.employer :title="'Case '.$complaint->reference" active=""
        :crumbs="['Employer Portal', 'Support', $complaint->reference]">

        <div class="page-head">
            <div>
                <div class="f ac g10 mb6 wrapf">
                    <h1>{{ $complaint->subject }}</h1>
                    <span class="badge {{ $complaint->status->badge() }} badge-lg">{{ $complaint->status->label() }}</span>
                </div>
                <p class="psub">
                    {{ $complaint->reference }} &middot; {{ $complaint->category->label() }} &middot;
                    raised {{ $complaint->created_at->format('j F Y') }} {{ $iRaisedIt ? 'by your company' : 'by '.$complaint->complainant->name }}
                </p>
            </div>
            <div class="page-act">
                <a class="btn btn-outline" href="{{ route('complaints.create') }}"><x-ic name="chevleft" />All cases</a>
            </div>
        </div>

        @if(! $complaint->isOpen())
            <div class="alert a-ok mb20"><x-ic name="checkc" />
                <div>
                    <span class="at">Outcome: {{ $outcomes[$complaint->resolution_outcome] ?? 'Recorded' }}</span>
                    {{ $complaint->resolution }}
                    <br><span class="c-3">Decided {{ $complaint->resolved_at?->format('j F Y, H:i') }}.</span>
                </div>
            </div>
        @else
            <div class="alert a-info mb20"><x-ic name="clock" />
                <div><span class="at">Under review by ShiftLink TZ</span>You will be notified when an outcome is recorded. Anything you add below goes to the reviewer.</div>
            </div>
        @endif

        <div class="cols" style="grid-template-columns:1fr 340px">

            <div class="fc g16">

                <div class="card">
                    <div class="card-head"><h3>What was reported</h3></div>
                    <div class="card-body">
                        <p class="fs13 lh16 c-2">{!! nl2br(e($complaint->description)) !!}</p>

                        @if($complaint->evidence->isNotEmpty())
                            <div class="mt16" style="padding-top:14px;border-top:1px solid var(--line-2)">
                                <div class="fs13 fw65 mb8">Evidence ({{ $complaint->evidence->count() }})</div>
                                @foreach($complaint->evidence as $file)
                                    <div class="list-item">
                                        <span class="av av-sm av-sq av-2"><x-ic name="clip" /></span>
                                        <div class="fl1">
                                            <div class="fs13 fw65">{{ $file->original_name }}</div>
                                            <div class="fs12 c-3 mt2">{{ number_format($file->size_bytes / 1024) }} KB</div>
                                        </div>
                                        <a class="btn btn-sm btn-outline" href="{{ route('complaints.evidence', [$complaint, $file]) }}"><x-ic name="eye" />View</a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h3>Case history</h3></div>
                    <div class="card-body">
                        <ul class="tl">
                            @foreach($complaint->updates as $update)
                                <li>
                                    <div class="tt f ac g7 wrapf">
                                        <span class="badge b-neutral">{{ $kindLabels[$update->kind] ?? 'Update' }}</span>
                                        {{ $update->body }}
                                    </div>
                                    <div class="tm">
                                        {{ $update->created_at->format('j M Y, H:i') }} &middot;
                                        {{ $update->user_id === $me->id ? 'you' : ($update->user?->name ?? 'ShiftLink TZ') }}
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                @if($complaint->isOpen())
                    <div class="card">
                        <div class="card-head"><h3>Add to this case</h3></div>
                        <form method="POST" action="{{ route('complaints.reply', $complaint) }}">
                            @csrf
                            <div class="card-body">
                                <div class="field" style="margin-bottom:0">
                                    <label class="label" for="reply">Your message <span class="req">*</span></label>
                                    <textarea class="textarea @error('body') is-error @enderror" id="reply" name="body" style="min-height:100px" maxlength="2000" required
                                              placeholder="Anything else the reviewer should know.">{{ old('body') }}</textarea>
                                    @error('body')<span class="err-msg">{{ $message }}</span>@enderror
                                </div>
                            </div>
                            <div class="card-foot t-r">
                                <button class="btn btn-primary" type="submit"><x-ic name="send" />Send</button>
                            </div>
                        </form>
                    </div>
                @endif

            </div>

            <div class="fc g16">

                <div class="card">
                    <div class="card-head"><h3>Case details</h3></div>
                    <div class="card-body">
                        <dl class="dl tight">
                            <dt>Reference</dt><dd class="tzs">{{ $complaint->reference }}</dd>
                            <dt>Category</dt><dd>{{ $complaint->category->label() }}</dd>
                            <dt>Raised by</dt><dd>{{ $iRaisedIt ? 'Your company' : $complaint->complainant->name }}</dd>
                            <dt>Other party</dt><dd>{{ $otherParty?->name ?? 'Not specified' }}</dd>
                            <dt>Handled by</dt><dd>{{ $complaint->assignee?->name ?? 'Not yet assigned' }}</dd>
                            @if($complaint->booking)
                                <dt>Shift</dt>
                                <dd>
                                    <a href="{{ route('employer.bookings.show', $complaint->booking) }}">{{ $complaint->booking->reference }}</a><br>
                                    <span class="c-3">{{ $complaint->booking->staffingRequest->title }}</span>
                                </dd>
                            @endif
                        </dl>
                    </div>
                </div>

                <div class="alert a-warn"><x-ic name="wallet" />
                    <div class="fs12-5 lh15">
                        ShiftLink TZ does not hold or transfer money. A finding is recorded here; any payment between the parties happens outside the platform.
                    </div>
                </div>

            </div>
        </div>
    </x-layouts.employer>

@endif
