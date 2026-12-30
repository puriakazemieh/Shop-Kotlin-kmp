set -eu
read product cart </tmp/ids
url=http://127.0.0.1
if [ -f /tmp/qa.crt ];then url=https://127.0.0.1;export CURL_CA_BUNDLE=/tmp/qa.crt;fi
fetch(){ curl -fsS -L --max-time 45 -H "Host: $1" -b /tmp/cookies -c /tmp/cookies "$url/$2" -o "/tmp/$3" -w "$3 %{http_code} %{size_download}\n"; }
rm -f /tmp/cookies
fetch "$1" "?post_type=product&p=$product" product
fetch "$1" "?page_id=$cart&add-to-cart=$product&quantity=2" cart
fetch "$1" "" home
