# P11-OBSERVABILITY-CODE-010

Codex، ۲۰۲۶/۱۲/۳۰، macOS، مبنای 13bf2cca. سرویس تجمیعی فعلی انتخاب شد. Firebase و شناسهٔ نصب اضافه نشد. در Telemetry ثبت پارامترها، خطای خام و نام نامعتبر حذف شد. لغو رضایت یا تغییر تنظیمات کارهای قبلی را لغو می‌کند. دادهٔ رسیده به سرور را نمی‌توان با لغو پس گرفت. رضایت نسخهٔ جدید برای هر namespace پیش‌فرض خاموش است. رضایت قدیمی سراسری منتقل نمی‌شود.

در App و TelemetryPlatform اندروید زمان راه‌اندازی Koin با دقت ۱۰۰ میلی‌ثانیه فقط روی دستگاه رمزگذاری و با انصراف پاک می‌شود. در API 30 به بالا، فقط آخرین خروج فرایند اصلی پس از نقطهٔ ثبت رضایت از نظر crash/native crash بررسی می‌شود. ارسال فقط رویداد app_error است. این شمارش تقریبی است و همهٔ crashها یا ANR را نمی‌شمارد. در کلاینت مستقل TelemetryTransport فقط consent، نام رویداد مجاز، کانال و شناسهٔ فروشگاه ارسال می‌شود. پارامتر، شرح crash، stack، مدت، توکن و کوکی اضافه نمی‌شود. برای مرورگر credentials روی omit و redirect روی error تنظیم شد.

## آزمون

compileKotlinJvm مبنا موفق. تست ابتدا با سازندهٔ جدید کامپایل نشد و سپس دریافت HTTP شکست خورد. پس از ساخت JSON با چهار کلید صریح، هر دو تست موفق شدند. اجرای آفلاین با آینه محلی، خروجی صفر.

    ./gradlew :composeApp:jvmTest --tests '*TelemetryPrivacyTest' :composeApp:compileKotlinJs :androidApp:assembleCarmilaDebug
    ./gradlew -I docs/evidence/P11-OBSERVABILITY-CODE-010/probe.gradle -PcarmillaApiBase=http://10.0.2.2:47895/ :androidApp:assembleCarmilaDebug :androidApp:assembleCarmilaDebugAndroidTest

روی AVD دورریختنی Shop11، API 37 و Carmila debug، receiver.py را فقط روی loopback اجرا کنید. هر دو APK را نصب و قبل از هر فاز اپ را force-stop کنید. با ANDROID_SERIAL اختصاصی در فرمان زیر مقدار PHASE را به ترتیب enable، disable و verify بگذارید.

    adb shell am instrument -w -e fixture disposable -e phase PHASE com.kazemieh.shop.test/com.kazemieh.shop.TelemetryProbe

بین enable و disable یک بار MainActivity را اجرا و پس از مشاهدهٔ app_activated فقط روی همین AVD دستور `adb shell am crash com.kazemieh.shop` را اجرا کردیم. dumpsys activity exit-info علت ۴ داد. پس از آغاز مجدد app_error و app_activated رسید. شروع فاز disable پیش از انصراف یک app_activated دیگر داشت. در verify تعداد روی چهار ماند. هر سه فاز passed، بدون ارسال پیش از رضایت یا بعد از انصراف، بدون کوکی یا Authorization و با حذف زمان محلی پس از لغو. تست رابط تنظیمات روی میزبان واقعی در گیت مستقل است. iOS و ارسال به محیط عملیاتی بررسی نشدند.

## افشای فروشگاه

طبق [راهنمای Data Safety](https://support.google.com/googleplay/android-developer/answer/10787469) در فرم نهایی هر SKU جمع‌آوری اختیاری تعامل با اپ و تعداد crash برای تحلیل را در نظر بگیرید. زمان محلی به این سرویس منتقل نمی‌شود. رفتار سرور و لاگ‌های شبکه، سایر SDKها، اشتراک با اشخاص ثالث و سیاست حذف باید جدا بررسی شوند. این نتیجه تأیید فرم فروشگاه نیست. بازگشت با revert همین کامیت و خاموش نگه‌داشتن رضایت.
