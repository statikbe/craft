#!/usr/bin/env bash
# Switch ON the "De Heidestappers" demo theme (colours, fonts, logo, favicon): builds the frontend with it.
# Only the build output changes (gitignored), and the favicon in public/favicon/site (tracked: revert before you commit).
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../../.." && pwd)"
FAVICON="$REPO/public/favicon/site"
BACKUP="$HERE/.favicon-base"  # the base install's favicon while the demo theme is on (gitignored)

(cd "$REPO/frontend" && npx vite build --config "$HERE/vite.config.mjs" --logLevel error)
if [ ! -d "$BACKUP" ]; then cp -R "$FAVICON" "$BACKUP"; fi
cp "$HERE/favicon/"* "$FAVICON/"
grep -q '^FRONTEND_DEV=false' "$REPO/.env" || echo 'Note: set FRONTEND_DEV=false in .env yourself, so the site loads the built files.'
echo "Heidestappers theme ON. Back to the base install: course/demo/theme/revert.sh"
