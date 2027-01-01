#!/bin/bash
# Use only with the isolated 020A site, both ZIPs already installed.
set -eu
n=${1:?disposable-container}
e=docs/evidence/P14-CLINIC-SEC-020B
d=$(mktemp -d)
trap 'rm -rf "$d"' EXIT
python3 "$e/fixture.py" "$d"
docker exec "$n" sh -ec '
test "$CARMILLA_009B_DISPOSABLE" = yes
test -s /tmp/qa020tls/server.crt
if ! test -e /dev/shm/qa020-key; then
  umask 077
  openssl rand -hex 32 >/dev/shm/qa020-key
  chown www-data /dev/shm/qa020-key
fi'
docker cp "$e/keys.php" "$n:/var/www/html/wp-content/mu-plugins/qa020-keys.php"
for f in "$d"/*.php; do docker cp "$f" "$n:/tmp/"; done
docker exec "$n" sh -ec '
for m in plugin theme both; do
  php /tmp/switch.php "$m" on off
  echo "$m"
  php /tmp/qa020-messages.php
  php /tmp/qa020-uploads.php
done'
