"""Check the customer-facing screens at phone width.

visual_qa.py renders the public pages at 1440x900, because that is the
viewport the approved mockups were shot at. Nothing there looks at the
public site on a phone, which is how most Tanzanian visitors arrive, so a
marketing page could scroll sideways indefinitely without any check
noticing. This tool drives a real mobile browser at 390x844 and fails when
a page is wider than the screen it is being read on.

Horizontal overflow fails the run. Small tap targets and small type are
reported but never fail: both are inherited from the approved desktop
design and are a judgement call, not a defect.

Usage: python tools/phone_qa.py [--base http://127.0.0.1:8765]
Needs a running server, the same as tools/smoke.php.
"""
from __future__ import annotations

import argparse
import json
import pathlib
import subprocess
import sys

from playwright.sync_api import sync_playwright

APP = pathlib.Path(__file__).resolve().parent.parent
PHONE = {"width": 390, "height": 844}
ANDROID_UA = (
    "Mozilla/5.0 (Linux; Android 12; SM-A125F) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36"
)
WORKER = ("+255713000201", "password")

# Reported, never fatal: both are inherited from the approved desktop design.
MIN_TAP = 36
MIN_FONT = 12

MEASURE = r"""() => {
  const vw = document.documentElement.clientWidth;
  const out = {vw: vw, scrollW: document.documentElement.scrollWidth,
               wide: [], small: [], tiny: []};
  const name = (el) => {
    const id = el.id ? '#' + el.id : '';
    const cls = (el.className && typeof el.className === 'string')
      ? '.' + el.className.trim().split(/\s+/).slice(0, 3).join('.') : '';
    return el.tagName.toLowerCase() + id + cls;
  };
  // An element wider than the screen is fine if an ancestor scrolls it.
  const inScroller = (el) => {
    for (let p = el.parentElement; p; p = p.parentElement) {
      const o = getComputedStyle(p).overflowX;
      if (o === 'auto' || o === 'scroll') return true;
    }
    return false;
  };
  const tags = ['A', 'BUTTON', 'INPUT', 'SELECT', 'TEXTAREA'];
  for (const el of document.querySelectorAll('body *')) {
    const r = el.getBoundingClientRect();
    if (r.width === 0 || r.height === 0) continue;
    const st = getComputedStyle(el);
    if (st.visibility === 'hidden' || st.display === 'none') continue;
    if (r.right > vw + 1 && r.width > 8 && !inScroller(el)) {
      out.wide.push({el: name(el), width: Math.round(r.width),
                     right: Math.round(r.right)});
    }
    if (tags.indexOf(el.tagName) !== -1) {
      if (el.tagName === 'INPUT' && el.type === 'hidden') continue;
      if ((r.height < __TAP__ || r.width < __TAP__) && el.offsetParent !== null) {
        out.small.push({el: name(el), w: Math.round(r.width),
                        h: Math.round(r.height),
                        text: (el.innerText || el.value || '').trim().slice(0, 30)});
      }
    }
    const fs = parseFloat(st.fontSize);
    if (fs && fs < __FONT__ && el.children.length === 0
        && (el.innerText || '').trim().length > 12) {
      out.tiny.push({el: name(el), px: fs,
                     text: el.innerText.trim().slice(0, 36)});
    }
  }
  const uniq = (list, key) => {
    const seen = {}, kept = [];
    for (const x of list) {
      const k = key(x);
      if (!seen[k]) { seen[k] = 1; kept.push(x); }
    }
    return kept;
  };
  out.wide = uniq(out.wide, (x) => x.el);
  out.small = uniq(out.small, (x) => x.el + x.text);
  out.tiny = uniq(out.tiny, (x) => x.el);
  return out;
}"""


def references() -> dict:
    """Real record identifiers, so the audit follows genuine URLs."""
    result = subprocess.run(["php", str(APP / "tools" / "refs.php")],
                            capture_output=True, text=True)
    try:
        return json.loads(result.stdout or "{}")
    except json.JSONDecodeError:
        return {}


def screens(refs: dict) -> list:
    shift = refs.get("request") or refs.get("publicShift") or ""
    pages = [
        ("Home", "/", None),
        ("Find work", "/find-work", None),
        ("Search results", "/find-work/results?category=events", None),
        ("Hire workers", "/hire-workers", None),
        ("How it works", "/how-it-works", None),
        ("Industries", "/industries", None),
        ("Pricing", "/pricing", None),
        ("Help", "/help", None),
        ("Get started", "/get-started", None),
        ("Log in", "/login", None),
        ("Worker register", "/register/worker", None),
        ("Employer register", "/register/employer", None),
        ("Worker dashboard", "/worker", "worker"),
        ("Recommended", "/worker/recommended", "worker"),
        ("Applications", "/worker/applications", "worker"),
        ("Schedule", "/worker/schedule", "worker"),
        ("Earnings", "/worker/earnings", "worker"),
        ("Messages", "/worker/messages", "worker"),
        ("Account", "/worker/account", "worker"),
    ]
    if shift:
        pages.insert(3, ("Shift details", "/shifts/" + shift, None))
    return pages


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", default="http://127.0.0.1:8765")
    args = parser.parse_args()

    script = MEASURE.replace("__TAP__", str(MIN_TAP)).replace("__FONT__", str(MIN_FONT))
    rows = []

    with sync_playwright() as pw:
        browser = pw.chromium.launch()
        options = dict(viewport=PHONE, device_scale_factor=2,
                       user_agent=ANDROID_UA, is_mobile=True, has_touch=True)
        anonymous = browser.new_context(**options)
        signed_in = browser.new_context(**options)

        page = signed_in.new_page()
        page.goto(args.base + "/login", wait_until="domcontentloaded")
        page.fill('input[name="identifier"]', WORKER[0])
        page.fill('input[name="password"]', WORKER[1])
        page.click('button[type="submit"]')
        page.wait_for_load_state("networkidle")
        page.close()

        for label, path, role in screens(references()):
            page = (signed_in if role else anonymous).new_page()
            errors = []
            page.on("console",
                    lambda m: errors.append(m.text) if m.type == "error" else None)
            try:
                response = page.goto(args.base + path, wait_until="networkidle",
                                     timeout=30000)
                measured = page.evaluate(script)
                rows.append({
                    "name": label, "path": path,
                    "status": response.status if response else 0,
                    "overflow": max(0, measured["scrollW"] - measured["vw"]),
                    "wide": measured["wide"][:6], "small": measured["small"][:8],
                    "tiny": measured["tiny"][:5], "errors": errors[:3],
                })
            except Exception as exc:
                rows.append({"name": label, "path": path, "status": -1,
                             "overflow": 0, "wide": [], "small": [], "tiny": [],
                             "errors": [str(exc)[:160]]})
            page.close()
        browser.close()

    header = "{:<22}{:>5}{:>10}{:>9}{:>9}{:>4}".format(
        "screen", "code", "overflow", "taps<36", "text<12", "js")
    print(header)
    print("-" * len(header))
    for row in rows:
        print("{:<22}{:>5}{:>10}{:>9}{:>9}{:>4}".format(
            row["name"], row["status"], row["overflow"],
            len(row["small"]), len(row["tiny"]), len(row["errors"])))

    report = APP / "storage" / "phone-qa.json"
    report.parent.mkdir(parents=True, exist_ok=True)
    with open(report, "w") as handle:
        json.dump(rows, handle, indent=1)

    broken = [r for r in rows if r["status"] != 200]
    overflowing = [r for r in rows if r["overflow"] > 0]

    print("\n{} screens checked at {}x{}. {} scroll sideways, {} did not load.".format(
        len(rows), PHONE["width"], PHONE["height"], len(overflowing), len(broken)))

    for row in overflowing:
        culprits = ", ".join(w["el"] for w in row["wide"][:3]) or "unknown element"
        print("  {}: {}px past the screen - {}".format(
            row["name"], row["overflow"], culprits))
    for row in broken:
        print("  {}: HTTP {} {}".format(row["name"], row["status"], row["errors"][:1]))

    print("detail -> {}".format(report))
    return 1 if (overflowing or broken) else 0


sys.exit(main())
