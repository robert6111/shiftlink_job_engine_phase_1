<x-layouts.worker title="Skills &amp; Experience" active="account">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:14px}
            .scroll > *{flex:none}
            .exp{display:flex;gap:11px;padding:11px 0;border-bottom:1px solid var(--line-2)}
            .exp:last-child{border-bottom:0}
            .exp .ei{width:34px;height:34px;border-radius:var(--r-sm);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;flex:none}
            .exp .ei svg{width:16px;height:16px}
            .pick{display:none}
            .pick + .chip{cursor:pointer;user-select:none}
            .pick:checked + .chip{background:var(--teal-050);border-color:var(--teal-500);color:var(--teal-700);font-weight:650}
            .pick:focus-visible + .chip{outline:3px solid rgba(12,128,123,.35);outline-offset:1px}
            .skillgroup + .skillgroup{margin-top:14px}
            .skillgroup h5{font-size:11.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3);margin-bottom:8px}
        </style>
    @endpush

    <x-worker.topbar title="Skills &amp; experience" :back="route('worker.profile.edit')" :steps="$onboarding" :current="1"
        right='<span class="fs12-5 fw6 c-3">Step 2 of 4</span>' />

    <div class="scroll">

        @if($errors->any())
            <div class="alert a-err"><x-ic name="xc" />
                <div><span class="at">Check the highlighted fields</span>{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('worker.skills.update') }}" id="skills-form">
            @csrf
            @method('PUT')

            <div class="wcard">
                <div class="f ac jb mb10">
                    <div class="fs11 fw7 c-3" style="letter-spacing:.06em">MY SKILLS <span class="req">*</span></div>
                    <span class="fs12 c-3">{{ count($selectedSkillIds) }} selected</span>
                </div>

                @foreach($categories as $category)
                    @continue($category->skills->isEmpty())
                    <div class="skillgroup">
                        <h5>{{ $category->name }}</h5>
                        <div class="f wrapf g7" style="gap:7px">
                            @foreach($category->skills as $skill)
                                <label>
                                    <input class="pick" type="checkbox" name="skills[]" value="{{ $skill->id }}"
                                           @checked(in_array($skill->id, old('skills', $selectedSkillIds)))>
                                    <span class="chip">{{ $skill->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <p class="hint mt10">Skills carry the largest weight ({{ config('shiftlink.matching.weights.skills') }} of {{ array_sum(config('shiftlink.matching.weights')) }}) when the platform matches you to a staffing request.</p>
                <x-field-error name="skills" />
            </div>

            <div class="wcard mt14">
                <div class="fs11 fw7 c-3 mb10" style="letter-spacing:.06em">PREFERRED CATEGORIES</div>
                <div class="f wrapf g7" style="gap:7px">
                    @foreach($categories as $category)
                        <label>
                            <input class="pick" type="checkbox" name="preferred_categories[]" value="{{ $category->id }}"
                                   @checked(in_array($category->id, old('preferred_categories', $selectedCategoryIds)))>
                            <span class="chip">{{ $category->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="wcard mt14">
                <div class="fs11 fw7 c-3 mb10" style="letter-spacing:.06em">WORK PREFERENCES</div>
                <div class="f wrapf g7" style="gap:7px">
                    @foreach($workTypes as $type)
                        <label>
                            <input class="pick" type="checkbox" name="preferred_work_types[]" value="{{ $type->id }}"
                                   @checked(in_array($type->id, old('preferred_work_types', $selectedWorkTypeIds)))>
                            <span class="chip">{{ $type->name }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="fc g14 mt14" style="padding-top:12px;border-top:1px solid var(--line-2)">
                    <label class="check">
                        <input type="checkbox" name="accepts_weekends" value="1" style="width:16px;height:16px"
                               @checked(old('accepts_weekends', $profile->preference?->accepts_weekends ?? true))>
                        I can work weekends
                    </label>
                    <label class="check">
                        <input type="checkbox" name="accepts_night_shifts" value="1" style="width:16px;height:16px"
                               @checked(old('accepts_night_shifts', $profile->preference?->accepts_night_shifts ?? false))>
                        I can work night shifts
                    </label>
                    <div class="field">
                        <label class="label" for="minimum_hourly_rate">Minimum hourly rate you will accept</label>
                        <input class="input" type="number" id="minimum_hourly_rate" name="minimum_hourly_rate" min="0" step="500"
                               value="{{ old('minimum_hourly_rate', $profile->preference?->minimum_hourly_rate) }}" placeholder="Optional, in TZS per hour">
                        <span class="hint">Guidance only. It does not hide shifts from you.</span>
                    </div>
                    <div class="field">
                        <label class="label" for="notice_hours">Notice you need before a shift</label>
                        <select class="select" id="notice_hours" name="notice_hours">
                            @foreach([2 => '2 hours', 6 => '6 hours', 12 => '12 hours', 24 => '1 day', 48 => '2 days'] as $hours => $label)
                                <option value="{{ $hours }}" @selected((int) old('notice_hours', $profile->preference?->notice_hours ?? 12) === $hours)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </form>

        <div class="wcard">
            <div class="f ac jb mb4">
                <div class="fs11 fw7 c-3" style="letter-spacing:.06em">EXPERIENCE</div>
                <button class="fs12 fw6 c-teal" type="button" data-open="add-experience"
                        style="background:none;border:0;cursor:pointer;font-family:inherit">+ Add</button>
            </div>

            @forelse($profile->experiences as $experience)
                <div class="exp">
                    <span class="ei"><x-ic :name="$experience->category?->icon ?? 'briefcase'" /></span>
                    <div class="fl1">
                        <div class="fs13-5 fw65">{{ $experience->role_title }}</div>
                        <div class="fs12 c-3 mt2">
                            {{ $experience->organisation ?: 'Not stated' }} &middot;
                            {{ $experience->months() }} {{ Str::plural('month', $experience->months()) }}
                            @if($experience->is_current) &middot; current @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('worker.experience.destroy', $experience) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-icon" type="submit" style="width:28px;height:28px" aria-label="Remove experience"><x-ic name="trash" w="13" /></button>
                    </form>
                </div>
            @empty
                <div class="empty" style="padding:18px 8px">
                    <span class="ei"><x-ic name="briefcase" /></span>
                    <h4 style="font-size:13.5px">No experience added yet</h4>
                    <p style="font-size:12.5px">Experience is worth {{ config('shiftlink.matching.weights.experience') }} points in matching. Add the roles you have done before.</p>
                </div>
            @endforelse

            <div class="fs12 c-3 mt10" style="padding-top:10px;border-top:1px solid var(--line-2)">
                Total recorded: <b class="c-1">{{ round($profile->total_experience_months / 12, 1) }} {{ Str::plural('year', round($profile->total_experience_months / 12, 1)) }}</b>
            </div>
        </div>

    </div>

    <x-worker.footer-action>
        <button class="btn btn-primary btn-block btn-lg" type="submit" form="skills-form">Save Preferences</button>
    </x-worker.footer-action>

    @push('sheets')
        <x-worker.sheet id="add-experience" title="Add experience">
            <form method="POST" action="{{ route('worker.experience.store') }}">
                @csrf
                <div class="fc g14">
                    <div class="field">
                        <label class="label" for="role_title">Role <span class="req">*</span></label>
                        <input class="input" type="text" id="role_title" name="role_title" value="{{ old('role_title') }}" required placeholder="e.g. Warehouse Assistant">
                        <x-field-error name="role_title" />
                    </div>
                    <div class="field">
                        <label class="label" for="organisation">Organisation</label>
                        <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation') }}">
                    </div>
                    <div class="field">
                        <label class="label" for="exp_category">Category</label>
                        <select class="select" id="exp_category" name="work_category_id">
                            <option value="">Choose a category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('work_category_id') == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid-2" style="gap:12px">
                        <div class="field">
                            <label class="label" for="started_on">Started <span class="req">*</span></label>
                            <input class="input" type="date" id="started_on" name="started_on" value="{{ old('started_on') }}" max="{{ now()->toDateString() }}" required>
                            <x-field-error name="started_on" />
                        </div>
                        <div class="field">
                            <label class="label" for="ended_on">Ended</label>
                            <input class="input" type="date" id="ended_on" name="ended_on" value="{{ old('ended_on') }}" max="{{ now()->toDateString() }}">
                            <x-field-error name="ended_on" />
                        </div>
                    </div>
                    <label class="check">
                        <input type="checkbox" name="is_current" value="1" style="width:16px;height:16px" @checked(old('is_current'))>
                        This is my current role
                    </label>
                    <div class="field">
                        <label class="label" for="summary">What did you do?</label>
                        <textarea class="textarea" id="summary" name="summary" style="min-height:64px" maxlength="1000">{{ old('summary') }}</textarea>
                    </div>
                </div>
                <div class="f g10 mt16">
                    <button class="btn btn-outline fl1" type="button" data-close>Cancel</button>
                    <button class="btn btn-primary fl1" type="submit">Add experience</button>
                </div>
            </form>
        </x-worker.sheet>
    @endpush
</x-layouts.worker>
