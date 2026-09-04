@php
    // The identifier field accepts either a Tanzanian phone number or an email
    // address. "mode" only changes the label and hint, never what is accepted.
    $mode = old('mode', request('mode', 'phone')) === 'email' ? 'email' : 'phone';
    $role = in_array($role ?? request('role'), ['worker', 'employer'], true) ? ($role ?: request('role')) : 'worker';
@endphp
<x-layouts.auth title="Log In">
    @push('head')
        <style>
            body{background:#F4F6FA}
            .auth{min-height:100vh;display:grid;grid-template-columns:1fr 1fr}
            .auth-left{background:linear-gradient(158deg,#071D36,#0A2342 52%,#123256);color:#fff;padding:44px 56px;display:flex;flex-direction:column;position:relative;overflow:hidden}
            .auth-left::after{content:"";position:absolute;right:-180px;bottom:-200px;width:560px;height:560px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.20),rgba(16,156,149,0) 66%)}
            .auth-left .inner{position:relative;z-index:2;margin:auto 0}
            .auth-left h2{font-size:29px;color:#fff;letter-spacing:-.03em;line-height:1.22}
            .auth-right{display:flex;align-items:center;justify-content:center;padding:44px}
            .form{width:100%;max-width:396px}
            .roletabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:22px}
            .rtab{border:1px solid var(--line);background:#fff;border-radius:var(--r);padding:12px 14px;display:flex;align-items:center;gap:10px}
            .rtab .ri{width:32px;height:32px;border-radius:var(--r-sm);background:#F2F5F9;color:var(--ink-3);display:flex;align-items:center;justify-content:center;flex:none}
            .rtab .ri svg{width:16px;height:16px}
            .rtab .rl{font-size:13px;font-weight:650;color:var(--ink-2);line-height:1.2}
            .rtab .rs{font-size:11px;color:var(--ink-4);margin-top:1px}
            .rtab.on{border-color:var(--teal-500);background:var(--teal-050);box-shadow:0 0 0 3px rgba(16,156,149,.12)}
            .rtab.on .ri{background:var(--teal-600);color:#fff}
            .rtab.on .rl{color:var(--teal-700)}
            .rtab.on .rs{color:var(--teal-700);opacity:.8}
            .sepr{display:flex;align-items:center;gap:12px;margin:18px 0;color:var(--ink-4);font-size:12px}
            .sepr::before,.sepr::after{content:"";flex:1;height:1px;background:var(--line)}
            .phonefield{display:grid;grid-template-columns:96px 1fr;gap:8px}
            .stepnote{display:flex;gap:10px;padding:11px 13px;border-radius:var(--r);background:#F7F9FC;border:1px solid var(--line);font-size:12.5px;color:var(--ink-2);line-height:1.5}
            .stepnote svg{width:15px;height:15px;color:var(--ink-3);flex:none;margin-top:1px}
            @media (max-width:900px){.auth{grid-template-columns:1fr;min-height:0}.auth-left{padding:28px 24px}.auth-left .inner{margin:20px 0}.auth-right{padding:28px 24px}}
        </style>
    @endpush

    <div class="auth">

        <div class="auth-left">
            <a class="logo" href="{{ route('public.home') }}" style="position:relative;z-index:2">
                <span class="mk" style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18)"><x-ic name="link" /></span>
                <span class="tx" style="color:#fff">ShiftLink<em style="color:#7FD3CE"> TZ</em></span>
            </a>
            <div class="inner">
                <h2>Welcome back.</h2>
                <p style="font-size:14.5px;line-height:1.65;color:rgba(255,255,255,.74);margin-top:12px;max-width:400px">
                    Log in to see your shifts, applications and attendance — or to manage your company's staffing requests and bookings.</p>
                <div class="mt28" style="max-width:400px">
                    <div style="background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);border-radius:var(--r);padding:16px">
                        <div class="f ac g9" style="gap:9px"><span style="color:#7FD3CE;display:flex"><x-ic name="lock" w="16" /></span>
                            <span class="fs13 fw65 c-w">Keeping your account secure</span></div>
                        <p class="fs12-5 c-w7 mt8 lh15">ShiftLink TZ will never ask for your password or verification code by phone or message. Verification codes are only entered on this website or in the worker app.</p>
                    </div>
                </div>
            </div>
            <div style="position:relative;z-index:2;font-size:12.5px;color:rgba(255,255,255,.45)">&copy; {{ now()->year }} ShiftLink TZ &middot; Dar es Salaam, Tanzania</div>
        </div>

        <div class="auth-right">
            <div class="form">
                <h1 style="font-size:24px;letter-spacing:-.026em">Log in to ShiftLink TZ</h1>
                <p class="fs13-5 c-2 mt6 mb20">Select your account type, then continue.</p>

                <div class="roletabs">
                    <a class="rtab {{ $role === 'worker' ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['role' => 'worker']) }}">
                        <span class="ri"><x-ic name="user" /></span>
                        <div><div class="rl">Worker</div><div class="rs">Find and work shifts</div></div>
                    </a>
                    <a class="rtab {{ $role === 'employer' ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['role' => 'employer']) }}">
                        <span class="ri"><x-ic name="building" /></span>
                        <div><div class="rl">Employer</div><div class="rs">Hire and manage staff</div></div>
                    </a>
                </div>

                <form method="POST" action="{{ route('auth.login.attempt') }}" class="fc g14">
                    @csrf
                    <input type="hidden" name="redirect" value="{{ $redirect ?? request('redirect') }}">
                    <input type="hidden" name="mode" value="{{ $mode }}">

                    @if($errors->any() && ! $errors->has('identifier'))
                        <div class="alert a-err"><x-ic name="xc" /><div>{{ $errors->first() }}</div></div>
                    @endif

                    <div class="field">
                        <label class="label" for="identifier">{{ $mode === 'email' ? 'Email address' : 'Phone number' }}</label>
                        @if($mode === 'phone')
                            <div class="phonefield">
                                <span class="select" aria-hidden="true">+255</span>
                                <input class="input @error('identifier') is-error @enderror" type="tel" id="identifier" name="identifier"
                                       value="{{ old('identifier') }}" placeholder="712 345 678" autocomplete="username" required autofocus>
                            </div>
                            <span class="hint">Use the Tanzanian mobile number registered on your account.</span>
                        @else
                            <input class="input @error('identifier') is-error @enderror" type="email" id="identifier" name="identifier"
                                   value="{{ old('identifier') }}" placeholder="you@company.co.tz" autocomplete="username" required autofocus>
                            <span class="hint">Use the email address registered on your account.</span>
                        @endif
                        <x-field-error name="identifier" />
                    </div>

                    <div class="field">
                        <div class="f ac jb">
                            <label class="label" for="password">Password</label>
                            <a class="fs12 fw6 c-teal" href="{{ route('auth.password.request') }}">Forgot password?</a>
                        </div>
                        <div class="input-icon">
                            <x-ic name="lock" />
                            <input class="input @error('password') is-error @enderror" type="password" id="password" name="password"
                                   style="padding-left:36px" placeholder="Your password" autocomplete="current-password" required>
                        </div>
                        <x-field-error name="password" />
                    </div>

                    <label class="check">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) style="width:16px;height:16px">
                        Keep me logged in on this device
                    </label>

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Log In</button>

                    <div class="stepnote"><x-ic name="phone" />
                        <div>A one-time verification code is sent when your account still needs verifying. The notification system supports SMS and WhatsApp delivery once a provider is configured.</div>
                    </div>
                </form>

                <div class="sepr">or</div>

                <a class="btn btn-outline btn-block" href="{{ request()->fullUrlWithQuery(['mode' => $mode === 'email' ? 'phone' : 'email']) }}">
                    <x-ic :name="$mode === 'email' ? 'phone' : 'mail'" />
                    Continue with {{ $mode === 'email' ? 'phone number' : 'email address' }}
                </a>

                <div class="f ac jc g6 fs13 c-2 mt16">
                    New to ShiftLink TZ?
                    <a class="fw6 c-teal" href="{{ $role === 'employer' ? route('auth.register.employer') : route('auth.register.worker') }}">Create an account</a>
                </div>
            </div>
        </div>

    </div>
</x-layouts.auth>
