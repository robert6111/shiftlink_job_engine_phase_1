@props(['title' => null, 'active' => '', 'crumbs' => [], 'search' => 'Search requests or workers'])
@php($employer = $employer ?? auth()->user()->currentEmployer())
<x-layouts.base :title="$title">
    <div class="app">
        <x-partials.emp-side :active="$active" :employer="$employer" />
        <div class="main">
            <x-partials.topbar :crumbs="$crumbs" :search="$search"
                :search-action="route('employer.search')"
                :notifications-url="route('employer.notifications.index')" />
            <main id="main-content" class="page">
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
