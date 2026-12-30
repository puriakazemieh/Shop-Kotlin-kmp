#!/usr/bin/env bash
# Only run on the isolated Shop11 AVD with synthetic returns, no production payment.
set -euo pipefail
test "$(adb emu avd name |head -1|tr -d '\r')" = Shop11
pkg=com.kazemieh.shop
test "$(adb shell getprop sys.boot_completed | tr -d '\r')" = 1
invoke() {
    adb shell "am start -W -a android.intent.action.VIEW -n $pkg/$1 -d '$2'" |grep 'Status: ok'
    sleep 2
    adb shell pidof "$pkg"
}
url='https://checkout.example.test/wp-json/carmilla/v1/api/payments/result?sessionToken=ps_demo&status=success&cart=clear'
adb shell am force-stop "$pkg"
invoke "$pkg.PaymentLink" "$url"
first=$(adb shell pidof "$pkg")
invoke "$pkg.MainActivity" 'carmilla://payment/result?sessionToken=ps_warm&status=success'
test "$first" = "$(adb shell pidof "$pkg")"
adb shell am force-stop "$pkg"
invoke "$pkg.PaymentLink" "$url"
test "$first" != "$(adb shell pidof "$pkg")"
adb shell pm get-app-links "$pkg" |grep checkout.example.test
