# P07-SEED-CODE-031B — انطباق سیاست ورود Seed با قابلیت مؤثر

- Status: TODO
- Size: M
- Depends on: P07-SEED-CODE-031A
- Blocks: P07-QA-AUTO-023A
- Scope: تصمیم قابلیت و وابستگی هر chunk در `Carmilla_Importer`. وضعیت را از قابلیت مؤثر استفاده کن و سازگاری شناسه‌های موجود Seed را اثبات کن. خواندن داده و مجوز import موجود را حفظ کن. تغییر Customer Migration، قرارداد Manifest و بسته‌بندی خارج از این کارت‌اند.
- Acceptance: روی ZIPهای `base`، `single` و `combined` در هر سه حالت وردپرس، شناسهٔ قدیمی مجاز و شناسهٔ canonical مجاز وارد شوند. قابلیت و وابستگی غیرفعال، قابلیت خارج از سقف و شناسهٔ ناشناخته پذیرفته نشوند. خاموشی قابلیت دادهٔ واردشده را حذف نکند. مرزهای Plugin Check و تصمیم استثنای مرتبط بررسی شوند.
- Evidence: `docs/evidence/P07-SEED-CODE-031B/` شامل WordPress واقعی، شمارش داده، dry-run/اعمال و بازبینی Plugin Check. اجرای کامل resume/rollback در کارت ماتریس `P07-QA-AUTO-023A` پذیرش می‌شود.
