# وضعیت گیت سرویس Customer Migration

گیت جاری `NOT_EVALUATED` است. Overlay روی schema جدید در Bridge-only و co-install دوباره پاس شد و denylist در خود محتوای خروجی بررسی شد. [Overlay](../P07-MIGRATION-DATA-020/overlay-recheck.md) · [Denylist](../P07-MIGRATION-SEC-022/denylist-recheck.md)

پیش از رأی، Gate A باید بسته شود و مسیر Theme-only برای سرویس Migration تعیین شود. سپس روی دو محیط یک‌بارمصرف، reviewer مجاز export، اعمال delta، بازیابی، رضایت/مجوز engagement و تصمیم اقتصادی را به همراه نسخه و SHA بسته‌ها ثبت کند. آزمون‌های این اجرا از دادهٔ مصنوعی استفاده کردند. هیچ engagement واقعی برای این گیت ثبت نشده است. [وضعیت Gate A](../P07-SEED-GATE-026/recheck-current.md)
