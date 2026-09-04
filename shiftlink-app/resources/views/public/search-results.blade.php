@php
    $activeChips = [];
    if (! empty($filters['q'])) $activeChips[] = ['label' => $filters['q'], 'key' => 'q'];
    if (! empty($filters['location'])) $activeChips[] = ['label' => $locations->firstWhere('slug', $filters['location'])?->name, 'key' => 'location'];
    if (! empty($filters['category'])) $activeChips[] = ['label' => $categories->firstWhere('slug', $filters['category'])?->name, 'key' => 'category'];
    if (! empty($filters['work_type'])) $activeChips[] = ['label' => $workTypes->firstWhere('slug', $filters['work_type'])?->name, 'key' => 'work_type'];
    if (! empty($filters['pay_basis'])) $activeChips[] = ['label' => $payBases[$filters['pay_basis']] ?? null, 'key' => 'pay_basis'];
    if (! empty($filters['date_from'])) $activeChips[] = ['label' => 'From '.\Illuminate\Support\Carbon::parse($filters['date_from'])->format('j M Y'), 'key' => 'date_from'];
    if (! empty($filters['date_to'])) $activeChips[] = ['label' => 'To '.\Illuminate\Support\Carbon::parse($filters['date_to'])->format('j M Y'), 'key' => 'date_to'];
    $activeChips = array_values(array_filter($activeChips, fn ($c) => filled($c['label'])));

    $headline = collect([
        $filters['work_type'] ?? null ? $workTypes->firstWhere('slug', $filters['work_type'])?->name : null,
        $filters['category'] ?? null ? $categories->firstWhere('slug', $filters['category'])?->name : 'Flexible',
        'work',
        $filters['location'] ?? null ? 'in '.$locations->firstWhere('slug', $filters['location'])?->name : 'across Tanzania',
    ])->filter()->implode(' ');
@endphp

<x-layouts.public title="Search Results" active="find-work">
    @push('head')
        <style>
            .sr-bar{background:#F7F9FC;border-bottom:1px solid var(--line)}
            .sr-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr auto;gap:10px;align-items:end;padding:16px 0}
            .layout{display:grid;grid-template-columns:264px 1fr;gap:26px;padding:26px 0 56px;align-items:start}
            .fpanel{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);position:sticky;top:20px}
            .fgroup{padding:15px 16px;border-bottom:1px solid var(--line-2)}
            .fgroup:last-child{border-bottom:0}
            .fgroup h5{font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3);margin-bottom:11px}
            .fopt{display:flex;align-items:center;gap:9px;font-size:13px;color:var(--ink-2);padding:4px 0}
            .fopt .cnt{margin-left:auto;font-size:11.5px;color:var(--ink-4);font-variant-numeric:tabular-nums}
            .sugg{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:22px;text-align:left}
            .sg{border:1px solid var(--line);border-radius:var(--r-lg);padding:16px;background:#fff}
            .sg h5{font-size:13px;font-weight:650;display:flex;align-items:center;gap:8px}
            .sg h5 svg{width:15px;height:15px;color:var(--teal-600)}
            .sg p{font-size:12.5px;color:var(--ink-3);margin-top:6px;line-height:1.5}
            @media (max-width:1000px){.layout{grid-template-columns:1fr}.fpanel{position:static}.sr-grid{grid-template-columns:1fr 1fr}.sugg{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="sr-bar">
        <div class="wrap">
            <form class="sr-grid" method="GET" action="{{ route('public.search') }}">
                <div class="field">
                    <label class="label" for="s-q">Keyword</label>
                    <input class="input" type="search" id="s-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Role or keyword">
                </div>
                <div class="field">
                    <label class="label" for="s-location">Location</label>
                    <select class="select" id="s-location" name="location">
                        <option value="">All locations</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->slug }}" @selected(($filters['location'] ?? null) === $location->slug)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="s-category">Category</label>
                    <select class="select" id="s-category" name="category">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? null) === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="s-work-type">Work type</label>
                    <select class="select" id="s-work-type" name="work_type">
                        <option value="">All work types</option>
                        @foreach($workTypes as $type)
                            <option value="{{ $type->slug }}" @selected(($filters['work_type'] ?? null) === $type->slug)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="s-date">Date from</label>
                    <input class="input" type="date" id="s-date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" min="{{ now()->toDateString() }}">
                </div>
                <div class="field">
                    <span class="label" style="visibility:hidden">Go</span>
                    <button class="btn btn-navy" type="submit"><x-ic name="search" />Update Search</button>
                </div>
                @if(($filters['pay_basis'] ?? null))<input type="hidden" name="pay_basis" value="{{ $filters['pay_basis'] }}">@endif
                @if($sort !== 'soonest')<input type="hidden" name="sort" value="{{ $sort }}">@endif
            </form>
        </div>
    </div>

    <div class="wrap">
        <div class="layout">

            <aside class="fpanel">
                <div class="fgroup f ac jb" style="padding:12px 16px">
                    <span class="fs13 fw65">Refine results</span>
                    <a class="fs12 fw6 c-teal" href="{{ route('public.search') }}">Clear all</a>
                </div>

                <div class="fgroup">
                    <h5>Pay basis</h5>
                    @foreach($payBases as $value => $label)
                        @php($on = ($filters['pay_basis'] ?? null) === $value)
                        <a class="fopt" href="{{ request()->fullUrlWithQuery(['pay_basis' => $on ? null : $value, 'page' => null]) }}">
                            <span class="box {{ $on ? 'on' : '' }}">@if($on)<x-ic name="check" />@endif</span>
                            {{ $label }}<span class="cnt">{{ $facets['payBasis'][$value] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="fgroup">
                    <h5>Work type</h5>
                    @foreach($workTypes as $type)
                        @php($on = ($filters['work_type'] ?? null) === $type->slug)
                        <a class="fopt" href="{{ request()->fullUrlWithQuery(['work_type' => $on ? null : $type->slug, 'page' => null]) }}">
                            <span class="box {{ $on ? 'on' : '' }}">@if($on)<x-ic name="check" />@endif</span>
                            {{ $type->name }}<span class="cnt">{{ $facets['workType'][$type->slug] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="fgroup">
                    <h5>Category</h5>
                    @foreach($categories as $category)
                        @php($on = ($filters['category'] ?? null) === $category->slug)
                        <a class="fopt" href="{{ request()->fullUrlWithQuery(['category' => $on ? null : $category->slug, 'page' => null]) }}">
                            <span class="box {{ $on ? 'on' : '' }}">@if($on)<x-ic name="check" />@endif</span>
                            {{ $category->name }}<span class="cnt">{{ $facets['category'][$category->slug] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="fgroup">
                    <h5>Location</h5>
                    @foreach($locations as $location)
                        @php($on = ($filters['location'] ?? null) === $location->slug)
                        <a class="fopt" href="{{ request()->fullUrlWithQuery(['location' => $on ? null : $location->slug, 'page' => null]) }}">
                            <span class="box {{ $on ? 'on' : '' }}">@if($on)<x-ic name="check" />@endif</span>
                            {{ $location->name }}<span class="cnt">{{ $facets['location'][$location->slug] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="fgroup bg-l" style="border-radius:0 0 var(--r-lg) var(--r-lg)">
                    <div class="fs12-5 c-2 lh15"><b class="c-1">Want shifts picked for you?</b><br>Create a worker profile to receive matched shifts in the app.</div>
                    <a class="btn btn-sm btn-primary btn-block mt10" href="{{ route('auth.register.worker') }}">Create Worker Profile</a>
                </div>
            </aside>

            <div>
                <div class="f ac jb mb16 wrapf g12">
                    <div>
                        <h1 style="font-size:21px;letter-spacing:-.024em">{{ $headline }}</h1>
                        <p class="fs13 c-3 mt4">{{ $results->total() }} available {{ Str::plural('shift', $results->total()) }} match your filters</p>
                    </div>
                    @if($results->total() > 0)
                        <form class="f ac g10" method="GET" action="{{ route('public.search') }}">
                            @foreach($filters as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <label class="fs12-5 c-3" for="s-sort">Sort by</label>
                            <select class="select" id="s-sort" name="sort" data-autosubmit style="width:170px;height:36px;font-size:13px">
                                <option value="soonest" @selected($sort === 'soonest')>Soonest start date</option>
                                <option value="newest" @selected($sort === 'newest')>Recently published</option>
                                <option value="pay_high" @selected($sort === 'pay_high')>Highest pay amount</option>
                                <option value="pay_low" @selected($sort === 'pay_low')>Lowest pay amount</option>
                            </select>
                        </form>
                    @endif
                </div>

                @if($activeChips)
                    <div class="f wrapf g8 mb16">
                        @foreach($activeChips as $chip)
                            <a class="chip sel" href="{{ request()->fullUrlWithQuery([$chip['key'] => null, 'page' => null]) }}">{{ $chip['label'] }}<x-ic name="x" /></a>
                        @endforeach
                    </div>
                @endif

                @if($results->total() > 0)
                    <div class="fc g12">
                        @foreach($results as $shift)
                            <div class="listing">
                                <div>
                                    <div class="f ac g10 wrapf">
                                        <h4>{{ $shift->title }}</h4>
                                        <span class="badge b-teal">{{ $shift->workType->name }}</span>
                                    </div>
                                    <div class="co">
                                        <x-ic name="building" w="14" />{{ $shift->employer->name }}
                                        @if($shift->employer->isApproved())
                                            <span class="badge b-ok" style="margin-left:2px"><x-ic name="shieldcheck" />Verified company</span>
                                        @endif
                                    </div>
                                    <div class="meta">
                                        <span class="mini-tag"><x-ic name="pin" />{{ $shift->area ? $shift->area.', ' : '' }}{{ $shift->location->name }}</span>
                                        <span class="mini-tag"><x-ic name="cal" />{{ $shift->work_date->format('D j M Y') }}</span>
                                        <span class="mini-tag"><x-ic name="clock" />{{ $shift->timeRange() }}</span>
                                        <span class="mini-tag"><x-ic :name="$shift->category->icon" />{{ $shift->category->name }}</span>
                                    </div>
                                </div>
                                <div class="rhs">
                                    <div>
                                        <div class="amt">{{ \App\Support\Money::amount($shift->pay_amount) }} <span class="basis">{{ $shift->pay_basis->suffix() }}</span></div>
                                        <div class="vac">{{ $shift->positionsRemaining() }} {{ Str::plural('worker', $shift->positionsRemaining()) }} needed</div>
                                    </div>
                                    <a class="btn btn-sm btn-outline mt12" href="{{ route('public.shift', $shift) }}">View Shift<x-ic name="arrow" /></a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt20">
                        {{ $results->onEachSide(1)->links('pagination.public') }}
                    </div>

                    <div class="alert a-info mt20"><x-ic name="info" />
                        <div><span class="at">Public results show shift details only</span>
                            Match scores and personalised recommendations are part of the ShiftLink TZ worker app. Register and complete your profile to see which of these shifts fit you and why.</div>
                    </div>
                @else
                    {{-- Approved "No search results" state --}}
                    <div class="card">
                        <div class="empty" style="padding:56px 24px 20px">
                            <span class="ei"><x-ic name="search" /></span>
                            <h4>No shifts match this search right now</h4>
                            <p>There are no published staffing requests matching every filter you selected. New staffing requests are published every day, so try widening your search or check back soon.</p>
                            <div class="f g10 mt16 wrapf jc">
                                <a class="btn btn-primary" href="{{ route('public.search') }}"><x-ic name="refresh" />Clear filters and search again</a>
                                <a class="btn btn-outline" href="{{ route('public.find-work') }}">Browse all categories</a>
                            </div>
                        </div>
                        <div style="padding:0 32px 32px">
                            <div class="sugg">
                                <div class="sg">
                                    <h5><x-ic name="pin" />Widen the location</h5>
                                    <p>{{ collect($facets['location'])->sum() }} {{ Str::plural('shift', collect($facets['location'])->sum()) }} are open across the other cities on the platform.</p>
                                    <a class="btn btn-sm btn-outline mt10" href="{{ request()->fullUrlWithQuery(['location' => null, 'page' => null]) }}">Search all cities</a>
                                </div>
                                <div class="sg">
                                    <h5><x-ic name="briefcase" />Try another work type</h5>
                                    <p>{{ collect($facets['workType'])->sortDesc()->keys()->first() ? $workTypes->firstWhere('slug', collect($facets['workType'])->sortDesc()->keys()->first())?->name.' has the most openings right now.' : 'Other work types may have openings right now.' }}</p>
                                    <a class="btn btn-sm btn-outline mt10" href="{{ request()->fullUrlWithQuery(['work_type' => null, 'page' => null]) }}">Remove work type filter</a>
                                </div>
                                <div class="sg">
                                    <h5><x-ic name="cal" />Look further ahead</h5>
                                    <p>Widening the date range shows staffing requests published for later in the month.</p>
                                    <a class="btn btn-sm btn-outline mt10" href="{{ request()->fullUrlWithQuery(['date_from' => null, 'date_to' => null, 'page' => null]) }}">Search any date</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert a-info mt20"><x-ic name="bell" />
                        <div><span class="at">Get told when work like this appears</span>
                            Create a worker profile, set your skills and availability, and the app will notify you when a matching shift is published in your area.</div>
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-layouts.public>
