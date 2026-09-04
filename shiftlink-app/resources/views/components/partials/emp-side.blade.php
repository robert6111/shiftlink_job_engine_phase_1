@props(['active' => '', 'employer'])
@php($items = app(\App\Support\PortalNavigation::class)->employer(auth()->user(), $employer, $active))
<aside class="side">
    <div class="side-top">
        <a class="logo" href="{{ route('employer.dashboard') }}">
            <span class="mk"><x-ic name="link" /></span>
            <span class="tx">ShiftLink<em> TZ</em></span>
        </a>
    </div>
    <div class="side-scope">
        <div class="lbl">Employer Portal</div>
        <div class="val"><x-ic name="building" />{{ $employer->name }}</div>
    </div>
    <x-partials.side-nav :items="$items" />
    <div class="side-foot">
        <div class="side-user">
            <span class="av av-sm av-{{ auth()->user()->avatarTone() }}">{{ auth()->user()->initials() }}</span>
            <span>
                <span class="nm">{{ auth()->user()->name }}</span>
                <span class="rl">{{ auth()->user()->employerRole()?->label() ?? 'Company Admin' }}</span>
            </span>
            <form method="POST" action="{{ route('auth.logout') }}" style="margin-left:auto;display:flex">
                @csrf
                <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;color:rgba(255,255,255,.45);display:flex" aria-label="Log out"><x-ic name="logout" /></button>
            </form>
        </div>
    </div>
</aside>
