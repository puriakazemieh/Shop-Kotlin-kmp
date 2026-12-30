#!/bin/bash
set -euo pipefail
test "$(adb emu avd name|head -1|tr -d '\r')" = Shop11
dir=${1:?fixture folder}
container=${2:?disposable WP container}
test -f "$dir/loopback.pem"
trap 'rm -f "$dir/wrong-tenant"' EXIT
wp=com.kazemieh.shop
spring=com.kazemieh.shop.academy
prefix=u17
if [ "${3:-}" = swap ];then
 wp=com.kazemieh.shop.academy
 spring=com.kazemieh.shop
 prefix=u18
fi
for sku in carmila academy;do
  adb install --no-incremental -r "$dir/$prefix-$sku.apk" |grep Success
done
open_device() {
  local pkg=$1 mode=$2
  echo "$mode"
  adb shell am force-stop "$pkg"
  adb shell am start -W -n "$pkg/com.kazemieh.shop.MainActivity" |grep 'Status: ok'
  sleep 6
  adb shell uiautomator dump /sdcard/app17.xml >/dev/null
  adb exec-out cat /sdcard/app17.xml > "$dir/$prefix-$mode.xml"
  if [ "$mode" != wrong ] && grep -q 'تلاش دوباره' "$dir/$prefix-$mode.xml"; then
    echo "Cold request unavailable. Retrying via visible control."
    read -r x y < <(python3 -c 'import sys,re,xml.etree.ElementTree as E
n=next(n for n in E.parse(sys.argv[1]).iter("node") if n.get("text")=="تلاش دوباره")
l,t,r,b=map(int,re.findall("[0-9]+",n.get("bounds")))
print((l+r)//2,(t+b)//2)' "$dir/$prefix-$mode.xml")
    adb shell input tap "$x" "$y"
    sleep 6
    adb shell uiautomator dump /sdcard/app17.xml >/dev/null
    adb exec-out cat /sdcard/app17.xml > "$dir/$prefix-$mode.xml"
  fi
  adb exec-out screencap -p > "$dir/$prefix-$mode.png"
  python3 - "$dir/$prefix-$mode.xml" "$pkg" "$mode" <<'PY'
import sys,xml.etree.ElementTree as ET
texts = [v.get("text") for v in ET.parse(sys.argv[1]).iter("node")
         if v.get("package")==sys.argv[2] and v.get("text")]
safe = any("حالت امن" in t for t in texts)
print("safe",safe,"nodes",len(texts))
assert len(texts)>=3 and safe == (sys.argv[3]=="wrong")
PY
}
for mode in theme plugin both;do
  docker exec -e HTTP_HOST=127.0.0.1 "$container" php /tmp/switch.php "$mode" off on
  docker exec "$container" curl -sf 'http://127.0.0.1/?rest_route=/carmilla/v1/client-manifest' |python3 -c '
import json,sys
x=json.load(sys.stdin)
assert x["hostMode"]=={"both":"co-install"}.get(sys.argv[1],sys.argv[1])
assert x["features"]["academy.core"]==False and x["features"]["commerce.core"]==True
print("Verified",x["hostMode"],x["providerMetadata"]["kernelVersion"])' "$mode"
  docker exec "$container" curl -sS -w '\n%{http_code}' 'http://127.0.0.1/?rest_route=/carmilla/v1/api/courses' |python3 -c '
import json,sys
body,code=sys.stdin.read().rsplit("\n",1)
assert code=="403" and json.loads(body)["code"]=="FEATURE_DISABLED"
print("Course route denied with 403")'
  open_device "$wp" "$mode"
done
open_device "$spring" spring
touch "$dir/wrong-tenant"
open_device "$spring" wrong
rm "$dir/wrong-tenant"
open_device "$spring" recovery
