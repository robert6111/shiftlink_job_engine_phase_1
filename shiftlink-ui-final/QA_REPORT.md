# ShiftLink TZ — UI Mockup QA Report

**Deliverable:** High-fidelity UI mockups and screenshots for Phase 1 design approval
**Date:** 1 September 2026
**Status:** Complete — no page left unbuilt
**Scope:** Design approval only. No backend, database, authentication, matching or payment code was written.

---

## 1. What was produced

| Group | Pages | Screenshots |
|---|---|---|
| Public website | 11 | 11 above-the-fold + 9 full-page |
| Worker PWA (390 x 844) | 18 | 18 |
| Employer portal | 18 | 18 above-the-fold + 18 full-page |
| Admin portal | 17 | 17 above-the-fold + 17 full-page |
| Interaction states, modals & detail panels | 17 | 17 |
| **Total** | **81 pages** | **125 screenshots** |

- **Pages that could not be completed: none.**
- Every screenshot is a real Chromium render of real HTML/CSS at a 2x device pixel ratio — no illustrations of a website.
- Desktop captures are 1440 x 900 (2880 x 1800 actual pixels). Worker PWA captures are 390 x 844 (780 x 1688 actual pixels).
- Full-page captures exist for all 9 long public marketing pages and for all 35 employer and admin pages.

## 2. How the screenshots were produced

1. A single shared design system (`src/assets/app.css`) plus shared layout partials (`src/assets/shell.js`) drive every page, so navigation, typography, buttons, tables, badges and spacing are identical across all four environments.
2. Inter is self-hosted (`src/assets/fonts/`) so rendering is deterministic and does not depend on a network fetch.
3. `shoot.py` renders every page listed in `shots.json` with Playwright/Chromium and captures the PNG.
4. `audit.py` re-opens every page and audits the rendered text.
5. `build_docs.py` generates `SCREENSHOT_INDEX.md` and `PAGE_COVERAGE_CHECKLIST.md` from the manifest and from the PNG files actually present on disk, so the documents cannot claim a screenshot that does not exist.

## 3. Automated checks — all passing

Run on every one of the 81 pages:

| Check | Result |
|---|---|
| Horizontal overflow (content wider than the viewport) | 0 pages |
| Vertical clipping on fixed-height mobile screens | 0 pages |
| JavaScript errors or console errors during render | 0 pages |
| Broken icons / missing glyphs | 0 — all icons are inline SVG from one shared set |
| Ambiguous monetary amounts | 0 unresolved (see §5) |
| Match percentage or personalised feed on a public page | 0 |
| Permanent-job wording outside an explicit prohibition | 0 |
| Invented public platform statistics | 0 |

### Reconciling the raw audit output

`audit.py` reports **21 raw hits** across the 81 pages. Every one was opened and reviewed; none is a defect. They break down as:

| Raw flag | Count | Why it is not a defect |
|---|---|---|
| `AMBIGUOUS-AMOUNT` | 13 | 2 are the rejected permanent-role listings in admin moderation showing `TZS 450,000 / month` and `TZS 420,000 / month` — the wording moderation is designed to catch, labelled Flagged/Rejected. 2 are pay **ranges** (`TZS 35,000 – 60,000 / shift`) where the basis sits after the range. 9 are values in a table column headed **Cost**, on rows that also carry a Pay basis column — the pattern matcher cannot see the column header. |
| `PERMANENT-WORDING` | 5 | All five describe permanent employment being **blocked**: the moderation screening rule, the settings toggle, the public FAQ question "Does ShiftLink TZ list permanent jobs?", and the validation-error state that rejects it. |
| `PUBLIC-MATCH-PCT` | 1 | Text-flattening artefact on the public How It Works page: the string "10% Match scores are shown to logged-in workers" is the Rating weight `10%` immediately followed by the sentence stating scores are **never** shown to anonymous visitors. |
| `PUBLIC-MATCH-SCORE` | 2 | Explanatory copy on How It Works and in the Help FAQ describing how matching works. No score is rendered; both pages state matching is available after registration. |

Three defects were found by these checks during production and fixed:

- **Icons inside input fields rendered at full size** on the login and portal search fields, caused by an icon wrapper breaking a direct-child CSS selector. Fixed at source in `shell.js`.
- **Tab rows collapsed to zero height** inside mobile scroll containers because flex children were shrinking. Fixed with an explicit `flex:none` rule.
- **Multi-line textareas were truncated to a single line** after a `white-space:nowrap` rule intended for inputs leaked into them. Fixed and every affected page re-rendered.
- **Person names ran into their sub-label** in every table cell showing a name over an ID or location (employer branches, team, admin users, bookings). Caught on a contact sheet, fixed with an explicit `display:block`, and all 125 screenshots re-rendered.

## 4. Visual inspection

All 125 screenshots were opened and reviewed, not merely rendered — roughly 25 examined individually at full resolution, and the complete set reviewed on eight contact sheets in `qa_sheets/` which is how the name/sub-label defect above was caught. Items corrected during that review:

- Hero headline was invisible (dark text on the dark hero) on the landing page — hero wrapper was missing its class.
- "Log In" was low-contrast against the dark navigation bar.
- Sidebar user name and role ran together on one line in the employer and admin portals.
- Portal search placeholder wrapped onto two lines inside a fixed-height field.
- "Today's shifts" list wrapped awkwardly to three lines in a narrow column.
- Definition-list labels wrapped in the narrow admin overview column.
- "Complaints & Disputes" wrapped onto two lines in the admin sidebar; shortened to "Complaints".
- Find Work hero left a large empty area on the right; the hero was centred.
- Per-worker amounts in the Confirm Team modal showed a figure without its basis; each now shows `9 scheduled hours × TZS 10,000 / hour` and is labelled "indicative cost".
- A factor score in the admin matching history exceeded its maximum (documents 14 of a possible 10); corrected so every row sums correctly against the approved weights.

## 5. Pay display rule — audit result

Every monetary amount was extracted from the rendered text of all 81 pages and checked.

**Rule applied:** any amount that represents a *rate* always carries `/ hour`, `/ shift` or `/ day`. Amounts that are a *total* are never given a false rate; they sit under an explicit label — Cost, Total, Approved amount, Indicative cost, Tracked earning, Amount to approve, Spend, Invoice amount — with the pay basis shown alongside in the same row or card.

Example, from the employer bookings table:

| Pay basis | Hours | Cost |
|---|---|---|
| TZS 10,000 / hour | 8h 12m | TZS 82,000 |

Two amounts deliberately appear **without** a valid pay basis, both in the admin moderation queue: `TZS 450,000 / month` and `TZS 420,000 / month`. These are the rejected permanent-role listings that moderation is designed to catch. They are labelled "Not permitted", "Flagged" and "Rejected". Removing them would remove the evidence that moderation works.

## 6. Public vs authenticated matching rule — audit result

| Surface | Match % shown | Correct |
|---|---|---|
| Public landing page | No | Yes |
| Public Find Work | No | Yes |
| Public search results | No | Yes |
| Public shift details | No | Yes |
| Public How It Works | No — explains the weights and states scores are never shown to anonymous visitors | Yes |
| Worker PWA (authenticated, profile complete) | Yes, with a full factor breakdown | Yes |
| Worker PWA (profile incomplete) | No — empty state prompts profile completion | Yes |
| Employer portal (own staffing request) | Yes, with "Why 92%?" explanation | Yes |
| Admin portal | Rules and stored calculations only | Yes |

The landing page hero shows a staffing-request workflow illustration, explicitly captioned as such — not a worker feed and not a recommendation list. The worker-app preview further down the page shows the schedule and check-out screens, which carry no match percentages.

## 7. Contradictions found between the source documents

The Master Build Prompt was treated as authoritative in each case, as instructed. These are reported rather than silently resolved.

| # | UI PPT (v9) says | Master Build Prompt says | Resolution |
|---|---|---|---|
| 1 | Worker dashboard, recommended shifts and earnings show bare amounts: "TZS 40,000", "TZS 45,000", "TZS 550,000" (slides 7, 13, 18) | §7: an amount must never be displayed without its pay basis | Master prompt. Every amount now carries `/ hour`, `/ shift` or `/ day`. |
| 2 | Employer dashboard and shortlist use an **Interview** application status (slides 24, 28) | §8.9: statuses are Applied, Under Review, Shortlisted, Confirmed, Not Selected, Withdrawn, Cancelled — there is no interview step | Master prompt. "Interview" replaced with "Under Review". |
| 3 | Candidate profile lists "Tax number" and "Police clearance" as visible document values (slide 27) | §10.5: do not expose sensitive identification data unnecessarily | Master prompt. Employers see verification **status** only; document numbers are masked and never shared. |
| 4 | Employer dashboard is metric-led with "Applications by status" and "Top roles requested" charts (slide 24) | §10.2: keep the dashboard simple, avoid unnecessary decorative graphs | Master prompt. The dashboard leads with "Needs your attention" and a recent-requests table. |
| 5 | Employer reports and admin analytics show "Spend over time" and "Regional activity" chart placeholders (slides 34, 43) | §12 and §18: prefer tables, avoid decorative visualisation | Master prompt. Tables with inline data bars; no chart canvases anywhere. |
| 6 | "Bank Details" is listed among identity documents on the verification screen (slide 11) | §8.5: verification covers identity, CV and certificates | Master prompt. Bank / mobile-money details moved to Account → Work & earnings, and kept out of the admin verification queue. |
| 7 | Public navigation differs between slides — full nav on slide 1, reduced "Find Work / Hire Workers / Pricing / Help / Sign in" on slides 4–6 | §5 defines the navigation | Master prompt. One consistent nav on every public page: Find Work, Hire Workers, How It Works, Industries, Pricing, Help + Log In / Get Started. |
| 8 | Admin sidebar differs between slide 37 and slides 38–45 (the first omits Matching and Moderation) | §12 lists the required admin pages | Fuller sidebar used and extended to cover every required admin page. |
| 9 | Bookings table shows a "TOTAL" column of bare amounts, e.g. "TZS 80,000" (slide 30) | §7: the pay basis must remain consistent through bookings | Master prompt. A Pay basis column sits beside Hours and Cost so the figure is never ambiguous. |
| 10 | Pricing page states Business includes "Unlimited short-term requests" (slide 5) | §17: "expanded/unlimited short-term requests **as approved**" | Master prompt. The more conservative "Expanded short-term staffing requests" is used, since unlimited has not been approved. |
| 11 | Employer dashboard headline metric is "Hires Made" (slide 24) | The product books workers for shifts; it does not make hires | Master prompt. Replaced with "Confirmed workers" and "Bookings". |

**No business rule was invented to resolve any of these.** Where the Master Build Prompt was silent (for example, the exact wording of an empty state), the most conservative option consistent with the specification was chosen.

## 8. Items deliberately not invented

- **No commercial prices.** The pricing page shows "Free / low cost", "Monthly subscription" and "Premium service fee" with "Commercial rate to be confirmed" and "Contact us". No TZS figure appears on the pricing page.
- **No public platform statistics.** There is no "10,000 workers" or "500 companies" claim anywhere on the public site. The design does not depend on such numbers.
- **No permanent-jobs module.** Six work types only: Temporary, Part-time, Casual / Daily, Shift-based, Seasonal, Internship / Attachment. Permanent appears only where it is being blocked — the post-request form, moderation, settings and the validation-error state.
- **No payroll automation.** Earnings and costs are presented as tracking, with the approval workflow that produces them shown explicitly.
- **No opaque "AI Match" labels.** Scores are always presented as "Match", "Match score" and "Why this match?", with the six-factor breakdown available.
- **No taxes, deductions, overtime or commission formulas.**

## 9. Design system

- **Colours:** deep navy `#0A2342` / `#06192F`, professional teal `#0C807B`, gold accent `#C99A3B` used sparingly for attention states, white and a very light neutral background `#F4F6FA`.
- **Type:** Inter, self-hosted, with a system fallback stack.
- **Status colours never carry meaning alone** — every badge pairs colour with a word, and most with an icon.
- **Restraint:** 7–10 px radii rather than heavy rounding, one subtle shadow level, one gradient used only on hero and header surfaces, no decorative illustrations, no chart canvases.
- **Consistency:** one header, one footer, one employer sidebar, one admin sidebar and one worker bottom navigation, all generated from shared code rather than copied per page.

## 10. Accessibility

- Body text is 13–14 px minimum on desktop, 11.5 px minimum for secondary metadata; no 10 px body copy.
- Foreground/background pairs use the darkened `-fg` tokens on light `-bg` tints for every status colour.
- Interactive controls are 32 px minimum height, 40 px standard, 48 px for primary mobile actions.
- Focus and selection states are shown explicitly (`.is-focus` with a 3 px teal ring) rather than implied.
- Required fields are marked with a red asterisk **and** the word "required" in the section header.
- Errors state what is wrong and how to fix it, and entered values are preserved.

## 11. What happens next

This package is for design approval. Nothing beyond static HTML/CSS was produced: there is no Laravel application, no database, no authentication, no matching implementation and no payment integration. On approval of these screens, Phase 2 (system design) and then the Waterfall implementation order in the Master Build Prompt can begin.

---

## Appendix — files

```
shiftlink-ui-final/
├── SCREENSHOT_INDEX.md          every screenshot, page name, role, purpose, module
├── PAGE_COVERAGE_CHECKLIST.md   every approved page with its verification marks
├── QA_REPORT.md                 this document
├── src/                         the mockups themselves
│   ├── assets/                  app.css, shell.js, self-hosted Inter
│   ├── public/    (11 pages)
│   ├── worker/    (18 pages)
│   ├── employer/  (18 pages)
│   ├── admin/     (17 pages)
│   └── states/    (17 pages)
├── screenshots/
│   ├── public/    (11)   worker/ (18)   employer/ (18)
│   ├── admin/     (17)   states/ (17)   full-page/ (44)
├── manifest.py                  single source of truth for the screenshot set
├── shoot.py                     Chromium renderer + overflow/clipping/JS-error checks
├── audit.py                     content audit (pay basis, public rules, permanent jobs)
├── build_states.py              generates modal states over real page backgrounds
└── build_docs.py                generates the index and checklist from real files
```
