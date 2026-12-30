#!/usr/bin/env bash
set -euo pipefail
service=carmilla-proxy-qa-$$
work=$(mktemp -d)
trap 'docker rm -f "$service" >/dev/null 2>&1 || true; rm -rf "$work"' EXIT
docker run --rm -d --name "$service" -p 127.0.0.1:19443:443 -p 127.0.0.1:19080:80 \
  --entrypoint sleep wordpress:6.4.3-php8.1-apache 600 >/dev/null
dist=composeApp/build/dist/js/productionExecutable
docker cp "$dist/." "$service:/var/www/html/"
docker exec -i "$service" bash -e <<'SETUP'
a2enmod proxy_http ssl headers >/dev/null
openssl req -x509 -nodes -newkey rsa:2048 -days 1 -subj /CN=127.0.0.1 -addext 'subjectAltName=IP:127.0.0.1,DNS:localhost' -addext 'basicConstraints=CA:FALSE' -keyout /tmp/key.pem -out /tmp/cert.pem 2>/dev/null
cat >/etc/apache2/sites-enabled/qa.conf <<'VHOST'
ServerName localhost
<VirtualHost *:443>
 SSLEngine on
 SSLCertificateFile /tmp/cert.pem
 SSLCertificateKeyFile /tmp/key.pem
 ProxyPass / http://127.0.0.1:80/
 ProxyPassReverse / http://127.0.0.1:80/
 Header always set Content-Security-Policy "frame-ancestors 'none';"
 Header always set X-Frame-Options "DENY"
 Header always set X-Content-Type-Options "nosniff"
 Header always set Referrer-Policy "strict-origin-when-cross-origin"
</VirtualHost>
VHOST
apache2ctl configtest
apache2ctl start
SETUP
docker cp "$service:/tmp/cert.pem" "$work/cert.pem"
export PIN=$(openssl x509 -in "$work/cert.pem" -pubkey -noout | openssl pkey -pubin -outform DER | openssl dgst -sha256 -binary | openssl base64)
url=https://127.0.0.1:19443/
curl --cacert "$work/cert.pem" -fsSI "$url" | tr -d '\r' | grep -Ei '^(HTTP|Content-Security-Policy|X-Frame-Options|X-Content-Type-Options|Referrer-Policy)'
curl --cacert "$work/cert.pem" -fsS "$url" | cmp - "$dist/index.html"
node "$(dirname "$0")/frame.cjs"
