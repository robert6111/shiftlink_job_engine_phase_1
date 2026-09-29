<x-layouts.public title="Pricing" active="pricing">
    @push('head')
        <style>
            .pr-hero{background:linear-gradient(160deg,#071D36,#0A2342 55%,#123256);color:#fff;padding:48px 0 96px;position:relative;overflow:hidden;text-align:center}
            .pr-hero::after{content:"";position:absolute;right:-160px;top:-190px;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(201,154,59,.14),rgba(201,154,59,0) 68%)}
            .pr-hero h1{font-size:38px;color:#fff;letter-spacing:-.03em;line-height:1.16}
            .plans{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:-68px;position:relative;z-index:3}
            .plan{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);box-shadow:var(--sh-2);display:flex;flex-direction:column}
            .plan.rec{border-color:var(--teal-500);box-shadow:0 10px 34px rgba(12,128,123,.16)}
            .plan-top{padding:22px 22px 18px;border-bottom:1px solid var(--line-2)}
            .plan h3{font-size:17px;letter-spacing:-.02em}
            .plan .ptag{font-size:12.5px;color:var(--ink-3);margin-top:5px;line-height:1.5}
            .plan .price{margin-top:16px;padding-top:16px;border-top:1px solid var(--line-2)}
            .plan .price .pv{font-size:21px;font-weight:750;letter-spacing:-.024em;color:var(--navy-800)}
            .plan .price .pn{font-size:12px;color:var(--ink-3);margin-top:4px;line-height:1.5}
            .plan-body{padding:18px 22px;flex:1}
            .pfeat{display:flex;gap:9px;font-size:13px;color:var(--ink-2);padding:6px 0;line-height:1.55}
            .pfeat svg{width:15px;height:15px;color:var(--ok-fg);flex:none;margin-top:2px}
            .pfeat.off{color:var(--ink-4)}
            .pfeat.off svg{color:var(--ink-4)}
            .plan-foot{padding:0 22px 22px}
            .rec-flag{position:absolute;top:-11px;left:50%;transform:translateX(-50%);background:var(--teal-600);color:#fff;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;padding:4px 12px;border-radius:11px}
            .cmp th:first-child{width:34%}
            .cmp td{text-align:center}
            .cmp td:first-child{text-align:left;color:var(--ink);font-weight:550}
            .cmp .yes{color:var(--ok-fg);display:inline-flex}
            .cmp .no{color:var(--ink-4);display:inline-flex}

            /* Phone: the three plan cards cannot share a 390px row. A 1fr
               track keeps a min-content floor, so the grid is collapsed. */
            @media (max-width:640px){
              .plans{grid-template-columns:1fr;margin-top:-40px}
              .pr-hero h1{font-size:28px}
            }
        </style>
    @endpush

    <div class="pr-hero">
        <div class="wrap" style="position:relative;z-index:2;padding-top:34px">
        <span class="eyebrow"><span class="dot"></span>Workers always join free</span>
        <h1 class="mt16">Business model options</h1>
        <p style="font-size:15.5px;line-height:1.62;color:rgba(255,255,255,.76);margin-top:14px;max-width:660px;margin-left:auto;margin-right:auto">
          Workers use ShiftLink TZ free of charge. The employer side carries the commercial model, because that is where the clearest business value sits.</p>
      </div>
    </div>

    <div class="wrap">
      <div class="plans">

        <div class="plan">
          <div class="plan-top">
            <h3>Starter</h3>
            <p class="ptag">For businesses trying flexible staffing for the first time.</p>
            <div class="price">
              <div class="pv">Free / low cost</div>
              <div class="pn">Commercial rate to be confirmed</div>
            </div>
          </div>
          <div class="plan-body">
            <div class="fs11 fw7 c-3 mb8" style="letter-spacing:.06em;text-transform:uppercase">Includes</div>
            <div class="pfeat"><x-ic name="checkc" />Limited staffing requests</div>
            <div class="pfeat"><x-ic name="checkc" />Basic matching</div>
            <div class="pfeat"><x-ic name="checkc" />Simple applicant view</div>
            <div class="pfeat"><x-ic name="checkc" />Bookings and attendance approval</div>
            <div class="pfeat off"><x-ic name="xc" />Talent pool</div>
            <div class="pfeat off"><x-ic name="xc" />Reports and insights</div>
          </div>
          <div class="plan-foot"><a class="btn btn-outline btn-block" href="{{ route('public.help') }}#contact">Contact Us</a></div>
        </div>

        <div class="plan rec rel">
          <span class="rec-flag">Recommended</span>
          <div class="plan-top">
            <h3>Business</h3>
            <p class="ptag">For companies staffing short-term roles regularly across branches.</p>
            <div class="price">
              <div class="pv">Monthly subscription</div>
              <div class="pn">Commercial rate to be confirmed</div>
            </div>
          </div>
          <div class="plan-body">
            <div class="fs11 fw7 c-3 mb8" style="letter-spacing:.06em;text-transform:uppercase">Everything in Starter, plus</div>
            <div class="pfeat"><x-ic name="checkc" />Expanded short-term staffing requests</div>
            <div class="pfeat"><x-ic name="checkc" />Advanced matching with full explanations</div>
            <div class="pfeat"><x-ic name="checkc" />Talent pool for repeat workers</div>
            <div class="pfeat"><x-ic name="checkc" />Reports and insights</div>
            <div class="pfeat"><x-ic name="checkc" />Branches and team permissions</div>
            <div class="pfeat"><x-ic name="checkc" />Cost and invoice tracking</div>
          </div>
          <div class="plan-foot"><a class="btn btn-primary btn-block" href="{{ route('public.help') }}#contact">Contact Us</a></div>
        </div>

        <div class="plan">
          <div class="plan-top">
            <h3>Managed Staffing</h3>
            <p class="ptag">For employers who want ShiftLink TZ to help run the workflow.</p>
            <div class="price">
              <div class="pv">Premium service fee</div>
              <div class="pn">Scope and fee agreed per engagement</div>
            </div>
          </div>
          <div class="plan-body">
            <div class="fs11 fw7 c-3 mb8" style="letter-spacing:.06em;text-transform:uppercase">Everything in Business, plus</div>
            <div class="pfeat"><x-ic name="checkc" />Timesheet approval assistance</div>
            <div class="pfeat"><x-ic name="checkc" />Payment coordination</div>
            <div class="pfeat"><x-ic name="checkc" />Priority support</div>
            <div class="pfeat"><x-ic name="checkc" />Compliance assistance where applicable</div>
          </div>
          <div class="plan-foot"><a class="btn btn-navy btn-block" href="{{ route('public.help') }}#contact">Talk to Sales</a></div>
        </div>

      </div>

      <div class="alert a-warn mt24"><x-ic name="info" />
        <div><span class="at">Pricing to be confirmed</span>
          Commercial rates for ShiftLink TZ have not yet been approved. The plans above describe what each tier includes; the monetary values will be published once they are agreed.</div>
      </div>
    </div>

    <section class="sec">
      <div class="wrap">
        <div class="sec-head" style="margin-bottom:22px">
          <div class="kicker">Compare plans</div>
          <h2 style="font-size:26px">What is included in each option</h2>
        </div>
        <div class="card cmp-scroll">
          <table class="table cmp">
            <thead><tr><th>Capability</th><th>Starter</th><th>Business</th><th>Managed Staffing</th></tr></thead>
            <tbody>
              <tr><td>Staffing requests</td><td>Limited</td><td>Expanded</td><td>Expanded</td></tr>
              <tr><td>Candidate matching</td><td>Basic</td><td>Advanced</td><td>Advanced</td></tr>
              <tr><td>Match explanations</td><td><span class="no"><x-ic name="x" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Applicant view and shortlist</td><td>Simple</td><td>Full</td><td>Full</td></tr>
              <tr><td>Bookings and shift instructions</td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Attendance / timesheet approval</td><td>Self-service</td><td>Self-service</td><td>Assisted</td></tr>
              <tr><td>Talent pool</td><td><span class="no"><x-ic name="x" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Reports and insights</td><td><span class="no"><x-ic name="x" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Cost and invoice tracking</td><td>Basic</td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Branches and team permissions</td><td>Single site</td><td><span class="yes"><x-ic name="check" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Payment coordination</td><td><span class="no"><x-ic name="x" w="16" /></span></td><td><span class="no"><x-ic name="x" w="16" /></span></td><td><span class="yes"><x-ic name="check" w="16" /></span></td></tr>
              <tr><td>Support</td><td>Standard</td><td>Standard</td><td>Priority</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="sec alt" style="padding:52px 0">
      <div class="wrap">
        <div class="split">
          <div>
            <div class="kicker">Also under consideration</div>
            <h2 style="font-size:26px;line-height:1.24;letter-spacing:-.026em;margin-top:10px">An optional per-booking model</h2>
            <p style="font-size:14.5px;line-height:1.65;color:var(--ink-2);margin-top:12px">
              A placement or booking fee for each filled temporary shift is being considered alongside the subscription tiers, so that worker access stays free in every case. This has not been approved and no rate has been set.</p>
          </div>
          <div class="card">
            <div class="card-head"><h3>What workers pay</h3></div>
            <div class="card-body">
              <div class="f ac g12 mb14">
                <span style="width:40px;height:40px;border-radius:var(--r);background:var(--teal-050);color:var(--teal-700);display:flex;align-items:center;justify-content:center;flex:none"><x-ic name="user" w="19" /></span>
                <div><div class="fs16 fw7">Nothing</div><div class="fs12-5 c-3">Registration, verification, matching and applications are free for workers.</div></div>
              </div>
              <div class="pfeat"><x-ic name="checkc" />No registration fee</div>
              <div class="pfeat"><x-ic name="checkc" />No fee to apply for or work a shift</div>
              <div class="pfeat"><x-ic name="checkc" />No charge for verification or document review</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="sec" style="padding-top:0;padding-bottom:60px">
      <div class="wrap">
        <div class="cta-band">
          <div><h2>Let us find the right option for your business</h2>
            <p>Tell us how often you need temporary workers, in which cities and for which roles, and we will recommend a plan once commercial rates are confirmed.</p></div>
          <div class="f g12 fn"><a class="btn btn-lg btn-primary" href="{{ route('public.help') }}#contact">Contact Us</a><a class="btn btn-lg btn-outline-light" href="{{ route('auth.register.employer') }}">Register Company</a></div>
        </div>
      </div>
    </section>
</x-layouts.public>
