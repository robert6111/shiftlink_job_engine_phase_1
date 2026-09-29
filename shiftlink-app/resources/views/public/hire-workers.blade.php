<x-layouts.public title="Hire Workers" active="hire-workers">
    @push('head')
        <style>
            .b2b-hero{background:linear-gradient(155deg,#071D36,#0A2342 52%,#123256);color:#fff;position:relative;overflow:hidden}
            .b2b-hero::after{content:"";position:absolute;left:-200px;bottom:-260px;width:640px;height:640px;border-radius:50%;background:radial-gradient(circle,rgba(201,154,59,.14),rgba(201,154,59,0) 66%)}
            .b2b-in{display:grid;grid-template-columns:1fr 400px;gap:56px;align-items:center;padding:52px 0 60px;position:relative;z-index:2}
            .b2b-hero h1{font-size:40px;line-height:1.15;letter-spacing:-.032em;color:#fff;margin-top:18px}
            .b2b-hero h1 em{font-style:normal;color:#7FD3CE}
            .tick{display:flex;align-items:center;gap:9px;font-size:13.5px;color:rgba(255,255,255,.84);padding:6px 0}
            .tick svg{width:16px;height:16px;color:#7FD3CE;flex:none}
            .reqform{background:#fff;border-radius:var(--r-lg);box-shadow:0 18px 44px rgba(3,15,30,.34);padding:20px}
            .valgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
            .val{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:20px}
            .val .vi{width:38px;height:38px;border-radius:var(--r);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;margin-bottom:13px}
            .val .vi svg{width:19px;height:19px}
            .val h4{font-size:14.5px;font-weight:650}
            .val p{font-size:13px;color:var(--ink-2);margin-top:6px;line-height:1.6}
            .sectors{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
            .sector{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:18px}
            .sector .si{width:34px;height:34px;border-radius:var(--r);background:var(--teal-050);color:var(--teal-700);display:flex;align-items:center;justify-content:center;margin-bottom:12px}
            .sector .si svg{width:17px;height:17px}
            .sector h4{font-size:13.5px;font-weight:650}
            .sector p{font-size:12.5px;color:var(--ink-3);margin-top:5px;line-height:1.55}
            .flow{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
            .fstep{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:20px;position:relative}
            .fstep .fn2{width:30px;height:30px;border-radius:8px;background:var(--navy-800);color:#fff;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;margin-bottom:13px}
            .fstep h4{font-size:14px;font-weight:650}
            .fstep p{font-size:12.5px;color:var(--ink-2);margin-top:6px;line-height:1.6}

            @media (max-width:900px){
              .b2b-in{grid-template-columns:1fr}
              .reqform{width:auto}
            }
            @media (max-width:640px){
              .valgrid,.flow{grid-template-columns:1fr}
              .sectors{grid-template-columns:1fr 1fr}
            }
        </style>
    @endpush

    <div class="b2b-hero">
        <div class="wrap">
        <div class="b2b-in">
          <div>
            <span class="eyebrow"><span class="dot"></span>For employers</span>
            <h1>Hire verified short-term workers, <em>fast</em>.</h1>
            <p class="lede">Tell ShiftLink TZ the role, location, date, shift time and how many people you need. Review ranked, verified candidates with clear reasons, confirm your team and close the shift with an approved timesheet.</p>
            <div class="mt20">
              <div class="tick"><x-ic name="checkc" />Self-service staffing requests — no phone calls or CV piles</div>
              <div class="tick"><x-ic name="checkc" />Ranked candidate matches with an explainable score</div>
              <div class="tick"><x-ic name="checkc" />Messaging, shift instructions and branch-level bookings</div>
              <div class="tick"><x-ic name="checkc" />Attendance approval, cost tracking and mutual ratings</div>
            </div>
            <div class="hero-cta">
              <a class="btn btn-lg btn-primary" href="{{ route('auth.register.employer') }}">Register Company</a>
              <a class="btn btn-lg btn-outline-light" href="{{ route('auth.register.employer') }}">Get Started</a>
            </div>
          </div>

          <div>
            <div class="reqform">
              <div class="f ac jb mb14">
                <div>
                  <div class="fs11 fw7 c-3" style="letter-spacing:.07em;text-transform:uppercase">Quick staffing request</div>
                  <div class="fs15 fw65 mt2">Tell us what you need</div>
                </div>
                <span class="badge b-gold">Preview</span>
              </div>
              <div class="fc g12">
                <div class="field"><span class="label">Role / position</span><div class="input ph">e.g. Warehouse Assistant</div></div>
                <div class="grid-2" style="gap:12px">
                  <div class="field"><span class="label">Workers needed</span><div class="input ph">8</div></div>
                  <div class="field"><span class="label">Work type</span><div class="select ph">Shift-based</div></div>
                </div>
                <div class="field"><span class="label">Location / branch</span><div class="select ph">Dar es Salaam — HQ</div></div>
                <div class="grid-2" style="gap:12px">
                  <div class="field"><span class="label">Date</span><div class="input ph">12 Jun 2026</div></div>
                  <div class="field"><span class="label">Shift time</span><div class="input ph">08:00 – 17:00</div></div>
                </div>
                <div class="grid-2" style="gap:12px">
                  <div class="field"><span class="label">Pay amount</span><div class="input ph">TZS 45,000</div></div>
                  <div class="field"><span class="label">Pay basis</span><div class="select ph">Per shift</div></div>
                </div>
                <a class="btn btn-navy btn-block" href="{{ route('auth.register.employer') }}"><x-ic name="target" />Find Workers</a>
                <div class="fs11 c-3 t-c lh15">Permanent roles are not accepted. ShiftLink TZ supports temporary, part-time, casual, shift-based, seasonal and internship work only.</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <section class="sec">
      <div class="wrap">
        <div class="sec-head ctr">
          <div class="kicker">Why employers use ShiftLink TZ</div>
          <h2>Temporary staffing without the manual work</h2>
          <p>Everything from the first request to the approved timesheet happens in one place, with a record you can go back to.</p>
        </div>
        <div class="valgrid">
          <div class="val"><div class="vi"><x-ic name="zap" /></div><h4>Fast staffing requests</h4><p>Submit role, category, location, branch, date, shift time, headcount, requirements and pay basis in a single form — then let the platform find people.</p></div>
          <div class="val"><div class="vi"><x-ic name="shieldcheck" /></div><h4>Verified workers</h4><p>Every worker completes identity and document verification reviewed by ShiftLink TZ administrators before their profile is marked verified.</p></div>
          <div class="val"><div class="vi"><x-ic name="target" /></div><h4>Explainable matching</h4><p>Candidates are ranked on skills, experience, availability, location, documents and rating. Open any candidate to see exactly why they scored what they scored.</p></div>
          <div class="val"><div class="vi"><x-ic name="cal" /></div><h4>Bookings you can track</h4><p>Confirm your team, send shift instructions, and follow each booking from requested through to completed on one operations screen.</p></div>
          <div class="val"><div class="vi"><x-ic name="clock" /></div><h4>Attendance approval</h4><p>Workers check in and out on their phones. You review the scheduled and actual times, approve the payable hours or request a correction.</p></div>
          <div class="val"><div class="vi"><x-ic name="users" /></div><h4>Your own talent pool</h4><p>Keep the workers who performed well and invite them back for future temporary shifts instead of starting from scratch each time.</p></div>
        </div>
      </div>
    </section>

    <section class="sec alt">
      <div class="wrap">
        <div class="sec-head ctr">
          <div class="kicker">How it works for employers</div>
          <h2>From staffing request to approved timesheet</h2>
        </div>
        <div class="flow">
          <div class="fstep"><div class="fn2">1</div><h4>Post a staffing request</h4><p>Role, category, work type, location, branch, date, shift time, headcount, required skills and documents, pay amount and pay basis.</p></div>
          <div class="fstep"><div class="fn2">2</div><h4>Review ranked matches</h4><p>Verified, available workers are scored and ranked. Open a candidate profile, see the match breakdown and message them.</p></div>
          <div class="fstep"><div class="fn2">3</div><h4>Shortlist and confirm the team</h4><p>Shortlist applicants, confirm the workers you want and send arrival time, dress code and supervisor contact as shift instructions.</p></div>
          <div class="fstep"><div class="fn2">4</div><h4>Approve attendance and rate</h4><p>Check the recorded check-in and check-out times, approve the payable hours, rate the workers and keep the cost record.</p></div>
        </div>
      </div>
    </section>

    <section class="sec">
      <div class="wrap">
        <div class="sec-head ctr">
          <div class="kicker">Sectors we support</div>
          <h2>Built for the roles that need people at short notice</h2>
        </div>
        <div class="sectors">
          <div class="sector"><div class="si"><x-ic name="cup" /></div><h4>Events &amp; hospitality</h4><p>Waiters, ushers, hosts, kitchen assistants, cleaners</p></div>
          <div class="sector"><div class="si"><x-ic name="cart" /></div><h4>Retail &amp; supermarkets</h4><p>Cashiers, promoters, stock assistants</p></div>
          <div class="sector"><div class="si"><x-ic name="truck" /></div><h4>Warehousing &amp; logistics</h4><p>Packers, loaders, inventory assistants</p></div>
          <div class="sector"><div class="si"><x-ic name="desk" /></div><h4>Office support</h4><p>Data entry, reception, clerical help</p></div>
        </div>
      </div>
    </section>

    <section class="sec alt">
      <div class="wrap">
        <div class="split">
          <div>
            <div class="kicker">Employer portal</div>
            <h2 style="font-size:29px;line-height:1.22;letter-spacing:-.028em;margin-top:10px">One portal for requests, bookings, attendance and costs</h2>
            <p style="font-size:14.5px;line-height:1.65;color:var(--ink-2);margin-top:12px">Give your HR, operations and finance colleagues the access they need. Branch managers can raise requests for their own site, while finance sees approved hours and cost records.</p>
            <div class="f g10 mt20"><a class="btn btn-navy" href="{{ route('auth.register.employer') }}">Register Company<x-ic name="arrow" /></a><a class="btn btn-outline" href="{{ route('public.pricing') }}">View pricing options</a></div>
          </div>
          <div class="card">
            <div class="card-head"><h3>What your team gets</h3></div>
            <div class="card-body" style="padding:6px 18px 14px">
              <div class="feat"><div class="fi"><x-ic name="briefcase" /></div><div><h4>Staffing requests &amp; matches</h4><p>Create requests per branch and review ranked candidates with reasons.</p></div></div>
              <div class="feat"><div class="fi"><x-ic name="clock" /></div><div><h4>Attendance &amp; timesheet approval</h4><p>Approve payable hours or flag an issue, with every change recorded.</p></div></div>
              <div class="feat"><div class="fi"><x-ic name="wallet" /></div><div><h4>Cost tracking &amp; records</h4><p>Approved amounts by request and booking, with the pay basis kept intact.</p></div></div>
              <div class="feat"><div class="fi"><x-ic name="shield" /></div><div><h4>Team roles &amp; permissions</h4><p>Company admin, HR and finance access controlled per team member.</p></div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="sec" style="padding-top:0;padding-bottom:60px">
      <div class="wrap">
        <div class="cta-band">
          <div>
            <h2>Need workers for a shift this week?</h2>
            <p>Register your company, complete verification and post your first staffing request. Our team can help you set up branches and invite colleagues.</p>
          </div>
          <div class="f g12 fn"><a class="btn btn-lg btn-primary" href="{{ route('auth.register.employer') }}">Get Started</a><a class="btn btn-lg btn-outline-light" href="{{ route('public.help') }}#contact">Talk to our team</a></div>
        </div>
      </div>
    </section>
</x-layouts.public>
