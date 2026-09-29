<x-layouts.public title="How It Works" active="how-it-works">
    @push('head')
        <style>
            .hw-hero{background:linear-gradient(160deg,#071D36,#0A2342 55%,#123256);color:#fff;padding:48px 0 56px;position:relative;overflow:hidden}
            .hw-hero::after{content:"";position:absolute;right:-160px;top:-190px;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.18),rgba(16,156,149,0) 68%)}
            .hw-hero h1{font-size:38px;color:#fff;letter-spacing:-.03em;line-height:1.16}
            .journey{display:grid;grid-template-columns:52px 1fr;gap:0}
            .jrail{position:relative}
            .jrail::before{content:"";position:absolute;left:17px;top:0;bottom:0;width:2px;background:var(--line)}
            .jstep{display:grid;grid-template-columns:52px 1fr;gap:18px;padding-bottom:22px;position:relative}
            .jstep:last-child{padding-bottom:0}
            .jstep::before{content:"";position:absolute;left:17px;top:38px;bottom:-2px;width:2px;background:var(--line)}
            .jstep:last-child::before{display:none}
            .jn{width:36px;height:36px;border-radius:50%;background:#fff;border:2px solid var(--teal-500);color:var(--teal-700);font-size:13.5px;font-weight:750;display:flex;align-items:center;justify-content:center;position:relative;z-index:1}
            .jbody{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:16px 18px}
            .jbody h4{font-size:14.5px;font-weight:650;display:flex;align-items:center;gap:9px}
            .jbody h4 svg{width:16px;height:16px;color:var(--navy-600)}
            .jbody p{font-size:13px;color:var(--ink-2);margin-top:6px;line-height:1.6}
            .jbody .note{font-size:12px;color:var(--ink-3);margin-top:9px;padding-top:9px;border-top:1px solid var(--line-2);display:flex;align-items:center;gap:7px}
            .jbody .note svg{width:13px;height:13px;flex:none}
            .twocol{display:grid;grid-template-columns:1fr 1fr;gap:44px;align-items:start}
            .colhead{display:flex;align-items:center;gap:12px;padding-bottom:16px;margin-bottom:20px;border-bottom:2px solid var(--line)}
            .colhead .ch{width:40px;height:40px;border-radius:var(--r);display:flex;align-items:center;justify-content:center;flex:none}
            .colhead h3{font-size:19px;letter-spacing:-.022em}
            .colhead p{font-size:13px;color:var(--ink-3);margin-top:2px}

            @media (max-width:640px){
              .twocol{grid-template-columns:1fr}
            }
        </style>
    @endpush

    <div class="hw-hero">
        <div class="wrap" style="position:relative;z-index:2;padding-top:34px">
        <span class="eyebrow"><span class="dot"></span>The ShiftLink TZ workflow</span>
        <h1 class="mt16">How ShiftLink TZ works</h1>
        <p style="font-size:15.5px;line-height:1.62;color:rgba(255,255,255,.76);margin-top:14px;max-width:680px">
          ShiftLink TZ is not a job board — it is a digital staffing workflow. Workers build one verified profile; employers request the people they need. The platform handles matching, booking, attendance and ratings for both sides.</p>
      </div>
    </div>

    <section class="sec">
      <div class="wrap">
        <div class="twocol">

          <div>
            <div class="colhead">
              <span class="ch" style="background:var(--teal-050);color:var(--teal-700)"><x-ic name="user" w="20" /></span>
              <div><h3>For workers</h3><p>From registration to your first rating</p></div>
            </div>

            <div class="jstep"><span class="jn">1</span><div class="jbody">
              <h4><x-ic name="phone" />Register</h4>
              <p>Create an account with your Tanzanian phone number or email address. Registration is free for workers.</p>
            </div></div>

            <div class="jstep"><span class="jn">2</span><div class="jbody">
              <h4><x-ic name="shieldcheck" />Verify your identity</h4>
              <p>Upload your identity document and any certificates. A ShiftLink TZ administrator reviews your submission and marks your account verified, or asks you to correct something.</p>
              <div class="note"><x-ic name="info" />Documents are stored privately and are never shown publicly.</div>
            </div></div>

            <div class="jstep"><span class="jn">3</span><div class="jbody">
              <h4><x-ic name="user" />Complete your profile</h4>
              <p>Add your skills, work experience, preferred roles and work preferences. You enter this once and reuse it for every shift.</p>
            </div></div>

            <div class="jstep"><span class="jn">4</span><div class="jbody">
              <h4><x-ic name="cal" />Set your availability</h4>
              <p>Choose the dates, days and time blocks you can work. You are only matched against times you have opened.</p>
            </div></div>

            <div class="jstep"><span class="jn">5</span><div class="jbody">
              <h4><x-ic name="target" />Get matched</h4>
              <p>Once your profile has enough information, the app shows you recommended shifts with a match score and the reasons behind it.</p>
              <div class="note"><x-ic name="lock" />Personalised matching happens inside your account — not on the public website.</div>
            </div></div>

            <div class="jstep"><span class="jn">6</span><div class="jbody">
              <h4><x-ic name="inbox" />Apply</h4>
              <p>Review the full shift — times, requirements, instructions and the rate with its pay basis — then apply. You can follow your application status at every stage.</p>
            </div></div>

            <div class="jstep"><span class="jn">7</span><div class="jbody">
              <h4><x-ic name="clock" />Work the shift</h4>
              <p>Once you are booked you receive the shift instructions. Check in when you arrive and check out when you finish, straight from the app.</p>
            </div></div>

            <div class="jstep"><span class="jn">8</span><div class="jbody">
              <h4><x-ic name="checkc" />Attendance and earnings</h4>
              <p>The employer reviews your recorded times and approves the payable hours. The completed shift is then tracked in your earnings with its pay basis.</p>
            </div></div>

            <div class="jstep"><span class="jn">9</span><div class="jbody">
              <h4><x-ic name="star" />Ratings</h4>
              <p>You rate the employer and the employer rates you. Ratings are only possible after a real completed booking, and they build your standing for future matches.</p>
            </div></div>
          </div>

          <div>
            <div class="colhead">
              <span class="ch" style="background:var(--navy-050);color:var(--navy-700)"><x-ic name="building" w="20" /></span>
              <div><h3>For employers</h3><p>From company registration to reports</p></div>
            </div>

            <div class="jstep"><span class="jn">1</span><div class="jbody">
              <h4><x-ic name="building" />Register your company</h4>
              <p>Submit your company information, business identity, contact person, location and branches where you operate.</p>
            </div></div>

            <div class="jstep"><span class="jn">2</span><div class="jbody">
              <h4><x-ic name="shieldcheck" />Company approval</h4>
              <p>A ShiftLink TZ administrator reviews your company details and approves the account before you can publish staffing requests.</p>
            </div></div>

            <div class="jstep"><span class="jn">3</span><div class="jbody">
              <h4><x-ic name="briefcase" />Post a staffing request</h4>
              <p>Enter the role, category, work type, description, location and branch, date, start and end time, headcount, required skills and documents, pay amount and pay basis.</p>
              <div class="note"><x-ic name="ban" />Permanent roles are not accepted on ShiftLink TZ.</div>
            </div></div>

            <div class="jstep"><span class="jn">4</span><div class="jbody">
              <h4><x-ic name="target" />Receive ranked matches</h4>
              <p>Verified, available workers are scored on skills, experience, availability, location, documents and rating, then ranked for your request.</p>
            </div></div>

            <div class="jstep"><span class="jn">5</span><div class="jbody">
              <h4><x-ic name="list" />Shortlist</h4>
              <p>Review candidate profiles and applications, message candidates, shortlist the ones you want and remove those you do not.</p>
            </div></div>

            <div class="jstep"><span class="jn">6</span><div class="jbody">
              <h4><x-ic name="users" />Confirm the team</h4>
              <p>Confirm your final workers to create the booking, then send the arrival time, dress code, venue and supervisor contact as shift instructions.</p>
            </div></div>

            <div class="jstep"><span class="jn">7</span><div class="jbody">
              <h4><x-ic name="activity" />Monitor the shift</h4>
              <p>Follow bookings from requested through matching, fully booked, upcoming and in progress on one operations screen.</p>
            </div></div>

            <div class="jstep"><span class="jn">8</span><div class="jbody">
              <h4><x-ic name="clock" />Approve attendance</h4>
              <p>Compare the scheduled times with the recorded check-in and check-out, approve the payable hours, or request a correction with a reason.</p>
            </div></div>

            <div class="jstep"><span class="jn">9</span><div class="jbody">
              <h4><x-ic name="star" />Rate and report</h4>
              <p>Rate the workers you booked, keep the strong ones in your talent pool, and review requests filled, attendance and costs in your reports.</p>
            </div></div>
          </div>

        </div>
      </div>
    </section>

    <section class="sec alt">
      <div class="wrap">
        <div class="sec-head ctr">
          <div class="kicker">Where the two sides meet</div>
          <h2>Matching is a calculation, not a black box</h2>
          <p>ShiftLink TZ scores every candidate against a staffing request using six weighted factors. Both employers and workers can see the reasons behind a score.</p>
        </div>
        <div class="card" style="max-width:760px;margin:0 auto">
          <div class="card-head"><h3>Phase 1 matching weights</h3><span class="badge b-neutral">Total 100%</span></div>
          <div class="card-body">
            <div class="fc g12">
              <div class="bar-row"><span class="bl">Skills</span><span class="meter"><i style="width:100%"></i></span><span class="bv">30%</span></div>
              <div class="bar-row"><span class="bl">Experience</span><span class="meter"><i style="width:60%"></i></span><span class="bv">18%</span></div>
              <div class="bar-row"><span class="bl">Availability</span><span class="meter"><i style="width:60%"></i></span><span class="bv">18%</span></div>
              <div class="bar-row"><span class="bl">Location</span><span class="meter"><i style="width:46.7%"></i></span><span class="bv">14%</span></div>
              <div class="bar-row"><span class="bl">Documents</span><span class="meter"><i style="width:33.3%"></i></span><span class="bv">10%</span></div>
              <div class="bar-row"><span class="bl">Rating</span><span class="meter"><i style="width:33.3%"></i></span><span class="bv">10%</span></div>
            </div>
          </div>
          <div class="card-foot">
            <div class="fs12-5 c-3 lh15">Match scores are shown to logged-in workers for their own recommended shifts and to employers reviewing candidates for their own staffing requests. They are never shown to anonymous visitors on the public website.</div>
          </div>
        </div>
      </div>
    </section>

    <section class="sec" style="padding-top:0;padding-bottom:60px;background:#F7F9FC">
      <div class="wrap" style="padding-top:0">
        <div class="cta-band">
          <div><h2>Start on the side that fits you</h2>
            <p>Workers create a free profile and set their availability. Employers register a company, get approved and post their first staffing request.</p></div>
          <div class="f g12 fn"><a class="btn btn-lg btn-primary" href="{{ route('auth.register.worker') }}">Create Worker Profile</a><a class="btn btn-lg btn-outline-light" href="{{ route('auth.register.employer') }}">Register Company</a></div>
        </div>
      </div>
    </section>
</x-layouts.public>
