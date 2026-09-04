@props(['title' => null, 'active' => 'home'])
<x-layouts.base :title="$title" body-class="pwa" pwa>
    <div class="device">
        {{ $slot }}
        <x-partials.worker-nav :active="$active" />
        @stack('sheets')
    </div>
</x-layouts.base>
