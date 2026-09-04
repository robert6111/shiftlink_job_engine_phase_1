@php
    $supportEmail = \App\Models\SystemSetting::get('platform.support_email', 'support@shiftlinktz.co.tz');
    $supportPhone = \App\Models\SystemSetting::get('platform.support_phone', '+255 22 000 0000');
@endphp
<footer class="foot">
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <a class="logo" href="{{ route('public.home') }}">
                    <span class="mk"><x-ic name="link" /></span>
                    <span class="tx" style="color:#fff">ShiftLink<em style="color:#7FD3CE"> TZ</em></span>
                </a>
                <p class="about">A Tanzanian temporary workforce platform connecting verified workers with employers who need short-term, part-time, casual, shift-based and seasonal staff.</p>
                <div class="f g8 mt16">
                    <span class="badge b-neutral" style="background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.14);color:rgba(255,255,255,.75)">English</span>
                    <span class="badge b-neutral" style="background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.14);color:rgba(255,255,255,.75)">Kiswahili</span>
                </div>
            </div>
            <div>
                <h5>Workers</h5>
                <ul>
                    <li><a href="{{ route('public.find-work') }}">Find Work</a></li>
                    <li><a href="{{ route('auth.register.worker') }}">Create Worker Profile</a></li>
                    <li><a href="{{ route('public.how-it-works') }}#verification">Verification</a></li>
                    <li><a href="{{ route('public.how-it-works') }}#availability">Availability</a></li>
                    <li><a href="{{ route('public.how-it-works') }}#worker-app">Worker App</a></li>
                </ul>
            </div>
            <div>
                <h5>Employers</h5>
                <ul>
                    <li><a href="{{ route('public.hire-workers') }}">Hire Workers</a></li>
                    <li><a href="{{ route('auth.register.employer') }}">Post a Staffing Request</a></li>
                    <li><a href="{{ route('auth.login') }}">Employer Portal</a></li>
                    <li><a href="{{ route('public.pricing') }}">Pricing</a></li>
                    <li><a href="{{ route('public.hire-workers') }}#talent-pool">Talent Pool</a></li>
                </ul>
            </div>
            <div>
                <h5>Platform</h5>
                <ul>
                    <li><a href="{{ route('public.how-it-works') }}">How It Works</a></li>
                    <li><a href="{{ route('public.industries') }}">Industries</a></li>
                    <li><a href="{{ route('public.how-it-works') }}#trust">Trust &amp; Verification</a></li>
                    <li><a href="{{ route('public.how-it-works') }}#attendance">Attendance &amp; Ratings</a></li>
                    <li><a href="{{ route('public.help') }}">Help Centre</a></li>
                </ul>
            </div>
            <div>
                <h5>Company</h5>
                <ul>
                    <li><a href="{{ route('public.how-it-works') }}#about">About ShiftLink TZ</a></li>
                    <li><a href="{{ route('public.help') }}#contact">Contact Support</a></li>
                    <li><a href="{{ route('public.help') }}#terms">Terms of Use</a></li>
                    <li><a href="{{ route('public.help') }}#privacy">Privacy Policy</a></li>
                    <li><a href="{{ route('public.help') }}#complaints">Complaints</a></li>
                </ul>
            </div>
        </div>
        <div class="foot-bot">
            <div>&copy; {{ now()->year }} ShiftLink TZ. Flexible work only &mdash; no permanent job listings.</div>
            <div class="rgt">
                <span>Dar es Salaam, Tanzania</span>
                <span>{{ $supportEmail }}</span>
                <span>{{ $supportPhone }}</span>
            </div>
        </div>
    </div>
</footer>
