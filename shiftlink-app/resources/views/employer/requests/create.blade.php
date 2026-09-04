@php
    $editing = $request !== null;
    $selectedRequired = old('required_skills', $editing ? $request->skills->where('pivot.is_required', true)->pluck('id')->all() : []);
    $selectedPreferred = old('preferred_skills', $editing ? $request->skills->where('pivot.is_required', false)->pluck('id')->all() : []);
    $selectedDocs = old('document_requirements', $editing
        ? $request->requirements->where('kind', 'document')->pluck('document_type')->filter()->all() : []);
    $otherRequirements = old('other_requirements', $editing
        ? $request->requirements->where('kind', 'other')->pluck('description')->all() : []);
    $val = fn (string $key, $default = null) => old($key, $editing ? ($request->{$key} instanceof \BackedEnum ? $request->{$key}->value : $request->{$key}) : $default);
@endphp
<x-layouts.employer :title="$editing ? 'Edit staffing request' : 'Post a staffing request'" active="requests"
    :crumbs="['Employer Portal', 'Staffing Requests', $editing ? $request->reference : 'New request']">

    @push('head')
        <style>
            .fsec{padding:20px 22px;border-bottom:1px solid var(--line-2)}
            .fsec:last-child{border-bottom:0}
            .fsec-h{display:flex;align-items:center;gap:10px;margin-bottom:16px}
            .fsec-h .n{width:24px;height:24px;border-radius:6px;background:var(--navy-050);color:var(--navy-700);font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none}
            .fsec-h h3{font-size:14.5px;font-weight:650}
            .fsec-h .s{font-size:12.5px;color:var(--ink-3);margin-left:auto}
            .wtgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
            .wt{border:1px solid var(--line);border-radius:var(--r);padding:11px 13px;display:flex;align-items:center;gap:10px;background:#fff;cursor:pointer}
            .wt .wl{font-size:13px;font-weight:600;color:var(--ink-2)}
            .wt input{margin:0}
            .wt:has(input:checked){border-color:var(--teal-500);background:var(--teal-050)}
            .wt:has(input:checked) .wl{color:var(--teal-700)}
            .paybox{display:grid;grid-template-columns:1fr 1fr;gap:16px;padding:16px;border:1px solid var(--teal-100);border-radius:var(--r);background:var(--teal-050)}
            .prev{position:sticky;top:20px}
            .pick{display:none}
            .pick + .chip{cursor:pointer;user-select:none}
            .pick:checked + .chip{background:var(--teal-050);border-color:var(--teal-500);color:var(--teal-700);font-weight:650}
            .skillgroup + .skillgroup{margin-top:12px}
            .skillgroup h5{font-size:11.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3);margin-bottom:7px}
            @media (max-width:1100px){.cols.c-3-2{grid-template-columns:1fr !important}.prev{position:static}.wtgrid{grid-template-columns:1fr 1fr}.paybox{grid-template-columns:1fr}}
            @media (max-width:700px){.wtgrid{grid-template-columns:1fr}}
        </style>
    @endpush

    <form method="POST" action="{{ $editing ? route('employer.requests.update', $request) : route('employer.requests.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        <div class="page-head">
            <div>
                <h1>{{ $editing ? 'Edit staffing request' : 'Post a staffing request' }}</h1>
                <p class="psub">Tell ShiftLink TZ exactly what you need. Matched, verified workers are ranked as soon as the request is published.</p>
            </div>
            <div class="page-act">
                <button class="btn btn-outline" type="submit" name="submit_now" value="0">{{ $editing ? 'Save changes' : 'Save as draft' }}</button>
                @unless($editing)
                    <button class="btn btn-primary" type="submit" name="submit_now" value="1"><x-ic name="send" />Publish Request</button>
                @endunless
            </div>
        </div>

        @if($errors->any())
            {{-- Approved validation-error state --}}
            <div class="alert a-err mb20"><x-ic name="xc" />
                <div>
                    <span class="at">{{ $errors->count() }} {{ Str::plural('field', $errors->count()) }} need attention before this request can be saved</span>
                    <ul style="margin-top:6px;list-style:disc;padding-left:18px">
                        @foreach($errors->all() as $message)
                            <li style="font-size:12.5px;line-height:1.5">{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert a-err mb20"><x-ic name="ban" /><div>{{ session('error') }}</div></div>
        @endif

        <div class="cols c-3-2" style="grid-template-columns:1fr 360px">

            <div class="card">

                <div class="fsec">
                    <div class="fsec-h"><span class="n">1</span><h3>Role &amp; work type</h3><span class="s">All fields marked * are required</span></div>
                    <div class="fc g16">
                        <div class="grid-2">
                            <div class="field">
                                <label class="label" for="title">Role / job title <span class="req">*</span></label>
                                <input class="input @error('title') is-error @enderror" type="text" id="title" name="title" value="{{ $val('title') }}" required maxlength="160">
                                <x-field-error name="title" />
                            </div>
                            <div class="field">
                                <label class="label" for="work_category_id">Category <span class="req">*</span></label>
                                <select class="select @error('work_category_id') is-error @enderror" id="work_category_id" name="work_category_id" required>
                                    <option value="">Choose a category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" @selected($val('work_category_id') == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <x-field-error name="work_category_id" />
                            </div>
                        </div>

                        <div class="field">
                            <span class="label">Work type <span class="req">*</span></span>
                            <div class="wtgrid mt4">
                                @foreach($workTypes as $type)
                                    <label class="wt">
                                        <input class="radio" type="radio" name="work_type_id" value="{{ $type->id }}"
                                               @checked($val('work_type_id') == $type->id) required>
                                        <span class="wl">{{ $type->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-field-error name="work_type_id" />
                            <div class="alert a-neutral mt10"><x-ic name="ban" />
                                <div class="fs12-5">Permanent roles cannot be posted on ShiftLink TZ. Requests that describe permanent employment are rejected during moderation.</div>
                            </div>
                        </div>

                        <div class="field">
                            <label class="label" for="description">Description <span class="req">*</span></label>
                            <textarea class="textarea @error('description') is-error @enderror" id="description" name="description"
                                      style="min-height:86px" maxlength="5000" required>{{ $val('description') }}</textarea>
                            <span class="hint">Describe the work, the team and what a good shift looks like. Workers read this before applying.</span>
                            <x-field-error name="description" />
                        </div>
                    </div>
                </div>

                <div class="fsec">
                    <div class="fsec-h"><span class="n">2</span><h3>When &amp; where</h3></div>
                    <div class="fc g16">
                        <div class="grid-2">
                            <div class="field">
                                <label class="label" for="location_id">Location <span class="req">*</span></label>
                                <select class="select @error('location_id') is-error @enderror" id="location_id" name="location_id" required>
                                    <option value="">Choose a city</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}" @selected($val('location_id', $employer->location_id) == $location->id)>{{ $location->name }}</option>
                                    @endforeach
                                </select>
                                <x-field-error name="location_id" />
                            </div>
                            <div class="field">
                                <label class="label" for="employer_branch_id">Branch</label>
                                <select class="select @error('employer_branch_id') is-error @enderror" id="employer_branch_id" name="employer_branch_id">
                                    <option value="">No specific branch</option>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected($val('employer_branch_id') == $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                <x-field-error name="employer_branch_id" />
                            </div>
                        </div>

                        <div class="field">
                            <label class="label" for="area">Area / ward</label>
                            <input class="input" type="text" id="area" name="area" value="{{ $val('area') }}" maxlength="160" placeholder="e.g. Ubungo">
                        </div>

                        <div class="grid-4">
                            <div class="field">
                                <label class="label" for="work_date">Date <span class="req">*</span></label>
                                <input class="input @error('work_date') is-error @enderror" type="date" id="work_date" name="work_date"
                                       value="{{ $editing ? old('work_date', $request->work_date->toDateString()) : old('work_date') }}"
                                       min="{{ now()->toDateString() }}" required>
                                <x-field-error name="work_date" />
                            </div>
                            <div class="field">
                                <label class="label" for="start_time">Start time <span class="req">*</span></label>
                                <input class="input @error('start_time') is-error @enderror" type="time" id="start_time" name="start_time"
                                       value="{{ $editing ? old('start_time', substr($request->start_time, 0, 5)) : old('start_time') }}" required>
                                <x-field-error name="start_time" />
                            </div>
                            <div class="field">
                                <label class="label" for="end_time">End time <span class="req">*</span></label>
                                <input class="input @error('end_time') is-error @enderror" type="time" id="end_time" name="end_time"
                                       value="{{ $editing ? old('end_time', substr($request->end_time, 0, 5)) : old('end_time') }}" required>
                                <x-field-error name="end_time" />
                            </div>
                            <div class="field">
                                <label class="label" for="headcount">Headcount <span class="req">*</span></label>
                                <input class="input @error('headcount') is-error @enderror" type="number" id="headcount" name="headcount"
                                       value="{{ $val('headcount', 1) }}" min="1" max="500" required>
                                <x-field-error name="headcount" />
                            </div>
                        </div>

                        <label class="check">
                            <input type="checkbox" name="ends_next_day" value="1" style="width:16px;height:16px"
                                   @checked(old('ends_next_day', $editing ? $request->ends_next_day : false))>
                            This shift finishes the following day (overnight shift)
                        </label>
                    </div>
                </div>

                <div class="fsec">
                    <div class="fsec-h"><span class="n">3</span><h3>Pay</h3></div>
                    <div class="paybox">
                        <div class="field">
                            <label class="label" for="pay_amount">Pay amount <span class="req">*</span></label>
                            <div style="display:grid;grid-template-columns:74px 1fr;gap:8px">
                                <span class="select" aria-hidden="true">TZS</span>
                                <input class="input @error('pay_amount') is-error @enderror" type="number" id="pay_amount" name="pay_amount"
                                       value="{{ $val('pay_amount') }}" min="1" step="500" required>
                            </div>
                            <x-field-error name="pay_amount" />
                        </div>
                        <div class="field">
                            <label class="label" for="pay_basis">Pay basis <span class="req">*</span></label>
                            <select class="select @error('pay_basis') is-error @enderror" id="pay_basis" name="pay_basis" required>
                                <option value="">Choose a pay basis</option>
                                @foreach($payBases as $value => $label)
                                    <option value="{{ $value }}" @selected($val('pay_basis') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="hint">Per hour &middot; Per shift &middot; Per day</span>
                            <x-field-error name="pay_basis" />
                        </div>
                        <div style="grid-column:1/-1;padding-top:12px;border-top:1px solid var(--teal-100)" class="f ac jb g12">
                            <span class="fs12-5 c-2">Workers always see the amount with its pay basis</span>
                            <span class="fs13 c-3">for example <b class="c-navy">TZS 10,000 / hour</b></span>
                        </div>
                    </div>
                </div>

                <div class="fsec">
                    <div class="fsec-h"><span class="n">4</span><h3>Requirements</h3></div>
                    <div class="fc g16">
                        <div class="field">
                            <span class="label">Required skills</span>
                            <span class="hint">Matched at {{ config('shiftlink.matching.weights.skills') }} points, the largest single matching factor.</span>
                            @foreach($categories as $category)
                                @continue($category->skills->isEmpty())
                                <div class="skillgroup mt8">
                                    <h5>{{ $category->name }}</h5>
                                    <div class="f wrapf g7" style="gap:7px">
                                        @foreach($category->skills as $skill)
                                            <label>
                                                <input class="pick" type="checkbox" name="required_skills[]" value="{{ $skill->id }}"
                                                       @checked(in_array($skill->id, $selectedRequired))>
                                                <span class="chip">{{ $skill->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="field">
                            <label class="label" for="min_experience_months">Minimum experience</label>
                            <select class="select" id="min_experience_months" name="min_experience_months">
                                @foreach([0 => 'No minimum', 3 => '3 months in a similar role', 6 => '6 months in a similar role', 12 => '1 year', 24 => '2 years', 36 => '3 years'] as $months => $label)
                                    <option value="{{ $months }}" @selected((int) $val('min_experience_months', 0) === $months)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="min_experience_months" />
                        </div>

                        <div class="field">
                            <span class="label">Required documents</span>
                            <div class="f wrapf g14 mt4">
                                @foreach($documentTypes as $value => $label)
                                    <label class="check">
                                        <input type="checkbox" name="document_requirements[]" value="{{ $value }}" style="width:16px;height:16px"
                                               @checked(in_array($value, $selectedDocs))>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            <span class="hint">Only documents verified on a worker profile count towards the documents factor.</span>
                        </div>

                        <div class="field">
                            <span class="label">Other requirements</span>
                            @for($i = 0; $i < 3; $i++)
                                <input class="input mt6" type="text" name="other_requirements[]" maxlength="500"
                                       value="{{ $otherRequirements[$i] ?? '' }}"
                                       placeholder="{{ $i === 0 ? 'e.g. Closed shoes and long trousers' : 'Add another requirement' }}">
                            @endfor
                        </div>

                        <div class="field">
                            <label class="label" for="instructions">Instructions for confirmed workers</label>
                            <textarea class="textarea" id="instructions" name="instructions" style="min-height:66px" maxlength="3000">{{ $val('instructions') }}</textarea>
                            <span class="hint">Shared only with workers you confirm for this shift.</span>
                            <x-field-error name="instructions" />
                        </div>
                    </div>
                </div>

            </div>

            <div class="prev">
                <div class="card">
                    <div class="card-head">
                        <h3>Before you publish</h3>
                        <span class="badge b-neutral">{{ $editing ? $request->status->label() : 'Draft' }}</span>
                    </div>
                    <div class="card-body">
                        <div class="why"><x-ic name="checkc" />Role, category and work type selected</div>
                        <div class="why"><x-ic name="checkc" />Date, shift time and headcount set</div>
                        <div class="why"><x-ic name="checkc" />Pay amount <b>and</b> pay basis provided</div>
                        <div class="why"><x-ic name="checkc" />Description explains the work</div>
                        <div class="why" style="color:var(--ink-3)">
                            <span style="color:var(--ink-4);display:flex"><x-ic name="clock" w="14" /></span>Instructions can still be edited after publishing
                        </div>
                    </div>
                    <div class="card-foot">
                        <div class="fs12-5 c-3 lh15">Published requests are checked by ShiftLink TZ moderation before appearing in public search.</div>
                    </div>
                </div>

                <div class="card mt16">
                    <div class="card-body">
                        <div class="f ac g10 mb10">
                            <span style="width:34px;height:34px;border-radius:var(--r-sm);background:var(--teal-050);color:var(--teal-700);display:flex;align-items:center;justify-content:center;flex:none"><x-ic name="users" w="16" /></span>
                            <div>
                                <div class="fs13-5 fw65">{{ $availableWorkers }} verified {{ Str::plural('worker', $availableWorkers) }}</div>
                                <div class="fs12 c-3">Match-ready in {{ $employerLocation?->name ?? 'your area' }}</div>
                            </div>
                        </div>
                        <div class="fs12 c-3 lh15">Counted from workers with a complete profile, verified identity and availability set. The ranked match list is produced once the request is published.</div>
                    </div>
                </div>

                <div class="alert a-neutral mt16"><x-ic name="money" />
                    <div class="fs12-5 lh15">Every amount on ShiftLink TZ is published with its pay basis. A rate without one cannot be saved.</div>
                </div>
            </div>

        </div>
    </form>
</x-layouts.employer>
