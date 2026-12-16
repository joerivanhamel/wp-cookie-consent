"""Offline test: run the tracker's extraction on a saved results page.

    python tests/test_parser.py
"""
import os, sys
from pathlib import Path
from playwright.sync_api import sync_playwright

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import tracker as t

html = (Path(__file__).parent / "serp_fixture.html").read_text()
with sync_playwright() as p:
    b = p.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH"))
    page = b.new_page()
    page.set_content(html)
    raw = page.evaluate(t.EXTRACT_JS)
    b.close()

results, seen = [], set()
for r in raw:
    u = t.clean_url(r["href"])
    if t.domain_of(u).endswith("google.com") or t.norm(u) in seen:
        continue
    seen.add(t.norm(u))
    results.append((len(results) + 1, t.domain_of(u), u))

for r in results:
    print(*r)
expected = [(1, "w3schools.com"), (2, "realpython.com"), (3, "geeksforgeeks.org"),
            (4, "docs.python.org"), (5, "realpython.com")]
assert [(pos, d) for pos, d, _ in results] == expected, results
assert t.matches("docs.python.org", "python.org") and not t.matches("notpython.org", "python.org")
print("OK: ads, Google links, duplicates and untitled links skipped; positions correct")
