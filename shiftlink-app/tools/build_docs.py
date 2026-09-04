"""
Render the HTML documents in docs/ to PDF using Chromium.

The HTML file is the source; the PDF is generated from it, so the two can never
drift apart. Re-run this after editing any document in docs/.

Usage:  python tools/build_docs.py [name ...]
"""

from __future__ import annotations

import pathlib
import sys

from playwright.sync_api import sync_playwright

DOCS = pathlib.Path(__file__).resolve().parent.parent / "docs"

DOCUMENTS = {
    "getting-started": "ShiftLink_TZ_Getting_Started.pdf",
}


def main() -> int:
    wanted = sys.argv[1:] or list(DOCUMENTS)

    with sync_playwright() as pw:
        browser = pw.chromium.launch(args=["--force-color-profile=srgb", "--font-render-hinting=none"])
        page = browser.new_page()

        for name in wanted:
            source = DOCS / f"{name}.html"

            if not source.exists():
                print(f"!! {source.name} not found")
                continue

            page.goto(source.as_uri(), wait_until="networkidle")
            page.evaluate("document.fonts.ready")
            page.wait_for_timeout(200)

            out = DOCS / DOCUMENTS.get(name, f"{name}.pdf")
            page.pdf(
                path=str(out),
                format="A4",
                print_background=True,
                display_header_footer=True,
                header_template="<div></div>",
                footer_template=(
                    '<div style="width:100%;font-size:7pt;color:#93A2B5;'
                    'font-family:Segoe UI,Arial,sans-serif;padding:0 15mm;'
                    'display:flex;justify-content:space-between">'
                    "<span>ShiftLink TZ &mdash; Getting Started</span>"
                    '<span class="pageNumber"></span></div>'
                ),
                margin={"top": "16mm", "bottom": "18mm", "left": "15mm", "right": "15mm"},
            )

            print(f"{out.name}  {out.stat().st_size / 1024:.0f} KB")

        browser.close()

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
