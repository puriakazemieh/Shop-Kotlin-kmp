# وضعیت ماتریس Seed و Customer Migration

در schema `1.0.5` رجیستری با HTTP واقعی و تغییر میزبان بررسی شد. import و rollback جداگانه ۱۰/۱۰ و ۱۰/۱۰ پاس شدند. صادرات Overlay و Denylist هم روی خروجی‌های واقعی بررسی شدند. [رجیستری](../P07-SEED-DATA-003/seed-identity-recheck.md) · [Overlay](../P07-MIGRATION-DATA-020/overlay-recheck.md) · [Denylist](../P07-MIGRATION-SEC-022/denylist-recheck.md)

ماتریس پذیرش کامل هنوز `BLOCKED` است. فرمان‌های Customer Migration از Bridge می‌آیند. پذیرش Theme-only به تعریف دقیق مسیر مجاز سرویس Migration نیاز دارد. اسناد قدیمی گزارش اجرای ۳ میزبان × ۳ SKU برای هر دو suite را ندارند.

ترتیب پیشنهادی برای کار باقی‌مانده:

1. **M — ماتریس Seed**. ZIPهای base، تک‌قابلیت و ترکیبی با fingerprint تهیه شوند. روی Theme-only، Bridge-only و co-install، اجرای خشک، اعمال، ادامه، تکرار، rollback، خاموشی و تغییر میزبان با شمارش و hash دادهٔ مصنوعی ثبت شوند.
2. **M — ماتریس Customer Migration**. پس از تعیین مسیر Theme-only توسط مالک محصول، صادرات، delta و بازیابی را برای مسیرهای مجاز با manifest و hash بسته‌ها اجرا کنید. حالت‌های فاقد مجوز با رد شدن صریح و حفظ داده بررسی شوند. گیت سرویس فقط این suite را مصرف کند.

نتایج رگرسیون فعلی شواهد جزئی‌اند و برای رأی گیت استفاده می‌شوند پس از آنکه ماتریس مورد نیاز تکمیل شود.
