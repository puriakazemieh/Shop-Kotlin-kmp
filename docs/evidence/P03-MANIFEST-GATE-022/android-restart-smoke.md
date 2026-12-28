# بازآزمایی نصب و راه‌اندازی دوبارهٔ Android

۲۸ دسامبر ۲۰۲۶، Codex. APK امضای Manifest کارت `P03-MANIFEST-CODE-029G` با SHA-256 `7b0645573c2b3e41a8295a2076d122d0b736c3fc85d7c68cda8abfc6c7573be6` روی Android API 31 اجرا شد. شبیه‌ساز `FinTrack_QA_API31` به‌صورت read-only و بدون ذخیرهٔ snapshot استفاده شد. راه‌اندازی نخست با backend گرافیکی پیش‌فرض به خطای EGL و پایان زمان انتظار رسید. بازآزمایی با SwiftShader و Vulkan خاموش بوت شد.

```powershell
# Run the emulator in a separate local process. Use an available port.
emulator -avd FinTrack_QA_API31 -port 5570 -read-only -no-snapshot -no-window -no-audio -gpu swiftshader -feature -Vulkan
# After sys.boot_completed returns 1:
adb -s emulator-5570 install -r .artifacts/P03-MANIFEST-CODE-029G/carmilla.apk
adb -s emulator-5570 shell input keyevent 82
adb -s emulator-5570 shell am start -W -n com.kazemieh.shop.qa029g/com.kazemieh.shop.MainActivity
adb -s emulator-5570 shell dumpsys activity activities
adb -s emulator-5570 shell am force-stop com.kazemieh.shop.qa029g
adb -s emulator-5570 shell am start -W -n com.kazemieh.shop.qa029g/com.kazemieh.shop.MainActivity
adb -s emulator-5570 shell dumpsys activity activities
adb -s emulator-5570 emu kill
```

نصب موفق بود. هر دو راه‌اندازی `Status: ok`، `LaunchState: COLD` و `mResumedActivity` برای `MainActivity` گزارش کردند. زمان Activity به‌ترتیب ۲۴۲۵ و ۱۲۲۶ میلی‌ثانیه بود. این smoke test برای باینری ثبت‌شده اجرا شد. نتیجهٔ پذیرش HTTP و قابلیت‌ها از [ماتریس سه میزبان همان باینری](../P03-MANIFEST-CODE-029G/summary.md) می‌آید.
