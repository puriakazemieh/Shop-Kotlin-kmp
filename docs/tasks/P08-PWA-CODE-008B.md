# P08-PWA-CODE-008B — پاک‌سازی محدود کش در خروج و انقضای نشست

- Status: TODO
- Size: M
- Depends on: P08-PWA-CODE-008A, P08-PWA-CODE-005
- Blocks: P08-PWA-CODE-008C
- Scope: خروج و expiry به Worker همان نصب پیام بدهند و پاسخ پایان پاک‌سازی خصوصی را بررسی کنند. سیاست کش دادهٔ عمومی و ثبت‌نام Worker در همین حدود حفظ شود.
- Acceptance: در دو scope هم‌مبدأ، marker خصوصی نصب جاری پس از logout و همچنین expiry از بین برود. shell و کش عمومی و کش scope دیگر حفظ شوند. نبود Worker به حذف کش همسایه یا نمایش دادهٔ خصوصی منجر نشود.
- Evidence: `docs/evidence/P08-PWA-CODE-008B/` شامل خروجی مرورگر، فهرست redacted Cache Storage قبل و بعد و fingerprint Worker.
