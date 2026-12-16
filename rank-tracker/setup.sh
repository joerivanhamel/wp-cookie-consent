#!/usr/bin/env bash
# One-time setup (macOS/Linux). Windows: run the same two commands in PowerShell.
set -e
cd "$(dirname "$0")"
python3 -m venv .venv
. .venv/bin/activate
pip install -r requirements.txt
playwright install chromium
python tests/test_parser.py
echo
echo "Ready. Next:  . .venv/bin/activate && python tracker.py run --headed"
