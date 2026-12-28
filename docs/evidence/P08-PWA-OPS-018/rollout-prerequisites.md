# وضعیت تمرین rollout و rollback PWA

منطق جداسازی کش و تغییر revision در Chrome واقعی روی workerهای ساخته‌شده، در یک origin آزمایشی پاس شد. [آزمون کارکرد worker](../P08-PWA-CODE-005/cache-isolation.md)

پذیرش عملیاتی `BLOCKED` است. نامزد انتشار با پروفایل immutable و آزمون نشست جاری هنوز آماده نیست. محیط staging مجاز و نسخهٔ قابل بازگشت با هویت و fingerprint متناظر در این اجرا مشخص نشده‌اند. سابقهٔ Runbook و آزمون loopback جای smoke یا rollback در میزبان staging را پر نمی‌کنند. [مانع پروفایل ساخت](../P08-PWA-CODE-003/trusted-profile-blocker.md) · [مانع خروج از نشست](../P08-PWA-CODE-008/logout-recheck.md)

پس از رفع پیش‌نیاز، در staging مجاز نسخهٔ قبلی و نامزد مشخص را با SKU، backend و SHA بسته ثبت کنید. در Chrome DevTools روی همان origin، worker و revision اولیه را بررسی کنید. نامزد را deploy کنید، بارگذاری، deep link و رفتار آفلاین را چک کنید، فایل‌های نسخهٔ قبلی را برگردانید و دوباره همان مسیرها و fingerprint پاسخ‌های HTTP را ثبت کنید. آزمون در تولید در محدودهٔ این بازآزمایی نبود.
