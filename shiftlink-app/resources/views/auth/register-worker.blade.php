@php
    $tab = old('_tab', request('tab', $errors->any() ? 'create' : 'login'));
    $tab = $tab === 'create' ? 'create' : 'login';
@endphp
<x-layouts.auth title="Worker Registration / Login" body-class="pwa">
    @push('head')
        <style>
            body.pwa{background:#0E1826}
            .device{background:#fff}
            .auth-top{background:linear-gradient(158deg,#0A2342,#123256);padding:0 22px 30px;flex:none;position:relative;overflow:hidden}
            .auth-top::after{content:"";position:absolute;right:-90px;top:-110px;width:300px;height:300px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.26),rgba(16,156,149,0) 68%)}
            .auth-body{flex:1;padding:22px;display:flex;flex-direction:column;gap:16px;overflow-y:auto}
            .phonefield{display:grid;grid-template-columns:88px 1fr;gap:8px}
            .segtab{display:grid;grid-template-columns:1fr 1fr;background:#EEF2F7;border-radius:var(--r);padding:3px;gap:2px}
            .segtab a{padding:9px;font-size:13px;font-weight:650;color:var(--ink-3);border-radius:var(--r-sm);text-align:center}
            .segtab a.on{background:#fff;color:var(--navy-800);box-shadow:var(--sh-1)}
            .sepr{display:flex;align-items:center;gap:11px;color:var(--ink-4);font-size:12px}
            .sepr::before,.sepr::after{content:"";flex:1;height:1px;background:var(--line)}
        </style>
    @endpush

    <div class="device">

        <div class="auth-top">
            <x-partials.statusbar />
            <div style="position:relative;z-index:2">
                <a class="logo" href="{{ route('public.home') }}">
                    <span class="mk" style="background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18)"><x-ic name="link" /></span>
                    <span class="tx" style="color:#fff;font-size:15.5px">ShiftLink<em style="color:#7FD3CE"> TZ</em></span>
                </a>
                <h1 style="font-size:23px;color:#fff;letter-spacing:-.026em;margin-top:20px">Welcome</h1>
                <p class="fs13 c-w7 mt6 lh15">Log in or create your worker account to find flexible work near you.</p>
            </div>
        </div>

        <div class="auth-body">
            <div class="segtab">
                <a href="{{ route('auth.register.worker', ['tab' => 'login']) }}" class="{{ $tab === 'login' ? 'on' : '' }}">Log in</a>
                <a href="{{ route('auth.register.worker', ['tab' => 'create']) }}" class="{{ $tab === 'create' ? 'on' : '' }}">Create account</a>
            </div>

            @if($errors->any())
                <div class="alert a-err"><x-ic name="xc" />
                    <div>
                        <span class="at">Check the details below</span>
                        {{ $errors->count() }} {{ Str::plural('field needs', $errors->count()) }} your attention.
                    </div>
                </div>
            @endif

            @if($tab === 'login')
                <form method="POST" action="{{ route('auth.login.attempt') }}" class="fc g16">
                    @csrf
                    <input type="hidden" name="mode" value="phone">

                    <div class="field">
                        <label class="label" for="w-identifier">Phone number</label>
                        <div class="phonefield">
                            <span class="select" aria-hidden="true">+255</span>
                            <input class="input @error('identifier') is-error @enderror" type="tel" id="w-identifier" name="identifier"
                                   value="{{ old('identifier') }}" placeholder="712 345 678" autocomplete="username" required>
                        </div>
                        <span class="hint">We use your phone number to confirm it is really you.</span>
                        <x-field-error name="identifier" />
                    </div>

                    <div class="field">
                        <label class="label" for="w-password">Password</label>
                        <div class="input-icon">
                            <x-ic name="lock" />
                            <input class="input @error('password') is-error @enderror" type="password" id="w-password" name="password"
                                   style="padding-left:36px" placeholder="Your password" autocomplete="current-password" required>
                        </div>
                        <x-field-error name="password" />
                    </div>

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Continue</button>

                    <div class="t-c"><a class="fs12-5 fw6 c-teal" href="{{ route('auth.password.request') }}">Forgot password?</a></div>
                </form>

                <div class="sepr">or</div>

                <a class="btn btn-outline btn-block" href="{{ route('auth.login', ['mode' => 'email']) }}"><x-ic name="mail" />Continue with email</a>
            @else
                <form method="POST" action="{{ route('auth.register.worker.store') }}" class="fc g16">
                    @csrf
                    <input type="hidden" name="_tab" value="create">

                    <div class="field">
                        <label class="label" for="w-name">Full name</label>
                        <input class="input @error('name') is-error @enderror" type="text" id="w-name" name="name"
                               value="{{ old('name') }}" placeholder="e.g. Juma Mwangosi" autocomplete="name" required>
                        <x-field-error name="name" />
                    </div>

                    <div class="field">
                        <label class="label" for="w-phone">Phone number</label>
                        <div class="phonefield">
                            <span class="select" aria-hidden="true">+255</span>
                            <input class="input @error('phone') is-error @enderror" type="tel" id="w-phone" name="phone"
                                   value="{{ old('phone') }}" placeholder="712 345 678" autocomplete="tel" required>
                        </div>
                        <span class="hint">We use your phone number to confirm it is really you.</span>
                        <x-field-error name="phone" />
                    </div>

                    <div class="field">
                        <label class="label" for="w-email">Email address <span class="c-4 fw5">(optional)</span></label>
                        <input class="input @error('email') is-error @enderror" type="email" id="w-email" name="email"
                               value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email">
                        <x-field-error name="email" />
                    </div>

                    <div class="field">
                        <label class="label" for="w-new-password">Create a password</label>
                        <input class="input @error('password') is-error @enderror" type="password" id="w-new-password" name="password"
                               placeholder="At least 8 characters" autocomplete="new-password" required>
                        <span class="hint">At least 8 characters, including a letter and a number.</span>
                        <x-field-error name="password" />
                    </div>

                    <div class="field">
                        <label class="label" for="w-password-confirm">Confirm password</label>
                        <input class="input" type="password" id="w-password-confirm" name="password_confirmation"
                               placeholder="Repeat your password" autocomplete="new-password" required>
                    </div>

                    <label class="check">
                        <input type="checkbox" name="terms" value="1" @checked(old('terms')) style="width:16px;height:16px" required>
                        I agree to the ShiftLink TZ Terms of Use and Privacy Policy
                    </label>
                    <x-field-error name="terms" />

                    <button class="btn btn-primary btn-block btn-lg" type="submit">Create worker account</button>
                </form>
            @endif

            <div class="wcard" style="background:#F7F9FC;border-color:var(--line);padding:13px">
                <div class="f g9" style="gap:9px">
                    <span style="color:var(--ink-3);display:flex;flex:none;margin-top:1px"><x-ic name="ban" w="15" /></span>
                    <p class="fs12 c-2 lh15">This account is for flexible work only — temporary, part-time, casual, shift-based, seasonal and internship work. Permanent job applications are not part of this platform.</p>
                </div>
            </div>

            <div style="margin-top:auto" class="fs11 c-3 t-c lh15">
                By continuing you agree to the ShiftLink TZ<br>
                <a class="fw6 c-teal" href="{{ route('public.help') }}#terms">Terms of Use</a> and
                <a class="fw6 c-teal" href="{{ route('public.help') }}#privacy">Privacy Policy</a>.
            </div>
        </div>

    </div>
</x-layouts.auth>
