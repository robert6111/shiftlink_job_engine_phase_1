@php
    $done = collect($onboarding)->where('done', true)->count();
    $total = count($onboarding);
    $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
@endphp
<x-layouts.worker title="Recommended Shifts" active="shifts">
    @push('head')
        <style>
            .device{background:#F4F6FA}
            .scroll{flex:1;overflow-y:auto;padding:12px 16px;display:flex;flex-direction:column;gap:11px}
            .scroll > *{flex:none}
            .why-line{display:flex;align-items:flex-start;gap:6px;font-size:11.5px;color:var(--teal-700);font-weight:550;margin-top:9px;padding-top:9px;border-top:1px dashed var(--line);line-height:1.45}
            .why-line svg{width:12px;height:12px;flex:none;margin-top:2px}
            .todo{display:flex;align-items:center;gap:11px;padding:11px 0;border-bottom:1px solid var(--line-2)}
            .todo:last-child{border-bottom:0}
            .todo .ti2{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex:none}
            .todo .tt3{font-size:13px;font-weight:650}
            .todo .ts3{font-size:11.5px;color:var(--ink-3);margin-top:2px}
        </style>
    @endpush

    <div style="background:#fff;flex:none">
        <x-partials.statusbar dark />
        <div class="w-topbar" style="border-bottom:0">
            <h1>Recommended for you</h1>
            @if($ready)
                <button class="btn-icon" type="button" data-open="match-filters" aria-label="Filter shifts"><x-ic name="sliders" /></button>
            @endif
        </div>
        @if($ready)
            <div style="padding:0 16px 12px" class="w-tabs">
                <a href="{{ route('worker.recommended') }}" class="{{ ! request()->hasAny(['category', 'work_type']) && ($filters['sort'] ?? 'match') === 'match' ? 'on' : '' }}">All</a>
                <a href="{{ route('worker.recommended', ['sort' => 'soonest']) }}" class="{{ ($filters['sort'] ?? null) === 'soonest' ? 'on' : '' }}">Soonest</a>
                <a href="{{ route('worker.recommended', ['sort' => 'pay']) }}" class="{{ ($filters['sort'] ?? null) === 'pay' ? 'on' : '' }}">Best pay</a>
                @foreach($categories->take(3) as $category)
                    <a href="{{ route('worker.recommended', ['category' => $category->slug]) }}"
                       class="{{ ($filters['category'] ?? null) === $category->slug ? 'on' : '' }}">{{ $category->name }}</a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="scroll">

        @if(! $ready)
            {{-- Approved "No recommendations yet" state. A match score is never
                 shown while the profile lacks the data to produce one. --}}
            <div class="wcard t-c" style="padding:26px 18px 20px">
                <span style="width:56px;height:56px;border-radius:50%;background:var(--navy-050);color:var(--navy-600);display:flex;align-items:center;justify-content:center;margin:0 auto 14px">
                    <x-ic name="target" w="26" /></span>
                <h3 style="font-size:16px;letter-spacing:-.018em">No recommendations yet</h3>
                <p class="fs13 c-2 mt8 lh16">Matching needs a little more information about you. Finish the steps below and shifts that suit you will appear here.</p>
            </div>

            <div class="wcard">
                <div class="f ac jb mb10">
                    <span class="fs13-5 fw65">Profile completeness</span>
                    <span class="fs13 fw75 c-teal">{{ $percent }}%</span>
                </div>
                <div class="meter" style="height:8px"><i style="width:{{ $percent }}%"></i></div>
                <p class="hint mt8">{{ $done }} of {{ $total }} steps complete. Every step feeds one of the six matching factors.</p>
            </div>

            <div class="wcard p0">
                <div class="p14" style="padding-bottom:2px"><h3 style="font-size:14px">Finish your profile</h3></div>
                <div style="padding:0 14px 12px">
                    @foreach($onboarding as $step)
                        <div class="todo {{ $step['done'] ? 'done' : '' }}">
                            <span class="ti2" style="background:var({{ $step['done'] ? '--ok-bg' : '--warn-bg' }});color:var({{ $step['done'] ? '--ok-fg' : '--warn-fg' }})">
                                <x-ic :name="$step['done'] ? 'check' : 'spark'" w="15" />
                            </span>
                            <div class="fl1">
                                <div class="tt3">{{ $step['label'] }}</div>
                                <div class="ts3">
                                    @switch($step['key'])
                                        @case('profile') Name, city and travel distance @break
                                        @case('skills') Skills carry {{ config('shiftlink.matching.weights.skills') }} of {{ array_sum(config('shiftlink.matching.weights')) }} match points @break
                                        @case('documents') Required before you can be verified @break
                                        @default You are only matched to times you open
                                    @endswitch
                                </div>
                            </div>
                            @if($step['done'])
                                <span class="badge b-ok">Done</span>
                            @else
                                <a class="btn btn-sm btn-primary" href="{{ $step['url'] }}">Open</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="alert a-info"><x-ic name="info" />
                <div class="fs12-5 lh15">You can still browse and search all available shifts while you finish your profile.</div>
            </div>

            <a class="btn btn-outline btn-block" href="{{ route('public.find-work') }}"><x-ic name="search" />Browse all shifts</a>
        @else
            <div class="f ac jb" style="padding:0 2px">
                <span class="fs12 c-3">{{ $scores->count() }} {{ Str::plural('shift', $scores->count()) }} matched to your profile</span>
                <span class="fs12 c-3">Updated {{ optional($scores->max('calculated_at'))->format('H:i') ?? now()->format('H:i') }}</span>
            </div>

            @forelse($scores as $score)
                @php($shift = $score->staffingRequest)
                <div class="shift-card">
                    <div class="f as jb g10">
                        <div class="fl1">
                            <h4>{{ $shift->title }}</h4>
                            <div class="sc-co">{{ $shift->employer->name }} &middot; {{ $shift->area ?: $shift->location->name }}</div>
                        </div>
                        <span class="matchpill"><x-ic name="target" />{{ $score->percentage() }}%</span>
                    </div>
                    <div class="sc-meta">
                        <span class="mini-tag"><x-ic name="cal" />{{ $shift->work_date->format('D j M') }}</span>
                        <span class="mini-tag"><x-ic name="clock" />{{ $shift->timeRange() }}</span>
                        <span class="mini-tag"><x-ic name="briefcase" />{{ $shift->workType->name }}</span>
                    </div>
                    @if($score->reasons())
                        <div class="why-line"><x-ic name="checkc" />{{ collect($score->reasons())->take(2)->implode(' · ') }}</div>
                    @endif
                    <div class="sc-foot">
                        <span class="sc-pay tzs">{{ \App\Support\Money::amount($shift->pay_amount) }} <span class="basis">{{ $shift->pay_basis->suffix() }}</span></span>
                        <a class="btn btn-sm btn-primary" href="{{ route('worker.shift.show', $shift) }}">View Shift</a>
                    </div>
                </div>
            @empty
                <div class="wcard">
                    <div class="empty" style="padding:28px 12px">
                        <span class="ei"><x-ic name="search" /></span>
                        <h4 style="font-size:15px">Nothing matches those filters</h4>
                        <p style="font-size:12.5px">No published shift currently reaches your match threshold with these filters applied.</p>
                        <div class="f g8 mt14 wrapf jc">
                            <a class="btn btn-sm btn-primary" href="{{ route('worker.recommended') }}"><x-ic name="refresh" />Clear filters</a>
                            <a class="btn btn-sm btn-outline" href="{{ route('worker.availability.index') }}">Open more availability</a>
                        </div>
                    </div>
                </div>
            @endforelse
        @endif

    </div>

    @if($ready)
        @push('sheets')
            <x-worker.sheet id="match-filters" title="Filter recommendations">
                <form method="GET" action="{{ route('worker.recommended') }}">
                    <div class="fc g14">
                        <div class="field">
                            <label class="label" for="f-cat">Category</label>
                            <select class="select" id="f-cat" name="category">
                                <option value="">All categories</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? null) === $category->slug)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="f-type">Work type</label>
                            <select class="select" id="f-type" name="work_type">
                                <option value="">All work types</option>
                                @foreach($workTypes as $type)
                                    <option value="{{ $type->slug }}" @selected(($filters['work_type'] ?? null) === $type->slug)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="label" for="f-sort">Order by</label>
                            <select class="select" id="f-sort" name="sort">
                                <option value="match" @selected(($filters['sort'] ?? 'match') === 'match')>Best match</option>
                                <option value="soonest" @selected(($filters['sort'] ?? null) === 'soonest')>Soonest start</option>
                                <option value="pay" @selected(($filters['sort'] ?? null) === 'pay')>Highest pay amount</option>
                            </select>
                        </div>
                    </div>
                    <div class="f g10 mt16">
                        <a class="btn btn-outline fl1" href="{{ route('worker.recommended') }}">Clear</a>
                        <button class="btn btn-primary fl1" type="submit">Apply filters</button>
                    </div>
                </form>
            </x-worker.sheet>
        @endpush
    @endif
</x-layouts.worker>
