#!/usr/bin/env bash
# Minifies the front-end script and builds dist/lite-cookie-consent.zip for upload to WordPress.
set -euo pipefail
cd "$(dirname "$0")/.."

if command -v npx >/dev/null 2>&1; then
	npx --yes terser assets/js/lcc.js --compress --mangle --comments '/^!/' -o assets/js/lcc.min.js
	echo "Minified assets/js/lcc.min.js"
else
	echo "npx not found: skipping minification (the plugin falls back to lcc.js)."
fi

rm -rf dist && mkdir -p dist/lite-cookie-consent
cp -R lite-cookie-consent.php uninstall.php readme.txt includes assets dist/lite-cookie-consent/
( cd dist && zip -qr lite-cookie-consent.zip lite-cookie-consent )
echo "Built dist/lite-cookie-consent.zip"
