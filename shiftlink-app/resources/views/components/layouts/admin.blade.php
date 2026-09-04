@props(['title' => null, 'active' => '', 'crumbs' => [], 'search' => 'Search users, companies or requests'])
<x-layouts.base :title="$title">
    <div class="app">
        <x-partials.adm-side :active="$active" />
        <div class="main">
            <x-partials.topbar :crumbs="$crumbs" :search="$search"
                :search-action="route('admin.search')"
                :notifications-url="route('admin.notifications')" />
            <main id="main-content" class="page">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
