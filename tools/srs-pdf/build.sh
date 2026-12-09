#!/bin/sh
# Rebuilds docs/SRS.pdf from docs/SRS.md.  Needs Node.js and Google Chrome.
# Usage (from the project folder):  sh tools/srs-pdf/build.sh
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/../.." && pwd)"
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"

[ -d "$DIR/node_modules" ] || (cd "$DIR" && npm install --silent)
node "$DIR/build.js" "$DIR" "$ROOT/docs/SRS.md" "$DIR/SRS.html"
"$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --allow-file-access-from-files \
  --virtual-time-budget=15000 --print-to-pdf="$ROOT/docs/SRS.pdf" "file://$DIR/SRS.html" 2>/dev/null
echo "docs/SRS.pdf updated"
