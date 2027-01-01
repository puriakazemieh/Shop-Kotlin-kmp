# P17-DESKTOP-CODE-004B

Codex، ۲۰۲۷-۰۱-۰۱، مبنا d8292211، macOS 26.6 arm64، JBR 21.0.11 و Gradle 8.14.3. از حساب، سایت و دادهٔ مصنوعی استفاده شد.

- ورودی دسکتاپ `ClientPlatform.DESKTOP` و `DistributionChannel.DESKTOP` می‌سازد. بستهٔ دارای SKU ثابت می‌تواند شناسهٔ tenant مستقلی از `-PdesktopTenantId` بگیرد. manifest محلی و نشست از همان شناسه استفاده می‌کنند. BackendProfile از SKU و origin معتبر می‌آید. تغییر tenant به انتخاب حساب در یک فرایند فعال اضافه نشده است.
- پروفایل خصوصی JVM پیش‌تر از همان Java Preferences پایدار و سراسری خوانده و ذخیره می‌شد. اکنون JVM یک Settings حافظه‌ای به ProfileLocalDataSource می‌دهد و credential هم طبق رفتار قبلی حافظه‌ای است. پروفایل قدیمی یا داده‌های مشتری پاک یا مهاجرت نشدند. تنظیمات عمومی همچنان از Preferences خوانده می‌شوند.
- سناریوی `DesktopSessionIsolationTest` روی سوکت HTTP loopback و با login واقعی repository، TokenManager، مسیر Koin، زیرمسیرهای origin و HttpClient تولید اجرا شد. کاربر ساختگی در tenant اول وردپرس وارد شد، پروفایل ساخته شد و probe بعدی Bearer همان نشست را دریافت کرد. با راه‌اندازی مجدد در tenant دوم همان مقصد، سپس Spring و دوباره tenant اول، درخواست اولیه بدون Bearer و cache پروفایل خالی بود. ورود و Bearer بعدی در Spring نیز موفق شدند. سرویس loopback یک fixture قرارداد است. آزمون نصب و اتصال به میزبان‌های واقعی در C باز است.

```sh
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict -PdesktopSku=academy -PdesktopTenantId=qa-b :composeApp:jvmTest --tests '*DesktopSessionIsolationTest'
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict -PdesktopSku=academy -PdesktopTenantId=qa-b :composeApp:jvmTest :core:data:jvmTest :androidApp:compileCarmilaDebugKotlin :composeApp:compileKotlinJs --continue
```

هر دو دستور با کد ۰. مجموعهٔ کامل composeApp شامل ۳۲ آزمون و core/data شامل ۲۶ آزمون، هر دو با صفر شکست، خطا و Skip. کامپایل Android و JS موفق. تغییر رفتار ذخیره‌سازی فقط در ماژول JVM است. بازگشت با revert تغییرات همین کارت ممکن است.
