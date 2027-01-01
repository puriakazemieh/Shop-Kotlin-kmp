#!/bin/bash
set -eu
test "$(adb emu avd name|head -1|tr -d '\r')" = Shop11
pkg=com.kazemieh.shop
adb install --no-incremental -r androidApp/build/outputs/apk/carmila/debug/*.apk
adb install --no-incremental -r androidApp/build/outputs/apk/androidTest/carmila/debug/*.apk
for stage in save restart purged;do
  adb shell am force-stop "$pkg"
  adb shell am instrument -w -e fixture disposable -e phase "$stage" com.kazemieh.shop.test/com.kazemieh.shop.SessionProbe |grep "passed=$stage"
done
