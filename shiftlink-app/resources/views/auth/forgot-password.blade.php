<x-layouts.auth title="Reset your password">
    @push('head')
        <style>
            body{background:#F4F6FA}
            .mini{max-width:420px;margin:0 auto;padding:56px 20px}
        </style>
    @endpush

    <div class="mini">
        <a class="logo mb24" href="{{ route('public.home') }}" style="display:inline-flex"><span class="mk"><x-ic name="link" /></span><span class="tx">ShiftLink<em> TZ</em></span></a>
        <div class="card">
            <div class="card-body">
                <h1 style="font-size:20px;letter-spacing:-.022em">Reset your password</h1>
                <p class="fs13-5 c-2 mt6 mb16">Enter the email address on your account and we will send a reset link.</p>

                @if(session('status'))
                    <div class="alert a-ok mb16"><x-ic name="checkc" /><div>{{ session('status') }}</div></div>
                @endif

                <form method="POST" action="{{ route('auth.password.email') }}" class="fc g14">
                    @csrf
                    <div class="field">
                        <label class="label" for="email">Email address</label>
                        <input class="input @error('email') is-error @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                        <x-field-error name="email" />
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
                </form>
            </div>
            <div class="card-foot t-c">
                <a class="fs13 fw6 c-teal" href="{{ route('auth.login') }}">Back to log in</a>
            </div>
        </div>
        <div class="alert a-neutral mt16"><x-ic name="info" />
            <div class="fs12-5 lh15">Workers who registered with a phone number and no email address should contact ShiftLink TZ support to reset a password.</div>
        </div>
    </div>
</x-layouts.auth>
