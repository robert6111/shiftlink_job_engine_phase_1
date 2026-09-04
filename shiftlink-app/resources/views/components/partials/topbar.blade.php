@props(['crumbs' => [], 'search' => 'Search', 'searchAction' => null, 'notificationsUrl' => null, 'helpUrl' => null])
@php($unread = auth()->user()?->unreadNotifications()->count() ?? 0)
<div class="topbar">
    <button type="button" class="side-toggle" data-side-toggle aria-label="Open navigation"><x-ic name="list" /></button>

    <div class="crumb">
        @foreach($crumbs as $i => $crumb)
            @if($i)<x-ic name="chevron" />@endif
            <span class="{{ $i === count($crumbs) - 1 ? 'cur' : '' }}">{{ $crumb }}</span>
        @endforeach
    </div>

    <div class="sp"></div>

    @if($searchAction)
        <form class="topsearch input-icon" method="GET" action="{{ $searchAction }}" role="search">
            <x-ic name="search" />
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" aria-label="{{ $search }}">
        </form>
    @endif

    <div class="top-icons">
        <a class="btn-icon bell" href="{{ $notificationsUrl ?? '#' }}" aria-label="Notifications">
            <x-ic name="bell" />
            @if($unread)<span class="n">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
        </a>
        <a class="btn-icon" href="{{ $helpUrl ?? route('public.help') }}" aria-label="Help"><x-ic name="life" /></a>
    </div>
</div>
