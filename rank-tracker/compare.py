"""Check the tracker's latest positions against other sources.

    python compare.py --baseline baseline.csv          # your own manual check
    python compare.py --gsc Queries.csv                 # Search Console export
    python compare.py --baseline baseline.csv --gsc Queries.csv --tolerance 3

baseline.csv: query,domain,position   (one row per keyword and domain you checked by hand)
Queries.csv:  Search Console > Performance > Export > CSV, the Queries file
              (first column = query, plus a "Position" column). Filter the export
              to the same date as the tracker run where you can.
"""
import argparse
import csv
from pathlib import Path

HERE = Path(__file__).resolve().parent


def latest_run(path):
    rows = list(csv.DictReader(open(path, newline="")))
    if not rows:
        raise SystemExit(f"No rows in {path}. Run `python tracker.py run` first.")
    last = max(r["checked_at"] for r in rows)
    return [r for r in rows if r["checked_at"] == last], last


def to_num(v):
    try:
        return float(str(v).replace(",", "."))
    except ValueError:
        return None


def load_baseline(path):
    return {(r["query"].strip().lower(), r["domain"].strip().lower()): to_num(r["position"])
            for r in csv.DictReader(open(path, newline="", encoding="utf-8-sig"))}


def load_gsc(path):
    rows = list(csv.DictReader(open(path, newline="", encoding="utf-8-sig")))
    if not rows:
        return {}
    qcol = next(iter(rows[0]))  # "Top queries" (or localised equivalent)
    pcol = next((c for c in rows[0] if c.strip().lower() in ("position", "positie", "avg. position")), None)
    if not pcol:
        raise SystemExit(f"No Position column in {path}: {list(rows[0])}")
    return {r[qcol].strip().lower(): to_num(r[pcol]) for r in rows}


def verdict(diff, tol):
    if diff is None:
        return ""
    return "OK" if abs(diff) <= tol else "CHECK"


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--results", default=str(HERE / "results" / "rankings.csv"))
    ap.add_argument("--baseline")
    ap.add_argument("--gsc")
    ap.add_argument("--tolerance", type=float, default=3)
    a = ap.parse_args()

    run, stamp = latest_run(a.results)
    base = load_baseline(a.baseline) if a.baseline else {}
    gsc = load_gsc(a.gsc) if a.gsc else {}
    print(f"Tracker run: {stamp}   tolerance: ±{a.tolerance:g}\n")
    print(f"{'query':<30} {'domain':<22} {'tracker':>7} {'manual':>7} {'diff':>5} {'':5} {'GSC':>6} {'diff':>5}")

    ok = checked = 0
    for r in run:
        q, d = r["query"].strip().lower(), r["domain"].lower()
        t = to_num(r["position"])
        m = base.get((q, d))
        g = gsc.get(q) if r["role"] == "site" else None  # GSC only knows your own site
        dm = (t - m) if t is not None and m is not None else None
        dg = (t - g) if t is not None and g is not None else None
        for dv in (dm, dg):
            if dv is not None:
                checked += 1
                ok += abs(dv) <= a.tolerance
        fmt = lambda v: "-" if v is None else f"{v:g}"
        print(f"{r['query'][:30]:<30} {d[:22]:<22} {fmt(t):>7} {fmt(m):>7} {fmt(dm):>5} "
              f"{verdict(dm, a.tolerance):5} {fmt(g):>6} {fmt(dg):>5} {verdict(dg, a.tolerance)}")

    print(f"\n{ok}/{checked} comparisons within ±{a.tolerance:g}" if checked else
          "\nNothing to compare: pass --baseline and/or --gsc.")
    print("Note: GSC is an average across devices/locations/days, so small gaps are normal.")


if __name__ == "__main__":
    main()
