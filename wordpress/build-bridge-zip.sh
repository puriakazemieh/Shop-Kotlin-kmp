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

# Ship the same player with each independent host, inside the Academy ceiling.
cp carmilla-theme/assets/js/course-learn.js "$stage/carmilla-bridge/packages/carmilla-core/inc/Academy/course-learn.js"

# Align bundled shared-core text domain to 'carmilla-bridge' in the standalone plugin package.
find "$stage/carmilla-bridge/packages/carmilla-core" -maxdepth 4 -type f -name '*.php' ! -path '*/tests/*' -print0 \
  | xargs -0 perl -0777 -i -pe 's{\b(?:__|_e|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\s*\(\s*\x27(?:\\.|[^\\\x27])*\x27\s*,\s*\x27\Kcarmilla(?=\x27\s*\))}{carmilla-bridge}g'
if [ -d "$stage/carmilla-bridge/packages/carmilla-core/languages" ]; then
  for _lang_f in "$stage/carmilla-bridge/packages/carmilla-core/languages"/carmilla-core-* "$stage/carmilla-bridge/packages/carmilla-core/languages"/carmilla-*; do
    [ -e "$_lang_f" ] || continue
    _base="$(basename "$_lang_f")"
    case "$_base" in
      carmilla-bridge-*) ;;
      carmilla-core-*) cp "$_lang_f" "$stage/carmilla-bridge/packages/carmilla-core/languages/carmilla-bridge-${_base#carmilla-core-}" ;;
      carmilla-*) cp "$_lang_f" "$stage/carmilla-bridge/packages/carmilla-core/languages/carmilla-bridge-${_base#carmilla-}" ;;
    esac
  done
fi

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
  printf '{"contractVersion":1,"host":"plugin","features":[%s],"builders":%s}\n' "$_JSON_LIST" "$_BUILDERS_JSON" > "$stage/carmilla-bridge/packages/carmilla-core/packaging-ceiling.json"
  if ! printf '%s' "$_BUILDERS_JSON" | grep -Eq '"(android|ios|pwa|desktop)"[[:space:]]*:[[:space:]]*true([[:space:]]*[,}])'; then
    rm -f "$stage/carmilla-bridge/"packages/carmilla-core/inc/Builder/{BuilderJobService,BuilderJobRestController}.php
    rm -f "$stage/carmilla-bridge/"includes/class-cb-builder-panel.php
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",commerce.core,"* ]]; then
    rm -rf "$stage/carmilla-bridge/"packages/carmilla-core/inc/{Commerce,Payment}
    rm -f "$stage/carmilla-bridge/"packages/carmilla-core/inc/Catalog/{CatalogService,CatalogRestController}.php
    rm -f "$stage/carmilla-bridge/"includes/class-cb-{catalog,cart,order,payment,bundle,admin,admin-product,admin-b2b,admin-bundle}-controller.php
    rm -f "$stage/carmilla-bridge/"seeds/{shop,all}-fa-v1.json
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",psych.tests,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Psych"
    rm -f "$stage/carmilla-bridge/includes/class-cb-psychtest-controller.php"
    rm -f "$stage/carmilla-bridge/seeds/psych-synthetic-fa-v1.json" "$stage/carmilla-bridge/seeds/all-fa-v1.json"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",academy.core,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Academy"
    rm -f "$stage/carmilla-bridge/includes/class-cb-academy-controller.php"
    rm -f "$stage/carmilla-bridge/includes/class-cb-course-request-controller.php"
    rm -f "$stage/carmilla-bridge/seeds/academy-fa-v1.json" "$stage/carmilla-bridge/seeds/all-fa-v1.json"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* && ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.therapists,"* ]]; then
    rm -rf "$stage/carmilla-bridge/packages/carmilla-core/inc/Clinic"
  fi
  # Booking routes live in the shared kernel. Exclude legacy clinical endpoints
  # from scheduling-only packages, including profile notes and journals.
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* || ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.consultation,"* ]]; then
    rm -f "$stage/carmilla-bridge/includes/class-cb-clinic-controller.php"
    rm -f "$stage/carmilla-bridge/includes/class-cb-admin-clinic-controller.php"
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* ]]; then
    rm -f "$stage/carmilla-bridge/seeds/clinic-public-fa-v1.json" "$stage/carmilla-bridge/seeds/all-fa-v1.json"
  fi
fi

if [ "${CARMILLA_REPRODUCIBLE:-0}" = "1" ]; then
  find "$stage" -exec touch -t 202601010000.00 {} +
fi

mkdir -p "$(dirname "$OUT")"
rm -f "$OUT"
( cd "$stage" && find carmilla-bridge -type f \
  ! -path '*/tests/*' ! -path '*/tools/*' ! -path '*/node_modules/*' ! -name '.DS_Store' \
  | LC_ALL=C sort | zip -X -q -@ "$OUT" )
unzip -Z1 "$OUT" | grep -Fx 'carmilla-bridge/packages/carmilla-core/Carmilla_Kernel.php' >/dev/null

echo "Built $OUT"
