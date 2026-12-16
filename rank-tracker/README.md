# Rank tracker (bare basics)

A self-hosted Google rank tracker. It opens Google in Chromium, reads the organic results page by page, and records where your site and your competitors rank. It reads the result links from the page and never clicks them.

This folder is self-contained, so you can copy it anywhere.

## Setup

Run `./setup.sh`. It creates a virtual environment, installs everything and runs the offline test.

Or do it by hand:

```bash
pip install -r requirements.txt
playwright install chromium
```

## Use

1. Edit `config.json`:
   - `site`: your domain.
   - `sitemap`: your sitemap URL. It's used to flag whether a ranking URL is one of your known pages.
   - `competitors`: domains to track.
   - `queries`: the keywords to check.
   - `hl` / `gl`: the language and country of the results.
   - `max_pages`: how many result pages to read per query (10 results each).
2. Optional, needed to see results beyond position 30: run `python tracker.py login` once. A browser window opens; sign in to a **dedicated** Google account (never your Search Console account). The session is saved in `profile/`.
3. Run `python tracker.py run`. Add `--headed` to watch the browser.

The results are added to `results/rankings.csv`, one row per query and domain. A blank position means the domain wasn't found in the pages that were read. The raw HTML of the last run is saved in `results/last_serp/` so you can check any position by hand.

## How a position is counted

- Only organic results count: links with a title inside the main results column.
- Ads are skipped, and so are Google's own links (AI Overview, People Also Ask, maps and similar features).
- Each URL is counted once.
- Matching is done on the real target URL's domain, not on the title, because Google often rewrites titles. The title Google showed is kept in `serp_title`.
- If a domain appears more than once, the best position is recorded and the rest go in `other_positions`.

## Notes

- If Google shows a CAPTCHA (`/sorry/`), the run stops. Increase `delay_seconds` and track fewer queries per run.
- Results follow the IP address of the machine or VPN the tracker runs on. `gl`/`hl` only set the country and language.
- Next steps: compare against Search Console, location targeting (`uule`), and scheduling.

## Check that it works

1. Fill in `baseline.csv` with the positions you see when you search by hand.
2. Optional: in Search Console, go to Performance, set the date to the day of the run, then Export → CSV, and take `Queries.csv` from the download.
3. Run the comparison:

```bash
python tracker.py run --headed
python compare.py --baseline baseline.csv --gsc Queries.csv
```

Each comparison gets `OK` if the tracker is within ±3 positions (change this with `--tolerance`), otherwise `CHECK`. Search Console only has data for your own site, and its position is an average, so small gaps are expected.

## Test

`python tests/test_parser.py` runs the extraction on a saved results page offline, with no Google access needed. To test with a real page, save one from your browser over `tests/serp_fixture.html` and update `expected` in the test.

Status: the parser and matching logic pass this offline test. A live run from a cloud server was stopped at once by Google's CAPTCHA, as expected for a datacenter IP. The live test has to run from your own computer or VPN connection.
