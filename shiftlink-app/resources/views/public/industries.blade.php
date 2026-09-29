<x-layouts.public title="Industries" active="industries">
    @push('head')
        <style>
            .ind-hero{background:linear-gradient(160deg,#071D36,#0A2342 55%,#123256);color:#fff;padding:48px 0 54px;position:relative;overflow:hidden}
            .ind-hero::after{content:"";position:absolute;right:-160px;top:-190px;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.18),rgba(16,156,149,0) 68%)}
            .ind-hero h1{font-size:38px;color:#fff;letter-spacing:-.03em;line-height:1.16}
            .ind-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
            .ind{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden}
            .ind-top{display:flex;align-items:flex-start;gap:14px;padding:20px 22px 16px}
            .ind-top .ii{width:44px;height:44px;border-radius:var(--r);display:flex;align-items:center;justify-content:center;flex:none;background:var(--teal-050);color:var(--teal-700)}
            .ind-top .ii svg{width:21px;height:21px}
            .ind h3{font-size:16.5px;letter-spacing:-.018em}
            .ind .isub{font-size:13px;color:var(--ink-2);margin-top:5px;line-height:1.6}
            .ind-roles{padding:0 22px 16px;display:flex;flex-wrap:wrap;gap:7px}
            .ind-foot{padding:13px 22px;border-top:1px solid var(--line-2);background:#FBFCFE;display:flex;align-items:center;justify-content:space-between;gap:16px}
            .ind-foot .wtypes{font-size:12px;color:var(--ink-3);line-height:1.5}
            .ind-foot .wtypes b{color:var(--ink-2);font-weight:650}

            @media (max-width:640px){
              .ind-grid{grid-template-columns:1fr}
              .ind-hero h1{font-size:28px}
            }
        </style>
    @endpush

    <div class="ind-hero">
        <div class="wrap" style="position:relative;z-index:2;padding-top:34px">
        <span class="eyebrow"><span class="dot"></span>Flexible workforce categories</span>
        <h1 class="mt16">Industries we staff</h1>
        <p style="font-size:15.5px;line-height:1.62;color:rgba(255,255,255,.76);margin-top:14px;max-width:700px">
          ShiftLink TZ covers the sectors where Tanzanian employers most often need people at short notice. Every category is flexible work only — we do not list permanent positions in any industry.</p>
      </div>
    </div>

    <section class="sec">
      <div class="wrap">
        <div class="ind-grid">
          @foreach($categories as $category)
            <div class="ind">
              <div class="ind-top"><span class="ii"><x-ic :name="$category->icon" /></span>
                <div><h3>{{ $category->name }}</h3><p class="isub">{{ $category->blurb ?: $category->description }}</p></div></div>
              <div class="ind-roles">
                @foreach($category->skills as $skill)
                  <span class="chip">{{ $skill->name }}</span>
                @endforeach
              </div>
              <div class="ind-foot">
                <div class="wtypes"><b>Typical work types:</b> {{ $category->typicalWorkTypes->isNotEmpty() ? $category->typicalWorkTypes->pluck('name')->implode(', ') : $workTypes->pluck('name')->implode(', ') }}</div>
                <a class="btn btn-sm btn-outline" href="{{ route('public.search', ['category' => $category->slug]) }}">
                  {{ $category->open_count > 0 ? $category->open_count.' open' : 'Browse' }}<x-ic name="arrow" /></a>
              </div>
            </div>
          @endforeach
        </div>

        <div class="alert a-neutral mt24" style="max-width:900px"><x-ic name="ban" />
          <div><span class="at">Flexible work only</span>
            ShiftLink TZ does not operate a permanent-job module in any industry. Every listing on the platform is temporary, part-time, casual, shift-based, seasonal or an internship / attachment.</div>
        </div>
      </div>
    </section>

    <section class="sec alt" style="padding:52px 0 60px">
      <div class="wrap">
        <div class="cta-band">
          <div><h2>Do not see your sector?</h2>
            <p>Categories on ShiftLink TZ are configured by the platform team. Contact us to discuss short-term staffing needs in another flexible-work sector.</p></div>
          <div class="f g12 fn"><a class="btn btn-lg btn-primary" href="{{ route('public.help') }}#contact">Contact Support</a><a class="btn btn-lg btn-outline-light" href="{{ route('auth.register.employer') }}">Register Company</a></div>
        </div>
      </div>
    </section>
</x-layouts.public>
