#!/usr/bin/env bash
# Build an installable WordPress theme zip with optional immutable feature ceiling & deterministic timestamps.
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
  _BUILDERS_JSON="${CARMILLA_PACKAGED_BUILDERS:-}"
  if [ -z "$_BUILDERS_JSON" ]; then
    _BUILDERS_JSON='{}'
  fi
  printf '{"contractVersion":1,"host":"theme","features":[%s],"builders":%s}\n' "$_JSON_LIST" "$_BUILDERS_JSON" > "$stage/carmilla-theme/packages/carmilla-core/packaging-ceiling.json"
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",psych.tests,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Psych"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",academy.core,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Academy"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Clinic"
  fi
fi

if [ "${CARMILLA_REPRODUCIBLE:-0}" = "1" ]; then
  find "$stage" -exec touch -t 202601010000.00 {} +
fi

mkdir -p "$(dirname "$OUT")"
rm -f "$OUT"
( cd "$stage" && find carmilla-theme -type f \
  ! -path '*/tests/*' ! -path '*/node_modules/*' ! -name '.DS_Store' \
  ! -path 'carmilla-theme/preview.html' \
  ! -path 'carmilla-theme/preview-pages.html' \
  ! -path 'carmilla-theme/PARITY.md' \
  | LC_ALL=C sort | zip -X -q -@ "$OUT" )
unzip -Z1 "$OUT" | grep -Fx 'carmilla-theme/packages/carmilla-core/Carmilla_Kernel.php' >/dev/null

echo "Built $OUT"
