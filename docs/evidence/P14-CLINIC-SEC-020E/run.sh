#!/bin/bash
set -eu
n=$1
e=docs/evidence/P14-CLINIC-SEC-020E
docker exec "$n" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes && test -s /dev/shm/qa020-key && test ! -e /tmp/qa020-missing'
start=$(docker exec "$n" date -u +%Y-%m-%dT%H:%M:%SZ)
for f in messages records; do
 python3 "$e/fixture.py" "$f" | docker exec -i "$n" sh -ec "cat >/tmp/restore-$f.php"
done
docker exec "$n" sh -ec '
mu=wp-content/mu-plugins/qa020e.php
test ! -e "$mu"
trap "rm -f $mu /tmp/qa020-missing" EXIT
echo "<?php add_filter(\"carmilla_bridge_enable_health_lms\",\"__return_true\");" >"$mu"
for m in plugin theme both;do
 php /tmp/switch.php "$m" on off
 echo "$m"
 php /tmp/restore-messages.php
 if test "$m" != theme;then php /tmp/restore-records.php;fi
done'
set -o pipefail
docker logs --since "$start" "$n" 2>&1 | python3 -c 'import sys; data=sys.stdin.buffer.read();assert data and b"qa20e-secret-" not in data;print("No marker in container output")'
