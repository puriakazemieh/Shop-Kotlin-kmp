#!/bin/sh
set -eu
test "$CARMILLA_009B_DISPOSABLE" = yes
cd /var/www/html
test -f /tmp/qa020tls/server.crt
test ! -e wp-content/mu-plugins/qa020-records.php
tmp=$(mktemp)
trap 'rm -f "$tmp" wp-content/mu-plugins/qa020-records.php; php /tmp/switch.php both on off' EXIT
for mode in theme plugin both;do
 php /tmp/switch.php "$mode" on off
 echo "$mode"
 for path in my-psych-tests clinic/my-appointments admin/therapists/appointments;do
  code=$(curl -sS --max-time 15 -H 'X-Forwarded-Proto: https' -H 'Host: localhost' -o "$tmp" -w '%{http_code}' "http://127.0.0.1/wp-json/carmilla/v1/api/$path")
  test "$code" = 403 && grep -q CLINIC_HTTPS_REQUIRED "$tmp" || { echo "unexpected HTTP $code $path";exit 1; }
 done
 code=$(curl -sS --max-time 15 -H 'Host: localhost' -o "$tmp" -w '%{http_code}' 'http://127.0.0.1/wp-json/carmilla/v1/api/psych-tests')
 test "$code" = 200
 grep -q CLINIC_HTTPS_REQUIRED "$tmp" && exit 2
 code=$(curl -sS --max-time 15 -X POST -H 'Host: localhost' -o "$tmp" -w '%{http_code}' 'http://127.0.0.1/wp-json/carmilla/v1/api/psych-tests/1/submit')
 test "$code" = 403 && grep -q CLINIC_HTTPS_REQUIRED "$tmp" || exit 3
 echo 'HTTP guards and public lookup OK'
 php /tmp/tls-messages.php
 php /tmp/tls-review.php
 if test "$mode" != theme;then
  echo '<?php add_filter("carmilla_bridge_enable_health_lms","__return_true");' >wp-content/mu-plugins/qa020-records.php
  php /tmp/tls-records.php
  rm wp-content/mu-plugins/qa020-records.php
 fi
done
