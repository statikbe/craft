#!/bin/bash
# Copies the demo content script + images into the base install (storage/runtime/, gitignored) and runs it.
# Usage: bash course/demo/run.sh [--cleanup] [--refresh] [--state=3.1] [--lang=nl|en|both]
#   --cleanup   first remove everything that isn't part of the demo (cleanup.php + the content builder showcase)
#   --lang      which demo content to write: nl, en (the English content on the EN site, needs nl first) or both.
#               Default: both, or only nl when --state is given (a state is for one language's video).
set -e
D="$(cd "$(dirname "$0")" && pwd)"
P="$(cd "$D/../.." && pwd)"  # the base install root (course/demo/../..)
CLEANUP=0; ARGS=(); LANGS=""; STATE=0
for a in "$@"; do
  case "$a" in
    --cleanup) CLEANUP=1 ;;
    --lang=both) LANGS="nl en" ;;
    --lang=*) LANGS="${a#--lang=}" ;;
    --state=*) STATE=1; ARGS+=("$a") ;;
    *) ARGS+=("$a") ;;
  esac
done
[ -n "$LANGS" ] || { [ "$STATE" = 1 ] && LANGS="nl" || LANGS="nl en"; }
[ -s "$D/images/team-femke.jpg" ] || bash "$D/download-images.sh"
mkdir -p "$P/storage/runtime/demo-images"
cp "$D/demo-content.php" "$D/demo-content.en.php" "$D/cleanup.php" "$P/storage/runtime/"
rsync -a "$D/images/" "$P/storage/runtime/demo-images/"
cd "$P"
if [ "$CLEANUP" = 1 ]; then
  # The content row showcase (slug gridbuilder) and its images; `ddev craft statik/contentbuilder` brings it back
  ddev craft statik/contentbuilder-cleanup --with-images --hard-delete --interactive=0 || true
  ddev exec php storage/runtime/cleanup.php
fi
for L in $LANGS; do ddev exec php storage/runtime/demo-content.php --lang=$L "${ARGS[@]}"; done
ddev craft queue/run >/dev/null 2>&1 || true
# Index the demo pages in Link Checker (console saves aren't indexed) and check the external links
ddev craft link-checker/rebuild >/dev/null 2>&1 || true
ddev craft queue/run >/dev/null 2>&1 || true
ddev craft link-checker/check-urls >/dev/null 2>&1 || true
ddev craft queue/run >/dev/null 2>&1 || true
