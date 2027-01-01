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
  if ! printf '%s' "$_BUILDERS_JSON" | grep -Eq '"(android|ios|pwa|desktop)"[[:space:]]*:[[:space:]]*true([[:space:]]*[,}])'; then
    rm -f "$stage/carmilla-theme/"packages/carmilla-core/inc/Builder/{BuilderJobService,BuilderJobRestController}.php
    rm -f "$stage/carmilla-theme/"inc/builder-panel.php
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",commerce.core,"* ]]; then
    rm -rf "$stage/carmilla-theme/"packages/carmilla-core/inc/{Commerce,Payment}
    rm -f "$stage/carmilla-theme/"packages/carmilla-core/inc/Catalog/{CatalogService,CatalogRestController}.php
    rm -rf "$stage/carmilla-theme/woocommerce"
    rm -f "$stage/carmilla-theme/"inc/{woocommerce,product,compare,bundle,assistant}.php
    rm -f "$stage/carmilla-theme/assets/css/woocommerce.css"
    rm -f "$stage/carmilla-theme/assets/js/"{compare,assistant,wishlist,woocommerce-rtl,orders-extra,product-qna}.js
    rm -f "$stage/carmilla-theme/"carmilla/{cart-summary,catalog-list,catalog-product,orders-list,product-reviews}.php
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",psych.tests,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Psych"
    rm -f "$stage/carmilla-theme/"{archive-cb_psychtest.php,single-cb_psychtest.php,assets/js/psychtest.js,carmilla/my-psych-results.php,carmilla/psych-test-detail.php,carmilla/psych-tests-list.php}
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",academy.core,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Academy"
    rm -f "$stage/carmilla-theme/"{archive-cb_course.php,archive-cb_course_request.php,single-cb_course.php,assets/js/academy.js,assets/js/course-learn.js,assets/js/course-requests.js,carmilla/certificates.php,carmilla/course-detail.php,carmilla/courses-list.php,carmilla/my-courses.php}
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* && ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.therapists,"* ]]; then
    rm -rf "$stage/carmilla-theme/packages/carmilla-core/inc/Clinic"
    rm -f "$stage/carmilla-theme/"{archive-cb_therapist.php,single-cb_therapist.php,assets/js/appointments.js,assets/js/booking.js,assets/js/clinic.js,assets/js/therapist-match.js,carmilla/booking-form.php,carmilla/my-appointments.php,carmilla/therapist-detail.php,carmilla/therapists-list.php}
  fi
  if [[ ",$CARMILLA_PACKAGED_FEATURES," != *",clinic.booking,"* ]]; then
    rm -f "$stage/carmilla-theme/"{assets/js/appointments.js,assets/js/booking.js,carmilla/booking-form.php,carmilla/my-appointments.php}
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
