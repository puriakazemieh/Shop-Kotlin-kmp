set -e
tmp=$(mktemp -d)
trap 'rm -f "$tmp/key" "$tmp/crt";rmdir "$tmp"' EXIT
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=127.0.0.1 -addext 'subjectAltName=IP:127.0.0.1' -keyout "$tmp/key" -out "$tmp/crt" 2>/dev/null
node docs/evidence/AUDIT-P08-HTTPS/tenant.cjs "$tmp/crt" "$tmp/key"
