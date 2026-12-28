# P06-MESSAGE-CODE-011A — مهاجرت payload صف از args به ذخیره‌سازی محدود

- Status: READY
- Size: M
- Depends on: P06-MESSAGE-CODE-010
- Blocks: P06-MESSAGE-CODE-011B
- Scope: payload گیرنده و متن در args قابل‌مشاهدهٔ Action Scheduler قرار نگیرد. شناسهٔ مات و محدود به سایت جایگزین شود و دسترسی، پاک‌سازی و گزارش redacted بررسی شوند. سیاست انتخاب‌شده با اختیار تفویضی، حفظ job در انتظار و انتقال آن با همان کلید dedupe است. مسیر قدیمی فقط پس از ثبت امن payload و تأیید جایگزینی غیرفعال شود. زمان‌بندی مجدد در کارت بعدی است.
- Acceptance: ارتقا روی snapshot مصنوعی و retry مهاجرت پس از شکست، job قدیمی را بدون ارسال دوگانه یا حذف ناخواسته منتقل کند. payload پس از اتمام مصرف یا پایان مهلت مشخص‌شدهٔ job پاک شود. هیچ مقدار خصوصی در args، لاگ یا Evidence ثبت نشود. مسیر rollback یا بازیابی و بررسی Plugin Check مستند شوند.
- Evidence: `docs/evidence/P06-MESSAGE-CODE-011A/` شامل fixture WordPress، شمارش job، مشاهدهٔ redacted دیتابیس و فرمان‌های مهاجرت؛ [خط مبنای صف](../evidence/P06-MESSAGE-CODE-011/queue-recheck.md).
