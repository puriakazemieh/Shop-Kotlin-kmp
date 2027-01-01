# P04-ELEMENTOR-CODE-004 — مکان‌های هدر و فوتر

- Status: DONE
- Size: M حداکثر؛ اگر بزرگ‌تر یا مبهم شد پیش از اجرا تفکیک و متوقف شود.
- Owner: AI
- Depends on: P04-ELEMENTOR-CODE-003, P04-WPTHEME-CODE-025
- منبع: [برنامه Elementor](../ELEMENTOR_INTEGRATION_PLAN_FA.md) و قرارداد فعال محصولات مستقل.

## محدوده و خروجی

سازگاری Theme locations رسمی، conditions و fallback پوسته؛ آزمون Canvas و Full Width و نبود Pro یا template؛ بدون تصاحب قالب ثالث.

## پیش‌نیاز و معیار پذیرش

- فقط پس از READY و DONE واقعی وابستگی‌ها اجرا شود. قابلیت‌های دامنه علاوه بر وابستگی صف به سرویس و entitlement آماده همان دامنه نیاز دارند؛ در فقدان آن متوقف بماند.
- Theme تنها، Plugin تنها و نصب هم‌زمان طبق قرارداد مستقل بررسی شود؛ در صورت عدم کاربرد برای هر ترکیب، دلیل ثبت شود. حق بسته، entitlement و toggle مستقل باشند.
- سناریوی مشخص این کارت با داده ساختگی و نسخه‌های دقیق در editor و frontend واقعی اجرا و نتیجه و خطاها ثبت شود؛ unit test به تنهایی کافی نیست. برای ADR/کشف به جای اجرا، خروجی مستند با منابع و معیار آزمون ارائه شود.
- امنیت، دسترسی نقش، escaping، محرمانگی، RTL و رفتار نبود وابستگی بررسی شود. داده مشتری، secret و PII/PHI در شواهد قرار نگیرد.
- منابع مجاز محدود به کد قابلیت مربوط در wordpress/packages/carmilla-core، adapter همان قابلیت در wordpress/carmilla-theme و wordpress/carmilla-bridge، آزمون و اسناد مرتبط است. عملیات production، حذف داده و توزیع Elementor Pro ممنوع است.
- Evidence در docs/evidence/P04-ELEMENTOR-CODE-004/ شامل نسخه‌ها، محیط، دستور/گام، نتیجه واقعی، محدودیت و rollback؛ نبود محیط یا مجوز معتبر مانع پذیرش سناریوی مربوط است.

## Completion record

- [نتیجه و مانع اجرای کامل](../evidence/P04-ELEMENTOR-CODE-004/summary.md)
- ۲۰۲۷/۰۱/۰۱ · [آزمون محلی نسخه ارسالی ۳.۷.۲](../evidence/P04-ELEMENTOR-CODE-004/summary.md#pro372) با مجوز تست مالک. تأیید نسخه‌های دیگر یا عرضه تجاری خارج از این نتیجه است.
- Final status: DONE
