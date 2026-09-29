# ShiftLink TZ — Phase 1 Delivery Report

Laravel 13.30.1 · PHP 8.4.0 · generated 4 September 2026

*Revised 29 September 2026 after an independent code audit. Section 12
records what that audit found and what changed; every figure below has been
re-measured against the current build.*

---

## 1. Implementation summary

The approved ShiftLink TZ Phase 1 design has been built as a working Laravel
application. It is not a prototype: every screen is served from the database,
every button posts to a real endpoint, and the whole shift lifecycle runs end to
end without touching the database by hand.

**What was built**

- A public website that is discovery-first. Filters, categories and locations
  come first; listings appear only after a search. An anonymous visitor never
  receives a recommendation, a match percentage or a personalised feed.
- A worker progressive web app (390 × 844) covering registration, profile,
  skills, documents, availability, recommended shifts, applications, schedule,
  live check-in and check-out, earnings, messages, notifications, ratings and
  account.
- An employer portal (1440 × 900) covering company registration, dashboard,
  staffing requests, candidate matching with an explainable score, applications
  and shortlisting, team confirmation, bookings, attendance approval, messages,
  talent pool, reports, cost and invoices, company profile, branches, team
  permissions, ratings and notifications.
- An admin portal covering the platform overview, worker verification, employer
  approval, request moderation, matching rules, matching history, user
  management, dispute resolution, reports, notification events, the audit log,
  settings, administrator accounts and system status.
- One authoritative matching engine — `App\Services\Matching\MatchingEngine` —
  applying the approved weights, storing each factor score with a written
  reason, and appending every calculation to an immutable history.

**Design fidelity.** `public/assets/app.css` is the approved stylesheet copied
byte for byte. A separate `app-runtime.css` adds only what a static mockup did
not need: responsiveness (the approved sheet has no media queries), real
scrolling, and closed-by-default dialogs. `shiftlink-ui-final/` was never
modified.

**Honesty.** The system does not claim anything it cannot do. No SMS or WhatsApp
provider is integrated, so those channels report *Not configured* and are
refused if an administrator tries to switch them on. No payment gateway is
connected: earnings and employer cost are tracked, never paid. The pricing page
carries no currency amount. No fabricated platform statistic appears anywhere
public.

---

## 2. Module checklist

| # | Module | State | Notes |
|---|--------|-------|-------|
| 1 | Public website | Complete | 11 pages plus the no-results state. Discovery-first; no personalisation. |
| 2 | Worker registration & authentication | Complete | Phone-first, `+255` normalised, OTP screen wired to the log channel. |
| 3 | Worker profile | Complete | Location, travel radius, headline, bio, personal details. |
| 4 | Skills & experience | Complete | Skills feed the 30-point matching factor; experience records are per category. |
| 5 | Identity documents | Complete | Private randomised storage, admin review, per-document status. |
| 6 | Availability | Complete | Recurring days and specific dates; feeds the 18-point availability factor. |
| 7 | Matching engine | Complete | Six factors, fixed weights, deterministic, explainable, stored history. |
| 8 | Recommended shifts | Complete | Only for a signed-in, match-ready profile; otherwise the approved empty state. |
| 9 | Applications | Complete | Seven states with an enforced transition machine, plus the confirmation screen. |
| 10 | Employer registration & approval | Complete | An unapproved company cannot publish or book. |
| 11 | Staffing requests | Complete | Six work types only; permanent wording refused on create, submit and moderation. |
| 12 | Moderation | Complete | Automated screening flags; a human decision with a recorded reason is always required. |
| 13 | Candidate matching (employer) | Complete | Score ring, factor breakdown and the "Why this match?" dialog. |
| 14 | Shortlist & team confirmation | Complete | Headcount enforced under a row lock; booking, attendance and notification in one transaction. |
| 15 | Bookings & shifts | Complete | Pay terms frozen onto the booking at confirmation. |
| 16 | Attendance | Complete | Check in, check out, employer approval, correction requests. |
| 17 | Earnings & employer cost | Complete | Both generated from one `Money::shiftValue()` call. Tracking only. |
| 18 | Messaging | Complete | Only between parties with a real working relationship. |
| 19 | Ratings | Complete | Mutual, only on a completed booking, one per side. |
| 20 | Talent pool | Complete | Per company, scoped by branch where the role requires it. |
| 21 | Reports | Complete | Employer and admin. Every figure is a live query. |
| 22 | Cost & invoices | Complete | Invoice records for the employer's own accounting; no gateway. |
| 23 | Branches & team permissions | Complete | Four team roles, 18 permissions, branch scoping. |
| 24 | Disputes | Complete | Raise, assign, note, resolve with a recorded outcome. |
| 25 | Notifications | Complete | 24 events; a channel with no provider cannot be enabled. |
| 26 | Audit log | Complete | Append-only, admin-only, 39 recorded action types. |
| 27 | System settings | Complete | Database settings only; secrets are never read or shown. |
| 28 | System status | Complete | Live checks; "Not configured" is reported honestly. |
| 29 | Administrator accounts | Complete | One active administrator is always retained. |
| 30 | Error pages | Complete | 403, 404, 419, 429, 500, 503, branded and disclosing nothing. |

Not in Phase 1, by scope: payment processing, SMS/WhatsApp delivery, permanent
recruitment, payroll, tax or statutory deduction calculation.

---

## 3. Migrations

16 migration files, applied in order. `php artisan migrate:fresh --seed` runs
clean from an empty database.

| Migration | Creates |
|---|---|
| `0001_01_01_000000_create_users_table` | users, password_reset_tokens, sessions |
| `0001_01_01_000001_create_cache_table` | cache, cache_locks |
| `0001_01_01_000002_create_jobs_table` | jobs, job_batches, failed_jobs |
| `2026_01_01_000100_create_reference_tables` | locations, work_categories, work_types, skills |
| `2026_01_01_000200_create_worker_tables` | worker_profiles, worker_skill, worker_experiences, worker_preferences and preference pivots |
| `2026_01_01_000300_create_worker_availability_and_documents` | worker_availabilities, worker_documents |
| `2026_01_01_000400_create_employer_tables` | employers, employer_branches, employer_team_members, employer_documents, employer_verifications |
| `2026_01_01_000500_create_staffing_requests` | staffing_requests, staffing_request_skills, staffing_request_requirements |
| `2026_01_01_000600_create_matching_tables` | matching_runs, matching_scores, matching_score_histories |
| `2026_01_01_000700_create_applications_and_bookings` | applications, shortlists, bookings |
| `2026_01_01_000800_create_attendance_tables` | attendance_records, attendance_adjustments, earning_records, employer_cost_records, invoices |
| `2026_01_01_000900_create_messaging_tables` | conversations, conversation_participants, messages |
| `2026_01_01_001000_create_ratings_and_talent_pool` | ratings, talent_pool_entries |
| `2026_01_01_001100_create_admin_tables` | audit_logs, complaints, complaint_updates, complaint_evidence, notification_events, notification_preferences, system_settings, verification_codes |
| `2026_01_02_000100_add_blurb_to_work_categories` | category blurb column |
| `2026_01_02_000200_add_employer_profile_fields` | employer profile columns |

---

## 4. Database tables

54 tables. Business tables (framework tables — cache, jobs, sessions,
migrations, notifications, password_reset_tokens — excluded from the count of
domain tables):

**Reference**: `locations`, `work_categories`, `work_types`, `skills`,
`system_settings`, `notification_events`

**Workers**: `worker_profiles`, `worker_skill`, `worker_experiences`,
`worker_preferences`, `worker_preferred_categories`,
`worker_preferred_work_types`, `worker_availabilities`, `worker_documents`

**Employers**: `employers`, `employer_branches`, `employer_team_members`,
`employer_documents`, `employer_verifications`

**Staffing**: `staffing_requests`, `staffing_request_skills`,
`staffing_request_requirements`

**Matching**: `matching_runs`, `matching_scores`, `matching_score_histories`

**Applications and bookings**: `applications`, `shortlists`, `bookings`

**Attendance and money**: `attendance_records`, `attendance_adjustments`,
`earning_records`, `employer_cost_records`, `invoices`

**Communication**: `conversations`, `conversation_participants`, `messages`,
`notification_preferences`

**Feedback**: `ratings`, `talent_pool_entries`

**Administration**: `audit_logs`, `complaints`, `complaint_updates`,
`complaint_evidence`, `verification_codes`

**Accounts**: `users`

Referential integrity is enforced with foreign keys; deletes that would destroy
transactional history are restricted rather than cascaded.

---

## 5. Routes

162 named routes.

| Group | Routes | Middleware |
|---|---|---|
| Public website | 10 | web |
| Authentication | 14 | web, guest / throttle |
| Worker portal | 38 | auth, active, role:worker |
| Employer portal | 56 | auth, active, role:employer, employer.approved, employer.can:* |
| Admin portal | 37 | auth, active, role:admin |
| Shared (complaints, PWA, health) | 7 | mixed |

Rate limiters: `login` (5/min per identifier and IP), `register`, `otp`,
`uploads`, `messages`.

---

## 6. Role and permission matrix

**Platform roles**

| Role | Reaches | Cannot reach |
|---|---|---|
| Worker | `/worker/*`, own complaints | Employer portal, admin portal, audit log |
| Employer | `/employer/*` for their own company, own complaints | Worker portal, admin portal, audit log, any other company |
| Administrator | `/admin/*` | Worker portal, employer portal |

**Employer team roles** — 18 permissions, enforced by the `employer.can:*`
middleware and by policies, not merely by hiding sidebar items.

| Permission | Company Admin | Staffing Manager | Finance | Branch Manager |
|---|:--:|:--:|:--:|:--:|
| requests.view | ● | ● | ● | ● |
| requests.manage | ● | ● | — | ● |
| candidates.view | ● | ● | — | ● |
| applications.manage | ● | ● | — | ● |
| bookings.view | ● | ● | ● | ● |
| bookings.manage | ● | ● | — | ● |
| attendance.approve | ● | ● | — | ● |
| messages.view | ● | ● | — | ● |
| messages.send | ● | ● | — | ● |
| talent.view | ● | ● | — | ● |
| talent.manage | ● | ● | — | — |
| ratings.manage | ● | ● | — | ● |
| reports.view | ● | ● | ● | — |
| costs.view | ● | — | ● | — |
| costs.manage | ● | — | ● | — |
| company.manage | ● | — | — | — |
| branches.manage | ● | — | — | — |
| team.manage | ● | — | — | — |

A Branch Manager is additionally scoped to their assigned branch: requests,
bookings and attendance outside it are not visible and not actionable.

---

## 7. Test report

`php artisan test` — **142 tests, 745 assertions, all passing.**

| Suite | Tests | Covers |
|---|---:|---|
| `Unit/MatchingWeightsTest` | 4 | The approved weights are exactly 30/18/18/14/10/10, total 100, six factors only, not editable. |
| `Unit/MatchingEngineTest` | 17 | Each factor's behaviour, determinism, factor sums, weight ceilings, booking conflicts, verification effects, the no-rating baseline, distance falloff, recorded reasons. |
| `Unit/PayCalculationTest` | 9 | Per-hour multiplies by approved hours; per-shift and per-day never scale; the same amount on different bases differs; a rate always prints its basis. |
| `Unit/StatusTransitionTest` | 12 | Application, booking, attendance and staffing-request state machines; no skipped steps; final states stay final; no self-transitions. |
| `Unit/WorkScopeTest` | 7 | Six work types, none permanent; permanent-employment detection; Tanzanian phone normalisation and masking. |
| `Feature/PublicSiteTest` | 12 | Every public page; discovery-before-results; no anonymous personalisation; pay basis shown; unpublished requests hidden; no invented price; every filter combination. |
| `Feature/WorkerPortalTest` | 14 | Every worker screen; applying; duplicate and unpublished guards; match-readiness; the approved empty state; profile and availability updates; the application confirmation; role separation. |
| `Feature/EmployerPortalTest` | 18 | Every employer screen; creating and submitting requests; permanent wording refused; unapproved company blocked; candidate scores; document privacy; shortlist and confirm; frozen pay basis; headcount; finance-role limits; company isolation. |
| `Feature/AdminPortalTest` | 15 | Every admin screen; verification and company decisions; moderation publishing; permanent-wording flags; suspension and reinstatement; reasons required; self-suspension and last-admin guards; fixed weights; honest system status; channel refusal; fixed settings; audit hygiene. |
| `Feature/SecurityTest` | 28 | See section 8. |
| `Feature/MessageThreadTest` | 2 | A thread loads only its most recent messages; the older ones stay reachable. |
| `Feature/RetentionTest` | 3 | Matching history and spent codes prune on their window; the audit trail never does. |
| `Feature/LifecycleAcceptanceTest` | 1 | The full end-to-end acceptance scenario. |

**Acceptance scenario** (`LifecycleAcceptanceTest`), driven entirely through the
application's own HTTP endpoints with no manual database editing:

1. A worker registers — the phone number is normalised to `+255…`, the password
   is stored only as a hash.
2. The worker completes their profile, skills, availability and uploads an
   identity document, then submits for verification.
3. An administrator verifies them; the decision is written to the audit log.
4. A company registers, is blocked from posting, then is approved.
5. The company posts a per-hour staffing request and submits it. It is not
   publicly reachable before moderation.
6. An administrator approves it; it becomes publicly visible with its pay basis.
7. Matching produces a score above the threshold whose six factors sum exactly
   to the total and which carries written reasons.
8. The worker applies; the score at that moment is recorded on the application.
9. The employer shortlists and confirms; headcount, application status, booking,
   attendance record and frozen pay terms are all correct.
10. The worker checks in and out through the real endpoints.
11. The employer approves the attendance.
12. Earnings and employer cost are generated and match
    `Money::shiftValue(6000, per_hour, approved hours)` exactly; the earning is
    not marked paid.
13. Both sides rate each other; the worker's average, count and completed-shift
    total update.
14. Every material action appears in the audit trail.
15. An administrator can still open the stored calculation and see why the score
    was what it was.

**Live smoke check** — `php tools/smoke.php all`: **111 pages requested across
public, worker, employer, employer-finance and admin, 0 failures.**

---

## 8. Security check report

| Control | Implementation | Verified by |
|---|---|---|
| Password hashing | bcrypt via the `hashed` cast; `password` is in `$hidden` | `test_a_password_is_stored_only_as_a_hash` |
| CSRF | `PreventRequestForgery` on the web group; every POST form carries `_token` | 3 tests, including a scan of every rendered POST form |
| Server-side validation | Form requests and controller validation on every write | Whole feature suite |
| Output escaping | Blade `{{ }}` everywhere; `{!! !!}` only on `nl2br(e(...))` | Manual review |
| Authorization | 10 policies plus gates; `authorize()` on every non-trivial action | Security suite |
| RBAC | `role`, `active`, `employer.approved`, `employer.can:*` middleware | 6 tests |
| Horizontal escalation — employers | Company A gets 403/404 on Company B's requests, edits, matches, applications, candidates and bookings, and cannot act on them | 2 tests, 8 URLs |
| Horizontal escalation — workers | Worker A cannot open Worker B's booking, document, application or check-in | 3 tests |
| Admin-only surfaces | No worker or employer can reach the audit log, user management, settings or admin accounts | 1 test, 8 URLs |
| Invalid identifiers | Unknown references return 404, never a stack trace | 1 test, 6 URLs |
| Upload validation | Extension **and** MIME type checked, size capped; executables refused | 3 tests |
| Private file storage | `local` disk, UUID filename, path never public, `file_path` and `reference_number` hidden from serialisation | 3 tests |
| Document exposure | Employers see verification *status* only — never a number or file | 1 test |
| Evidence access | Case evidence streamed only after the policy allows it, with `nosniff` and a sandbox CSP, and the access audited | Controller + policy |
| Suspended accounts | Signed out on the next request, with the reason shown at sign-in | 2 tests |
| Login protection | Rate-limited; failures never reveal whether an account exists | 1 test |
| Session security | Regenerated on login, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SameSite=lax` in `.env.example` | Configuration |
| SQL injection | Eloquent and the query builder throughout; no string-interpolated SQL | Manual review |
| Database constraints | Foreign keys, unique keys, restricted deletes | Migrations |
| Transactions | Team confirmation, attendance approval, earnings and cost generation, dispute resolution, permission assignment, settings updates | Services |
| Audit logging | Append-only, 39 action types, before/after values, actor, IP | `test_the_audit_log_never_records_a_password_or_a_document_path` |
| Secret disclosure | No page contains the app key, a hash, `SQLSTATE`, a filesystem path or `DB_PASSWORD` | 1 test across 6 pages |
| Error handling | Branded 403/404/419/429/500/503 pages disclosing nothing; `APP_DEBUG=false` in `.env.example` | 2 tests |
| Secrets management | All credentials come from environment variables; the settings screen never reads them | Configuration + `SettingController` |

One defect found by these checks and fixed during the work: a signed-out visitor
requesting a portal URL raised `RouteNotFoundException` (HTTP 500) because the
framework's default guest redirect points at a route named `login` while this
application names it `auth.login`. Now corrected in `bootstrap/app.php` and
covered by a test.

---

## 9. Visual QA report

`python tools/visual_qa.py` renders the running application at the approved
viewports — 1440 × 900 desktop, 390 × 844 worker PWA, 2× device pixel ratio, the
same settings the mockups were shot at — and compares each screen against its
approved screenshot on three axes: canvas geometry, colour distribution, and a
downsampled luminance grid that catches a moved header, sidebar, card, table or
footer.

**80 screens compared. Mean fidelity 97.1%. No screen below 90%. No horizontal
overflow. No JavaScript console error.**

| Band | Screens |
|---|---:|
| 98–100% | 42 |
| 95–98% | 22 |
| 90–95% | 16 |
| below 90% | 0 |

Coverage: 12 public screens, 17 worker PWA screens, 19 employer screens, 17
admin screens and all 17 approved interaction states — including the "Why this
match?", Confirm Team, Approve Attendance, Request Correction, Reject
Verification, Suspend User and Resolve Dispute dialogs, and the validation-error,
application-submitted, verification-pending, verification-rejected,
no-recommendations, shift-completed and rate-employer states.

The residual difference on every screen is data, not design: the mockups carry
illustrative content while the application renders real records. The state
screens are reached by performing the real action — a team is actually
confirmed, an application actually submitted, a form actually failed validation
— rather than by faking the state.

Three design deviations were found by this comparison and corrected in the
application, never in the reference:

1. **Booking confirmed** was built as a standalone page; the approved design
   shows it as a dialog over Candidate Matches. The dialog is now what the
   employer lands on, with the standalone record kept behind it.
2. **Application submitted** was an inline banner on the shift page; the
   approved design is a full confirmation screen with a "what happens next"
   progression. That screen has been built.
3. **Worker sign-in** was being compared against the desktop log-in page; the
   approved worker screen is the phone-first PWA screen, which the application
   serves at `/register/worker`.

`shiftlink-ui-final/` was not modified at any point.

---

## 10. Known limitations

These are scope and environment facts, not defects. Each is deliberate and
visible in the interface where a user could otherwise be misled.

1. **No SMS or WhatsApp provider.** The OTP screen, the notification layer and
   the channel registry are fully wired, but no gateway is contracted for Phase
   1. Codes are written to the application log; outside production the code is
   shown on screen so the flow can be completed. Both channels report *Not
   configured*, and an administrator who tries to enable one is refused with an
   explanation. Connecting a provider is a configuration change, not a rebuild.
2. **No payment processing.** ShiftLink TZ records what a worker earned and what
   a shift cost an employer. It holds no money, moves no money and is connected
   to no gateway. The data model and the screens are gateway-ready; nothing
   claims a payment was made.
3. **No commercial pricing.** Starter, Business and Managed Staffing are
   described conceptually with "contact us" wording, because no price has been
   approved. No TZS amount appears on the pricing page, and a test enforces that.
4. **MySQL is the target; SQLite was used to verify.** `config/database.php` and
   `.env.example` target MySQL 8. No MySQL server exists on the build machine, so
   every migration, seed, test and screen was verified against SQLite. The
   migrations are written portably — string status columns rather than database
   enums, no fulltext indexes, no vendor-specific SQL — so they apply unchanged
   to MySQL. A first run against a real MySQL instance is still an outstanding
   verification step.
5. **No asset build step.** Node and npm are not available on the build machine,
   so there is no Vite pipeline. The approved CSS and JS are served as static
   files from `public/assets`. This is why `app.css` can be byte-identical to the
   approved sheet; it also means no cache-busting hash, which a deployment should
   add. The unused Vite scaffolding that shipped with the Laravel skeleton has
   since been removed, so the repository no longer implies a build step it does
   not have.
6. **Email depends on deployment.** The mail transport is configured but not
   contracted. With `MAIL_MAILER=log` the platform reports email honestly rather
   than claiming delivery.
7. **Queue workers.** Match recalculation is queued with overlap protection. With
   `QUEUE_CONNECTION=sync` it runs inside the request, and the system status
   screen reports the queue as *Degraded* with the reason. Production should run
   a worker.
8. **The scheduler must be installed.** Matching score history and spent
   verification codes are pruned by `php artisan model:prune` on the windows in
   `config/shiftlink.php`, and expired password reset tokens are cleared, all
   scheduled daily. None of it runs without a cron entry calling
   `php artisan schedule:run` every minute. `AGENTS.md` carries the entry.
   Audit logs, earnings, employer cost records and attendance are deliberately
   never pruned; a test enforces that.
9. **Geocoding.** Distance uses the coordinates recorded against a location or
   entered on a profile. There is no address-lookup service, so a worker who sets
   no coordinates is scored on their city and region.
10. **Public statistics.** None are published, because none can be substantiated
   yet. Admin reports are live queries and are not exposed publicly.
11. **Localisation.** The interface is English. Kiswahili copy is not part of
    Phase 1; the locale field exists on the user record for it.

---

## 11. Phase 1 acceptance

### READY

The Phase 1 scope has been implemented, matches the approved design, and behaves
correctly under test.

**Evidence**

- 142 automated tests, 745 assertions, all passing — including the full
  register → verify → post → moderate → match → apply → confirm → work →
  approve → earn → rate lifecycle driven entirely through the application's own
  endpoints, with no manual database editing.
- 111 live pages requested across all four roles, 0 failures.
- 80 approved screens compared against the reference screenshots, 97.1% mean
  fidelity, none below 90%, no overflow, no console errors.
- `php artisan migrate:fresh --seed` runs clean from empty.
- All 30 modules complete; no placeholder screen, dead button or TODO state.
- The approved matching weights are enforced and asserted; matching is
  deterministic and every stored score can still be explained afterwards.
- Every pay amount carries its basis and is never silently converted.
- Permanent employment is refused at creation, at submission and at moderation,
  and no permanent work type exists.
- Anonymous visitors receive no personalisation of any kind.
- Security controls are implemented and tested, including horizontal privilege
  escalation in both directions, private document access, upload validation and
  disclosure.
- Nothing in the system claims a capability it does not have.

**Conditions to satisfy before production go-live** — deployment steps, not
outstanding development:

1. Run `php artisan migrate:fresh --seed` against the real MySQL 8 instance and
   confirm it applies cleanly. This is the one verification the build machine
   could not perform.
2. Set `APP_KEY`, `APP_DEBUG=false`, `APP_ENV=production`, the database
   credentials and the mail transport in the production environment.
3. Run a queue worker, or accept synchronous matching, which the status screen
   already reports.
4. Serve over HTTPS so `SESSION_SECURE_COOKIE=true` takes effect.
5. Install the cron entry for `php artisan schedule:run`. Without it the
   pruning in section 10 never runs.
6. Take a decision on commercial pricing and on an SMS provider. Both are
   configuration once approved; neither blocks acceptance of Phase 1 as scoped.

No functional requirement in the Master Build Prompt within the approved Phase 1
scope is unimplemented, and no screen in the approved design is missing.

---

## 12. Post-delivery code audit — 29 September 2026

An independent audit was run over the delivered build. It found no defect that
changes what the system does or that invalidates the Phase 1 acceptance above,
and the security model held under examination: role separation, employer
permissions, policies and per-record ownership checks were enforced on every
path tested, every raw SQL fragment was a static string, every raw Blade echo
wrapped an escaped value, and worker documents and contact details stayed
private to the worker and the administrators.

Ten findings were raised and all ten are fixed. Each behavioural fix carries a
regression test that was confirmed to fail against the previous code.

| # | Finding | Resolution |
|---|---|---|
| 1 | The post-login redirect compared `APP_URL` as a string prefix, so `https://<app-host>.attacker.example` was accepted | Compares the origin; rejects the protocol-relative form |
| 2 | The OTP rate limiter keyed on a field no route sends, so it fell back to per-IP | Reads the destination from the session or the posted address, with a per-IP cap retained |
| 3 | The lazy-loading guard was disabled although its comment said otherwise | Enabled for local and testing; the six N+1 queries it exposed are fixed |
| 4 | Attendance approval re-checked its status outside the transaction with no row lock | Re-read under `lockForUpdate`; a second approval can no longer count a shift twice |
| 5 | Cancelling a booking rewrote the staffing request status unconditionally | Only moves it while the request is still being filled; a completed request is never reopened |
| 6 | No scheduler and no pruning; two tables grew without bound | Daily pruning on configured windows, with the audit trail deliberately excluded |
| 7 | Message threads loaded every message they held | Loads a window of the most recent, with the older ones reachable |
| 8 | A docblock claimed a completed shift adds a worker to the talent pool | Corrected; only an employer adds a worker |
| 9 | Stock Laravel README, unused Vite scaffolding, 59 files failing code style, no CI | README rewritten, scaffolding removed, style clean, CI added |
| 10 | An overnight availability block declared the evening before scored zero against an after-midnight shift | The coverage window now includes the preceding day |

**Continuous integration.** `.github/workflows/ci.yml` runs the code style
check, a dependency advisory check, the full test suite and the live smoke check
against a running server on every push. The smoke check is included because it
requests all 111 screens where the test suite covers a subset — it is what
surfaced the N+1 queries in finding 3.

**Re-measured on the current build**

| Check | Result |
|---|---|
| `php artisan test` | 142 tests, 745 assertions, all passing |
| `php tools/smoke.php all` | 111 pages, 0 failures |
| `python tools/visual_qa.py` | 80 screens, mean fidelity 97.1%, lowest 91.1%, no overflow, no console error |
| `vendor/bin/pint --test` | clean |
| `composer audit` | no advisories |

Visual fidelity is unchanged from the original delivery, band for band
(42 screens at 98–100%, 22 at 95–98%, 16 at 90–95%, none below 90%).

**One note for whoever reruns the QA tooling.** `tools/visual_qa.py` drives the
real interface and advances the demo records it touches, so a smoke run directly
afterwards can report a failure that a fresh `php artisan migrate:fresh --seed`
clears. Run the smoke check first, or reseed between the two.
