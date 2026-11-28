#!/usr/bin/env bash
# Build an installable WordPress theme zip with optional immutable feature ceiling.
set -euo pipefail
cd "$( dirname "$0" )"

OUT="${1:-carmilla-theme.zip}"
case "$OUT" in /*) ;; *) OUT="$PWD/$OUT" ;; esac
test -f packages/carmilla-core/Carmilla_Kernel.php
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
cp -R carmilla-theme "$stage/carmilla-theme"
mkdir -p "$stage/carmilla-theme/packages"
rm -rf "$stage/carmilla-theme/packages/carmilla-core"
cp -R packages/carmilla-core "$stage/carmilla-theme/packages/carmilla-core"

if [ -n "${CARMILLA_PACKAGED_FEATURES:-}" ]; then
  IFS=',' read -ra _FEATS <<< "$CARMILLA_PACKAGED_FEATURES"
  _JSON_LIST=""
  for _f in "${_FEATS[@]}"; do
    _f="$(echo "$_f" | xargs)"
    [ -z "$_f" ] && continue
    [ -n "$_JSON_LIST" ] && _JSON_LIST="$_JSON_LIST,"
    _JSON_LIST="$_JSON_LIST\"$_f\""
  done
  printf '{"contractVersion":1,"host":"theme","features":[%s]}\n' "$_JSON_LIST" > "$stage/carmilla-theme/packages/carmilla-core/packaging-ceiling.json"
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",psych.tests,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Psych"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",academy.core,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Academy"
  fi
fi

mkdir -p "$(dirname "$OUT")"
rm -f "$OUT"
( cd "$stage" && zip -rq "$OUT" carmilla-theme \
  -x '*/tests/*' '*/node_modules/*' '*/.DS_Store' \
     'carmilla-theme/preview.html' \
     'carmilla-theme/preview-pages.html' \
     'carmilla-theme/PARITY.md' )
unzip -Z1 "$OUT" | grep -Fx 'carmilla-theme/packages/carmilla-core/Carmilla_Kernel.php' >/dev/null

echo "Built $OUT"
