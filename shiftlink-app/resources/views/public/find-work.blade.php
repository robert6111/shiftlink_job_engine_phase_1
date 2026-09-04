<x-layouts.public title="Find Work" active="find-work">
    @push('head')
        <style>
            .fw-hero{background:linear-gradient(160deg,#071D36,#0A2342 55%,#123256);color:#fff;padding:44px 0 76px;position:relative;overflow:hidden}
            .fw-hero::after{content:"";position:absolute;right:-140px;top:-180px;width:560px;height:560px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.18),rgba(16,156,149,0) 68%)}
            .fw-hero h1{font-size:36px;color:#fff;letter-spacing:-.03em;line-height:1.15}
            .fw-hero .inner{text-align:center;max-width:720px;margin:0 auto}
            .filters{background:#fff;border-radius:var(--r-lg);box-shadow:0 8px 28px rgba(6,25,47,.13);border:1px solid var(--line-2);padding:16px;margin-top:-46px;position:relative;z-index:3}
            .filters .fgrid{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
            .loc-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
            .loc{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:16px 18px;display:flex;align-items:center;gap:13px}
            .loc .li{width:36px;height:36px;border-radius:var(--r);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;flex:none}
            .loc .li svg{width:17px;height:17px}
            .loc h4{font-size:14px;font-weight:650}
            .loc p{font-size:12.5px;color:var(--ink-3);margin-top:2px}
            .wt-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
            .wt{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:18px}
            .wt h4{font-size:14px;font-weight:650;display:flex;align-items:center;gap:8px}
            .wt h4 svg{width:16px;height:16px;color:var(--teal-600)}
            .wt p{font-size:12.5px;color:var(--ink-2);margin-top:6px;line-height:1.55}
            @media (max-width:860px){.filters .fgrid{grid-template-columns:1fr 1fr}.loc-grid,.wt-grid{grid-template-columns:1fr}.filters{margin-top:-24px}}
        </style>
    @endpush

    <section class="fw-hero">
        <div class="wrap" style="position:relative;z-index:2">
            <div class="inner">
                <span class="eyebrow"><span class="dot"></span>Flexible work only — no permanent jobs</span>
                <h1 class="mt16">Find flexible work across Tanzania</h1>
                <p style="font-size:15px;line-height:1.62;color:rgba(255,255,255,.76);margin-top:14px">
                    Start with a filter, a category or a city. Choose what suits you, then search to see the shifts employers are currently requesting.</p>
            </div>
        </div>
    </section>

    <div class="wrap">
        <form class="filters" method="GET" action="{{ route('public.search') }}">
            <div class="fgrid">
                <div class="field">
                    <label class="label" for="f-location">Location</label>
                    <select class="select" id="f-location" name="location">
                        <option value="">Choose city</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->slug }}">{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="f-category">Category</label>
                    <select class="select" id="f-category" name="category">
                        <option value="">Select category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->slug }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="f-work-type">Work type</label>
                    <select class="select" id="f-work-type" name="work_type">
                        <option value="">Select work type</option>
                        @foreach($workTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="label" for="f-date">Available from</label>
                    <input class="input" type="date" id="f-date" name="date_from" min="{{ now()->toDateString() }}">
                </div>
                <div class="field">
                    <label class="label" for="f-pay-basis">Pay basis</label>
                    <select class="select" id="f-pay-basis" name="pay_basis">
                        <option value="">Hour / Shift / Day</option>
                        @foreach(\App\Enums\PayBasis::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="f ac jb mt14 wrapf g12" style="padding-top:14px;border-top:1px solid var(--line-2)">
                <div class="f ac g8 fs12-5 c-3"><x-ic name="info" w="15" />Add a role or keyword to narrow your results further.</div>
                <div class="f g10 wrapf">
                    <div class="input-icon" style="width:290px">
                        <x-ic name="search" />
                        <input class="input" type="search" name="q" placeholder="Role or keyword — e.g. waiter" aria-label="Role or keyword">
                    </div>
                    <button class="btn btn-navy" type="submit"><x-ic name="search" />Search Work</button>
                </div>
            </div>
        </form>
    </div>

    <section class="sec" style="padding-top:52px">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:26px">
                <div class="kicker">Browse by category</div>
                <h2 style="font-size:26px">What kind of work are you looking for?</h2>
            </div>
            <div class="cat-grid">
                @foreach($categories as $category)
                    <a class="cat" href="{{ route('public.search', ['category' => $category->slug]) }}">
                        <div class="ci"><x-ic :name="$category->icon" /></div>
                        <h4>{{ $category->name }}</h4>
                        <p>{{ $category->description }}</p>
                        <div class="cf">
                            {{ $category->open_count > 0 ? $category->open_count.' open '.Str::plural('shift', $category->open_count) : 'View shifts' }}
                            <x-ic name="arrow" />
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sec alt" style="padding:52px 0">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:26px">
                <div class="kicker">Browse by location</div>
                <h2 style="font-size:26px">Where do you want to work?</h2>
            </div>
            <div class="loc-grid">
                @foreach($locations as $location)
                    <a class="loc" href="{{ route('public.search', ['location' => $location->slug]) }}">
                        <span class="li"><x-ic name="pin" /></span>
                        <div>
                            <h4>{{ $location->name }}</h4>
                            <p>
                                @if($location->open_count > 0)
                                    {{ $location->open_count }} open {{ Str::plural('shift', $location->open_count) }} · {{ $location->region }}
                                @else
                                    No open shifts right now · {{ $location->region }}
                                @endif
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="fs12-5 c-3 mt16 f ac g6"><x-ic name="info" w="14" />Locations shown are the cities currently configured on the platform.</div>
        </div>
    </section>

    <section class="sec" style="padding:52px 0">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:26px">
                <div class="kicker">Browse by work type</div>
                <h2 style="font-size:26px">ShiftLink TZ supports flexible work only</h2>
                <p>Every opportunity on the platform falls into one of these {{ $workTypes->count() }} work types. Permanent roles are not listed on ShiftLink TZ.</p>
            </div>
            <div class="wt-grid">
                @foreach($workTypes as $type)
                    <a class="wt" href="{{ route('public.search', ['work_type' => $type->slug]) }}">
                        <h4><x-ic :name="$type->slug === 'seasonal' ? 'sun' : ($type->slug === 'internship-attachment' ? 'grad' : 'clock')" />{{ $type->name }}</h4>
                        <p>{{ $type->description }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sec" style="padding-top:0;padding-bottom:60px">
        <div class="wrap">
            <div class="cta-band">
                <div>
                    <h2>Create a worker profile to unlock your personalised feed</h2>
                    <p>Browsing and searching is open to everyone. Once you register, verify your identity and set your availability, the ShiftLink TZ worker app matches you to suitable shifts and shows you why each one fits.</p>
                    <div class="f g20 mt20 fs12-5 c-w7 wrapf">
                        <span class="f ac g8"><x-ic name="checkc" w="15" />Free for workers</span>
                        <span class="f ac g8"><x-ic name="checkc" w="15" />One profile, every shift</span>
                        <span class="f ac g8"><x-ic name="checkc" w="15" />You set your availability</span>
                    </div>
                </div>
                <div class="f g12 fn">
                    <a class="btn btn-lg btn-primary" href="{{ route('auth.register.worker') }}">Create Worker Profile</a>
                    <a class="btn btn-lg btn-outline-light" href="{{ route('auth.login') }}">Log In</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
