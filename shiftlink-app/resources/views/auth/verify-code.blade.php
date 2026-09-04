@php
    $length = (int) config('shiftlink.otp.length', 6);
    $isPhone = ! filter_var($destination, FILTER_VALIDATE_EMAIL);
    $shown = $isPhone ? \App\Support\Phone::format($destination) : $destination;
@endphp
<x-layouts.auth title="Verification Code" body-class="pwa">
    @push('head')
        <style>
            body.pwa{background:#0E1826}
            .device{background:#fff}
            .auth-top{background:linear-gradient(158deg,#0A2342,#123256);padding:0 22px 26px;flex:none;position:relative;overflow:hidden}
            .auth-top::after{content:"";position:absolute;right:-90px;top:-110px;width:300px;height:300px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.26),rgba(16,156,149,0) 68%)}
            .auth-body{flex:1;padding:24px 22px;display:flex;flex-direction:column;gap:18px;overflow-y:auto}
            .otp input{width:100%;text-align:center;font-size:22px;font-weight:700;font-variant-numeric:tabular-nums;
                       height:56px;border:1px solid var(--line);border-radius:var(--r);background:#fff;color:var(--ink)}
            .otp input:focus{border-color:var(--teal-500);box-shadow:0 0 0 3px rgba(16,156,149,.14);outline:none}
        </style>
    @endpush

    <div class="device">

        <div class="auth-top">
            <x-partials.statusbar />
            <div style="position:relative;z-index:2">
                <a href="{{ url()->previous() }}" style="width:34px;height:34px;border-radius:50%;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;color:#fff" aria-label="Back"><x-ic name="chevleft" w="17" /></a>
                <h1 style="font-size:22px;color:#fff;letter-spacing:-.026em;margin-top:16px">Verification code</h1>
                <p class="fs13 c-w7 mt6 lh15">
                    @if($delivered)
                        We sent a {{ $length }}-digit code to <b class="c-w">{{ $shown }}</b>.
                    @else
                        Enter the {{ $length }}-digit code issued for <b class="c-w">{{ $shown }}</b>.
                    @endif
                </p>
            </div>
        </div>

        <div class="auth-body">
            @if(! $delivered && $debugCode)
                {{-- Development only. No SMS provider is contracted for Phase 1, so
                     the platform does not pretend to have sent a message. --}}
                <div class="alert a-warn"><x-ic name="alert" />
                    <div>
                        <span class="at">No SMS provider is configured</span>
                        The code was written to the application log rather than sent. For this environment it is
                        <b class="tnum" style="letter-spacing:.12em">{{ $debugCode }}</b>.
                    </div>
                </div>
            @elseif(! $delivered && ! $hasSmsProvider)
                <div class="alert a-warn"><x-ic name="alert" />
                    <div>
                        <span class="at">Code not delivered</span>
                        No SMS provider is configured on this deployment. Contact ShiftLink TZ support to verify your account.
                    </div>
                </div>
            @endif

            @error('code')
                <div class="alert a-err"><x-ic name="xc" /><div>{{ $message }}</div></div>
            @enderror

            <form method="POST" action="{{ route('auth.verify.check') }}" id="otp-form">
                @csrf
                <input type="hidden" name="code" id="otp-code" value="{{ old('code') }}">
                <div class="otp" style="display:grid;grid-template-columns:repeat({{ $length }},1fr);gap:10px">
                    @for($i = 0; $i < $length; $i++)
                        <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1"
                               aria-label="Digit {{ $i + 1 }}" @if($i === 0) autofocus @endif>
                    @endfor
                </div>

                <div class="t-c fs13 c-3 mt16">
                    Did not receive it?
                </div>

                <button class="btn btn-primary btn-block btn-lg mt16" type="submit">Verify &amp; Continue</button>
            </form>

            <form method="POST" action="{{ route('auth.verify.resend') }}">
                @csrf
                <button class="btn btn-ghost btn-block" type="submit">Send a new code</button>
            </form>

            <div class="alert a-info"><x-ic name="phone" />
                <div class="fs12-5 lh15">The notification system supports SMS and WhatsApp delivery once a provider is configured. ShiftLink TZ will never ask you to share this code with anyone.</div>
            </div>

            <div style="margin-top:auto">
                <div class="fs11 fw7 c-3 mb8" style="letter-spacing:.06em">NEXT STEPS AFTER VERIFYING</div>
                <div class="progress-steps mb10"><i class="on"></i><i></i><i></i><i></i></div>
                <div class="f ac g10 fs12-5 c-2 mb6"><span class="badge b-teal" style="width:20px;justify-content:center;padding:0">1</span>Complete your profile</div>
                <div class="f ac g10 fs12-5 c-3 mb6"><span class="badge b-neutral" style="width:20px;justify-content:center;padding:0">2</span>Add skills and experience</div>
                <div class="f ac g10 fs12-5 c-3 mb6"><span class="badge b-neutral" style="width:20px;justify-content:center;padding:0">3</span>Upload your identity document</div>
                <div class="f ac g10 fs12-5 c-3"><span class="badge b-neutral" style="width:20px;justify-content:center;padding:0">4</span>Set your availability</div>
            </div>
        </div>

    </div>
</x-layouts.auth>
