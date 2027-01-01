#!/bin/bash
set -eu
n=$1
docker exec "$n" sh -ec 'test "$CARMILLA_009B_DISPOSABLE" = yes && test -s /dev/shm/qa020-key'
python3 docs/evidence/P14-CLINIC-SEC-020C2B/fixture.py | docker exec -i "$n" sh -ec 'cat >/tmp/records2b.php'
docker exec "$n" sh -ec '
mu=wp-content/mu-plugins/records2b.php
test ! -e "$mu"
trap "rm -f $mu" EXIT
echo "<?php add_filter(\"carmilla_bridge_enable_health_lms\",\"__return_true\");" >"$mu"
for m in plugin both;do
 php /tmp/switch.php "$m" on off
 echo "$m"
 php /tmp/records2b.php
done'
