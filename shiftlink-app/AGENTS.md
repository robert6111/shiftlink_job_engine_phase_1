# ShiftLink TZ — working notes for agents

This is the Phase 1 ShiftLink TZ application: a Tanzanian flexible-staffing
platform built on Laravel 13 / PHP 8.4. Read this before changing anything.

## Sources of truth, in order

1. `../ShiftLink_TZ_Master_Build_Prompt_Exact.pdf` — functional and business
   requirements. This controls **what the system does**.
2. `../ShiftLink_TZ_Pitch_Waterfall_Development_Plan.pptx` — the approved Phase 1
   scope.
3. `../shiftlink-ui-final/src/` — the final approved HTML/CSS mockups. These
   control **how the system looks**.

Where the two disagree, functionality follows the Master Build Prompt and
appearance follows the mockups. `../shiftlink-ui-final/` is a reference: never
edit it, and never change an approved screenshot to make a comparison pass. The
application is what gets changed.

## Rules that are not negotiable

- **Six work types only**: Temporary, Part-time, Casual/Daily, Shift-based,
  Seasonal, Internship/Attachment. Permanent employment is out of scope
  everywhere — no permanent work type, no permanent wording, no monthly salary.
  `App\Services\Staffing\PermanentWorkDetector` enforces this on create, on
  submit and in the moderation queue.
- **Matching weights are fixed**: skills 30, experience 18, availability 18,
  location 14, documents 10, rating 10 = 100. They live in
  `config/shiftlink.php` and are asserted by `tests/Unit/MatchingWeightsTest`.
  `App\Services\Matching\MatchingEngine` is the only place a score is
  calculated. Deterministic, explainable, no machine learning.
- **Pay is never ambiguous**: every amount is stored with a `pay_basis`
  (`per_hour`, `per_shift`, `per_day`) and rendered through `App\Support\Money`,
  which always prints the basis. The system never converts between bases.
- **Anonymous visitors are never matched**: no score, no percentage, no
  personalised feed on the public site. Personalised matching starts only once a
  worker is signed in and `WorkerProfile::isMatchReady()` is true.
- **The system never claims something it does not do**: no SMS or WhatsApp
  provider is integrated in Phase 1, no payment gateway is connected, and the
  System Status screen reports "Not configured" rather than "Operational" for
  either. Earnings and employer cost are *tracked*, never paid.
- **No invented pricing**: the approved tiers are Starter, Business and Managed
  Staffing, all with "contact us" wording. No TZS amount appears on the pricing
  page.
- **Private data stays private**: worker documents live on the `local` (private)
  disk under randomised names, are served only through an authorised controller
  action, and employers see verification *status* only — never a document number
  or file. Only administrators can reach the audit log.

## Layout

- `app/Services/` — all business rules. Controllers stay thin.
- `app/Support/Money.php` — the only place money is formatted.
- `app/Support/Phone.php` — the only place a Tanzanian number is normalised.
- `app/Support/Icons.php` — the server-rendered icon set used by `<x-ic>`.
- `public/assets/app.css` — the approved stylesheet, copied byte for byte from
  the mockups. **Do not edit it.**
- `public/assets/app-runtime.css` — additive rules only: responsiveness, real
  scrolling and open/closed dialog states, which the static mockups did not need.
  New styling goes here or in a page-level `@push('head')` block.

## Tooling

There is no Node toolchain and no Vite build: assets are served as static files.

```sh
php artisan migrate:fresh --seed   # rebuild the demo database
php artisan test                   # unit, feature, security and acceptance tests
php tools/smoke.php all            # request every screen against a running server
php tools/refs.php                 # real record references for the tools above
python tools/visual_qa.py          # compare the live app to the approved mockups
python tools/phone_qa.py           # customer-facing screens at 390x844
```

`php tools/smoke.php`, `tools/visual_qa.py` and `tools/phone_qa.py` need `php artisan serve
--port=8765` running.

Do not install `laravel/boost` or any other package that is not already in
`composer.json`. Adding a dependency is a scope decision, not a convenience.

## Two processes the app needs outside the web server

In development `QUEUE_CONNECTION=sync` runs queued work inline and nothing
below is needed. `.env.example` ships the production values, and with those a
deployment that runs only the web server is silently incomplete.

- **Scheduler.** One cron entry, every minute:

  ```
  * * * * * cd /path/to/shiftlink-app && php artisan schedule:run >> /dev/null 2>&1
  ```

  It drives `routes/console.php`: pruning `matching_score_histories` and spent
  `verification_codes` on the windows in `config/shiftlink.php`, and clearing
  expired password reset tokens. Without it those tables grow without bound —
  one recalculation appends a score history row per match-ready worker.

- **Queue worker**, because `QUEUE_CONNECTION=database` in production:

  ```
  php artisan queue:work --tries=3
  ```

  Run it under a supervisor. Without it `RecalculateWorkerMatches` and
  `RecalculateRequestMatches` queue up and match scores silently go stale.

Retention covers technical rows only. Audit logs, earnings, employer cost
records and attendance are never pruned: they are the record of what happened
to real people's work and pay, so shortening them is a business decision that
belongs to the client, not a housekeeping default.
