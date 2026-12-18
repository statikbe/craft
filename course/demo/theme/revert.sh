#!/usr/bin/env bash
# Switch OFF the demo theme: build the base install's own theme and put its favicon back.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
REPO="$(cd "$HERE/../../.." && pwd)"
FAVICON="$REPO/public/favicon/site"
BACKUP="$HERE/.favicon-base"

(cd "$REPO/frontend" && npx vite build --logLevel error)
if [ -d "$BACKUP" ]; then rm -rf "$FAVICON"; mv "$BACKUP" "$FAVICON"; fi
echo "Heidestappers theme OFF: the site uses the base install's theme."
