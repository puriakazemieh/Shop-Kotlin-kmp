#!/usr/bin/env bash
set -euo pipefail
# Source must be a disposable synthetic fixture. Never run with customer data.
: "${QA_DB:?provide the synthetic MariaDB 10.6 container}"
scratch=$(docker run --rm -d --network none -e MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1 -e MARIADB_DATABASE=demo mariadb:10.6)
trap 'docker stop "$scratch" >/dev/null' EXIT
for i in {1..60};do
 if docker exec "$scratch" mariadb -N demo -e 'select 1' >/dev/null 2>&1;then break;fi
 sleep 1
done
docker exec "$QA_DB" sh -ec 'export MYSQL_PWD="$MARIADB_PASSWORD";mariadb-dump --user="$MARIADB_USER" --skip-comments --single-transaction --no-tablespaces "$MARIADB_DATABASE"' | docker exec -i "$scratch" sh -ec 'umask 077;cat >/tmp/seed.sql;mariadb demo </tmp/seed.sql'
docker exec "$scratch" sh -ec '
digest(){ mariadb-dump --order-by-primary --skip-comments --no-create-info demo | sha256sum; }
before=$(digest)
mariadb demo -e "UPDATE wp_options SET option_value=12345 WHERE option_name=0x626c6f676e616d65"
test "$before" != "$(digest)"
mariadb demo </tmp/seed.sql
test "$before" = "$(digest)"
mariadb -N demo -e "SHOW TABLES" |wc -l
echo "Mutation and data restore PASS"'
