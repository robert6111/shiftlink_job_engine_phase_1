"""Automated content audit of the rendered ShiftLink TZ mockups."""
import json, pathlib, re, sys
from playwright.sync_api import sync_playwright

ROOT = pathlib.Path(__file__).parent.resolve()
SRC = ROOT / "src"

BASIS = re.compile(r"^\s*/\s*(hour|shift|day)\b", re.I)
AMOUNT = re.compile(r"TZS\s*([\d,\.]+[MK]?)")
# words that make a non-rate amount unambiguous
TOTAL_WORDS = re.compile(
    r"total|cost|amount|spend|approved|invoic|earning|settle|pending|outstanding|"
    r"indicative|statement|tracked|estimated|budget|value|salary|monthly|missing|incomplete",
    re.I)


def main():
    shots = json.loads((ROOT / "shots.json").read_text(encoding="utf-8"))
    pages = sorted({s["src"] for s in shots})
    problems = []
    with sync_playwright() as pw:
        b = pw.chromium.launch()
        for src in pages:
            page = b.new_page(viewport={"width": 1440, "height": 900})
            page.goto((SRC / src).as_uri(), wait_until="networkidle")
            page.wait_for_selector("html[data-ready]", timeout=8000)
            data = page.evaluate("""() => {
              const t = document.body.innerText;
              return {text: t, title: document.title};
            }""")
            text = data["text"]
            flat = re.sub(r"\s+", " ", text)

            # --- 1. pay amount / pay basis audit ---
            for m in AMOUNT.finditer(flat):
                tail = flat[m.end():m.end() + 14]
                if BASIS.match(tail):
                    continue
                ctx = flat[max(0, m.start() - 90):m.end() + 30]
                if TOTAL_WORDS.search(ctx):
                    continue
                problems.append((src, "AMBIGUOUS-AMOUNT", ctx.strip()))

            # --- 2. public pages must not personalise ---
            if src.startswith("public/") or src == "states/s09_no_search_results.html":
                for pat, label in [(r"\d{1,3}\s*%\s*match", "PUBLIC-MATCH-PCT"),
                                   (r"recommended for you", "PUBLIC-RECOMMENDED"),
                                   (r"\bmatch score\b", "PUBLIC-MATCH-SCORE")]:
                    for mm in re.finditer(pat, flat, re.I):
                        problems.append((src, label, flat[max(0, mm.start() - 70):mm.end() + 40].strip()))

            # --- 3. permanent-job wording outside an explicit prohibition ---
            for mm in re.finditer(r"permanent", flat, re.I):
                ctx = flat[max(0, mm.start() - 110):mm.end() + 110]
                allowed = re.search(
                    r"no permanent|not permitted|cannot be|are not|is not|never|excludes?|"
                    r"out of scope|do not|does not|rejected|flagged|blocks?|without a permanent|"
                    r"only\b|prohibit|instead of|not part of|not available|not create", ctx, re.I)
                if not allowed:
                    problems.append((src, "PERMANENT-WORDING", ctx.strip()))

            # --- 4. fake public statistics ---
            if src.startswith("public/"):
                for mm in re.finditer(r"([\d,]{4,})\+?\s+(workers|companies|employers|shifts|businesses)", flat, re.I):
                    problems.append((src, "PUBLIC-STAT-CLAIM", flat[max(0, mm.start() - 60):mm.end() + 30].strip()))

            page.close()
        b.close()

    if not problems:
        print("AUDIT PASSED — no issues found across %d pages." % len(pages))
        return 0
    by = {}
    for src, kind, ctx in problems:
        by.setdefault(kind, []).append((src, ctx))
    for kind, rows in sorted(by.items()):
        print("\n### %s (%d)" % (kind, len(rows)))
        for src, ctx in rows[:40]:
            print("  %-46s %s" % (src, ctx[:150]))
    print("\n%d findings across %d pages" % (len(problems), len(pages)))
    return 1


if __name__ == "__main__":
    sys.exit(main())
