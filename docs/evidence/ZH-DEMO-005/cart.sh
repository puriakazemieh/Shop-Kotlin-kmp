# Inside the disposable theme container after http.sh, never against a live store.
set -eu
read product cart </tmp/ids
grep -q '2,960,000' /tmp/cart
nonce=$(sed -n 's/.*name="woocommerce-cart-nonce" value="\([^"]*\)".*/\1/p' /tmp/cart |head -1)
field=$(grep -o 'cart\[[a-f0-9]*\]\[qty\]' /tmp/cart|head -1)
test -n "$nonce" && test -n "$field" || exit 1
curl --cacert /tmp/qa.crt -fsSL -b /tmp/cookies -c /tmp/cookies \
  --data-urlencode "woocommerce-cart-nonce=$nonce" --data-urlencode "$field=1" \
  -d update_cart=1 -o /tmp/updated -w 'cart update %{http_code}\n' "https://127.0.0.1/?page_id=$cart"
grep -q '1,480,000' /tmp/updated
grep -q 'دفتر نقطه‌ای دریا' /tmp/updated
if grep -q '2,960,000' /tmp/updated; then exit 1; fi
echo 'IRR 2960000 -> 1480000 verified'
