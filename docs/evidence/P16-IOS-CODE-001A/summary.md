# اجرای iOS در شبیه‌ساز

Codex · ۲۰۲۶-۱۲-۳۰ · f7344381 · macOS 26.6 arm64 و Xcode 26.6، شبیه‌ساز تازه iPhone 16، iOS 26.5. داده یا حساب واقعی استفاده نشد.

قبل از تغییر، نصب برنامهٔ Debug موفق بود ولی xcrun simctl launch برای شناسهٔ دارای عبارت (TEAM_ID) با FBSOpenApplicationServiceErrorDomain کد ۱ و رد SBMainWorkspace متوقف شد. فایل Config.xcconfig از هر دو پیکربندی ارجاع دارد. GitNexus برای این فایل ریسک نامشخص گزارش داد. جست‌وجو در پروژه محل دیگری برای این مقدار نشان نداد.

پس از حذف پسوند بدون تغییر تیم یا امضا، xcodebuild -project iosApp/iosApp.xcodeproj -scheme iosApp -configuration "$c" -sdk iphonesimulator -destination 'generic/platform=iOS Simulator' -showBuildSettings برای Debug و Release مقدار com.kazemieh.shop.kmpShop را برگرداند. با [روش ساخت](../P16-IOS-BIZ-001/summary.md) خروجی Debug را دوباره ساختم و در شبیه‌ساز جداگانه آزمودم.

    xcrun simctl install "$id" "$app"
    sleep 8
    xcrun simctl launch "$id" com.kazemieh.shop.kmpShop
    sleep 11
    kill -0 "$pid"
    xcrun simctl io "$id" screenshot simulator.png

ENDcat >>$d/summary.md <<'END'
اجرای فوری بدون امضا پس از اصلاح هم رد شد. پس علت خطای اولیه را نمی‌توان صرفاً به شناسه نسبت داد. برای اجرای نهایی از امضای محلی و فرصت آماده شدن پس از نصب استفاده شد. pid از خروجی launch گرفته شد. این بررسی اثبات مالکیت شناسه یا امضای توزیع نیست. شبیه‌ساز موقت حذف شد.

هر چهار فرمان آزمون نهایی موفق بودند. [تصویر](simulator.png) سربرگ کارمیلا و هم‌پوشانی خطای اتصال با نوار وضعیت را نشان می‌دهد. چیدمان در کارت جدا بررسی می‌شود.
