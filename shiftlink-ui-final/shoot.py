"""Render ShiftLink TZ mockups to PNG screenshots with Chromium (Playwright)."""
import json, os, sys, pathlib
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).parent.resolve()
SRC = ROOT / "src"
OUT = ROOT / "screenshots"

def load_manifest():
    return json.loads((ROOT / "shots.json").read_text(encoding="utf-8"))

def main():
    shots = load_manifest()
    only = sys.argv[1:] if len(sys.argv) > 1 else None
    if only:
        shots = [s for s in shots if any(o in s["out"] or o in s["src"] for o in only)]
    problems = []
    with sync_playwright() as pw:
        browser = pw.chromium.launch(args=["--force-color-profile=srgb", "--font-render-hinting=none"])
        for s in shots:
            w, h = s.get("w", 1440), s.get("h", 900)
            page = browser.new_page(viewport={"width": w, "height": h}, device_scale_factor=2)
            errors = []
            page.on("pageerror", lambda e: errors.append(str(e)))
            page.on("console", lambda m: errors.append(m.text) if m.type == "error" else None)
            url = (SRC / s["src"]).as_uri()
            page.goto(url, wait_until="networkidle")
            page.wait_for_selector("html[data-ready]", timeout=8000)
            page.evaluate("document.fonts.ready")
            page.wait_for_timeout(220)
            dest = OUT / s["out"]
            dest.parent.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(dest), full_page=bool(s.get("full")))
            # overflow / clipping audit
            info = page.evaluate("""() => {
              const de = document.documentElement;
              const bad = [];
              document.querySelectorAll('*').forEach(el => {
                const r = el.getBoundingClientRect();
                if (r.width && r.right > de.clientWidth + 2) {
                  bad.push((el.tagName+'.'+(el.className||'')).slice(0,60) + ' right=' + Math.round(r.right));
                }
              });
              return {scrollW: de.scrollWidth, clientW: de.clientWidth,
                      scrollH: de.scrollHeight, clientH: de.clientHeight, bad: bad.slice(0,6)};
            }""")
            flags = []
            if info["scrollW"] > info["clientW"] + 1:
                flags.append("H-OVERFLOW %d>%d %s" % (info["scrollW"], info["clientW"], info["bad"]))
            if not s.get("full") and info["scrollH"] > info["clientH"] + 1 and not s.get("scrollok"):
                flags.append("V-CUT %d>%d" % (info["scrollH"], info["clientH"]))
            if errors:
                flags.append("JS:" + "; ".join(errors[:2]))
            status = "  !! " + " | ".join(flags) if flags else ""
            if flags:
                problems.append((s["out"], flags))
            print("%-46s %5dx%-5d%s" % (s["out"], w, h, status))
            page.close()
        browser.close()
    print("\n%d screenshots, %d flagged" % (len(shots), len(problems)))
    return 0

if __name__ == "__main__":
    sys.exit(main())
