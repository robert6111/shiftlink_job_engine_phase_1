@php
    $verification = $profile->verification_status;
@endphp
<x-layouts.worker title="Identity &amp; Documents" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:12px}
            .scroll > *{flex:none}
            .doc{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:13px 14px;display:flex;gap:12px;align-items:flex-start;box-shadow:var(--sh-1)}
            .doc .di{width:38px;height:38px;border-radius:var(--r-sm);display:flex;align-items:center;justify-content:center;flex:none}
            .doc .di svg{width:18px;height:18px}
            .doc h4{font-size:13.5px;font-weight:650}
            .doc .ds{font-size:11.5px;color:var(--ink-3);margin-top:3px;line-height:1.45}
        </style>
    @endpush

    <x-worker.topbar title="Verify identity" :back="route('worker.skills.edit')" :steps="$onboarding" :current="2"
        right='<span class="fs12-5 fw6 c-3">Step 3 of 4</span>' />

    <div class="scroll">

        {{-- Approved verification states: pending, rejected and verified. --}}
        @switch($verification)
            @case(\App\Enums\VerificationStatus::Verified)
                <div class="alert a-ok"><x-ic name="shieldcheck" />
                    <div>
                        <span class="at">Your account is verified</span>
                        <span class="fs12-5">Verified on {{ $profile->verified_at?->format('j F Y') }} by the ShiftLink TZ review team.</span>
                    </div>
                </div>
                @break

            @case(\App\Enums\VerificationStatus::Pending)
                <div class="alert a-warn"><x-ic name="clock" />
                    <div>
                        <span class="at">Verification in progress</span>
                        <span class="fs12-5">Submitted {{ $profile->verification_submitted_at?->diffForHumans() }}. You can keep using ShiftLink TZ while your documents are reviewed, and you will be notified as soon as there is a decision.</span>
                    </div>
                </div>
                @break

            @case(\App\Enums\VerificationStatus::Rejected)
                <div class="alert a-err"><x-ic name="xc" />
                    <div>
                        <span class="at">Verification was not approved</span>
                        <span class="fs12-5">{{ $profile->verification_notes ?: 'Please check your documents and submit them again.' }}</span>
                    </div>
                </div>
                @break

            @default
                <div class="alert a-info"><x-ic name="info" />
                    <div>
                        <span class="at">Verify your identity to unlock more shifts</span>
                        <span class="fs12-5">Documents are worth {{ config('shiftlink.matching.weights.documents') }} points in matching, and many employers require a verified identity.</span>
                    </div>
                </div>
        @endswitch

        @foreach($documents as $document)
            @php
                $tone = match ($document->status) {
                    \App\Enums\DocumentStatus::Verified => ['ok-bg', 'ok-fg'],
                    \App\Enums\DocumentStatus::Pending => ['warn-bg', 'warn-fg'],
                    \App\Enums\DocumentStatus::Rejected => ['err-bg', 'err-fg'],
                    default => ['neutral-bg', 'neutral-fg'],
                };
            @endphp
            <div class="doc">
                <span class="di" style="background:var(--{{ $tone[0] }});color:var(--{{ $tone[1] }})">
                    <x-ic :name="$document->status->icon()" />
                </span>
                <div class="fl1">
                    <div class="f ac jb g8"><h4>{{ $document->displayName() }}</h4>
                        <span class="badge {{ $document->status->badge() }}">{{ $document->status->label() }}</span>
                    </div>
                    <div class="ds">
                        Uploaded {{ $document->created_at->format('j M Y') }} &middot;
                        {{ strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)) }} &middot;
                        {{ $document->sizeForHumans() }}
                        @if($document->reviewed_at) &middot; Reviewed {{ $document->reviewed_at->format('j M Y') }} @endif
                    </div>
                    @if($document->reference_number)
                        <div class="ds">Document number is hidden and stored securely.</div>
                    @endif
                    @if($document->review_notes)
                        <div class="ds"><b>Reason:</b> {{ $document->review_notes }}</div>
                    @endif
                    @if($document->expires_on)
                        <div class="ds">{{ $document->isExpired() ? 'Expired' : 'Expires' }} {{ $document->expires_on->format('j M Y') }}</div>
                    @endif

                    <div class="f g8 mt8 wrapf">
                        <a class="btn btn-sm btn-outline" href="{{ route('worker.documents.download', $document) }}"><x-ic name="download" />Open</a>
                        @can('delete', $document)
                            <form method="POST" action="{{ route('worker.documents.destroy', $document) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline" type="submit"><x-ic name="trash" />Remove</button>
                            </form>
                        @endcan
                        @if($document->status === \App\Enums\DocumentStatus::Rejected || $document->isExpired())
                            <button class="btn btn-sm btn-primary" type="button" data-open="upload-document"><x-ic name="upload" />Upload again</button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if($documents->isEmpty())
            <div class="wcard">
                <div class="empty" style="padding:24px 8px">
                    <span class="ei"><x-ic name="filetext" /></span>
                    <h4 style="font-size:14px">No documents uploaded yet</h4>
                    <p style="font-size:12.5px">Start with a national ID, passport or voter ID so ShiftLink TZ can verify who you are.</p>
                </div>
            </div>
        @endif

        <div class="doc" style="border-style:dashed;background:#FBFCFE;box-shadow:none">
            <span class="di" style="background:var(--navy-050);color:var(--navy-600)"><x-ic name="upload" /></span>
            <div class="fl1">
                <h4>Add another document</h4>
                <div class="ds">Certificates and training records help you match to more roles.</div>
                <button class="btn btn-sm btn-primary mt8" type="button" data-open="upload-document"><x-ic name="upload" />Upload Document</button>
            </div>
        </div>

        @if($documents->isNotEmpty() && $verification !== \App\Enums\VerificationStatus::Verified && $verification !== \App\Enums\VerificationStatus::Pending)
            <form method="POST" action="{{ route('worker.documents.submit') }}">
                @csrf
                <button class="btn btn-primary btn-block" type="submit"><x-ic name="shieldcheck" />Submit for verification</button>
            </form>
        @endif

        <div class="f g9" style="gap:9px;padding:2px 2px 0">
            <span style="color:var(--ink-3);display:flex;flex:none;margin-top:1px"><x-ic name="lock" w="14" /></span>
            <p class="fs11 c-3 lh15" style="font-size:11.5px">Your documents are stored privately. Employers see only your verification status — never the document itself or its number.</p>
        </div>

    </div>

    @push('sheets')
        <x-worker.sheet id="upload-document" title="Upload a document"
            sub="PDF, JPG or PNG, up to {{ round($maxKb / 1024) }} MB.">
            <form method="POST" action="{{ route('worker.documents.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="type">Document type <span class="req">*</span></label>
                        <select class="select @error('type') is-error @enderror" id="type" name="type" required>
                            @foreach($types as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="type" />
                    </div>
                    <div class="field">
                        <label class="label" for="document">File <span class="req">*</span></label>
                        <input class="input @error('document') is-error @enderror" type="file" id="document" name="document"
                               accept=".{{ implode(',.', $allowed) }}" required style="padding:8px">
                        <x-field-error name="document" />
                    </div>
                    <div class="field">
                        <label class="label" for="reference_number">Document number</label>
                        <input class="input" type="text" id="reference_number" name="reference_number" value="{{ old('reference_number') }}"
                               autocomplete="off" maxlength="60">
                        <span class="hint">Encrypted at rest. Employers never see it.</span>
                        <x-field-error name="reference_number" />
                    </div>
                    <div class="field">
                        <label class="label" for="expires_on">Expiry date</label>
                        <input class="input" type="date" id="expires_on" name="expires_on" value="{{ old('expires_on') }}" min="{{ now()->addDay()->toDateString() }}">
                        <span class="hint">Only if the document expires, such as a licence or certificate.</span>
                        <x-field-error name="expires_on" />
                    </div>
                </div>
                <div class="f g10 mt16">
                    <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                    <button class="btn btn-primary fl1" type="submit"><x-ic name="upload" />Upload</button>
                </div>
            </form>
        </x-worker.sheet>
    @endpush
</x-layouts.worker>
