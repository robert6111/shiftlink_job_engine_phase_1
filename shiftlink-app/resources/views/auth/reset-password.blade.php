<x-layouts.auth title="Choose a new password">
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
                <h1 style="font-size:20px;letter-spacing:-.022em">Choose a new password</h1>
                <p class="fs13-5 c-2 mt6 mb16">Pick a password you have not used on ShiftLink TZ before.</p>

                <form method="POST" action="{{ route('auth.password.update') }}" class="fc g14">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="field">
                        <label class="label" for="email">Email address</label>
                        <input class="input @error('email') is-error @enderror" type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                        <x-field-error name="email" />
                    </div>
                    <div class="field">
                        <label class="label" for="password">New password</label>
                        <input class="input @error('password') is-error @enderror" type="password" id="password" name="password" autocomplete="new-password" required>
                        <span class="hint">At least 8 characters, including a letter and a number.</span>
                        <x-field-error name="password" />
                    </div>
                    <div class="field">
                        <label class="label" for="password_confirmation">Confirm new password</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit">Save new password</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.auth>
