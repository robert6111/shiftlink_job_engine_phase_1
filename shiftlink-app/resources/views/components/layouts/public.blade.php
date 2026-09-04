@props(['title' => null, 'active' => '', 'dark' => false, 'description' => null])
<x-layouts.base :title="$title" body-class="site" :description="$description ?? 'ShiftLink TZ connects verified Tanzanian workers with employers who need temporary, part-time, casual, shift-based and seasonal staff.'">
    @isset($hero)
        {{-- Pages with a dark hero place the navigation inside it. --}}
        {{ $hero }}
    @else
        <x-partials.public-nav :active="$active" :dark="$dark" />
    @endisset

    <main id="main-content">
        {{ $slot }}
    </main>

    <x-partials.public-foot />
</x-layouts.base>
