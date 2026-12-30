#!/usr/bin/env bash
set -euo pipefail
test "$(adb emu avd name |head -1|tr -d '\r')" = Shop11
pkg=com.kazemieh.shop
apk=${1:?Path to the disposable signed Carmila release}
cert=${2:?Expected test signing certificate fingerprint}
python3 androidApp/tools/release_receipt.py "$apk" carmila --certificate-sha256 "$cert" --fixture >/dev/null
adb install --no-incremental -r "$apk" |grep Success
adb shell am force-stop "$pkg"
launch() {
  adb shell "am start -W -a android.intent.action.VIEW -p $pkg -d 'carmilla://payment/result?sessionToken=ps_$1&status=success&cart=clear'" |grep 'Status: ok'
  sleep 1
  adb shell uiautomator dump /sdcard/qa14.xml >/dev/null
  adb exec-out cat /sdcard/qa14.xml |python3 -c '
import sys,xml.etree.ElementTree as ET
nodes = list(ET.parse(sys.stdin).iter("node"))
text = " ".join(n.get("text","") for n in nodes if n.get("package")=="com.kazemieh.shop")
assert "بازگشت" in text and "در دسترس نیست" in text and "پرداخت موفق" not in text
assert "ps_" not in text
print("Unverified return stayed in error state")'
}
launch cold
pid=$(adb shell pidof "$pkg")
launch warm
test "$pid" = "$(adb shell pidof "$pkg")"
adb shell am force-stop "$pkg"
launch restart
test "$pid" != "$(adb shell pidof "$pkg")"
adb shell rm /sdcard/qa14.xml
echo 'Cold, warm and new process passed'
