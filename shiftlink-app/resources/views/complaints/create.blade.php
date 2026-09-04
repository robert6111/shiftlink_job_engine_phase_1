@php
    $isWorker = auth()->user()->isWorker();
    $mimes = collect(config('shiftlink.uploads.evidence.mimes'));
    $accept = $mimes->map(fn ($m) => '.'.$m)->implode(',');
    $maxMb = number_format(config('shiftlink.uploads.evidence.max_kb') / 1024, 1);
@endphp

@if($isWorker)

    <x-layouts.worker title="Raise a Case" active="account">
        @push('head')
            <style>
                .device{background:#F4F6FA}
                .scroll{flex:1;overflow-y:auto;padding:14px 16px;display:flex;flex-direction:column;gap:12px}
                .scroll > *{flex:none}
            </style>
        @endpush

        <x-worker.topbar title="Raise a case" :back="route('worker.account')" />

        <div class="scroll">

            <div class="wcard">
                <div class="fs13 fw7 mb6">Tell us what went wrong</div>
                <p class="fs12-5 c-2 lh15">
                    A named administrator reviews every case and records the outcome in writing. Both you and the other party can see the case.
                </p>
            </div>

            <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="wcard">
                    <div class="field">
                        <label class="label" for="booking">Which shift is this about?</label>
                        <select class="select @error('booking_id') is-error @enderror" id="booking" name="booking_id">
                            <option value="">Not about a specific shift</option>
                            @foreach($bookings as $booking)
                                <option value="{{ $booking->id }}" @selected(old('booking_id') == $booking->id)>
                                    {{ $booking->reference }} — {{ $booking->employer->name }}, {{ $booking->scheduled_start?->format('j M Y') }}
                                </option>
                            @endforeach
                        </select>
                        @error('booking_id')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="category">What kind of problem? <span class="req">*</span></label>
                        <select class="select @error('category') is-error @enderror" id="category" name="category" required>
                            <option value="">Choose one</option>
                            @foreach($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="subject">Summary <span class="req">*</span></label>
                        <input class="input @error('subject') is-error @enderror" id="subject" name="subject"
                               value="{{ old('subject') }}" maxlength="190" required placeholder="One line describing the problem">
                        @error('subject')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label class="label" for="description">What happened? <span class="req">*</span></label>
                        <textarea class="textarea @error('description') is-error @enderror" id="description" name="description"
                                  style="min-height:120px" maxlength="5000" required
                                  placeholder="Dates, times, who was involved and what you would like to happen.">{{ old('description') }}</textarea>
                        @error('description')<span class="err-msg">{{ $message }}</span>@enderror
                        <span class="hint">At least 20 characters.</span>
                    </div>

                    <div class="field" style="margin-bottom:0">
                        <label class="label" for="evidence">Photos or documents <span class="c-3 fw5">(optional)</span></label>
                        <input class="input @error('evidence.*') is-error @enderror" id="evidence" name="evidence[]" type="file" multiple accept="{{ $accept }}">
                        @error('evidence.*')<span class="err-msg">{{ $message }}</span>@enderror
                        <span class="hint">Up to 5 files, {{ $maxMb }} MB each. Stored privately — only you, the other party and the reviewer can open them.</span>
                    </div>
                </div>

                <div class="wcard mt12">
                    <div class="why"><x-ic name="checkc" />You get a case reference straight away.</div>
                    <div class="why"><x-ic name="checkc" />An administrator is assigned by name.</div>
                    <div class="why"><x-ic name="checkc" />The outcome and the reason for it are written down.</div>
                    <div class="why"><x-ic name="alert" />ShiftLink TZ does not hold or transfer money. A pay dispute is investigated and a finding recorded, but payment happens between you and the employer.</div>
                </div>

                <button class="btn btn-primary btn-block btn-lg mt12" type="submit"><x-ic name="send" />Raise the case</button>
            </form>

            @if($mine->isNotEmpty())
                <div class="wcard">
                    <div class="fs13 fw7 mb10">Your cases</div>
                    @foreach($mine as $case)
                        <a class="w-listrow" href="{{ route('complaints.show', $case) }}">
                            <span class="av av-sm av-sq av-{{ ($loop->index % 4) + 1 }}"><x-ic name="scale" /></span>
                            <span class="fl1">
                                <span class="fs13 fw65" style="display:block">{{ Str::limit($case->subject, 30) }}</span>
                                <span class="fs11-5 c-3">{{ $case->reference }} &middot; {{ $case->created_at->format('j M Y') }}</span>
                            </span>
                            <span class="badge {{ $case->status->badge() }}">{{ $case->status->label() }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

        </div>
    </x-layouts.worker>

@else

    <x-layouts.employer title="Raise a Case" active="" :crumbs="['Employer Portal', 'Support', 'Raise a case']">

        <div class="page-head">
            <div>
                <h1>Raise a case</h1>
                <p class="psub">Tell ShiftLink TZ about a problem with a shift. A named administrator reviews every case and records the outcome in writing.</p>
            </div>
        </div>

        <div class="cols" style="grid-template-columns:1fr 340px">

            <div class="card">
                <div class="card-head"><h3>What happened</h3></div>
                <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-body">

                        <div class="field">
                            <label class="label" for="booking">Which shift is this about?</label>
                            <select class="select @error('booking_id') is-error @enderror" id="booking" name="booking_id">
                                <option value="">Not about a specific shift</option>
                                @foreach($bookings as $booking)
                                    <option value="{{ $booking->id }}" @selected(old('booking_id') == $booking->id)>
                                        {{ $booking->reference }} — {{ $booking->staffingRequest->title }},
                                        {{ $booking->workerProfile->user->name }},
                                        {{ $booking->scheduled_start?->format('j M Y') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('booking_id')<span class="err-msg">{{ $message }}</span>@enderror
                            <span class="hint">
                                @if($bookings->isEmpty())
                                    Your company has no bookings yet, so this case will be raised without a linked shift.
                                @else
                                    A case can only be raised about a shift your company was part of.
                                @endif
                            </span>
                        </div>

                        <div class="field">
                            <label class="label" for="category">What kind of problem? <span class="req">*</span></label>
                            <select class="select @error('category') is-error @enderror" id="category" name="category" required>
                                <option value="">Choose one</option>
                                @foreach($categories as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')<span class="err-msg">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label class="label" for="subject">Summary <span class="req">*</span></label>
                            <input class="input @error('subject') is-error @enderror" id="subject" name="subject"
                                   value="{{ old('subject') }}" maxlength="190" required placeholder="One line describing the problem">
                            @error('subject')<span class="err-msg">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label class="label" for="description">What happened? <span class="req">*</span></label>
                            <textarea class="textarea @error('description') is-error @enderror" id="description" name="description"
                                      style="min-height:130px" maxlength="5000" required
                                      placeholder="Dates, times, who was involved and what you would like to happen.">{{ old('description') }}</textarea>
                            @error('description')<span class="err-msg">{{ $message }}</span>@enderror
                            <span class="hint">At least 20 characters. The record is read by the other party if the case involves them.</span>
                        </div>

                        <div class="field">
                            <label class="label" for="evidence">Evidence <span class="c-3 fw5">(optional)</span></label>
                            <input class="input @error('evidence.*') is-error @enderror" id="evidence" name="evidence[]" type="file" multiple accept="{{ $accept }}">
                            @error('evidence.*')<span class="err-msg">{{ $message }}</span>@enderror
                            <span class="hint">
                                Up to 5 files, {{ $maxMb }} MB each ({{ strtoupper($mimes->implode(', ')) }}).
                                Files are stored privately and are visible only to the parties and the reviewing administrator.
                            </span>
                        </div>

                    </div>
                    <div class="card-foot f jb ac wrapf g12">
                        <span class="fs12-5 c-3">You will receive a case reference as soon as it is submitted.</span>
                        <button class="btn btn-primary" type="submit"><x-ic name="send" />Raise the case</button>
                    </div>
                </form>
            </div>

            <div class="fc g16">

                <div class="card">
                    <div class="card-head"><h3>How a case is handled</h3></div>
                    <div class="card-body">
                        <ol class="steps-list">
                            <li><b>You submit.</b> The case is recorded with a reference and both parties can see it.</li>
                            <li><b>An administrator is assigned.</b> A named person is responsible for the decision.</li>
                            <li><b>Both sides are heard.</b> You may be asked for more detail through the case itself.</li>
                            <li><b>An outcome is recorded</b> in writing, with the reason behind it. Nothing is decided silently.</li>
                        </ol>
                        <div class="alert a-warn mt14"><x-ic name="wallet" />
                            <div class="fs12-5 lh15">
                                ShiftLink TZ does not hold or transfer money. A pay dispute is investigated and a finding recorded, but any payment happens between you and the worker.
                            </div>
                        </div>
                    </div>
                </div>

                @if($mine->isNotEmpty())
                    <div class="card">
                        <div class="card-head"><h3>Your cases</h3></div>
                        <div class="card-body" style="padding:0">
                            @foreach($mine as $case)
                                <a class="list-item" href="{{ route('complaints.show', $case) }}">
                                    <span class="av av-sm av-sq av-{{ ($loop->index % 4) + 1 }}"><x-ic name="scale" /></span>
                                    <div class="li-main">
                                        <div class="li-t">{{ Str::limit($case->subject, 34) }}</div>
                                        <div class="li-s">{{ $case->reference }} &middot; {{ $case->created_at->format('j M Y') }}</div>
                                    </div>
                                    <div class="li-r"><span class="badge {{ $case->status->badge() }}">{{ $case->status->label() }}</span></div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="alert a-info"><x-ic name="lock" />
                    <div class="fs12-5 lh15">
                        Everything written here stays with the case. It is not published anywhere and does not appear on any public page.
                    </div>
                </div>

            </div>
        </div>
    </x-layouts.employer>

@endif
