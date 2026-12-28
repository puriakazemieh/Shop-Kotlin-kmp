# P08-PWA-CODE-008C — پذیرش خروج و انقضا با دو نشست Web/PWA

- Status: TODO
- Size: S
- Depends on: P08-PWA-CODE-008B
- Blocks: P08-PWA-CODE-008
- Scope: اجرای UI، HTTP و Service Worker روی دو tenant مصنوعی در دو scope یک origin. در هر نصب با حساب مصنوعی وارد شو. logout و expiry را جداگانه در نصب اول اجرا کن و مرورگر را offline کن.
- Acceptance: profile یا صفحهٔ خصوصی tenant خارج‌شده در offline و refresh نمایش داده نشود. نشست مستقل در نصب دوم باقی بماند و پس از اتصال دوباره همچنان endpoint خصوصی خودش را بخواند. شواهد هر دو مسیر به اثر انگشت بیلد متصل باشند.
- Evidence: `docs/evidence/P08-PWA-CODE-008C/` شامل زمان، build، نسخهٔ مرورگر و مشاهدات جداگانهٔ UI، HTTP و Cache Storage با دادهٔ مصنوعی.
