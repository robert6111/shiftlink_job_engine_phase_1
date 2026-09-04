@props([
    'title' => null,
    'bodyClass' => '',
    'description' => 'ShiftLink TZ connects verified Tanzanian workers with employers who need temporary, part-time, casual, shift-based and seasonal staff.',
    'pwa' => false,
])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#0A2342">
    <title>{{ $title ? $title.' — ShiftLink TZ' : 'ShiftLink TZ' }}</title>

    {{-- The approved design system, byte-for-byte from the design package. --}}
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    {{-- Additive runtime layer: scrolling, responsiveness, interaction states. --}}
    <link rel="stylesheet" href="{{ asset('assets/app-runtime.css') }}">

    @if($pwa)
        <link rel="manifest" href="{{ route('worker.manifest') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <link rel="apple-touch-icon" href="{{ asset('assets/icons/icon-192.png') }}">
    @endif
    <link rel="icon" href="{{ asset('assets/icons/favicon.svg') }}" type="image/svg+xml">

    <script src="{{ asset('assets/app.js') }}" defer></script>
    @stack('head')
</head>
<body class="{{ $bodyClass }}">
<a class="skip-link" href="#main-content">Skip to main content</a>

{{ $slot }}

@if(session('status') || session('error') || session('warning'))
    <div class="flash-stack" role="status" aria-live="polite">
        @if(session('status'))
            <div class="alert a-ok"><x-ic name="checkc" /><div>{{ session('status') }}</div></div>
        @endif
        @if(session('warning'))
            <div class="alert a-warn"><x-ic name="alert" /><div>{{ session('warning') }}</div></div>
        @endif
        @if(session('error'))
            <div class="alert a-err"><x-ic name="xc" /><div>{{ session('error') }}</div></div>
        @endif
    </div>
@endif

@stack('dialogs')
@stack('scripts')
</body>
</html>
