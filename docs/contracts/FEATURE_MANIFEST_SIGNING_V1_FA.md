<div dir="rtl" align="right">

# قرارداد عملیاتی امضای Feature Manifest v1

نسخهٔ قرارداد عملیاتی `1.0`، ۲۸ دسامبر ۲۰۲۶ · کارت `P03-MANIFEST-CODE-029A`

این قرارداد برای `client-manifest` مشترک سه حالت WordPress و اعتبارسنجی کلاینت است. مبنا [ADR-004](../architecture/adr/ADR-004-FEATURE-MANIFEST-V1.md) است. در این فاز `SPRING` از همان قرارداد داده با fixture و کلید آزمایشی مستقل استفاده می‌کند.

## بایت‌های امضاشده

1. امضا `Ed25519` از نوع detached روی UTF-8 کل شیء JSON، پس از حذف فقط فیلد ریشه‌ای `integrity` است. در WordPress، `hostMode` و `providerMetadata` موجود هم جزو بایت‌های امضاشده‌اند. آرایه‌ها ترتیب خود را حفظ می‌کنند و کلید اشیا در هر عمق به ترتیب واحدهای UTF-16 مرتب می‌شوند. فاصله، BOM و خط پایانی به رشتهٔ canonical اضافه نمی‌شود.
2. رشته‌ها با قالب JSON موجود KMP نوشته می‌شوند. Unicode معتبر بدون نرمال‌سازی حفظ می‌شود، اسلش escape نمی‌شود و نقل‌قول، بک‌اسلش و کنترل‌کاراکترهای لازم escape می‌شوند. PHP باید تفاوت شیء خالی و آرایهٔ خالی را حفظ کند. schema و metadata در این نسخه از عدد اعشاری یا نمایی استفاده نمی‌کنند. producer عدد صحیح را با نمایش ده‌دهی استاندارد و کلیدهای یکتا منتشر می‌کند.
3. `integrity` شامل `algorithm` برابر `Ed25519`، `keyId` مطابق الگوی ADR و `signature` است. نمایش wire امضای خام ۶۴ بایتی، Base64URL بدون padding است. نمایش کلید عمومی خام ۳۲ بایتی در پیکربندی مورد اعتماد هم Base64URL بدون padding است. تبدیل کلید به قالب مورد نیاز هر کتابخانه در adapter همان پلتفرم انجام می‌شود. [RFC 8032](https://www.rfc-editor.org/rfc/rfc8032.html) · [قالب کلید RFC 8410](https://www.rfc-editor.org/rfc/rfc8410.html)

آزمون byte-for-byte از canonicalizer فعلی KMP استفاده می‌کند. در PHP باید ورودی امضا از همان شیء نهایی پاسخ تولید شود تا metadata بعد از امضا وارد پاسخ نشود. schema ضمیمهٔ ADR قدیمی‌تر است و `hostMode` و `providerMetadata` را فهرست نمی‌کند. این دو فیلد در قرارداد اجرایی فعلی WordPress/KMP وجود دارند. `seedPack` اختیاری در ADR آمده و مدل strict فعلی KMP آن را نمی‌خواند، بنابراین در این fixture و مسیر جدید منتشر نمی‌شود. [مدل و canonicalizer کلاینت](../../core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/RemoteFeatureManifestClient.kt) · [پاسخ مشترک وردپرس](../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php)

## پیکربندی و مرز اعتماد

- ورودی سمت سرور `CARMILLA_MANIFEST_SIGNERS` در `wp-config.php` نگاشت سایت WordPress بر اساس blog ID به رکورد `tenantId`، `origin`، `keyId` و `secretKeyFile` است. رکورد انتخاب‌شده باید با tenant و origin معتبر همان سایت منطبق باشد. فایل خارج از document root از secret store استقرار mount می‌شود و یک کلید خام ۶۴ بایتی Sodium را در قالب Base64URL بدون padding، با امکان یک newline پایانی، تأمین می‌کند. مقدار درخواست، گزینهٔ عمومی WordPress، ZIP و گزارش‌ها محل تعیین یا انتشار کلید خصوصی نیستند.
- کلاینت مجموعهٔ کلیدهای عمومی را همراه تنظیم قابل اعتماد build/bootstrap می‌گیرد. ساختار رکورد عمومی همان `backendProfile`، `tenantId`، `origin` و نگاشت `keys` از `keyId` به کلید عمومی است. نخست پروفایل، tenant و origin از `BackendProfile` و تنظیمات همان اپ تعیین می‌شوند، سپس `keyId` پاسخ فقط بین کلیدهای همان مجموعه جست‌وجو می‌شود. کلید هر محیط و محدودهٔ اعتماد مستقل است. انتقال اعتماد بین tenant، origin یا `SPRING` و `WORDPRESS` به تنظیم معتبر همان محدوده نیاز دارد. metadata تشخیصی WordPress و پاسخ Manifest نمی‌توانند URL یا کلید مورد اعتماد را عوض کنند.
- با سیاست اجباری، نبود verifier، کلید ناشناخته یا ابطال‌شده، نبود `integrity`، الگوریتم یا encoding نامعتبر و شکست اعتبارسنجی همگی خطای اعتبارسنجی هستند. کلاینت به حالت امن محلی ADR-004 می‌رود و قابلیت‌های حساس را فعال نمی‌کند. امضا و مواد کلید در telemetry ثبت نمی‌شوند. 029C باید نصب verifier را همراه الزام امضا کنترل کند، زیرا نسخهٔ موجود KMP وقتی verifier تزریق نشده باشد امضا را از نظر رمزنگاری بررسی نمی‌کند.
- اگر signer در محیط اجباری در دسترس نبود یا پیکربندی معتبر پیدا نشد، مسیر WordPress پاسخ `503` با کد عمومی `MANIFEST_SIGNING_UNAVAILABLE` و `Cache-Control: no-store` می‌دهد. پاسخ خطا قابلیت مؤثر یا ETag ندارد و جای پاسخ امضاشده را نمی‌گیرد.

## ETag و cache

- ETag به نمایش نهاییِ امضاشده تعلق دارد. producer برای پاسخ JSON همان بایت‌های پایدار پاسخ `200`، از جمله `integrity`، را مبنای ETag قرار می‌دهد. بدون تغییر نمایش در همان بازهٔ صدور، `If-None-Match` منطبق می‌تواند پاسخ `304` بدون body بگیرد. تغییر قابلیت، revision، بازهٔ صدور یا کلید فعال نمایش را عوض می‌کند و ETag قدیمی نباید `304` بگیرد. `Cache-Control: no-cache, max-age=0, must-revalidate` برای نمایش معتبر حفظ می‌شود.
- رکورد قابل استفادهٔ کلاینت فقط از `200` با امضای بررسی‌شده ثبت می‌شود. همراه داده، ETag، `keyId` و نسخهٔ مجموعهٔ اعتماد در namespace فعلی backend، tenant و origin نگه داشته شوند. عمر رکورد به کمینهٔ TTL محلی و `expiresAt` محدود است. `304` فقط رکورد متناظر با ETag همان درخواست و مجموعهٔ اعتماد فعلی را دوباره اعمال می‌کند و انقضا را جلو نمی‌برد. رکورد قبلیِ بدون نشان اعتبارسنجی از زمان اجرای سیاست اجباری معادل cache miss است.
- در قطع موقت شبکه، آخرین رکورد امضاشدهٔ معتبر و منقضی‌نشده در همان محدوده قابل استفاده است. خطای اعتبارسنجی پاسخ و تغییر مجموعهٔ اعتماد، رکورد ناسازگار و ETag آن را کنار می‌گذارند و به حالت امن می‌رسند. 029C باید این دو مسیر را جدا کند. [bootstrap و سیاست کش فعلی](../../core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/FeatureManifestBootstrapCoordinator.kt)

## راه‌اندازی، گردش و بازگشت

1. کلیدهای مستقل را ابتدا در محیط آزمایشی آماده کنید. کلید عمومی و `keyId` را از مسیر مورد اعتماد به بیلدهای آزمون بدهید و signer وردپرس را با همان جفت تنظیم کنید. پیش از اجرای اجباری، پاسخ امضاشده و سازگاری v1 را در هر سه میزبان با کلاینت واقعی بررسی کنید.
2. اجرای اجباری پس از آماده شدن signer و verifier هر هدف، با پیکربندی مورد اعتماد فعال می‌شود. پذیرش `029G` باید ترتیب فعال‌سازی، پاسخ معتبر و رد پاسخ نامعتبر را مستند کند. عرضهٔ production جدا از QA فاز ۰۳ است.
3. برای گردش عادی، ابتدا کلید عمومی جدید را در بیلد یا پیکربندی معتبر توزیع کنید، سپس signer سرور را به `keyId` جدید ببرید. نگهداری کلید قبلی فقط تا پایان بازهٔ از پیش مشخص سازگاری و انقضای آخرین پاسخ قبلی مجاز است. کلید ابطال‌شده از مجموعهٔ اعتماد حذف و cache متناظر با آن پاک می‌شود.
4. در بازگشت، تنها به signer و کلید قبلیِ مورد اعتماد و ابطال‌نشده برگردید. اگر چنین کلیدی در دسترس نیست، پاسخ 503 و حالت امن برقرار می‌ماند. پذیرش پاسخ فاقد امضا بخشی از بازگشت کلاینت اجباری نیست.

## مسیر هر پلتفرم

| محیط | مسیر پیاده‌سازی و محیط آزمون |
| --- | --- |
| PHP / WordPress | Sodium برای امضای detached. 029B وجود extension را در محیط بیلد/استقرار و HTTP هر سه میزبان را با fixture بررسی می‌کند. [PHP Sodium](https://www.php.net/manual/en/function.sodium-crypto-sign-detached.php) |
| Desktop / JVM | `KeyFactory` و `Signature` با `Ed25519` و قالب استاندارد SPKI برای ورود کلید عمومی. fixture این کارت روی JDK 17 اجرا شده و 029D ورودی بیلد واقعی Desktop را می‌آزماید. [Java Security](https://docs.oracle.com/en/java/javase/17/docs/specs/security/standard-names.html) |
| Android | مسیر Tink Android برای حداقل API 24. API بومی `Signature` الگوریتم Ed25519 را از API 33 فهرست می‌کند. 029D باید سازگاری adapter انتخاب‌شده را با APK و شبیه‌ساز حداقل نسخه و یک نسخهٔ جدیدتر ثابت کند. [Tink Android](https://developers.google.com/tink/setup/java) · [Ed25519 در Tink](https://developers.google.com/tink/supported-key-types) · [جدول Android Signature](https://developer.android.com/reference/java/security/Signature) |
| Web / PWA | Web Crypto `SubtleCrypto.verify` روی secure context و با کلید عمومی raw. نتیجه Promise است، بنابراین 029C باید مسیر suspend اعتبارسنجی را برای 029E آماده کند. پشتیبانی Ed25519 روی مرورگرهای مورد پشتیبانی و رفتار reload و Service Worker در 029E آزموده می‌شوند. [Web Crypto verify](https://developer.mozilla.org/en-US/docs/Web/API/SubtleCrypto/verify) |
| iOS | adapter Swift با CryptoKit `Curve25519.Signing.PublicKey` و بررسی امضا در ورودی native. 029F به macOS/Xcode و شبیه‌ساز نیاز دارد. [Apple CryptoKit](https://developer.apple.com/documentation/cryptokit/curve25519/signing/publickey) |

[fixture مشترک](../evidence/P03-MANIFEST-CODE-029A/manifest-signing-v1.json) · [روش بازتولید و نتیجه](../evidence/P03-MANIFEST-CODE-029A/summary.md)

</div>
