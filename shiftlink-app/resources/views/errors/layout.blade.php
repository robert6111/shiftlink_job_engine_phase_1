{{--
    Shared shell for every error page.

    An error page never discloses the exception message, the file that raised
    it, a stack trace, a query or a configuration value. It says what happened
    in plain words and offers a way onward.
--}}
<x-layouts.public :title="$title">
    @push('head')
        <style>
            .err-wrap{max-width:560px;margin:0 auto;padding:92px 24px 110px;text-align:center}
            .err-code{font-size:13px;font-weight:700;letter-spacing:.10em;text-transform:uppercase;color:var(--teal-600)}
            .err-wrap h1{font-size:34px;line-height:1.18;letter-spacing:-.028em;margin-top:12px}
            .err-wrap p{font-size:15px;line-height:1.65;color:var(--ink-2);margin-top:14px}
            .err-act{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:26px}
            .err-ic{width:64px;height:64px;border-radius:50%;background:var(--teal-050);color:var(--teal-700);display:flex;align-items:center;justify-content:center;margin:0 auto 22px}
            .err-ic svg{width:28px;height:28px}
            @media (max-width:640px){.err-wrap{padding:60px 20px 76px}.err-wrap h1{font-size:27px}}
        </style>
    @endpush

    <div class="err-wrap">
        <span class="err-ic"><x-ic :name="$icon ?? 'alert'" /></span>
        <div class="err-code">Error {{ $code }}</div>
        <h1>{{ $heading }}</h1>
        <p>{{ $body }}</p>

        <div class="err-act">
            <a class="btn btn-primary btn-lg" href="{{ url('/') }}"><x-ic name="home" />Back to the home page</a>
            <a class="btn btn-outline btn-lg" href="{{ route('public.help') }}"><x-ic name="life" />Get help</a>
        </div>
    </div>
</x-layouts.public>
