# P04-WORDPRESS-CODE-051A — هستهٔ مشترک نشست مرورگر

- Status: READY
- Size: M
- Depends on: P04-FEATURE-CODE-050
- Blocks: P04-WORDPRESS-CODE-051B
- Scope: استخراج بخش مشترک ذخیره و مدیریت نشست مرورگر از Bridge با حفظ schema، نسخهٔ ارتقا و رفتار نصب‌های موجود. ثبت endpoint و عملیات حساب مستقل در مرحلهٔ بعد می‌آیند. راه‌انداز Bridge باید تا مرحلهٔ بعد از همین API مشترک استفاده کند.
- Acceptance: Bridge-only و co-install روی fixture پیش از ارتقا نشست موجود را معتبرسازی، ابطال و بازیابی کنند. هر درخواست یک مسیر اجرا داشته باشد. سیاست origin، کوکی و revocation حفظ شوند. Plugin Check، WPCS و استثناهای مربوط به مسیرهای انتقال‌یافته بررسی شوند.
- Evidence: `docs/evidence/P04-WORDPRESS-CODE-051A/` شامل fingerprint بسته، آزمون ارتقا در WordPress و مشاهدهٔ رفتاری قبل و بعد؛ [یافتهٔ بازآزمایی](../evidence/P04-WORDPRESS-CODE-051/authenticated-cart-blocker.md).
