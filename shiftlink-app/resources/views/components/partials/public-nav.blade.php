@props(['active' => '', 'dark' => false])
@php
    $items = [
        ['Find Work', 'find-work', route('public.find-work')],
        ['Hire Workers', 'hire-workers', route('public.hire-workers')],
        ['How It Works', 'how-it-works', route('public.how-it-works')],
        ['Industries', 'industries', route('public.industries')],
        ['Pricing', 'pricing', route('public.pricing')],
        ['Help', 'help', route('public.help')],
    ];
@endphp
<header class="nav{{ $dark ? ' on-dark' : '' }}">
    <div class="wrap">
        <a class="logo" href="{{ route('public.home') }}">
            <span class="mk"><x-ic name="link" /></span>
            <span class="tx">ShiftLink<em> TZ</em></span>
        </a>

        <nav class="nav-links" aria-label="Main">
            @foreach($items as [$label, $key, $url])
                <a href="{{ $url }}" class="{{ $key === $active ? 'on' : '' }}" @if($key === $active) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="nav-act">
            @auth
                <a class="btn {{ $dark ? 'btn-primary' : 'btn-navy' }}" href="{{ route(auth()->user()->role->homeRoute()) }}">Go to {{ auth()->user()->role->label() }} area</a>
            @else
                <a class="btn btn-ghost" href="{{ route('auth.login') }}">Log In</a>
                <a class="btn {{ $dark ? 'btn-primary' : 'btn-navy' }}" href="{{ route('public.get-started') }}">Get Started</a>
            @endauth
            <button type="button" class="nav-burger" data-nav-toggle aria-label="Open menu"><x-ic name="list" /></button>
        </div>
    </div>
</header>
