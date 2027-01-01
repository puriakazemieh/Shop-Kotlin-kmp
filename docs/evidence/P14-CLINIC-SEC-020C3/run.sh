#!/bin/bash
set -eu
n=$1
docker exec "$n" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes && test -s /dev/shm/qa020-key'
mu=wp-content/mu-plugins/qa-psych020.php
docker exec "$n" test ! -e "$mu"
trap 'docker exec "$n" rm -f "$mu"' EXIT
docker cp docs/evidence/P14-CLINIC-SEC-020C3/options.php "$n:/var/www/html/$mu"
for f in draft review registry;do
 python3 docs/evidence/P14-CLINIC-SEC-020C3/fixture.py "$f" | docker exec -i "$n" sh -ec "cat >/tmp/q3-$f.php"
done
docker exec "$n" sh -ec '
for m in plugin theme both;do
 php /tmp/switch.php "$m" on off
 echo "$m"
 for f in draft review registry;do php "/tmp/q3-$f.php";done
done'
