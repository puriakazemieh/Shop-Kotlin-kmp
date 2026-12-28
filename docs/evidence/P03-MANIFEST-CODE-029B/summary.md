<div dir="rtl" align="right">

# پذیرش انتشار Manifest امضاشده در WordPress

۲۸ دسامبر ۲۰۲۶، آزمون‌گر Codex، شاخهٔ `feature` و کامیت مبنا `1a2c02a8`. پیش‌نیاز `029A` در صف `DONE` بود و `029B` تنها کارت `READY` شد. نتیجهٔ نهایی `DONE` است.

## پیاده‌سازی

مسیر مشترک `/wp-json/carmilla/v1/client-manifest` پس از تعریف `CARMILLA_MANIFEST_SIGNERS`، رکورد blog ID را با tenant و origin سایت تطبیق می‌دهد. سپس payload کامل v1 را با کلید محلی و Sodium امضا می‌کند. فایل کلید از بیرون ریشهٔ وب خوانده می‌شود و در صورت خطا، پاسخ `503 MANIFEST_SIGNING_UNAVAILABLE` با `no-store` و بدون ETag یا اطلاعات قابلیت‌ها برمی‌گردد. سایت‌هایی که ورودی امضا را تعریف نکرده‌اند، در مرحلهٔ پیش از فعال‌سازی همان پاسخ v1 قبلی را دریافت می‌کنند.

ETag روی بایت‌های JSON نهایی شامل امضا محاسبه می‌شود و همان بایت‌ها از REST به کلاینت می‌رسند. پاسخ امضاشده یک نمایش کامل JSON است. پارامترهای تغییر نمایش مانند `_fields` از مسیر امضاشده رد می‌شوند. [امضاکننده](../../../wordpress/packages/carmilla-core/inc/Rest/ManifestSigner.php) · [endpoint مشترک](../../../wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php) · [قرارداد 029A](../../contracts/FEATURE_MANIFEST_SIGNING_V1_FA.md)

نمونهٔ ساختار پیکربندی آزمایشی در `wp-config.php` با blog ID برابر ۱

```php
define( 'CARMILLA_MANIFEST_SIGNERS', [
    1 => [
        'tenantId' => 'fixture-wp-029b',
        'origin' => 'https://wp.fixture.test',
        'keyId' => 'fixture-v1',
        'secretKeyFile' => '/run/secrets/carmilla/fixture-v1.key',
    ],
] );
```

فایل را secret store در اختیار فرایند PHP می‌گذارد. برای بازگشت از تغییر، تنظیم و نسخهٔ قبلی را طبق ترتیب 029A برگردانید. کلاینتی که امضا را اجباری کرده است باید فقط با signer قبلیِ مورد اعتماد یا در حالت امن ادامه دهد.

## HTTP واقعی

در اجرای پایه روی ZIPهای قبل از پیاده‌سازی، هر سه میزبان با تعریف signer HTTP `200` دادند اما پاسخ‌ها `integrity` نداشتند. همان ماتریس پس از اصلاح با WordPress ‏`6.4.3`، PHP ‏`8.1.27`، Sodium ‏`1.0.18`، WooCommerce ‏`8.9.3` و MariaDB ‏`10.6.28` اجرا شد. پوسته و افزونه هر دو از ZIP واقعی نصب شدند. تنها کلیدهای عمومی آزمایشی و نمونه‌های عمومی پاسخ در ماتریس ثبت شدند. [خط مبنا با exit 1](http-before.json) · [نتیجهٔ نهایی با exit 0](http-after.json)

| سناریو | Theme-only | Plugin-only | Co-install |
| --- | --- | --- | --- |
| سازگاری پیش از فعال‌سازی | `200` با پاسخ v1 قبلی | `200` | `200` |
| پاسخ امضاشده | `200`، امضا معتبر و ETag برابر SHA-256 بایت‌های دریافت‌شده | همان | همان |
| بازآزمایی شرطی | `304` بدون body با ETag فعال، پیش و پس از گردش کلید | همان | همان |
| خاموشی قابلیت | `200`، امضای معتبر، `commerce.core=false` و ETag تازه | همان | همان |
| گردش کلید | `200`، `keyId` تازه، امضای معتبر با کلید عمومی جدید و ETag تازه | همان | همان |
| درخواست payload ناقص | `400` و بدون ETag | همان | همان |
| کلید غایب یا نامعتبر، origin یا tenant ناهماهنگ | هر چهار حالت `503`، بدون ETag و بدون قابلیت‌ها | همان | همان |

در مجموع **۳۳ از ۳۳** بررسی HTTP پاس شد. امضای ۹ پاسخ `200` با verifier استاندارد Node و کلیدهای عمومی آزمایشی بررسی شد. هشت تطبیق canonical شامل هفت پاسخ fixture مشترک 029A و یک نمونهٔ encoding پاس شدند. lint، تست projection v1، smoke کنترل دسترسی ۵/۵ و Plugin Check نسخهٔ `2.1.0` روی ZIP افزونه نیز موفق بودند. [خروجی PHP](php-after.txt) · [نتیجهٔ گیت Plugin Check](plugin-check-baseline.txt)

GitNexus متد endpoint را با قطعیت تفکیک نکرد و برای کلاس مشترک REST ریسک `CRITICAL` گزارش داد. ثبت endpoint در REST مشترک و واگذاری مسیر سازگاری Bridge به همان متد در سورس بررسی شد. گارد دسترسی و سایر routeها خارج از تغییر هستند. گیت Plugin Check بدون تغییر سیاست یا استثنا پاس شد.

## بازتولید

از ریشهٔ مخزن `D:/Android/AndroidStudioProjects/kmp-shop` اجرا کنید. آزمون از همان ZIP محلی WooCommerce کارت ۰۲۷ استفاده می‌کند.

```powershell
wsl -d Ubuntu --cd /mnt/d/Android/AndroidStudioProjects/kmp-shop bash -ec 'bash wordpress/build-bridge-zip.sh /mnt/d/Android/AndroidStudioProjects/kmp-shop/.artifacts/P03-MANIFEST-CODE-029B/packed-bridge.zip; bash wordpress/build-theme-zip.sh /mnt/d/Android/AndroidStudioProjects/kmp-shop/.artifacts/P03-MANIFEST-CODE-029B/packed-theme.zip'
node docs/evidence/P03-MANIFEST-CODE-029B/verify-live.cjs .artifacts/P03-MANIFEST-CODE-029B
docker run --pull never --rm --network none -v "${PWD}:/app:ro" -w /app php:8.1-cli php docs/evidence/P03-MANIFEST-CODE-029B/verify-canonical.php
```

بسته‌های مبنا را می‌توان با همان دو دستور در checkout مستقلِ کامیت `1a2c02a8` ساخت و اسکریپت HTTP را با مسیر آن‌ها و `--baseline` اجرا کرد. اثر انگشت ZIPها در JSON هر اجرا ثبت شده است. کانتینرهای همان آزمون پس از پایان حذف شدند. اجرای سیاست اجباری در کلاینت و پذیرش انتها‌به‌انتها در کارت‌های بعدی انجام می‌شود.

</div>
