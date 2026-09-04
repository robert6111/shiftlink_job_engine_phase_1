@props(['active' => 'home'])
@php
    $items = [
        ['Home', 'home', 'home', route('worker.dashboard')],
        ['Shifts', 'briefcase', 'shifts', route('worker.recommended')],
        ['Apps', 'inbox', 'apps', route('worker.applications')],
        ['Schedule', 'cal', 'schedule', route('worker.schedule')],
        ['Account', 'user', 'account', route('worker.account')],
    ];
@endphp
<nav class="w-nav" aria-label="Worker sections">
    @foreach($items as [$label, $icon, $key, $url])
        <a href="{{ $url }}" class="{{ $key === $active ? 'on' : '' }}" @if($key === $active) aria-current="page" @endif>
            <x-ic :name="$icon" /><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
