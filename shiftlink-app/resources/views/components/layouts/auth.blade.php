@props(['title' => null, 'bodyClass' => ''])
<x-layouts.base :title="$title" :body-class="$bodyClass">
    <main id="main-content">
        {{ $slot }}
    </main>
</x-layouts.base>
