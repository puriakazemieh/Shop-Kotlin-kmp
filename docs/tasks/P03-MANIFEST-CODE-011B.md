# P03-MANIFEST-CODE-011B — client امن remote manifest

- Status: DONE
- Owner: AI
- Depends on: P03-MANIFEST-CODE-011A
- Blocks: P03-MANIFEST-CODE-011C
- Size: M

## هدف

client دریافت manifest tenant با timeout، ETag و decode/validation fail-closed افزوده شود؛ remote manifest فقط featureها را کاهش می‌دهد و origin یا ceiling را تغییر نمی‌دهد.

## محدودهٔ مجاز

`core/**`، `composeApp/**` و `docs/**`. برای دریافت نسخهٔ واقعی APK، ورودی راه‌اندازی `androidApp/src/main/kotlin/com/kazemieh/shop/ShopApplication.kt` نیز در محدودهٔ همین درخواست است.

## پذیرش

- پاسخ invalid، schema ناشناخته، backend یا tenant ناهماهنگ به local fallback منتهی شود.
- ETag و timeout در test پوشش داده شوند.
- ساعت سیستم و نسخهٔ بیلد/بسته در مسیر عادی به اعتبارسنج برسند. Manifest منقضی و حداقل نسخهٔ بالاتر رد شوند و cache از انقضای Manifest عبور نکند.
- Evidence در `docs/evidence/P03-MANIFEST-CODE-011B/` ثبت شود.

## Completion record — ۲۸ دسامبر ۲۰۲۶

- پس از بررسی `011A`، کارت از `READY` اجرا و با شواهد بسته شد. ساعت سیستم و نسخهٔ بیلد/بسته به همان client در Koin وصل شدند؛ cache به `expiresAt` محدود شد و حداقل نسخهٔ بالاتر cache قبلی را کنار می‌گذارد.
- نتیجه: capabilities JVM ‏۶۲/۶۲، Compose JVM ‏۲۴/۲۴، دو پروفایل Android هر کدام ۵/۵ و کامپایل Kotlin/JS موفق. تست‌های HTTP محلی رد Manifest منقضی و رد حداقل نسخهٔ بالاتر را با ماژول راه‌اندازی واقعی پوشش دادند. نسخهٔ بومی iOS از bundle خوانده می‌شود؛ build iOS در ویندوز اجرا نشد.
- وضعیت نهایی: `DONE` فقط برای این زیرکارت. [شواهد و دستورهای آزمون](../evidence/P03-MANIFEST-CODE-011B/runtime-validation-20261228.md)

## سابقهٔ بازبینی — ۲۸ دسامبر ۲۰۲۶

- هنگام ممیزی وضعیت `TODO` بود، چون `App.kt` ساعت و نسخهٔ اپ را به مسیر اجرای عادی پاس نمی‌داد. امضای عملیاتی در همان ممیزی جداگانه ردیابی شد. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

## بازبینی و تکمیل — ۲۷ دسامبر ۲۰۲۶

- وضعیت ثبت‌شده در آن تاریخ: `DONE`. اعتبارسنجی `ManifestIntegrity` (`Ed25519`، `keyId`، طول و canonical JSON بدون افشای امضا)، بازهٔ زمانی `issuedAt`/`expiresAt` (با پارسر خالص ISO-8601) و `minimumAppVersion` (`SemVer`) در `RemoteFeatureManifestClient.kt` پیاده و با تست‌های مثبت/منفی تأیید شدند (`RemoteFeatureManifestClientTest`: **۷/۷ پاس**، کامپایل JVM/JS: `exit 0`).
- شواهد: [summary-20261227.md](../evidence/P03-MANIFEST-CODE-011B/summary-20261227.md)
