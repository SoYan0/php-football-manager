#!/bin/sh
# Rebuilds docs/srs.pdf (Turkish, main) and docs/en/SRS.pdf (English, Stage 2) from the Markdown files.  Needs Node.js and Google Chrome.
# Usage (from the project folder):  sh tools/srs-pdf/build.sh
set -e
DIR="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "$DIR/../.." && pwd)"
CHROME="${CHROME:-/Applications/Google Chrome.app/Contents/MacOS/Google Chrome}"

[ -d "$DIR/node_modules" ] || (cd "$DIR" && npm install --silent)
for NAME in srs en/SRS; do
  OUT="$DIR/$(echo "$NAME" | tr '/' '-').html"
  node "$DIR/build.js" "$DIR" "$ROOT/docs/$NAME.md" "$OUT"
  "$CHROME" --headless=new --disable-gpu --no-pdf-header-footer --allow-file-access-from-files \
    --virtual-time-budget=15000 --print-to-pdf="$ROOT/docs/$NAME.pdf" "file://$OUT" 2>/dev/null
  echo "docs/$NAME.pdf updated"
done
