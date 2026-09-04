<x-layouts.auth title="Company registration required">
    @push('head')
        <style>
            body{background:#F4F6FA}
            .mini{max-width:460px;margin:0 auto;padding:64px 20px}
        </style>
    @endpush

    <div class="mini">
        <a class="logo mb24" href="{{ route('public.home') }}" style="display:inline-flex">
            <span class="mk"><x-ic name="link" /></span><span class="tx">ShiftLink<em> TZ</em></span>
        </a>
        <div class="card">
            <div class="card-body">
                <h1 style="font-size:20px;letter-spacing:-.022em">Your account is not linked to a company</h1>
                <p class="fs13-5 c-2 mt8 lh16">An employer account always belongs to one company. Register your company to reach the employer portal, or ask a colleague to invite you to their company team.</p>
            </div>
            <div class="card-foot f g10">
                <a class="btn btn-outline fl1" href="{{ route('public.help') }}#contact">Contact support</a>
                <a class="btn btn-primary fl1" href="{{ route('auth.register.employer') }}">Register a company</a>
            </div>
        </div>
    </div>
</x-layouts.auth>
