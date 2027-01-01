# P15-SPRING-ADR-003

Codex، ۲۰۲۷-۰۱-۰۱. مبنای Spring برابر 7cc7572 و KMP برابر 24ed2c23. [تصمیم ADR-045](../../architecture/adr/ADR-045-SPRING-TENANT-AND-DOMAIN-BOUNDARIES.md) با ساختار packageهای identity، catalog، cart، order، payment، academy، clinic و psychtest، نقطهٔ ورود ShopApplication، تنظیمات یک datasource و schema مهاجرت V1 تطبیق داده شد.

در طراحی پایلوت، هر tenant به نمونه و پایگاه جدا اختصاص داده شد. این تصمیم به مبلغ قرارداد یا SLA وابسته نیست. [مدل تجاری](../P15-SPRING-BIZ-001/summary.md) و [بازبینی موجودی](../P15-SPRING-DISC-002/summary.md) پیش‌نیاز گیت تولید باقی‌اند. هیچ تغییری در اجرای سرور یا سیاست ذخیرهٔ داده انجام نشد.

`python3 tools/check_carmilla_reference.py` با کد ۰ اجرا شد. بازبین مستقل باید مرز tenant و شش دامنه را با کد و snapshot فعلی تطبیق دهد و نتیجه، تاریخ و SHA را در کارت ADR ثبت کند. بازگشت با revert همین تصمیم و اصلاح صف انجام می‌شود.

<a id="review-20270101"></a>

## بازبینی ۲۰۲۷/۰۱/۰۱

**نتیجهٔ فنی PASS، تصویب تجاری باقی است.** مبنای KMP برابر `b1b6825e` و Spring برابر `7cc7572`. ابعاد مالکیت و تعامل دامنه در ADR با `ShopApplication.kt` و نقاط ورود AuthController، AdminProductController، OrderController، PaymentController، AcademyController و ClinicController تطبیق داده شدند. یک datasource و مهاجرت‌های مشترک V1 تا V3 مشاهده شدند. برای فرض پایلوت، استقرار و پایگاه مستقل هر مشتری از نظر فنی مناسب است. در بازبینی سورس Spring مسیر قابل پذیرش `/api/v1/manifest` و تنظیم مستقل شناسهٔ tenant پیدا نشد. ADR این‌ها را به‌عنوان شرط استقرار و آزمون بعدی ثبت می‌کند.

[موجودی سرور و اجرای اعتبارسنجی Flyway](../P15-SPRING-DISC-002/summary.md#review-20270101) صحت مبنای تصمیم را پشتیبانی می‌کند. آزمایش دو استقرار، تطبیق manifest از کلاینت و پذیرش محیط عملیاتی در گیت مربوط پیگیری می‌شوند. تأیید تجاری `P15-SPRING-BIZ-001` هنوز به مدل تحویل، برآورد واقعی و مسئول SLA نیاز دارد. شرط تصویب تجاری ثبت‌شده برای 003 حفظ شد. اصلاح فقط مستند است و با revert همان کامیت بازمی‌گردد.
