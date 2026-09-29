# ShiftLink TZ — Phase 1

A Tanzanian flexible-staffing platform: employers post short-term staffing
requests, workers are matched to them by a deterministic scoring engine, and
the shift is tracked from application through attendance to approved earnings.

Laravel 13 · PHP 8.4 · SQLite in development, MySQL in production.

Permanent employment is out of scope. The platform handles six flexible work
types only: Temporary, Part-time, Casual/Daily, Shift-based, Seasonal and
Internship/Attachment.

## Getting started

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed     # schema plus a demo dataset
php artisan serve
```

There is no Node toolchain and no asset build. CSS and JavaScript are served
as static files from `public/assets/`.

## Checks

```sh
php artisan test                     # unit, feature, security and acceptance
vendor/bin/pint --test               # code style
composer audit                       # dependency advisories
```

Two checks need a server on port 8765 (`php artisan serve --port=8765`):

```sh
php tools/smoke.php all              # request every screen and report failures
python tools/visual_qa.py            # compare the live app to the approved mockups
python tools/phone_qa.py             # customer-facing screens at phone width
```

`tools/smoke.php` is worth running on any change that touches a controller or a
view: it exercises all 108 screens, where the test suite covers a subset.

## Running it for real

A deployment needs two processes besides the web server — a cron entry for the
scheduler and a queue worker. Both are described in `AGENTS.md`, along with the
rules that govern this codebase. Read that file before changing anything.

## What is deliberately not built

No SMS or WhatsApp provider is integrated, and no payment gateway is connected.
The System Status screen reports those as "Not configured" rather than
pretending otherwise. Earnings and employer costs are *tracked*, never paid.
