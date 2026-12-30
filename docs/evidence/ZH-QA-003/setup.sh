#!/usr/bin/env bash
# Disposable internal Docker network. Run only in the dedicated QA staging directory.
set -euo pipefail
name=$1; host=$2; wp=$3; maria=$4
[[ $name =~ ^zh[a-z0-9]+$ && ( $host == theme || $host == plugin ) ]] || exit 2
db=$(openssl rand -hex 18)
docker network create --internal "$name" >/dev/null
docker run --rm -d --name "$name-db" --network "$name" -e MARIADB_RANDOM_ROOT_PASSWORD=yes -e MARIADB_DATABASE=qatest -e MARIADB_USER=qa -e MARIADB_PASSWORD="$db" "$maria" >/dev/null
docker run --rm -d --name "$name" --network "$name" -e WORDPRESS_DB_HOST="$name-db" -e WORDPRESS_DB_NAME=qatest -e WORDPRESS_DB_USER=qa -e WORDPRESS_DB_PASSWORD="$db" -e "WORDPRESS_CONFIG_EXTRA=define('DISABLE_WP_CRON',true);define('WP_HTTP_BLOCK_EXTERNAL',true);define('WP_MEMORY_LIMIT','256M');" "$wp" >/dev/null
for i in {1..65};do docker exec "$name-db" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1 && docker exec "$name" test -f /var/www/html/wp-config.php && break; sleep 1;done
test "$(docker inspect --format '{{.HostConfig.NetworkMode}}' "$name")" = "$name"
if [ "$host" = theme ];then slug=carmilla-theme;else slug=carmilla-bridge;fi
COPYFILE_DISABLE=1 tar -cf - core.zip fa.zip wcfa.zip wp-cli.phar "$slug.zip" wc.zip product.php http.sh |docker exec -i "$name" tar -xf - -C /tmp
docker exec -i "$name" bash -s "$host" "$slug" <<'RUN'
set -euo pipefail
cd /var/www/html
test -f wp-config.php && test -f /tmp/core.zip
php -r '$z=new ZipArchive; if(true!==$z->open("/tmp/core.zip")||!$z->extractTo("/tmp"))exit(1);'
mkdir -p /tmp/wordpress/wp-content/languages
php -r '$z=new ZipArchive; if(true!==$z->open("/tmp/fa.zip")||!$z->extractTo("/tmp/wordpress/wp-content/languages"))exit(1);'
# Only the new, isolated WordPress volume is used.
cp wp-config.php /tmp/wordpress/wp-config.php
mkdir /tmp/pristine
mv wp-admin wp-content wp-includes /tmp/pristine/
cp -R /tmp/wordpress/. .
chown -R www-data:www-data wp-content
openssl req -x509 -newkey rsa:2048 -nodes -days 2 -subj /CN=127.0.0.1 -addext subjectAltName=IP:127.0.0.1 -keyout /etc/ssl/private/ssl-cert-snakeoil.key -out /tmp/qa.crt 2>/dev/null
cp /tmp/qa.crt /etc/ssl/certs/ssl-cert-snakeoil.pem
a2enmod ssl >/dev/null
a2ensite default-ssl >/dev/null
apachectl -k graceful
wp(){ php /tmp/wp-cli.phar --allow-root --url=https://127.0.0.1 "$@"; }
openssl rand -hex 22 | wp core install --url=https://127.0.0.1 --title="فروشگاه آزمایشی" --admin_user=qa_editor --admin_email=qa@example.invalid --prompt=admin_password --skip-email >/dev/null 2>&1
wp option update WPLANG fa_IR
php -r '$z=new ZipArchive; if(true!==$z->open("/tmp/wcfa.zip")||!$z->extractTo("wp-content/languages/plugins"))exit(1);'
wp option update blog_public 0
wp theme list --status=active --field=name --skip-update-check
wp core version
wp eval 'echo $GLOBALS["wpdb"]->db_version(), PHP_EOL;'
php -r 'echo PHP_VERSION,PHP_EOL;'
wp "$1" install "/tmp/$2.zip" --activate
wp eval 'echo get_locale()," ",get_stylesheet()," ",implode(",",get_option("active_plugins")),PHP_EOL;'
curl --cacert /tmp/qa.crt -fsS -o /tmp/base -w 'base %{http_code}\n' https://127.0.0.1/
curl --cacert /tmp/qa.crt -fsS -o /tmp/manifest -w 'manifest %{http_code}\n' 'https://127.0.0.1/?rest_route=/carmilla/v1/client-manifest'
wp plugin install /tmp/wc.zip --activate
wp eval 'echo WC_VERSION, PHP_EOL;'
export CARMILLA_QA=isolated
wp eval-file /tmp/product.php
bash /tmp/http.sh 127.0.0.1
curl --cacert /tmp/qa.crt -fsS -o /tmp/commerce -w 'commerce %{http_code}\n' 'https://127.0.0.1/?rest_route=/carmilla/v1/client-manifest'
RUN
for item in base home cart product manifest commerce; do docker cp "$name:/tmp/$item" "$name-$item";done
