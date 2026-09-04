"""
Visual QA: render the running ShiftLink TZ application at the approved
viewports and compare each screen against the approved mockup screenshot in
shiftlink-ui-final/screenshots.

The approved reference is never modified. The live application is what must be
made to match it.

A pixel-identical comparison is not the goal and would be meaningless: the
mockups contain illustrative data while the application renders real records.
What is checked is that the *design* survived:

  * canvas       - same rendered width, and a comparable height
  * palette      - the same colours in roughly the same proportions
  * structure    - a downsampled luminance grid, so headers, sidebars, cards,
                   tables and footers land in the same places
  * integrity    - no horizontal overflow and no JavaScript console error on
                   the live page

Usage:  python tools/visual_qa.py [--base URL] [--out DIR] [group ...]
"""

from __future__ import annotations

import argparse
import json
import math
import pathlib
import sys

from PIL import Image
from playwright.sync_api import sync_playwright

APP = pathlib.Path(__file__).resolve().parent.parent
ROOT = APP.parent
REFERENCE = ROOT / "shiftlink-ui-final" / "screenshots"

DESKTOP = {"width": 1440, "height": 900}
MOBILE = {"width": 390, "height": 844}

ACCOUNTS = {
    "worker": ("+255713000201", "password"),
    # A worker whose verification was refused, for the rejected state.
    "worker-rejected": ("+255713000207", "password"),
    "employer": ("amina.juma@zanfast.co.tz", "password"),
    "admin": ("admin@shiftlinktz.co.tz", "password"),
}


def screens(refs: dict) -> list[dict]:
    """Live route -> approved screenshot, in the order of the approved index."""

    def d(name, path, reference, role=None, prepare=None):
        return {
            "name": name,
            "path": path,
            "reference": reference,
            "role": role,
            "viewport": DESKTOP,
            "prepare": prepare,
        }

    def m(name, path, reference, prepare=None):
        return {
            "name": name,
            "path": path,
            "reference": reference,
            "role": "worker",
            "viewport": MOBILE,
            "prepare": prepare,
        }

    request = refs.get("request", "")
    pending = refs.get("pendingRequest", "")
    emp_request = refs.get("employerRequest", "")
    emp_editable = refs.get("employerEditableRequest", emp_request)
    emp_booking = refs.get("employerBooking", "")
    emp_worker = refs.get("employerWorker", "")
    worker_shift = refs.get("workerShift", "")
    worker_booking = refs.get("workerBooking", "")
    worker_active = refs.get("workerActiveBooking", worker_booking)
    worker_done = refs.get("workerCompletedBooking", worker_booking)
    profile = refs.get("workerProfile", "")
    employer = refs.get("employer", "")
    history = refs.get("history", "")
    complaint = refs.get("complaint", "")
    user = refs.get("user", "")

    open_modal = lambda selector: f"""
        const el = document.querySelector('{selector}');
        if (el) el.classList.add('open');
    """

    return [
        # ---- public --------------------------------------------------
        d("Public landing page", "/", "public/01_public_home.png"),
        d("Find work (discovery)", "/find-work", "public/02_public_find_work.png"),
        d("Public search results", "/find-work/results?category=events", "public/03_public_search_results.png"),
        d("Public shift details", f"/shifts/{request}", "public/04_public_shift_details.png"),
        d("Hire workers", "/hire-workers", "public/05_public_hire_workers.png"),
        d("How it works", "/how-it-works", "public/06_public_how_it_works.png"),
        d("Industries", "/industries", "public/07_public_industries.png"),
        d("Pricing", "/pricing", "public/08_public_pricing.png"),
        d("Help and support", "/help", "public/09_public_help.png"),
        d("Role entry", "/get-started", "public/10_public_role_entry.png"),
        d("Log in", "/login", "public/11_public_login.png"),
        d("No search results", "/find-work/results?q=zzzznothing", "states/state_09_public_no_search_results.png"),

        # ---- worker PWA ---------------------------------------------
        m("Worker dashboard", "/worker", "worker/worker_01_dashboard.png"),
        # The approved worker sign-in screen is the phone-first PWA screen,
        # which the application serves at /register/worker.
        {"name": "Worker log in", "path": "/register/worker?tab=login",
         "reference": "worker/worker_02_login.png", "role": None,
         "viewport": MOBILE, "prepare": None},
        {"name": "Verification code", "path": "/verify-code",
         "reference": "worker/worker_02b_verification_code.png", "role": None,
         "viewport": MOBILE, "prepare": None, "flow": "otp"},
        m("Profile setup", "/worker/profile", "worker/worker_03_profile_setup.png"),
        m("Skills and experience", "/worker/skills", "worker/worker_04_skills_experience.png"),
        m("Identity documents", "/worker/documents", "worker/worker_05_documents.png"),
        m("Availability", "/worker/availability", "worker/worker_06_availability.png"),
        m("Recommended shifts", "/worker/recommended", "worker/worker_07_recommended_shifts.png"),
        m("Worker shift details", f"/worker/shifts/{worker_shift}", "worker/worker_08_shift_details.png"),
        m("Applications", "/worker/applications", "worker/worker_09_applications.png"),
        m("Schedule", "/worker/schedule", "worker/worker_10_schedule.png"),
        m("Check in / check out", f"/worker/bookings/{worker_active}", "worker/worker_11_check_in_out.png"),
        m("Earnings", "/worker/earnings", "worker/worker_12_earnings.png"),
        m("Messages", "/worker/messages", "worker/worker_13_messages.png"),
        m("Notifications", "/worker/notifications", "worker/worker_14_notifications.png"),
        m("Ratings", "/worker/ratings", "worker/worker_15_ratings.png"),
        m("Account", "/worker/account", "worker/worker_16_account.png"),

        # ---- employer portal ----------------------------------------
        d("Employer registration", "/register/employer", "employer/employer_01_registration.png"),
        d("Employer dashboard", "/employer", "employer/employer_02_dashboard.png", "employer"),
        d("Post staffing request", "/employer/requests/create", "employer/employer_03_post_staffing_request.png", "employer"),
        d("Candidate matches", f"/employer/requests/{emp_request}/matches", "employer/employer_04_candidate_matches.png", "employer"),
        d("Candidate profile", f"/employer/requests/{emp_request}/candidates/{emp_worker}", "employer/employer_05_candidate_profile.png", "employer"),
        d("Application shortlist", f"/employer/requests/{emp_request}/applications", "employer/employer_06_application_shortlist.png", "employer"),
        d("Confirm team", f"/employer/requests/{emp_editable}/confirm", "employer/employer_07_confirm_team.png", "employer"),
        d("Bookings and shifts", "/employer/bookings", "employer/employer_08_bookings_shifts.png", "employer"),
        d("Attendance approval", "/employer/attendance", "employer/employer_09_attendance_approval.png", "employer"),
        d("Employer messages", "/employer/messages", "employer/employer_10_messages.png", "employer"),
        d("Talent pool", "/employer/talent", "employer/employer_11_talent_pool.png", "employer"),
        d("Employer reports", "/employer/reports", "employer/employer_12_reports.png", "employer"),
        d("Cost and invoices", "/employer/costs", "employer/employer_13_cost_invoices.png", "employer"),
        d("Company profile", "/employer/company", "employer/employer_14_company_profile.png", "employer"),
        d("Branches", "/employer/branches", "employer/employer_15_branches.png", "employer"),
        d("Team and permissions", "/employer/team", "employer/employer_16_team_permissions.png", "employer"),
        d("Rate worker", f"/employer/bookings/{refs.get('rateableBooking', emp_booking)}/rate",
          "employer/employer_17_rate_worker.png", "employer"),
        d("Employer notifications", "/employer/notifications", "employer/employer_18_notifications.png", "employer"),
        # The approved Booking Confirmed state is a dialog over Candidate
        # Matches, reached by actually confirming a team.
        {"name": "Booking confirmed", "path": f"/employer/requests/{emp_editable}/confirm",
         "reference": "states/state_05_booking_confirmed.png", "role": "employer",
         "viewport": DESKTOP, "prepare": None, "flow": "confirm-team"},

        # ---- admin portal -------------------------------------------
        d("Platform overview", "/admin", "admin/admin_01_platform_overview.png", "admin"),
        d("Worker verification queue", "/admin/verifications", "admin/admin_02_worker_verification_queue.png", "admin"),
        d("Verification detail", f"/admin/verifications/{profile}", "admin/admin_03_verification_detail.png", "admin"),
        d("Employer approval queue", "/admin/employers", "admin/admin_04_employer_approval_queue.png", "admin"),
        d("Employer approval detail", f"/admin/employers/{employer}", "admin/admin_05_employer_approval_detail.png", "admin"),
        d("Request moderation", "/admin/moderation", "admin/admin_06_staffing_request_moderation.png", "admin"),
        d("Matching rules", "/admin/matching/rules", "admin/admin_07_matching_rules.png", "admin"),
        d("Matching history", "/admin/matching/history", "admin/admin_08_matching_history.png", "admin"),
        d("User management", "/admin/users", "admin/admin_09_user_management.png", "admin"),
        d("Complaints and disputes", "/admin/complaints", "admin/admin_10_complaints_disputes.png", "admin"),
        d("Dispute detail", f"/admin/complaints/{complaint}", "admin/admin_11_dispute_detail.png", "admin"),
        d("Admin reports", "/admin/reports", "admin/admin_12_reports_analytics.png", "admin"),
        d("Notification events", "/admin/notification-events", "admin/admin_13_notification_events.png", "admin"),
        d("Audit logs", "/admin/audit", "admin/admin_14_audit_logs.png", "admin"),
        d("System settings", "/admin/settings", "admin/admin_15_system_settings.png", "admin"),
        d("Admin users", "/admin/admin-users", "admin/admin_16_admin_users.png", "admin"),
        d("System status", "/admin/status", "admin/admin_17_system_status.png", "admin"),

        # ---- approved states ----------------------------------------
        d("Why this match? modal", f"/employer/requests/{emp_request}/matches",
          "states/state_01_why_92_match_modal.png", "employer",
          "document.querySelector('.scrim[id^=why-]')?.classList.add('is-open')"),
        d("Confirm team modal", f"/employer/requests/{emp_editable}/confirm",
          "states/state_02_confirm_team_modal.png", "employer",
          "document.querySelector('#confirm-team')?.classList.add('is-open')"),
        d("Approve attendance modal", "/employer/attendance",
          "states/state_03_approve_attendance_modal.png", "employer",
          "document.querySelector('.scrim[id^=approve-]')?.classList.add('is-open')"),
        d("Request correction modal", "/employer/attendance",
          "states/state_04_request_correction_modal.png", "employer",
          "document.querySelector('.scrim[id^=correct-]')?.classList.add('is-open')"),
        d("Reject verification modal", f"/admin/verifications/{profile}",
          "states/state_06_reject_verification_modal.png", "admin",
          "document.querySelector('#reject-verification')?.classList.add('is-open')"),
        d("Suspend user modal", f"/admin/users/{user}",
          "states/state_07_suspend_user_modal.png", "admin",
          "document.querySelector('#suspend-user')?.classList.add('is-open')"),
        d("Resolve dispute modal", f"/admin/complaints/{complaint}",
          "states/state_08_resolve_dispute_modal.png", "admin",
          "document.querySelector('#resolve-case')?.classList.add('is-open')"),
        d("Employer empty state", "/employer/talent",
          "states/state_11_employer_empty_state.png", "employer"),
        # A validation error on the post-request form, produced by submitting it
        # empty rather than by hand-writing an error message.
        {"name": "Validation error", "path": "/employer/requests/create",
         "reference": "states/state_10_validation_error.png", "role": "employer",
         "viewport": DESKTOP, "prepare": None, "flow": "submit-empty-request"},
        # Reached by actually applying, so the approved confirmation state is
        # the one the application really produces.
        {"name": "Application submitted", "path": f"/worker/shifts/{refs.get('unappliedShift', worker_shift)}",
         "reference": "states/state_12_application_submitted.png", "role": "worker",
         "viewport": MOBILE, "prepare": None, "flow": "apply"},
        m("Verification pending", "/worker/documents",
          "states/state_14_verification_pending.png"),
        {"name": "Verification rejected", "path": "/worker/documents",
         "reference": "states/state_15_verification_rejected.png", "role": "worker-rejected",
         "viewport": MOBILE, "prepare": None},
        m("No recommendations yet", "/worker/recommended",
          "states/state_13_no_recommendations_yet.png"),
        m("Shift completed", f"/worker/bookings/{worker_done}", "states/state_16_shift_completed.png"),
        m("Rate employer", "/worker/ratings", "states/state_17_rate_employer.png",
          "document.querySelector('.w-overlay[id^=rate-]')?.classList.add('is-open')"),
    ]


# ---------------------------------------------------------------------
# comparison
# ---------------------------------------------------------------------

GRID = 24  # structural grid, GRID x GRID luminance cells


def luminance_grid(image: Image.Image) -> list[float]:
    small = image.convert("L").resize((GRID, GRID), Image.Resampling.BOX)
    return [p / 255 for p in small.getdata()]


def palette(image: Image.Image, buckets: int = 4) -> dict[tuple, float]:
    small = image.convert("RGB").resize((96, 96), Image.Resampling.BOX)
    step = 256 // buckets
    counts: dict[tuple, int] = {}
    for r, g, b in small.getdata():
        key = (r // step, g // step, b // step)
        counts[key] = counts.get(key, 0) + 1
    total = sum(counts.values()) or 1
    return {k: v / total for k, v in counts.items()}


def structural_score(live: Image.Image, reference: Image.Image) -> float:
    a, b = luminance_grid(live), luminance_grid(reference)
    error = sum(abs(x - y) for x, y in zip(a, b)) / len(a)
    return max(0.0, 1 - error)


def palette_score(live: Image.Image, reference: Image.Image) -> float:
    a, b = palette(live), palette(reference)
    keys = set(a) | set(b)
    overlap = sum(min(a.get(k, 0), b.get(k, 0)) for k in keys)
    return overlap


def canvas_score(live: Image.Image, reference: Image.Image) -> float:
    if live.width != reference.width:
        return 0.0
    tall, short = max(live.height, reference.height), min(live.height, reference.height)
    return short / tall if tall else 0.0


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", default="http://127.0.0.1:8765")
    parser.add_argument("--out", default=str(APP / "storage" / "visual-qa"))
    parser.add_argument("groups", nargs="*")
    args = parser.parse_args()

    refs = json.loads(
        __import__("subprocess")
        .run(["php", str(APP / "tools" / "refs.php")], capture_output=True, text=True)
        .stdout
        or "{}"
    )

    out = pathlib.Path(args.out)
    out.mkdir(parents=True, exist_ok=True)

    targets = screens(refs)
    if args.groups:
        targets = [t for t in targets if any(g in t["reference"] for g in args.groups)]

    rows = []

    with sync_playwright() as pw:
        browser = pw.chromium.launch(args=["--force-color-profile=srgb", "--font-render-hinting=none"])

        contexts = {}
        for role, (identifier, password) in ACCOUNTS.items():
            for label, viewport in (("desktop", DESKTOP), ("mobile", MOBILE)):
                context = browser.new_context(viewport=viewport, device_scale_factor=2)
                page = context.new_page()
                page.goto(f"{args.base}/login", wait_until="domcontentloaded")
                page.fill('input[name="identifier"]', identifier)
                page.fill('input[name="password"]', password)
                page.click('button[type="submit"]')
                page.wait_for_load_state("networkidle")
                page.close()
                contexts[(role, label)] = context

        anonymous = {
            "desktop": browser.new_context(viewport=DESKTOP, device_scale_factor=2),
            "mobile": browser.new_context(viewport=MOBILE, device_scale_factor=2),
        }

        for target in targets:
            label = "mobile" if target["viewport"] is MOBILE else "desktop"
            context = contexts[(target["role"], label)] if target["role"] else anonymous[label]

            page = context.new_page()
            errors: list[str] = []
            page.on("pageerror", lambda e: errors.append(str(e)))
            page.on("console", lambda msg: errors.append(msg.text) if msg.type == "error" else None)

            status = None
            try:
                flow = target.get("flow")

                if flow == "apply":
                    # Applying for real, so the confirmation screen is the one
                    # the application itself produces.
                    page.goto(args.base + target["path"], wait_until="networkidle")
                    page.locator('button[data-open="apply-sheet"]').first.click()
                    page.wait_for_timeout(150)
                    page.locator('#apply-sheet form button[type="submit"]').first.click()
                    page.wait_for_load_state("networkidle")
                    status = 200

                elif flow == "submit-empty-request":
                    # A real validation failure, not a hand-written message.
                    page.goto(args.base + target["path"], wait_until="networkidle")
                    page.evaluate(
                        "() => document.querySelectorAll('[required]').forEach(el => el.removeAttribute('required'))"
                    )
                    page.locator('form button[type="submit"]').last.click()
                    page.wait_for_load_state("networkidle")
                    status = 200

                elif flow == "confirm-team":
                    page.goto(args.base + target["path"], wait_until="networkidle")
                    boxes = page.locator('input[name="applications[]"]')
                    if boxes.count():
                        boxes.first.check()
                    page.locator('button[data-open="confirm-team"]').first.click()
                    page.wait_for_timeout(120)
                    page.locator('#confirm-team button[type="submit"]').first.click()
                    page.wait_for_load_state("networkidle")
                    status = 200

                elif flow == "otp":
                    # The OTP screen exists only after a real registration, so
                    # one is performed rather than faking session state.
                    import random

                    page.goto(args.base + "/register/worker?tab=create", wait_until="networkidle")
                    page.fill('input[name="name"]', "QA Capture Worker")
                    page.fill('input[name="phone"]', "07%d" % random.randint(10000000, 99999999))
                    page.fill('input[name="password"]', "qa-capture-password-1")
                    page.fill('input[name="password_confirmation"]', "qa-capture-password-1")
                    page.check('input[name="terms"]')
                    page.click('button[type="submit"]')
                    page.wait_for_load_state("networkidle")

                    response = page.goto(args.base + target["path"], wait_until="networkidle", timeout=25000)
                    status = response.status if response else None

                else:
                    response = page.goto(args.base + target["path"], wait_until="networkidle", timeout=25000)
                    status = response.status if response else None

                if target.get("prepare"):
                    page.evaluate(target["prepare"])
                    page.wait_for_timeout(120)

                page.evaluate("document.fonts.ready")
                page.wait_for_timeout(160)

                overflow = page.evaluate(
                    "() => document.documentElement.scrollWidth - document.documentElement.clientWidth"
                )

                shot = out / (target["reference"].replace("/", "__"))
                shot.parent.mkdir(parents=True, exist_ok=True)
                page.screenshot(path=str(shot), full_page=False)
            except Exception as exc:  # noqa: BLE001 - reported, not raised
                rows.append({
                    "name": target["name"], "reference": target["reference"],
                    "status": status, "error": str(exc)[:120],
                })
                page.close()
                continue

            page.close()

            reference_path = REFERENCE / target["reference"]
            if not reference_path.exists():
                rows.append({
                    "name": target["name"], "reference": target["reference"],
                    "status": status, "error": "approved screenshot not found",
                })
                continue

            live = Image.open(shot)
            ref = Image.open(reference_path)

            structure = structural_score(live, ref)
            colours = palette_score(live, ref)
            canvas = canvas_score(live, ref)
            overall = 0.5 * structure + 0.3 * colours + 0.2 * canvas

            rows.append({
                "name": target["name"],
                "reference": target["reference"],
                "path": target["path"],
                "status": status,
                "structure": round(structure * 100, 1),
                "palette": round(colours * 100, 1),
                "canvas": round(canvas * 100, 1),
                "overall": round(overall * 100, 1),
                "overflow": overflow,
                "js_errors": errors[:2],
            })

        for context in list(contexts.values()) + list(anonymous.values()):
            context.close()
        browser.close()

    print(f"{'Screen':<34}{'Status':>7}{'Struct':>8}{'Palette':>9}{'Canvas':>8}{'Overall':>9}  Notes")
    print("-" * 100)

    failures = 0
    for row in rows:
        if "error" in row:
            failures += 1
            print(f"{row['name']:<34}{str(row.get('status') or '-'):>7}{'':>8}{'':>9}{'':>8}{'':>9}  !! {row['error']}")
            continue

        notes = []
        if row["status"] != 200:
            notes.append(f"HTTP {row['status']}")
        if row["overflow"] > 1:
            notes.append(f"h-overflow {row['overflow']}px")
        if row["js_errors"]:
            notes.append("JS: " + "; ".join(row["js_errors"])[:60])
        if row["overall"] < 70:
            notes.append("below threshold")

        if notes:
            failures += 1

        print(
            f"{row['name']:<34}{row['status']:>7}{row['structure']:>8}{row['palette']:>9}"
            f"{row['canvas']:>8}{row['overall']:>9}  {'; '.join(notes)}"
        )

    scored = [r for r in rows if "overall" in r]
    if scored:
        mean = sum(r["overall"] for r in scored) / len(scored)
        print("-" * 100)
        print(f"{len(scored)} screens compared, mean fidelity {mean:.1f}%, {failures} flagged")

    (out / "report.json").write_text(json.dumps(rows, indent=2), encoding="utf-8")
    print(f"\nLive captures and report.json written to {out}")

    return 1 if failures else 0


if __name__ == "__main__":
    raise SystemExit(main())
