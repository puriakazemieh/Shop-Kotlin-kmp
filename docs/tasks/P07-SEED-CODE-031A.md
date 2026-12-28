# P07-SEED-CODE-031A — سقف بسته و قابلیت فیزیکی در Manifest وردپرس

- Status: READY
- Size: M
- Depends on: P07-SEED-DATA-003, P07-SEED-CODE-007
- Blocks: P07-SEED-CODE-031B
- Scope: اختلاف مشاهده‌شدهٔ `commerce.physical` بین سقف ZIP تک‌قابلیت و Manifest v1 در WordPress. ابتدا سقف تعبیه‌شده در هر ZIP، مسیر انتخاب فایل در runtime و نقشهٔ مؤثر هسته را با یکدیگر مقایسه کن. بازتولید را به stage معیوب در مسیر بسته‌بندی، بارگیری سقف یا تبدیل v1 محدود کن. انتخاب پیش‌فرض توسعه و قرارداد شناسایی قابلیت‌های v1 را حفظ کن.
- Acceptance: در بستهٔ base فروشگاه غیرفعال باشد. در بستهٔ single فقط `commerce.core` فعال باشد. در بستهٔ combined هر دو قابلیت فعال باشند. سقف هر بسته، نقشهٔ هسته و HTTP واقعی در Theme-only، Bridge-only و co-install ثبت شوند. تغییر تنظیمات یا مجوز نتواند قابلیت خارج از سقف را فعال کند.
- Evidence: `docs/evidence/P07-SEED-CODE-031A/` شامل فرمان ساخت، fingerprint جفت ZIPها، نتایج HTTP و نقشهٔ مؤثر؛ [بازآزمایی اولیه](../evidence/P07-QA-AUTO-023A/seed-host-matrix.md).

## Completion record

- آماده براساس شکست مشاهده‌شدهٔ ماتریس Seed و تکمیل پیش‌نیازهای بسته و اجرای importer.
