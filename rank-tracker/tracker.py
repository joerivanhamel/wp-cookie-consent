"""Minimal self-hosted Google rank tracker.

Opens Google in Chromium (optionally with a logged-in profile), walks the
result pages, and records the organic position of your site and of chosen
competitors. Results links are read from the page, never clicked.

    python tracker.py login            # once: sign in to Google in a visible browser
    python tracker.py run              # track every query in config.json
    python tracker.py run --headed     # same, with the browser visible
"""
import argparse
import csv
import json
import os
import random
import sys
import time
import urllib.request
import xml.etree.ElementTree as ET
from datetime import datetime, timezone
from pathlib import Path
from urllib.parse import parse_qs, quote_plus, urlparse

from playwright.sync_api import sync_playwright

HERE = Path(__file__).resolve().parent
PROFILE_DIR = HERE / "profile"
RESULTS_DIR = HERE / "results"
CHROMIUM = os.environ.get("CHROMIUM_PATH")  # optional: custom Chromium binary

# Runs inside the page. Organic results are the links that hold an <h3>
# inside the main results column (#rso); ads live outside it (#tads).
EXTRACT_JS = """
() => {
  const root = document.querySelector('#rso') || document.querySelector('#search') || document;
  const out = [];
  for (const h3 of root.querySelectorAll('a h3')) {
    const a = h3.closest('a');
    if (!a || !a.href) continue;
    if (a.closest('[data-text-ad], #tads, #bottomads')) continue;
    out.push({ href: a.href, title: h3.innerText.trim() });
  }
  return out;
}
"""


def clean_url(href):
    """Turn Google's /url?q=... redirect into the real target, without visiting it."""
    p = urlparse(href)
    if p.netloc.endswith("google.com") and p.path == "/url":
        q = parse_qs(p.query)
        return (q.get("q") or q.get("url") or [href])[0]
    return href


def domain_of(url):
    host = urlparse(url).netloc.lower().split(":")[0]
    return host[4:] if host.startswith("www.") else host


def matches(domain, wanted):
    return domain == wanted or domain.endswith("." + wanted)


def norm(url):
    p = urlparse(url)
    return (domain_of(url) + p.path).rstrip("/").lower()


def load_sitemap(url, limit=5000):
    """Return normalised URLs from a sitemap (follows sitemap indexes)."""
    seen, todo, pages = set(), [url], set()
    ns = "{http://www.sitemaps.org/schemas/sitemap/0.9}"
    while todo and len(pages) < limit:
        sm = todo.pop()
        if sm in seen:
            continue
        seen.add(sm)
        try:
            req = urllib.request.Request(sm, headers={"User-Agent": "Mozilla/5.0"})
            root = ET.fromstring(urllib.request.urlopen(req, timeout=20).read())
        except Exception as e:
            print(f"  sitemap skipped {sm}: {e}", file=sys.stderr)
            continue
        is_index = root.tag.endswith("sitemapindex")
        for loc in root.iter(ns + "loc"):
            (todo.append if is_index else pages.add)(loc.text.strip())
    return {norm(u) for u in pages}


def handle_consent(page):
    """EU consent screen: reject non-essential cookies and carry on."""
    if "consent." not in page.url:
        return
    for label in ["Reject all", "Alles afwijzen", "Tout refuser", "Alle ablehnen", "Accept all"]:
        btn = page.get_by_role("button", name=label)
        if btn.count():
            btn.first.click()
            page.wait_for_load_state("domcontentloaded")
            return


def search(page, cfg, query):
    """Return organic results [{position, page, url, domain, title}] for one query."""
    results, seen = [], set()
    for n in range(cfg.get("max_pages", 3)):
        url = (f"https://www.google.com/search?q={quote_plus(query)}"
               f"&hl={cfg.get('hl', 'en')}&gl={cfg.get('gl', 'us')}&start={n * 10}&pws=0")
        RESULTS_DIR.mkdir(exist_ok=True)
        page.goto(url, wait_until="domcontentloaded")
        handle_consent(page)
        if "/sorry/" in page.url:
            page.screenshot(path=str(RESULTS_DIR / "captcha.png"))
            raise RuntimeError("Google returned a CAPTCHA (unusual traffic). Stop and slow down.")
        page.wait_for_timeout(1500)
        RESULTS_DIR.mkdir(exist_ok=True)
        (RESULTS_DIR / "last_serp").mkdir(exist_ok=True)
        (RESULTS_DIR / "last_serp" / f"{quote_plus(query)}_p{n + 1}.html").write_text(page.content())

        found = 0
        for r in page.evaluate(EXTRACT_JS):
            target = clean_url(r["href"])
            if domain_of(target).endswith("google.com") or norm(target) in seen:
                continue
            seen.add(norm(target))
            found += 1
            results.append({"position": len(results) + 1, "page": n + 1, "url": target,
                            "domain": domain_of(target), "title": r["title"]})
        if found == 0:
            break  # no more results (or layout not recognised)
        time.sleep(random.uniform(*cfg.get("delay_seconds", [4, 9])))
    return results


def open_browser(p, headed):
    PROFILE_DIR.mkdir(exist_ok=True)
    return p.chromium.launch_persistent_context(
        str(PROFILE_DIR), headless=not headed, executable_path=CHROMIUM,
        locale="en-US", viewport={"width": 1280, "height": 900},
        args=["--disable-blink-features=AutomationControlled"])


def cmd_login(_cfg, _args):
    with sync_playwright() as p:
        ctx = open_browser(p, headed=True)
        page = ctx.pages[0] if ctx.pages else ctx.new_page()
        page.goto("https://accounts.google.com/")
        input("Sign in to Google in the browser window, then press Enter here... ")
        ctx.close()
    print(f"Saved session in {PROFILE_DIR}")


def cmd_run(cfg, args):
    site = cfg["site"]
    sitemap = load_sitemap(cfg["sitemap"]) if cfg.get("sitemap") else set()
    if sitemap:
        print(f"Sitemap: {len(sitemap)} URLs")
    stamp = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    rows = []
    with sync_playwright() as p:
        ctx = open_browser(p, args.headed)
        page = ctx.pages[0] if ctx.pages else ctx.new_page()
        for q in cfg["queries"]:
            print(f"\n== {q}")
            res = search(page, cfg, q)
            print(f"   {len(res)} organic results read")
            for name in [site] + cfg.get("competitors", []):
                hits = [r for r in res if matches(r["domain"], name)]
                best = hits[0] if hits else None
                in_sitemap = bool(best and name == site and norm(best["url"]) in sitemap)
                rows.append({"checked_at": stamp, "query": q, "domain": name,
                             "role": "site" if name == site else "competitor",
                             "position": best["position"] if best else "",
                             "page": best["page"] if best else "",
                             "url": best["url"] if best else "",
                             "serp_title": best["title"] if best else "",
                             "in_sitemap": in_sitemap if name == site else "",
                             "other_positions": " ".join(str(h["position"]) for h in hits[1:])})
                pos = best["position"] if best else f"not in top {len(res)}"
                print(f"   {name:<22} {pos}  {best['url'] if best else ''}")
            time.sleep(random.uniform(*cfg.get("delay_seconds", [4, 9])))
        ctx.close()

    RESULTS_DIR.mkdir(exist_ok=True)
    out = RESULTS_DIR / "rankings.csv"
    new = not out.exists()
    with out.open("a", newline="") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0]))
        if new:
            w.writeheader()
        w.writerows(rows)
    print(f"\nAppended {len(rows)} rows to {out}")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("command", choices=["login", "run"])
    ap.add_argument("--config", default=str(HERE / "config.json"))
    ap.add_argument("--headed", action="store_true", help="show the browser")
    args = ap.parse_args()
    cfg = json.loads(Path(args.config).read_text())
    {"login": cmd_login, "run": cmd_run}[args.command](cfg, args)


if __name__ == "__main__":
    main()
