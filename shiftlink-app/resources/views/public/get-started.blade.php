<x-layouts.auth title="Get Started">
    @push('head')
        <style>
            body{background:#F4F6FA}
            .auth{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
            .auth-left{background:linear-gradient(158deg,#071D36,#0A2342 52%,#123256);color:#fff;padding:44px 56px;display:flex;flex-direction:column;position:relative;overflow:hidden}
            .auth-left::after{content:"";position:absolute;right:-180px;bottom:-200px;width:560px;height:560px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.20),rgba(16,156,149,0) 66%)}
            .auth-left .inner{position:relative;z-index:2;margin:auto 0}
            .auth-left h2{font-size:31px;color:#fff;letter-spacing:-.03em;line-height:1.2}
            .auth-right{display:flex;align-items:center;justify-content:center;padding:44px}
            .rolebox{width:100%;max-width:440px}
            .rolecard{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:20px;display:flex;gap:16px;align-items:flex-start;box-shadow:var(--sh-1);margin-bottom:14px}
            .rolecard.sel{border-color:var(--teal-500);box-shadow:0 0 0 3px rgba(16,156,149,.13)}
            .rolecard .ri{width:44px;height:44px;border-radius:var(--r);display:flex;align-items:center;justify-content:center;flex:none}
            .rolecard .ri svg{width:21px;height:21px}
            .rolecard h4{font-size:15.5px;letter-spacing:-.015em}
            .rolecard p{font-size:12.5px;color:var(--ink-2);margin-top:5px;line-height:1.55}
            .rolecard ul{margin-top:10px}
            .rolecard li{display:flex;gap:7px;font-size:12px;color:var(--ink-3);padding:2.5px 0}
            .rolecard li svg{width:13px;height:13px;color:var(--ok-fg);flex:none;margin-top:2px}
            .tickw{display:flex;align-items:flex-start;gap:11px;padding:9px 0;font-size:13.5px;color:rgba(255,255,255,.80);line-height:1.55}
            .tickw svg{width:17px;height:17px;color:#7FD3CE;flex:none;margin-top:1px}
            @media (max-width:900px){.auth{grid-template-columns:1fr;min-height:0}.auth-left{padding:28px 24px}.auth-left .inner{margin:20px 0}.auth-right{padding:28px 24px}}
        </style>
    @endpush

    <div class="auth">

      <div class="auth-left">
        <a class="logo" href="{{ route('public.home') }}" style="position:relative;z-index:2">
          <span class="mk" style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18)"><x-ic name="link" /></span>
          <span class="tx" style="color:#fff">ShiftLink<em style="color:#7FD3CE"> TZ</em></span></a>
        <div class="inner">
          <span class="eyebrow"><span class="dot"></span>Flexible work only</span>
          <h2 class="mt16">One platform, two ways in.</h2>
          <p style="font-size:15px;line-height:1.65;color:rgba(255,255,255,.74);margin-top:14px;max-width:420px">
            Workers build a verified profile and get matched to shifts. Employers request the people they need and manage bookings, attendance and ratings.</p>
          <div class="mt24" style="max-width:430px">
            <div class="tickw"><x-ic name="shieldcheck" /><span>Identity and company verification on both sides of the platform</span></div>
            <div class="tickw"><x-ic name="money" /><span>Every rate is stated per hour, per shift or per day</span></div>
            <div class="tickw"><x-ic name="target" /><span>Matching you can see the reasons behind</span></div>
            <div class="tickw"><x-ic name="clock" /><span>Attendance recorded on the shift and approved by the employer</span></div>
          </div>
        </div>
        <div style="position:relative;z-index:2;font-size:12.5px;color:rgba(255,255,255,.45)">
          &copy; {{ now()->year }} ShiftLink TZ &middot; Dar es Salaam, Tanzania
        </div>
      </div>

      <div class="auth-right">
        <div class="rolebox">
          <h1 style="font-size:25px;letter-spacing:-.026em">Get started with ShiftLink TZ</h1>
          <p class="fs14 c-2 mt8 lh16 mb20">Choose the account you need. You can only use one role per account, so pick the one that matches how you will use the platform.</p>

          <a class="rolecard sel" href="{{ route('auth.register.worker') }}">
            <span class="ri" style="background:var(--teal-050);color:var(--teal-700)"><x-ic name="user" /></span>
            <div class="fl1">
              <div class="f ac jb"><h4>I am looking for work</h4><span class="badge b-teal">Free</span></div>
              <p>Create a worker profile, set your availability and get matched to temporary, part-time, casual, shift-based and seasonal work near you.</p>
              <ul>
                <li><x-ic name="check" />Register with your phone number or email</li>
                <li><x-ic name="check" />Verify your identity once, reuse it for every shift</li>
                <li><x-ic name="check" />Track applications, attendance and earnings in the app</li>
              </ul>
              <span class="btn btn-primary btn-block mt14">Continue as a Worker<x-ic name="arrow" /></span>
            </div>
          </a>

          <a class="rolecard" href="{{ route('auth.register.employer') }}">
            <span class="ri" style="background:var(--navy-050);color:var(--navy-700)"><x-ic name="building" /></span>
            <div class="fl1">
              <div class="f ac jb"><h4>I need to hire workers</h4><span class="badge b-neutral">Company</span></div>
              <p>Register your company, get approved by ShiftLink TZ and post staffing requests for short-term roles across your branches.</p>
              <ul>
                <li><x-ic name="check" />Post staffing requests with pay amount and pay basis</li>
                <li><x-ic name="check" />Review ranked candidates with match explanations</li>
                <li><x-ic name="check" />Approve attendance and keep cost records</li>
              </ul>
              <span class="btn btn-outline btn-block mt14">Continue as an Employer<x-ic name="arrow" /></span>
            </div>
          </a>

          <div class="f ac jc g6 fs13 c-2 mt20">Already have an account?<a class="fw6 c-teal" href="{{ route('auth.login') }}">Log in</a></div>
          <div class="alert a-neutral mt16"><x-ic name="info" />
            <div class="fs12-5 lh15">ShiftLink TZ supports flexible work only. Permanent job vacancies cannot be posted or applied for on this platform.</div></div>
        </div>
      </div>

    </div>
</x-layouts.auth>
