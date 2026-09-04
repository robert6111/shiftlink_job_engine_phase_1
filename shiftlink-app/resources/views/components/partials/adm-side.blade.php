@props(['active' => ''])
@php($items = app(\App\Support\PortalNavigation::class)->admin($active))
<aside class="side">
    <div class="side-top">
        <a class="logo" href="{{ route('admin.overview') }}">
            <span class="mk"><x-ic name="link" /></span>
            <span class="tx">ShiftLink<em> TZ</em></span>
        </a>
    </div>
    <div class="side-scope">
        <div class="lbl">Admin Portal</div>
        <div class="val"><x-ic name="shield" />Platform Operations</div>
    </div>
    <x-partials.side-nav :items="$items" />
    <div class="side-foot">
        <div class="side-user">
            <span class="av av-sm av-{{ auth()->user()->avatarTone() }}">{{ auth()->user()->initials() }}</span>
            <span>
                <span class="nm">{{ auth()->user()->name }}</span>
                <span class="rl">System Administrator</span>
            </span>
            <form method="POST" action="{{ route('auth.logout') }}" style="margin-left:auto;display:flex">
                @csrf
                <button type="submit" style="background:none;border:0;padding:0;cursor:pointer;color:rgba(255,255,255,.45);display:flex" aria-label="Log out"><x-ic name="logout" /></button>
            </form>
        </div>
    </div>
</aside>
