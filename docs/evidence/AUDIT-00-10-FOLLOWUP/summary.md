# بازآزمایی فازهای ۰۰ تا ۱۰، ۳۰ دسامبر ۲۰۲۶

مبنای شروع ea14f5c8 و نسخهٔ آزمون نهایی cb8aefc1 روی macOS arm64. طبق [ممیزی قبلی](../AUDIT-00-10-FINAL/summary.md) ۳۹ کارت محصول باز بود. مقایسه شناسه‌ها نشان داد هفت کارت Elementor و P08-QA-AUTO-015F با شواهد جدید بسته شدند. از ۵۴۳ کارت، ۵۱۲ مورد DONE و [۳۱ کارت باز](open.md) شامل ۱۷ BLOCKED و ۱۴ AWAITING_MANUAL_QA هستند. در این بازه کارت محصول READY یا TODO باقی نماند. گیت [Plugin Check](../AUDIT-P04-POLICY/summary.md) یک مانع مستقل در صف ممیزی است.

## بررسی وضعیت و محدودیت‌ها

از ریشه مخزن python3 docs/evidence/AUDIT-00-10-INDEX/check.py را اجرا کنید. [گزارش](results.txt) وضعیت کارت‌ها و چک‌باکس‌های شناسه‌دار را کنترل می‌کند. هفت شاهد جایگزین با شرح ممیزی قبلی ثابت مانده‌اند. سه وابستگی باز روی P08-PWA-CODE-012، P09-QA-MANUAL-003 و P10-WPTHEME-DOC-004 سابقهٔ پذیرش قبلی را به تأیید این نسخه تبدیل نمی‌کنند. بازبینی ۵۴۳ ردیف معادل اجرای مجدد تمام سناریوهای تاریخی نیست.

| دامنه | آزمون و نتیجه |
|---|---|
| وردپرس | [۴۲ تست بسته و ۱۹۲ کنترل نصب](../AUDIT-P04-ZIP/summary.md)، [ویجت‌های Free](../AUDIT-P04-WIDGETS/summary.md) و [ارتقای رجیستری](../AUDIT-P07-PREPARE/summary.md) موفق. Pro و [کنترل ویرایشگر](../P04-ELEMENTOR-QA-012/summary.md) بازند. |
| پرداخت | [DigiPay](../P05-PAYMENT-GATE-025/summary.md)، [SnappPay](../P05-PAYMENT-GATE-026/summary.md)، [SEP](../P05-PAYMENT-GATE-027/summary.md) با ارتباط شبیه‌سازی‌شده بررسی شدند. قرارداد و تراکنش رسمی آزمایشی تأیید نشده‌اند. |
| وب | [وابستگی AndroidX](../AUDIT-WEB-ANDROIDX/summary.md)، [روش ساخت](../AUDIT-WEB-DIST/summary.md)، [کنترل دسترسی](../P08-QA-AUTO-015F/summary.md)، [بازگشت نسخه](../AUDIT-P08-UPDATE/summary.md) و [REST وردپرس](../AUDIT-P08-WP-MANIFEST/summary.md). در [Spring](../AUDIT-P08-SPRING-BOOT/summary.md) نمایه academy و پاسخ مصنوعی استفاده شد. [Push](../P08-PWA-CODE-011/summary.md) سرویس واقعی نداشت. |
| رگرسیون | [دو اجرای محلی](../P09-QA-AUTO-002/summary.md) هر بار ۳۲ قبولی، ۴ مورد staging اجرا نشده و بدون flaky. در بازبینی GET فهرست عمومی Actions دوازده گردش‌کار برگشت. درخواست runs برای pwa-regression.yml کد ۴۰۴ گرفت و هیچ شاخهٔ ریموت محلی حاوی 55e579fc نبود. دو گزارش میزبانی‌شده در دسترس نبودند. |
| عرضه | [بازیابی محلی](../P10-BUSINESS-OPS-008/summary.md)، [تمرین تیکت](../P10-BUSINESS-OPS-010/summary.md) و [مقایسه دو ساخت](../P10-CI-OPS-009/results.txt) موفق بودند. فایل هش فعلی برای سورس بسته‌های 648822dd است. مجوز عرضه، داده واقعی چهار هفته، HTTPS محیط مقصد، صفحه‌خوان و تایید نامزد انتشار بازند. |

## بازتولید مرورگر

پس از ساخت، سرور محلی را طبق AUDIT-WEB-DIST روی پورت 18771 بالا بیاورید. با CHROME_CHANNEL=chrome و node، به‌ترتیب check-icons.cjs و install.cjs از P08-PWA-CODE-004، smoke.cjs از AUDIT-WEB-DIST، real-guards.cjs از P08-QA-AUTO-015F، key-test.cjs از AUDIT-P10-NAV-A11Y، profiles.cjs از AUDIT-P08-SPRING-BOOT و root-offline.cjs و update-check.cjs از AUDIT-P08-OFFLINE-ROOT و AUDIT-P08-UPDATE را اجرا کنید. روی WordPress محلی 18840 نیز همان توزیع را زیر /pwa/ قرار دهید و subdirectory.cjs از AUDIT-P08-WP-MANIFEST را با تغییر وضعیت میزبان‌ها تکرار کنید.

[خروجی نهایی](browser.txt) روی Chrome 159 از توزیع production. ساخت کامل ۱۶ دقیقه و ۸ ثانیه، ۳۹۵ اقدام، ۶۲ اجرا و ۳۳۳ به‌روز. چهار هشدار webpack شامل دو ماژول اختیاری os و path از Okio با fallback مرورگر و دو هشدار اندازهٔ asset و entrypoint بود. JS اصلی ۱۰٫۶ و WASM حدود ۸٫۲۴ MiB بود. هر سه اجرای install برای دو نمایه، چهار بررسی دسترسی، کیبورد، آفلاین، ارتقا و بازگشت موفق بودند. ترتیب سه نصب وردپرس قالب، افزونه و سپس هر دو بود. هر شش پاسخ manifest کد ۲۰۰ داشتند. آزمون مجزای push-cdp.cjs در waitForFunction به محدودیت CSP خورد و جدا پیگیری می‌شود.

نسخه محلی .artifacts/web/Carmilla-web-cb8aefc1.zip بدون نقشه‌های سورس و پوشهٔ پیکربندی webpack تهیه شد. هر ۶۳ فایل پس از unzip -t با فایل متناظر توزیع یکسان بود. SHA-256 آرشیو f0c85c5f12200610fd765c03085a7efaa82b5cef011214d6094911b1985e2232 است. این آرشیو برای بررسی محلی است.

[بازآزمایی CSP و اعلان](../AUDIT-P08-CDP/summary.md) روی همان توزیع در پنج اجرا موفق شد.
