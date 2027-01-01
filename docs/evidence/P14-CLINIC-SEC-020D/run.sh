#!/bin/bash
set -eu
n=$1
e=docs/evidence/P14-CLINIC-SEC-020D
mu=/var/www/html/wp-content/mu-plugins/qa020-keys.php
docker exec "$n" sh -ec '
test "$CARMILLA_009B_DISPOSABLE" = yes
test -s /dev/shm/qa020-key
test ! -e /tmp/qa020-rotated
test ! -e /tmp/qa020-retired
if ! test -e /dev/shm/qa020-key-b; then
 umask 077
 openssl rand -hex 32 >/dev/shm/qa020-key-b
 chown www-data /dev/shm/qa020-key-b
fi'
docker exec "$n" cat "$mu" | cmp - docs/evidence/P14-CLINIC-SEC-020B/keys.php
# Apache may cache the previous key provider between consecutive test suites.
install_test_provider() {
 docker cp "$1" "$n:$mu"
 docker exec "$n" apachectl -k graceful
 sleep 3
}
trap 'install_test_provider docs/evidence/P14-CLINIC-SEC-020B/keys.php' EXIT
install_test_provider "$e/keys.php"
python3 "$e/fixture.py" | docker exec -i "$n" sh -ec 'cat >/tmp/qa20d.php'
docker exec "$n" sh -ec '
mu=wp-content/mu-plugins/qa020d-records.php
test ! -e "$mu"
trap "rm -f $mu /tmp/qa020-rotated /tmp/qa020-retired" EXIT
echo "<?php add_filter(\"carmilla_bridge_enable_health_lms\",\"__return_true\");" >"$mu"
for m in plugin both;do
 php /tmp/switch.php "$m" on off
 echo "$m"
 php /tmp/qa20d.php
done'
