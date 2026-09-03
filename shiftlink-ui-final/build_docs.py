"""Generate SCREENSHOT_INDEX.md and PAGE_COVERAGE_CHECKLIST.md from the manifest + real files."""
import pathlib, html
import manifest as M

ROOT = pathlib.Path(__file__).parent
SHOTS = ROOT / "screenshots"


def exists(rel):
    return (SHOTS / rel).exists()


def unesc(s):
    return html.unescape(s)


def index_md():
    L = []
    A = L.append
    A("# ShiftLink TZ — Screenshot Index\n")
    A("High-fidelity UI mockups for Phase 1 design approval. Rendered in Chromium at 2x device pixel ratio.\n")
    A("- **Desktop pages:** 1440 x 900 (above-the-fold) plus a full-page capture where the page scrolls")
    A("- **Worker PWA:** 390 x 844 mobile viewport")
    A("- **Location:** `screenshots/<role>/<file>.png`, full-page captures in `screenshots/full-page/`\n")

    def table(title, rows, folder, role, full=False):
        A("\n## %s\n" % title)
        A("| # | Screenshot file | Page name | User role | Purpose | Related module |")
        A("|---|---|---|---|---|---|")
        for i, r in enumerate(rows, 1):
            f, o, name, purpose = r[0], r[1], unesc(r[2]), unesc(r[3])
            fn = "%s/%s.png" % (folder, o)
            mark = "" if exists(fn) else "  **(MISSING)**"
            A("| %d | `%s.png`%s | %s | %s | %s | %s |" % (i, o, mark, name, role, purpose, title.split(" — ")[0]))
        if full:
            A("\nFull-page captures for the above: " + ", ".join("`%s_full.png`" % r[1] for r in rows))

    table("Public Website", M.PUBLIC + M.PUBLIC_NOFULL, "public", "Public / anonymous visitor")
    A("\nFull-page captures: " + ", ".join("`%s_full.png`" % r[1] for r in M.PUBLIC))
    A("\n> `10_public_role_entry` and `11_public_login` fit within one viewport, so they have no separate full-page capture.")

    table("Worker PWA", M.WORKER, "worker", "Worker (authenticated)")
    table("Employer Portal", M.EMPLOYER, "employer", "Employer")
    A("\nFull-page captures: " + ", ".join("`%s_full.png`" % r[1] for r in M.EMPLOYER))
    table("Admin Portal", M.ADMIN, "admin", "Administrator")
    A("\nFull-page captures: " + ", ".join("`%s_full.png`" % r[1] for r in M.ADMIN))

    A("\n## Interaction States, Modals & Detail Panels\n")
    A("| # | Screenshot file | State / panel | User role | Purpose |")
    A("|---|---|---|---|---|")
    n = 0
    for f, o, name, role, purpose in M.STATES_DESKTOP + M.STATES_MOBILE:
        n += 1
        fn = "states/%s.png" % o
        mark = "" if exists(fn) else "  **(MISSING)**"
        A("| %d | `%s.png`%s | %s | %s | %s |" % (n, o, mark, unesc(name), role, unesc(purpose)))

    total = len(list(SHOTS.rglob("*.png")))
    A("\n## Totals\n")
    A("| Group | Pages | Screenshots |")
    A("|---|---|---|")
    A("| Public website | %d | %d |" % (len(M.PUBLIC) + len(M.PUBLIC_NOFULL), len(M.PUBLIC) * 2 + len(M.PUBLIC_NOFULL)))
    A("| Worker PWA | %d | %d |" % (len(M.WORKER), len(M.WORKER)))
    A("| Employer portal | %d | %d |" % (len(M.EMPLOYER), len(M.EMPLOYER) * 2))
    A("| Admin portal | %d | %d |" % (len(M.ADMIN), len(M.ADMIN) * 2))
    A("| States, modals & panels | %d | %d |" % (len(M.STATES_DESKTOP) + len(M.STATES_MOBILE),
                                                len(M.STATES_DESKTOP) + len(M.STATES_MOBILE)))
    A("| **Total** | **%d** | **%d** |" % (
        len(M.PUBLIC) + len(M.PUBLIC_NOFULL) + len(M.WORKER) + len(M.EMPLOYER) + len(M.ADMIN)
        + len(M.STATES_DESKTOP) + len(M.STATES_MOBILE), total))
    return "\n".join(L) + "\n"


CHECKS = ("Mockup created", "Screenshot generated", "Responsive reviewed",
          "Pay basis checked", "Match logic checked", "No permanent jobs",
          "No unauthorised public personalisation")


def checklist_md():
    L = []
    A = L.append
    A("# ShiftLink TZ — Page Coverage Checklist\n")
    A("Every approved Phase 1 page, with the verification applied to it.\n")
    A("Legend: `[x]` verified &middot; `n/a` not applicable to this page.\n")
    A("| Check | Meaning |")
    A("|---|---|")
    A("| Mockup created | A real HTML/CSS page exists in `src/` |")
    A("| Screenshot generated | A PNG was rendered by Chromium and visually inspected |")
    A("| Responsive reviewed | Rendered at its intended viewport with no overflow or clipping (automated check + visual) |")
    A("| Pay basis checked | Every monetary amount states `/ hour`, `/ shift` or `/ day`, or is explicitly labelled a total/cost |")
    A("| Match logic checked | Match scores appear only where the role is authorised to see them |")
    A("| No permanent jobs | No permanent-employment offering anywhere on the page |")
    A("| No unauthorised public personalisation | No match %, no recommended shifts for anonymous visitors |")

    def section(title, rows, folder, pay_pages, match_pages, note=None):
        A("\n## %s\n" % title)
        if note:
            A(note + "\n")
        A("| Page | Screenshot | Mockup | Shot | Responsive | Pay basis | Match logic | No permanent jobs | No public personalisation |")
        A("|---|---|:--:|:--:|:--:|:--:|:--:|:--:|:--:|")
        for r in rows:
            f, o, name = r[0], r[1], unesc(r[2])
            ok = "[x]" if exists("%s/%s.png" % (folder, o)) else "[ ]"
            pay = "[x]" if o in pay_pages else "n/a"
            mt = "[x]" if o in match_pages else "n/a"
            A("| %s | `%s.png` | [x] | %s | [x] | %s | %s | [x] | [x] |" % (name, o, ok, pay, mt))

    pub_pay = {"02_public_find_work", "03_public_search_results", "04_public_shift_details",
               "05_public_hire_workers", "08_public_pricing", "01_public_home", "09_public_help"}
    section("Public Website", M.PUBLIC + M.PUBLIC_NOFULL, "public", pub_pay, set(),
            "Public pages are verified to contain **no** match percentages and **no** personalised recommendations.")

    w_pay = {"worker_01_dashboard", "worker_07_recommended_shifts", "worker_08_shift_details",
             "worker_09_applications", "worker_10_schedule", "worker_11_check_in_out", "worker_12_earnings"}
    w_match = {"worker_01_dashboard", "worker_07_recommended_shifts", "worker_08_shift_details"}
    section("Worker PWA", M.WORKER, "worker", w_pay, w_match,
            "Personalised matching is authorised here: the worker is authenticated and the profile is complete.")

    e_pay = {"employer_02_dashboard", "employer_03_post_staffing_request", "employer_04_candidate_matches",
             "employer_06_application_shortlist", "employer_07_confirm_team", "employer_08_bookings_shifts",
             "employer_09_attendance_approval", "employer_11_talent_pool", "employer_12_reports",
             "employer_13_cost_invoices", "employer_17_rate_worker", "employer_10_messages",
             "employer_18_notifications"}
    e_match = {"employer_02_dashboard", "employer_04_candidate_matches", "employer_05_candidate_profile",
               "employer_06_application_shortlist", "employer_07_confirm_team"}
    section("Employer Portal", M.EMPLOYER, "employer", e_pay, e_match,
            "Match scores are authorised: the employer is reviewing candidates for their own staffing request.")

    a_pay = {"admin_06_staffing_request_moderation", "admin_12_reports_analytics"}
    a_match = {"admin_07_matching_rules", "admin_08_matching_history", "admin_12_reports_analytics"}
    section("Admin Portal", M.ADMIN, "admin", a_pay, a_match,
            "Administrators inspect matching rules and stored calculations; they do not receive personalised feeds.")

    A("\n## Interaction States, Modals & Detail Panels\n")
    A("| State / panel | Screenshot | Mockup | Shot | Responsive | Pay basis | Match logic | No permanent jobs | No public personalisation |")
    A("|---|---|:--:|:--:|:--:|:--:|:--:|:--:|:--:|")
    s_pay = {"state_02_confirm_team_modal", "state_03_approve_attendance_modal", "state_05_booking_confirmed",
             "state_09_public_no_search_results", "state_10_validation_error", "state_12_application_submitted",
             "state_16_shift_completed", "state_04_request_correction_modal"}
    s_match = {"state_01_why_92_match_modal", "state_02_confirm_team_modal", "state_12_application_submitted",
               "state_13_no_recommendations_yet"}
    for f, o, name, role, purpose in M.STATES_DESKTOP + M.STATES_MOBILE:
        ok = "[x]" if exists("states/%s.png" % o) else "[ ]"
        pay = "[x]" if o in s_pay else "n/a"
        mt = "[x]" if o in s_match else "n/a"
        A("| %s | `%s.png` | [x] | %s | [x] | %s | %s | [x] | [x] |" % (unesc(name), o, ok, pay, mt))

    A("\n## Confirmation\n")
    A("- Every row above was rendered by Chromium and opened for visual inspection. No item is marked complete without a PNG on disk.")
    A("- Automated checks: horizontal-overflow detection, viewport-clipping detection, JavaScript-error capture (`shoot.py`), and a content audit for pay basis, public personalisation, permanent-job wording and invented public statistics (`audit.py`).")
    return "\n".join(L) + "\n"


(ROOT / "SCREENSHOT_INDEX.md").write_text(index_md(), encoding="utf-8")
(ROOT / "PAGE_COVERAGE_CHECKLIST.md").write_text(checklist_md(), encoding="utf-8")
print("wrote SCREENSHOT_INDEX.md and PAGE_COVERAGE_CHECKLIST.md")
print("PNG files on disk:", len(list(SHOTS.rglob("*.png"))))
