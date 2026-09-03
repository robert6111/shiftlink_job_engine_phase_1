# ShiftLink TZ — Final UI Mockups (Phase 1)

High-fidelity, production-realistic UI designs for **every approved ShiftLink TZ Phase 1 page**, rendered to PNG for design approval before any development begins.

**81 pages · 125 screenshots · 4 environments.**

> This package is **design approval only**. No Laravel application, database, authentication, matching engine or payment integration was built.

---

## Start here

| Document | What it gives you |
|---|---|
| **[SCREENSHOT_INDEX.md](SCREENSHOT_INDEX.md)** | Every screenshot with its page name, user role, purpose and module |
| **[PAGE_COVERAGE_CHECKLIST.md](PAGE_COVERAGE_CHECKLIST.md)** | Every approved page with its verification marks |
| **[QA_REPORT.md](QA_REPORT.md)** | Counts, automated check results, defects found and fixed, and the contradictions discovered between the source documents |

To review the designs, open `screenshots/` — or `qa_sheets/` for contact sheets that show a whole environment at once.

## Folder layout

```
screenshots/
├── public/      11   Public website (1440 x 900)
├── worker/      18   Worker PWA (390 x 844)
├── employer/    18   Employer portal (1440 x 900)
├── admin/       17   Admin portal (1440 x 900)
├── states/      17   Interaction states, modals and detail panels
└── full-page/   44   Complete top-to-bottom captures of the scrolling pages

src/            the mockups themselves (real HTML + CSS)
qa_sheets/      contact sheets used for visual review
```

## Rules enforced throughout

- **Flexible work only.** Six work types: Temporary, Part-time, Casual / Daily, Shift-based, Seasonal, Internship / Attachment. Permanent employment appears only where the platform is blocking it.
- **Pay is never ambiguous.** Every rate carries `/ hour`, `/ shift` or `/ day`. Totals are explicitly labelled as costs and always sit beside their pay basis.
- **Matching is private and explainable.** Match percentages appear only for authenticated workers and for employers reviewing their own staffing request, always with the six-factor breakdown. The public website shows none.
- **Approved matching weights.** Skills 30, Experience 18, Availability 18, Location 14, Documents 10, Rating 10 — total 100.
- **Nothing invented.** No commercial prices, no public platform statistics, no payroll automation, no taxes or deductions, no opaque "AI" labels.

## Reproducing the screenshots

```bash
pip install playwright pillow
python -m playwright install chromium

python manifest.py     # regenerate shots.json from the page manifest
python shoot.py        # render all 125 screenshots (+ overflow / clipping / JS-error checks)
python audit.py        # content audit: pay basis, public rules, permanent jobs, fake stats
python build_docs.py   # regenerate the index and checklist from the files on disk
```

`python shoot.py <substring>` renders just the matching pages.

## Source documents

Built from, in priority order:

1. `ShiftLink_TZ_Master_Build_Prompt_Exact.pdf` — final functional requirements and business logic (authoritative)
2. `ShiftLink_TZ_Pitch_Waterfall_Development_Plan.pptx` — approved scope and modules
3. `ShiftLink_TZ_Final_UI_Strict_Phase1_v9_Public_Final_Clean.pptx` — approved page concepts and visual direction

Where the UI presentation and the Master Build Prompt disagreed, the Master Build Prompt won and the contradiction was documented rather than resolved by invention. All eleven contradictions are listed in **[QA_REPORT.md §7](QA_REPORT.md)**.
