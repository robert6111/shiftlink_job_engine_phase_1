@php
    $featured = \App\Models\StaffingRequest::publiclyVisible()
        ->with(['location:id,name', 'workType:id,name'])
        ->orderByDesc('published_at')
        ->first();
@endphp
<x-layouts.public title="Flexible work, reliable temporary staffing">
    @push('head')
        <style>
            .hero-visual{position:relative}
            .flowcard{background:#fff;border-radius:var(--r-lg);box-shadow:0 18px 44px rgba(3,15,30,.34);overflow:hidden}
            .flowcard .fh{padding:14px 16px;border-bottom:1px solid var(--line-2);display:flex;align-items:center;justify-content:space-between}
            .flowchain{display:flex;align-items:center;gap:0;padding:14px 16px;background:#FAFBFD;border-top:1px solid var(--line-2)}
            .flowchain .fs{flex:1;text-align:center}
            .flowchain .fd{width:9px;height:9px;border-radius:50%;background:var(--teal-500);margin:0 auto 6px}
            .flowchain .fd.pend{background:#fff;border:2px solid var(--line)}
            .flowchain .fl{font-size:10px;font-weight:650;color:var(--ink-2);letter-spacing:.01em;line-height:1.25}
            .flowchain .fl.pend{color:var(--ink-4)}
            .sidecard{background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);border-radius:var(--r);padding:12px 14px;backdrop-filter:blur(4px)}
            .pwaprev{display:grid;grid-template-columns:288px 1fr;gap:52px;align-items:center}
            .pwafeat{display:flex;gap:12px;padding:13px 0;border-bottom:1px solid var(--line-2)}
            .pwafeat:last-child{border-bottom:0}
            .pwafeat .n{width:26px;height:26px;border-radius:50%;background:var(--navy-800);color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex:none}

            @media (max-width:640px){
              .pwaprev{grid-template-columns:1fr}
            }
        </style>
    @endpush

    <x-slot:hero>
        <div class="hero">
            <x-partials.public-nav active="" :dark="true" />

            <div class="wrap">
                <div class="hero-in">
                    <div>
                        <span class="eyebrow"><span class="dot"></span>{{ $workTypes->pluck('name')->implode(' • ') }}</span>
                        <h1>Flexible work when you need it.<br><em>Reliable workers</em> when your business needs them.</h1>
                        <p class="lede">ShiftLink TZ connects verified Tanzanian workers with employers through one simple digital staffing workflow — request, match, book, attend, approve. Built for flexible work only.</p>
                        <div class="hero-cta">
                            <a class="btn btn-lg btn-primary" href="{{ route('public.find-work') }}"><x-ic name="search" />Find Work</a>
                            <a class="btn btn-lg btn-outline-light" href="{{ route('public.hire-workers') }}"><x-ic name="building" />Hire Workers</a>
                        </div>
                        <div class="hero-notes">
                            <div><x-ic name="shieldcheck" />Verified workers &amp; companies</div>
                            <div><x-ic name="money" />Every rate shows its pay basis</div>
                            <div><x-ic name="clock" />Attendance approved by employer</div>
                        </div>
                    </div>

                    <div class="hero-visual">
                        <div class="flowcard">
                            <div class="fh">
                                <div>
                                    <div class="fs11 fw7 c-3" style="letter-spacing:.08em;text-transform:uppercase">Staffing request</div>
                                    <div class="fs15 fw65 mt2">{{ $featured?->title ?? 'Request the people you need' }}</div>
                                </div>
                                @if($featured)
                                    <span class="badge b-teal">{{ $featured->workType->name }}</span>
                                @endif
                            </div>
                            @if($featured)
                                <div style="padding:14px 16px">
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Location</span><span class="fw6 c-1">{{ $featured->area ? $featured->area.', ' : '' }}{{ $featured->location->name }}</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Date &amp; time</span><span class="fw6 c-1">{{ $featured->work_date->format('D j M') }} · {{ $featured->timeRange() }}</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Workers needed</span><span class="fw6 c-1">{{ $featured->headcount }} {{ Str::plural('person', $featured->headcount) }}</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0 0"><span>Pay</span><span class="fw7 c-1"><x-pay :amount="$featured->pay_amount" :basis="$featured->pay_basis" /></span></div>
                                </div>
                            @else
                                <div style="padding:14px 16px">
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Role</span><span class="fw6 c-1">Set by the employer</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Date &amp; time</span><span class="fw6 c-1">A single shift or a run of shifts</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0"><span>Workers needed</span><span class="fw6 c-1">One person or a whole team</span></div>
                                    <div class="f jb fs12-5 c-2" style="padding:5px 0 0"><span>Pay</span><span class="fw6 c-1">Always stated per hour, per shift or per day</span></div>
                                </div>
                            @endif
                            <div class="flowchain">
                                <div class="fs"><div class="fd"></div><div class="fl">Requested</div></div>
                                <div class="fs"><div class="fd"></div><div class="fl">Matched</div></div>
                                <div class="fs"><div class="fd"></div><div class="fl">Team booked</div></div>
                                <div class="fs"><div class="fd pend"></div><div class="fl pend">Attendance</div></div>
                                <div class="fs"><div class="fd pend"></div><div class="fl pend">Approved</div></div>
                            </div>
                        </div>
                        <div class="f g10 mt16">
                            <div class="sidecard fl1">
                                <div class="f ac g8"><span style="color:#7FD3CE;display:flex"><x-ic name="users" w="15" /></span><span class="fs11 fw7 c-w5" style="letter-spacing:.06em;text-transform:uppercase">For workers</span></div>
                                <div class="fs12-5 c-w7 mt6 lh15">Build one verified profile, set your availability and get matched to shifts near you.</div>
                            </div>
                            <div class="sidecard fl1">
                                <div class="f ac g8"><span style="color:#7FD3CE;display:flex"><x-ic name="briefcase" w="15" /></span><span class="fs11 fw7 c-w5" style="letter-spacing:.06em;text-transform:uppercase">For employers</span></div>
                                <div class="fs12-5 c-w7 mt6 lh15">Post a staffing request and review ranked, verified candidates with clear reasons.</div>
                            </div>
                        </div>
                        <div class="fs11 c-w5 t-c mt12">Illustration of the ShiftLink TZ staffing workflow</div>
                    </div>
                </div>
            </div>
        </div>
    </x-slot:hero>

    {{-- PUBLIC SEARCH --}}
    <div class="wrap">
        <form class="searchbar" method="GET" action="{{ route('public.search') }}">
            <div class="field">
                <label class="label" for="home-q">Role or keyword</label>
                <input class="input" type="search" id="home-q" name="q" placeholder="e.g. waiter, cashier, event staff">
            </div>
            <div class="field">
                <label class="label" for="home-location">Location</label>
                <select class="select" id="home-location" name="location">
                    <option value="">All locations</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->slug }}">{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="label" for="home-work-type">Work type</label>
                <select class="select" id="home-work-type" name="work_type">
                    <option value="">All work types</option>
                    @foreach($workTypes as $type)
                        <option value="{{ $type->slug }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="label" for="home-date">Date from</label>
                <input class="input" type="date" id="home-date" name="date_from" min="{{ now()->toDateString() }}">
            </div>
            <div class="field">
                <span class="label" style="visibility:hidden">Go</span>
                <button class="btn btn-navy" style="height:40px" type="submit"><x-ic name="search" />Search</button>
            </div>
        </form>
    </div>

    {{-- WORK CATEGORIES --}}
    <section class="sec">
        <div class="wrap">
            <div class="sec-head">
                <div class="kicker">Work categories</div>
                <h2>Flexible work across the sectors that need people most</h2>
                <p>ShiftLink TZ covers short-term, shift-based and seasonal roles only. Browse a category to see what employers are currently requesting.</p>
            </div>
            <div class="cat-grid">
                @foreach($categories as $category)
                    <a class="cat" href="{{ route('public.search', ['category' => $category->slug]) }}">
                        <div class="ci"><x-ic :name="$category->icon" /></div>
                        <h4>{{ $category->name }}</h4>
                        <p>{{ $category->description }}</p>
                        <div class="cf">Browse category<x-ic name="arrow" /></div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- HOW IT WORKS --}}
    <section class="sec navy">
        <div class="wrap">
            <div class="sec-head ctr">
                <div class="kicker">How ShiftLink works</div>
                <h2>One workflow, two sides</h2>
                <p>Workers build a reusable verified profile. Employers request the people they need. The platform handles matching, booking, attendance and ratings.</p>
            </div>

            <div class="f ac g12 mb20" style="margin-top:8px">
                <span style="color:#7FD3CE;display:flex"><x-ic name="user" w="17" /></span>
                <span class="fs13-5 fw7 c-w">For workers</span><span style="flex:1;height:1px;background:rgba(255,255,255,.13)"></span>
            </div>
            <div class="steps">
                <div class="step"><div class="sn">1</div><h4>Create profile</h4><p>Register with your phone or email</p></div>
                <div class="step"><div class="sn">2</div><h4>Verify</h4><p>Submit identity and documents</p></div>
                <div class="step"><div class="sn">3</div><h4>Set availability</h4><p>Choose your days and hours</p></div>
                <div class="step"><div class="sn">4</div><h4>Get matched</h4><p>See shifts that suit your profile</p></div>
                <div class="step"><div class="sn">5</div><h4>Work</h4><p>Check in, check out, get rated</p></div>
            </div>

            <div class="f ac g12 mb20" style="margin-top:44px">
                <span style="color:#7FD3CE;display:flex"><x-ic name="building" w="17" /></span>
                <span class="fs13-5 fw7 c-w">For employers</span><span style="flex:1;height:1px;background:rgba(255,255,255,.13)"></span>
            </div>
            <div class="steps">
                <div class="step"><div class="sn">1</div><h4>Create company</h4><p>Register and get verified</p></div>
                <div class="step"><div class="sn">2</div><h4>Request workers</h4><p>Role, date, time, headcount, pay</p></div>
                <div class="step"><div class="sn">3</div><h4>Review matches</h4><p>Ranked candidates with reasons</p></div>
                <div class="step"><div class="sn">4</div><h4>Confirm team</h4><p>Book workers and send instructions</p></div>
                <div class="step"><div class="sn">5</div><h4>Approve attendance</h4><p>Check hours, approve, rate</p></div>
            </div>
        </div>
    </section>

    {{-- FOR WORKERS --}}
    <section class="sec">
        <div class="wrap">
            <div class="split">
                <div>
                    <div class="kicker">For workers</div>
                    <h2 style="font-size:29px;line-height:1.22;letter-spacing:-.028em;margin-top:10px">Find flexible work without repeating the same application</h2>
                    <p style="font-size:14.5px;line-height:1.65;color:var(--ink-2);margin-top:12px">Build one verified profile with your skills, experience and availability. Employers request the people they need and ShiftLink shows you the shifts that fit — with the rate and pay basis stated up front.</p>
                    <a class="btn btn-primary mt20" href="{{ route('auth.register.worker') }}">Create Worker Profile<x-ic name="arrow" /></a>
                </div>
                <div>
                    <div class="feat"><div class="fi"><x-ic name="user" /></div><div><h4>One reusable profile</h4><p>Skills, experience, preferred roles and work preferences are entered once and reused for every shift.</p></div></div>
                    <div class="feat"><div class="fi"><x-ic name="cal" /></div><div><h4>You control your availability</h4><p>Set the days and time blocks you can work. You are only matched against times you have opened.</p></div></div>
                    <div class="feat"><div class="fi"><x-ic name="money" /></div><div><h4>Clear pay before you apply</h4><p>Every shift states the amount and whether it is per hour, per shift or per day — never an unexplained figure.</p></div></div>
                    <div class="feat"><div class="fi"><x-ic name="checkc" /></div><div><h4>Attendance and earnings tracked</h4><p>Check in and out on the app. Once the employer approves your hours, the shift is recorded in your earnings.</p></div></div>
                </div>
            </div>
        </div>
    </section>

    {{-- FOR EMPLOYERS --}}
    <section class="sec alt">
        <div class="wrap">
            <div class="split">
                <div>
                    <div class="feat" style="border-color:#E3E9F1"><div class="fi"><x-ic name="briefcase" /></div><div><h4>Self-service staffing requests</h4><p>Submit the role, location, date, shift time, headcount, requirements and pay basis in one form.</p></div></div>
                    <div class="feat" style="border-color:#E3E9F1"><div class="fi"><x-ic name="target" /></div><div><h4>Ranked, explainable matches</h4><p>Candidates are scored on skills, experience, availability, location, documents and rating — and you can see why.</p></div></div>
                    <div class="feat" style="border-color:#E3E9F1"><div class="fi"><x-ic name="clock" /></div><div><h4>Attendance you approve</h4><p>Workers check in and out. You review the times, approve the payable hours or flag an issue.</p></div></div>
                    <div class="feat" style="border-color:#E3E9F1"><div class="fi"><x-ic name="users" /></div><div><h4>Keep your best workers</h4><p>Save reliable workers to your talent pool and invite them back for future temporary shifts.</p></div></div>
                </div>
                <div>
                    <div class="kicker">For employers</div>
                    <h2 style="font-size:29px;line-height:1.22;letter-spacing:-.028em;margin-top:10px">Fill short-term roles with verified people, fast</h2>
                    <p style="font-size:14.5px;line-height:1.65;color:var(--ink-2);margin-top:12px">Stop working through calls, WhatsApp groups and paper CVs. Post what you need, review matched workers, confirm your team and close the shift with an approved timesheet.</p>
                    <div class="f g10 mt20">
                        <a class="btn btn-navy" href="{{ route('public.hire-workers') }}">Hire Workers<x-ic name="arrow" /></a>
                        <a class="btn btn-outline" href="{{ route('public.pricing') }}">See pricing options</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- TRUST --}}
    <section class="sec">
        <div class="wrap">
            <div class="sec-head ctr">
                <div class="kicker">Trust &amp; verification</div>
                <h2>Built so both sides know who they are working with</h2>
                <p>Flexible work only works when identity, hours and expectations are recorded properly.</p>
            </div>
            <div class="trust-grid">
                <div class="trust"><div class="ti"><x-ic name="shieldcheck" /></div><h4>Verified workers</h4><p>Identity and supporting documents are reviewed by ShiftLink administrators before a worker is marked verified.</p></div>
                <div class="trust"><div class="ti"><x-ic name="building" /></div><h4>Verified companies</h4><p>Employers submit business identity, contact person and location, and are approved before they can publish staffing requests.</p></div>
                <div class="trust"><div class="ti"><x-ic name="filetext" /></div><h4>Clear shift details</h4><p>Role, location, date, start and end time, requirements, headcount and the pay basis are stated on every request.</p></div>
                <div class="trust"><div class="ti"><x-ic name="clock" /></div><h4>Attendance records</h4><p>Check-in and check-out times are captured on the shift and confirmed by the employer before the shift closes.</p></div>
                <div class="trust"><div class="ti"><x-ic name="star" /></div><h4>Mutual ratings</h4><p>Workers rate employers and employers rate workers — only after a real completed booking.</p></div>
                <div class="trust"><div class="ti"><x-ic name="lock" /></div><h4>Secure records</h4><p>Documents are stored privately with permission-based access, and important actions are written to an audit log.</p></div>
            </div>
        </div>
    </section>

    {{-- PWA PREVIEW --}}
    <section class="sec alt">
        <div class="wrap">
            <div class="pwaprev">
                <div class="phone-shell">
                    <div class="phone-inner">
                        <div style="background:linear-gradient(158deg,#0A2342,#123256);padding:0 18px 16px;flex:none">
                            <div class="statusbar"><span>09:41</span><span class="sbr"><x-ic name="signal" w="15" /><x-ic name="wifi" w="15" /><x-ic name="battery" w="15" /></span></div>
                            <div class="f ac jb">
                                <div><div class="fs11 c-w5 fw6">MY NEXT SHIFT</div><div class="fs16 fw7 c-w mt2">Event Crew</div></div>
                                <span class="badge b-teal" style="background:rgba(127,211,206,.16);border-color:rgba(127,211,206,.32);color:#A8DFDB">Confirmed</span>
                            </div>
                        </div>
                        <div style="padding:14px;display:flex;flex-direction:column;gap:11px">
                            <div class="wcard">
                                <div class="fs12-5 c-3">Bright Events TZ · Arusha</div>
                                <div class="f ac g6 mt8"><span class="mini-tag"><x-ic name="cal" />Fri 12 Jun</span><span class="mini-tag"><x-ic name="clock" />14:00–20:00</span></div>
                                <div class="f ac jb mt12" style="padding-top:11px;border-top:1px solid var(--line-2)">
                                    <span class="fs15 fw75 tzs">TZS 60,000 <span class="fs12 fw5 c-3">/ day</span></span>
                                    <span class="badge b-ok"><span class="dot"></span>Checked in 13:55</span>
                                </div>
                            </div>
                            <span class="btn btn-primary btn-block"><x-ic name="clock" />Check Out</span>
                            <div class="wcard" style="padding:12px">
                                <div class="fs12-5 fw65 mb8">This week</div>
                                <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Shifts confirmed</span><span class="fw7 c-1">2</span></div>
                                <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Hours completed</span><span class="fw7 c-1">14h 20m</span></div>
                                <div class="f ac jb fs12 c-2" style="padding:4px 0"><span>Awaiting approval</span><span class="fw7 c-warn">1 shift</span></div>
                            </div>
                        </div>
                        <div style="margin-top:auto">
                            <nav class="w-nav">
                                <span class="on"><x-ic name="home" /><span>Home</span></span>
                                <span><x-ic name="briefcase" /><span>Shifts</span></span>
                                <span><x-ic name="inbox" /><span>Apps</span></span>
                                <span><x-ic name="cal" /><span>Schedule</span></span>
                                <span><x-ic name="user" /><span>Account</span></span>
                            </nav>
                        </div>
                    </div>
                </div>
                <div>
                    <div class="kicker">Worker app</div>
                    <h2 style="font-size:29px;line-height:1.22;letter-spacing:-.028em;margin-top:10px">Your shifts, availability and earnings in one app</h2>
                    <p style="font-size:14.5px;line-height:1.65;color:var(--ink-2);margin-top:12px;max-width:520px">The ShiftLink TZ worker app installs straight from the browser — no app store required — and works on everyday Android phones.</p>
                    <div class="mt20">
                        <div class="pwafeat"><span class="n">1</span><div><h4 style="font-size:13.5px">Availability you control</h4><p style="font-size:13px;color:var(--ink-2);margin-top:3px;line-height:1.55">Open the days and time blocks you can work, and change them whenever your week changes.</p></div></div>
                        <div class="pwafeat"><span class="n">2</span><div><h4 style="font-size:13.5px">Shift details before you commit</h4><p style="font-size:13px;color:var(--ink-2);margin-top:3px;line-height:1.55">Requirements, instructions, location, times and the rate with its pay basis — all before you apply.</p></div></div>
                        <div class="pwafeat"><span class="n">3</span><div><h4 style="font-size:13.5px">Check in, check out, get approved</h4><p style="font-size:13px;color:var(--ink-2);margin-top:3px;line-height:1.55">Attendance is captured on the shift and confirmed by the employer, then tracked in your earnings.</p></div></div>
                    </div>
                    <div class="alert a-info mt20" style="max-width:520px"><x-ic name="info" /><div>Personalised shift recommendations become available inside the app once you register and complete your worker profile.</div></div>
                </div>
            </div>
            <div class="fs11 c-3 t-c mt16">Illustration of the ShiftLink TZ worker app</div>
        </div>
    </section>

    {{-- FINAL CTA --}}
    <section class="sec" style="padding-top:56px;padding-bottom:56px">
        <div class="wrap">
            <div class="cta-band">
                <div>
                    <h2>Ready to start with ShiftLink TZ?</h2>
                    <p>Workers join free and build a verified profile in minutes. Employers register their company, get approved and post their first staffing request.</p>
                </div>
                <div class="f g12 fn">
                    <a class="btn btn-lg btn-primary" href="{{ route('auth.register.worker') }}">Create Worker Profile</a>
                    <a class="btn btn-lg btn-outline-light" href="{{ route('auth.register.employer') }}">Register Company</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
