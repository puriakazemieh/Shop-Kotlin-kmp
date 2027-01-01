#!/usr/bin/env bash
set -euo pipefail
test "$(adb emu avd name|head -1|tr -d '\r')" = Shop11
pkg=com.kazemieh.shop
reset_device() {
 adb shell wm size reset
 adb shell wm density reset
 adb shell settings put system user_rotation 0
 adb shell settings put system accelerometer_rotation 1
 adb shell svc wifi enable
 adb shell svc data enable
}
trap reset_device EXIT
adb shell settings put system accelerometer_rotation 0
inspect_ui() {
 sleep 1
 adb shell uiautomator dump /sdcard/qa15.xml >/dev/null
 adb exec-out cat /sdcard/qa15.xml |python3 -c '
import xml.etree.ElementTree as E,sys
texts=[v.get("text") for v in E.parse(sys.stdin).iter("node") if v.get("package")=="com.kazemieh.shop"]
assert "تنظیمات" in texts and "English" in texts, texts[:4]'
 adb shell pidof "$pkg"
}
for spec in "640x960 320" "1080x2424 420" "1600x2560 320";do
 read -r size density <<< "$spec"
 echo "$size $density"
 adb shell wm size "$size"
 adb shell wm density "$density"
 for orientation in 0 1;do
  adb shell settings put system user_rotation "$orientation"
  inspect_ui
 done
done
reset_device
adb shell input keyevent KEYCODE_HOME
sleep 1
adb shell am send-trim-memory "$pkg" RUNNING_LOW
adb shell svc wifi disable
adb shell svc data disable
adb shell am start -W -n "$pkg/com.kazemieh.shop.MainActivity" |grep 'Status: ok'
inspect_ui
reset_device
inspect_ui
echo 'matrix passed'
