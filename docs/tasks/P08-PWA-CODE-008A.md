# P08-PWA-CODE-008A — هویت دادهٔ خصوصی و پیام خروج مرورگر

- Status: TODO
- Size: M
- Depends on: P08-PWA-CODE-003, P08-PWA-CODE-007
- Blocks: P08-PWA-CODE-008B
- Scope: کلیدهای profile مرورگر و پیام خروج بین تب‌ها به هویت BuildSpec و scope نصب محدود شوند. profile قدیمی بدون هویت به tenant جدید نسبت داده نشود. پاک‌سازی Worker و آزمون کامل حساب مستقل در کارت‌های بعدی انجام می‌شود.
- Acceptance: دو نصب Web/PWA هم‌مبدأ در scope مستقل دادهٔ خصوصی یکدیگر را نخوانند. logout و expiry فقط پیام خالی از credential برای تب‌های همان نصب ارسال کنند. پاک کردن علامت‌های قدیمی به preference عمومی و دادهٔ نسخهٔ جدید آسیب نزند. رفتار ذخیره‌سازی Android حفظ شود.
- Evidence: `docs/evidence/P08-PWA-CODE-008A/` شامل fingerprint بیلد، آزمون Chrome و مقایسهٔ کلیدها با دادهٔ مصنوعی؛ [خط مبنا](../evidence/P08-PWA-CODE-008/logout-recheck.md).
