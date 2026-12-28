# اختلاف Manifest و importer در ماتریس Seed

مبنای سورس `2cbfc001`. برای هر یک از سقف‌های base (`content.blog`)، single (`content.blog,commerce.core`) و combined (`content.blog,commerce.core,commerce.physical`) دو ZIP با ابزار عادی ساخت تهیه شدند. هر جفت روی WordPress و MariaDB یک‌بارمصرف در سه حالت فعال شد. دادهٔ آزمایشی شامل سه chunk مصنوعی با شناسهٔ مستقل برای هر قابلیت بود. برای کنترل شرایط واقعی، هیچ فیلتر fixture به `carmilla_active_features` افزوده نشد.

| سقف | پاسخ HTTP | قابلیت‌های این probe در Manifest | نتیجهٔ importer |
| --- | --- | --- | --- |
| Base، هر سه میزبان | `200` | هیچ‌کدام | dry-run و اعمال هر دو صفر ایجاد کردند. |
| Single، هر سه میزبان | `200` | `commerce.core` و `commerce.physical` | dry-run صفر ایجاد گزارش کرد و هیچ ردیفی ثبت نشد. |
| Combined، هر سه میزبان | `200` | `commerce.core` و `commerce.physical` | dry-run صفر ایجاد گزارش کرد و هیچ ردیفی ثبت نشد. |

۳ ردیف بدون قابلیت فعال منطبق بودند و ۶ ردیف دارای فروشگاه شکست خوردند. شکست پیش از ایجاد داده باعث می‌شود resume، rollback و حفظ رکورد در شرایط تغییر میزبان هنوز قابل تأیید کامل نباشند. مشاهدهٔ `commerce.physical` در خروجی single هم جداگانه به بررسی سقف canonical و نگاشت v1 نیاز دارد.

در سورس، `Carmilla_Importer::is_feature_active` فیلتر `carmilla_active_features` را با مقدار پیش‌فرض `core`، `messaging` و `payment` مصرف می‌کند. راه‌انداز هسته، قابلیت مؤثر را در وضعیت جداگانهٔ خود نگه می‌دارد. در مسیر آزموده‌شده، قابلیت‌های canonical هسته به تصمیم importer نرسیدند. این یافته به تغییر متمرکز policy ورودی importer نیاز دارد و گزارش آزمون، اصلاحی در آن policy اعمال نمی‌کند.

```powershell
node docs/evidence/P07-QA-AUTO-023A/probe-effective-seed.cjs .artifacts/P07-QA-AUTO-023A/base base
node docs/evidence/P07-QA-AUTO-023A/probe-effective-seed.cjs .artifacts/P07-QA-AUTO-023A/single single
node docs/evidence/P07-QA-AUTO-023A/probe-effective-seed.cjs .artifacts/P07-QA-AUTO-023A/combined combined
```

Base با exit `0` و دو پروفایل دارای commerce با exit `1` تمام شدند. SHA-256 بسته‌ها، نسخه‌های محیط و نتایج dry-run و دو اجرا در گزارش‌ها هستند. [Base](base.json) · [Single](single.json) · [Combined](combined.json)
