#!/usr/bin/env bash
# Build an installable WordPress plugin zip with optional immutable feature ceiling & deterministic timestamps.
set -euo pipefail
cd "$( dirname "$0" )"

OUT="${1:-carmilla-bridge.zip}"
case "$OUT" in /*) ;; *) OUT="$PWD/$OUT" ;; esac
test -f packages/carmilla-core/Carmilla_Kernel.php
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
cp -R carmilla-bridge "$stage/carmilla-bridge"
mkdir -p "$stage/carmilla-bridge/packages"
rm -rf "$stage/carmilla-bridge/packages/carmilla-core"
cp -R packages/carmilla-core "$stage/carmilla-bridge/packages/carmilla-core"

if [ -n "${CARMILLA_PACKAGED_FEATURES:-}" ]; then
  IFS=',' read -ra _FEATS <<< "$CARMILLA_PACKAGED_FEATURES"
  _JSON_LIST=""
  for _f in "${_FEATS[@]}"; do
    _f="$(echo "$_f" | xargs)"
    [ -z "$_f" ] && continue
    [ -n "$_JSON_LIST" ] && _JSON_LIST="$_JSON_LIST,"
    _JSON_LIST="$_JSON_LIST\"$_f\""
  done
  _BUILDERS_JSON="${CARMILLA_PACKAGED_BUILDERS:-{}}"
  printf '{"contractVersion":1,"host":"plugin","features":[%s],"builders":%s}\n' "$_JSON_LIST" "$_BUILDERS_JSON" > "$stage/carmilla-bridge/packages/carmilla-core/packaging-ceiling.json"
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",psych.tests,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Psych"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",academy.core,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Academy"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Clinic"
  fi
fi

if [ "${CARMILLA_REPRODUCIBLE:-0}" = "1" ]; then
  find "$stage" -exec touch -t 202601010000.00 {} +
fi

mkdir -p "$(dirname "$OUT")"
rm -f "$OUT"
( cd "$stage" && find carmilla-bridge -type f \
  ! -path '*/tests/*' ! -path '*/node_modules/*' ! -name '.DS_Store' \
  | LC_ALL=C sort | zip -X -q -@ "$OUT" )
unzip -Z1 "$OUT" | grep -Fx 'carmilla-bridge/packages/carmilla-core/Carmilla_Kernel.php' >/dev/null

echo "Built $OUT"
