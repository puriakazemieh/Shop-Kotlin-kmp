# P04-ELEMENTOR-CODE-006 — مگامنو

- Status: BLOCKED
- Size: M حداکثر؛ اگر بزرگ‌تر یا مبهم شد پیش از اجرا تفکیک و متوقف شود.
- Owner: AI
- Depends on: P04-ELEMENTOR-CODE-003, P04-WPTHEME-CODE-025
- آزمون مستقل fallback مجاز است. پذیرش ترکیب Pro نیازمند تکمیل کارت قبلی است.
- منبع: [برنامه Elementor](../ELEMENTOR_INTEGRATION_PLAN_FA.md) و قرارداد فعال محصولات مستقل.

## محدوده و خروجی

سازگاری Menu و nested elements در نسخه، مجوز و feature flag قابل پشتیبانی؛ آزمون لمس، صفحه‌کلید، RTL و fallback.

## پیش‌نیاز و معیار پذیرش

- فقط پس از READY و DONE واقعی وابستگی‌ها اجرا شود. قابلیت‌های دامنه علاوه بر وابستگی صف به سرویس و entitlement آماده همان دامنه نیاز دارند؛ در فقدان آن متوقف بماند.
- Theme تنها، Plugin تنها و نصب هم‌زمان طبق قرارداد مستقل بررسی شود؛ در صورت عدم کاربرد برای هر ترکیب، دلیل ثبت شود. حق بسته، entitlement و toggle مستقل باشند.
- سناریوی مشخص این کارت با داده ساختگی و نسخه‌های دقیق در editor و frontend واقعی اجرا و نتیجه و خطاها ثبت شود؛ unit test به تنهایی کافی نیست. برای ADR/کشف به جای اجرا، خروجی مستند با منابع و معیار آزمون ارائه شود.
- امنیت، دسترسی نقش، escaping، محرمانگی، RTL و رفتار نبود وابستگی بررسی شود. داده مشتری، secret و PII/PHI در شواهد قرار نگیرد.
- منابع مجاز محدود به کد قابلیت مربوط در wordpress/packages/carmilla-core، adapter همان قابلیت در wordpress/carmilla-theme و wordpress/carmilla-bridge، آزمون و اسناد مرتبط است. عملیات production، حذف داده و توزیع Elementor Pro ممنوع است.
- Evidence در docs/evidence/P04-ELEMENTOR-CODE-006/ شامل نسخه‌ها، محیط، دستور/گام، نتیجه واقعی، محدودیت و rollback؛ نبود محیط یا مجوز معتبر مانع پذیرش سناریوی مربوط است.

## Completion record

- [نتیجه و مانع اجرای کامل](../evidence/P04-ELEMENTOR-CODE-006/summary.md)
- ۲۰۲۷/۰۱/۰۱ · [آزمون مجدد Pro 3.7.2 و محدودیت نسخه](../evidence/P04-ELEMENTOR-CODE-006/summary.md)
- Final status: BLOCKED
