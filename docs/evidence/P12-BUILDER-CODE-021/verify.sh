#!/bin/bash
# Disposable synthetic key and emulator only, never a customer signing service.
set -euo pipefail
d=${1:?private scratch root}
v=${2:?version code}
export PATH="${ANDROID_HOME:?}/build-tools/36.0.0:$ANDROID_HOME/platform-tools:$PATH"
export ANDROID_SERIAL=emulator-5572
test "$(adb emu avd name |head -1 |tr -d '\r')" = Shop12
test "$v" = 1 || test "$v" = 2
PYTHONPATH=tools/app-builder python3 -B - "$d" "$v" <<'PY'
import json,sys
from pathlib import Path
from android import collect, plan
d=Path(sys.argv[1])
spec=json.loads((d/"snapshot.json").read_bytes())
for change in (dict(features=["course"]),dict(sku="other"),dict(target="IOS"),dict(backend="SPRING")):
    try: plan(d/"android",dict(spec,**change))
    except ValueError: continue
    raise AssertionError(change)
receipt=collect(d/"android",spec,d/("candidate"+sys.argv[2]+".zip"))
assert receipt["status"]=="UNSIGNED" and len(receipt["files"])==2
print(receipt["version"],receipt["catalog"])
PY
base="$d/android/androidApp/build/outputs"
apksigner sign --ks "$d/test.p12" --ks-pass "file:$d/sign.pass" --out "$d/signed$v.apk" "$base"/apk/carmila/release/*-unsigned.apk
jarsigner -keystore "$d/test.p12" -storepass:file "$d/sign.pass" -signedjar "$d/signed$v.aab" "$base"/bundle/carmilaRelease/*.aab qa >/dev/null
jarsigner -verify "$d/signed$v.aab" |grep 'jar verified'
cp androidApp/tools/release_receipt.py "$d/android/androidApp/tools/"
python3 -B "$d/android/androidApp/tools/release_receipt.py" "$d/signed$v.apk" demo-sku --brand carmila --certificate-sha256 "$(cat "$d/public.sha256")" --fixture >"$d/receipt$v"
if python3 -B "$d/android/androidApp/tools/release_receipt.py" "$d/signed$v.apk" wrong --brand carmila --certificate-sha256 "$(cat "$d/public.sha256")" --fixture 2>/dev/null;then exit 1;fi
shasum -a 256 "$d/signed$v.apk" "$d/signed$v.aab"|awk '{print $1}'
test "$(adb shell getprop sys.boot_completed |tr -d '\r')" = 1
adb install --no-incremental -r "$d/signed$v.apk" |grep Success
pkg=org.example.shop12
adb shell dumpsys package "$pkg" |grep "versionCode=$v " |head -1
adb shell am force-stop "$pkg"
adb shell am start -W -n "$pkg/com.kazemieh.shop.MainActivity" |grep 'Status: ok'
sleep 8
adb shell pidof "$pkg" >/dev/null
adb shell dumpsys activity activities |grep -E 'mResumedActivity|topResumedActivity' |grep -q "$pkg"
echo 'foreground OK'
