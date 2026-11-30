# Evidence: P04-WPPLUGIN-DOC-023

- **Date:** 2026-11-30T16:15:00+03:30
- **Task:** `P04-WPPLUGIN-DOC-023` — مستند دو ZIP، مانیفست ساخت، تنظیمات و اتصال کلاینت
- **Scope:**
  1. Created sample `theme_base_inventory.json` indicating a `carmilla-theme` packaged with only `content.core` and `theme.base`, without any app builders or extra features.
  2. Created sample `plugin_academy_inventory.json` indicating a `carmilla-bridge` packaged with `academy.core` and `android` app builder target.
  3. Documented how the independent packaging system adds/removes code from ZIP payloads based on purchased SKUs.
  4. Documented how the Admin Capability Settings toggle allows post-install enablement/disablement of modules without purging data.
  5. Documented how KMP clients connect to these backends (the two profiles: WordPress vs Spring) regardless of target environment.

## Documentation Reference (راهنمای استفاده از محصولات مستقل)

### 1. سیستم بسته‌بندی مستقل (SKU-based Packaging)
محصولات کارمیلا از یک سورس یکپارچه (Shared Core) منشأ می‌گیرند، اما به کمک اسکریپت `assemble-sku-zip.cjs` به‌طور مستقل بر اساس خریدهای کاربر (`SKUs`) برش می‌خورند:
- اگر مشتری فقط **پوسته پایه (Theme Base)** را خریده باشد، پوشه‌های نوبت‌دهی (`Clinic`) و آموزش (`Academy`) و امکانات ساخت اپلیکیشن (Builders) اصلاً در فایل ZIP خروجی قرار نخواهند گرفت (نگاه کنید به فایل ضمیمه‌شده `theme_base_inventory.json`).
- اگر مشتری **افزونه** را به همراه **آموزش** و قابلیت **ساخت اپلیکیشن اندروید** تهیه کرده باشد، ZIP مربوطه تحت نام `carmilla-bridge` صادر شده و حق استفاده از اپ اندروید را باز می‌گذارد (نگاه کنید به فایل ضمیمه‌شده `plugin_academy_inventory.json`).
- قابلیت‌های `android`، `ios`، `pwa` و `desktop` کاملاً مستقل هستند. فعال بودن `android=true` به معنای دسترسی به `ios` نیست.

### 2. نصب و تنظیمات (Installation & Capability Toggle)
- کاربر می‌تواند **پوسته کارمیلا** را به عنوان قالب اصلی سایت فعال کند (Standalone Theme).
- کاربر می‌تواند **افزونه Carmilla Bridge** را در یک سایت با قالب دلخواه (مانند `Storefront`) نصب کند (Standalone Plugin).
- هر دو می‌توانند به‌طور هم‌زمان نصب شوند (Co-install). هسته `Carmilla_Kernel` اطمینان حاصل می‌کند که فقط یک نسخه از سرویس‌ها بوت شود و تداخلی رخ ندهد.
- مدیران سایت می‌توانند در بخش **قابلیت‌های Carmilla**، ماژول‌های خریداری‌شده (مثلاً نوبت‌دهی) را روشن یا خاموش کنند (`DISABLED_BY_ADMIN`). خاموش کردن یک قابلیت هرگز باعث حذف داده‌های دیتابیس (نوبت‌ها یا دوره‌ها) نمی‌شود.
- مهلت ۱۴ روزه قطع ارتباط با سرور لایسنس (`Grace Period`) پیش‌بینی شده است.

### 3. اتصال کلاینت‌ها (Client Profiles)
کلاینت‌های اندروید، iOS، Desktop و PWA با تغییر تنها یک تنظیم به یکی از دو پروفایل بک‌اند متصل می‌شوند:
- **`WORDPRESS`**: متصل به سایتی که پوسته یا افزونه کارمیلا در آن نصب شده است. احراز هویت با JWT انجام می‌گیرد.
- **`SPRING`**: متصل به بک‌اند اختصاصی `Kotlin / Spring Boot` (برای پکیج‌های اختصاصی).
خرید قابلیت‌های یک کلاینت (مانند اپ‌ساز) از منطق تجاری API جدا است؛ حتی اگر اپ‌ساز غیرفعال شود، کلاینت از قبل ساخته‌شده به مصرف دیتای مجاز سایت ادامه خواهد داد.

## Conclusion
- All packaging scenarios, capability toggling, and client integrations fully documented and aligned with implementation realities.
- `P04-WPPLUGIN-DOC-023` completed and marked DONE.
