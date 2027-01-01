# کارمیلا | مرجع اجرا، پذیرش و آزمون فازهای ۰۰ تا ۱۸

[صف کارها](#queue) · [پیگیری مالک و تیم](#followup) · [معیارهای پذیرش](#acceptance) · [تست دستی](#manual) · [کنترل‌های دائمی](#controls) · [گزارش تطبیق](evidence/REFERENCE-UNIFICATION/summary.md)

وضعیت هر کارت را از ستون Status در صف بخوانید. تیک معیارها به همان کارت مربوط است. تیک یک آزمون دستی تنها نتیجهٔ همان سناریو در محیط ثبت‌شده است. برای انتشار، وضعیت گیت و شواهد نسخهٔ مورد عرضه را بررسی کنید. فهرست‌های شروع و گزارش‌های تاریخ‌دار قبلی سابقهٔ تصمیم‌گیری‌اند.

برای اجرای هر کارت، ابتدا متن کامل کارت و [قرارداد محصولات](INDEPENDENT_PRODUCTS_SPEC_FA.md) را بخوانید. شمارهٔ فازها ثابت است تا پیوند شواهد و پیش‌نیازها حفظ شود. ستون باز همهٔ وضعیت‌های غیر از DONE را دربرمی‌گیرد. پس از تغییر صف، آمار را با `python3 tools/check_carmilla_reference.py --refresh` به‌روز کنید. شواهد هر کارت در پیوند کنار شناسه یا بخش تکمیل کارت قرار دارند. برای کارهای مستقل، اولین کارت مجاز را طبق ترتیب صف ادامه دهید.

| فاز و دامنه | اجرا | پذیرش | آزمون دستی | انجام‌شده | باز |
|---|---|---|---|---:|---:|
| ۰۰ · کنترل پروژه، Baseline، QA و Business Foundation | [صف](#queue-00) | [معیارها](#criteria-00) | [سناریوها](#manual-00) | ۸۳ | ۰ |
| ۰۱ · Stop-Ship Security و صحت تراکنش | [صف](#queue-01) | [معیارها](#criteria-01) | [سناریوها](#manual-01) | ۴۱ | ۰ |
| ۰۲ · Engineering Foundation و Quality Harness | [صف](#queue-02) | [معیارها](#criteria-02) | [سناریوها](#manual-02) | ۱۵۰ | ۰ |
| ۰۳ · دو پروفایل داده، BuildSpec مستقل و Manifest مؤثر انتها‌به‌انتها | [صف](#queue-03) | [معیارها](#criteria-03) | [سناریوها](#manual-03) | ۴۰ | ۰ |
| ۰۴ · پوسته و افزونه مستقل، فروش قابلیت‌ها و سازگاری نصب هم‌زمان | [صف](#queue-04) | [معیارها](#criteria-04) | [سناریوها](#manual-04) | ۸۵ | ۲ |
| ۰۵ · Payment Platform، زرین‌پال، BNPL و بانک مستقیم | [صف](#queue-05) | [معیارها](#criteria-05) | [سناریوها](#manual-05) | ۲۳ | ۴ |
| ۰۶ · SMS، Email، Generic HTTP و Secret Management | [صف](#queue-06) | [معیارها](#criteria-06) | [سناریوها](#manual-06) | ۱۶ | ۰ |
| ۰۷ · Seed Pack، Import/Export و Customer Migration | [صف](#queue-07) | [معیارها](#criteria-07) | [سناریوها](#manual-07) | ۳۰ | ۰ |
| ۰۸ · Web و PWA مستقل با دو پروفایل داده | [صف](#queue-08) | [معیارها](#criteria-08) | [سناریوها](#manual-08) | ۲۵ | ۰ |
| ۰۹ · Regression کامل، Observability و Closed Beta مرحله‌ای | [صف](#queue-09) | [معیارها](#criteria-09) | [سناریوها](#manual-09) | ۲۲ | ۱ |
| ۱۰ · انتشار محدود WordPress/PWA، Marketplace و Partner Pilot | [صف](#queue-10) | [معیارها](#criteria-10) | [سناریوها](#manual-10) | ۶ | ۱۹ |
| ۱۱ · Android مستقل با دو پروفایل و تحویل مدیریت‌شده | [صف](#queue-11) | [معیارها](#criteria-11) | [طبق کارت فاز](#queue-11) | ۱۶ | ۱۱ |
| ۱۲ · اپ‌ساز قابل خرید از هر دو میزبان؛ خروجی واقعی Android و Web/PWA | [صف](#queue-12) | [معیارها](#criteria-12) | [طبق کارت فاز](#queue-12) | ۸ | ۱۷ |
| ۱۳ · بسته آموزشی/LMS | [صف](#queue-13) | [معیارها](#criteria-13) | [طبق کارت فاز](#queue-13) | ۲۳ | ۷ |
| ۱۴ · بسته کلینیک/مشاوره و تست‌های روان‌شناختی | [صف](#queue-14) | [معیارها](#criteria-14) | [طبق کارت فاز](#queue-14) | ۵۵ | ۲۱ |
| ۱۵ · سرور Spring مستقل و کلاینت‌های بدون نیاز به WordPress | [صف](#queue-15) | [معیارها](#criteria-15) | [طبق کارت فاز](#queue-15) | ۴ | ۳۲ |
| ۱۶ · iOS مستقل و اتصال اپ‌ساز | [صف](#queue-16) | [معیارها](#criteria-16) | [طبق کارت فاز](#queue-16) | ۳ | ۲۳ |
| ۱۷ · Desktop مستقل و اتصال اپ‌ساز | [صف](#queue-17) | [معیارها](#criteria-17) | [طبق کارت فاز](#queue-17) | ۵ | ۲۰ |
| ۱۸ · پذیرش نهایی استقلال بسته‌ها و چهار کلاینت | [صف](#queue-18) | [معیارها](#criteria-18) | [طبق کارت فاز](#queue-18) | ۰ | ۵ |

<a id="queue"></a>

## صف اجرای Taskهای Carmilla

## قرارداد فعال بازبرنامه‌ریزی — ۶ سپتامبر ۲۰۲۶

مرجع همه کارهای باقی‌مانده: [تعریف محصولات مستقل و فروش قابلیت‌ها](INDEPENDENT_PRODUCTS_SPEC_FA.md)، [ADR-006](architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) و [شواهد این بازبینی](evidence/PLAN-PRODUCTS-20260906/summary.md). دستور اجرا و کارت هر Task باید همراه این قرارداد خوانده شود؛ در تعارض با طرح قدیمی UI-only/Bridge-only، این قرارداد برای آینده مقدم است.

- سه خانواده محصول: Theme مستقل، Plugin مستقل با UI عمومی روی قالب دیگر، کلاینت‌های Android/iOS/Desktop/Web/PWA مستقل. WooCommerce طبق پاسخ مالک محصول مجاز است.
- حق خرید، محتوای بسته و toggle جدا هستند؛ App Builder از هر دو میزبان مستقل عرضه و هدف‌های آن جداگانه مجاز می‌شوند.
- DONEهای قبلی تاریخچه‌اند؛ انطباق جدید باید در کارت‌های جبرانی ثابت شود. به‌ویژه QA020 و ADR001 فاز چهار، شواهد ناقص/متناقض دارند و مجوز Gate جدید نیستند.
- **سابقهٔ گیت‌ها تا ۳۰ دسامبر ۲۰۲۶:** گیت‌های P00، P02، P03، P04، P06، P07 A/B، P08 و P09 برای نسخه‌های بررسی‌شده `PASS` ثبت شده‌اند. وضعیت بازآزمایی فعلی P08 و P09 در ردیف‌های صف است. P01 در سطح baseline/routing بسته شده است. در P05، گیت Core/زرین‌پال `PASS` است و گیت‌های مستقل دیجی‌پی، اسنپ‌پی و SEP بازند. پذیرش P08 به RC وردپرس محدود است و Spring عملیاتی در P15 بررسی می‌شود. [تصمیم‌ها و محدودهٔ گیت‌ها](#acceptance) · [شواهد تطبیق](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md)
- **صف و انتشار** پس از [بازآزمایی فازهای ۰۰ تا ۱۰](evidence/AUDIT-00-10-DIST/summary.md) و [تست محلی Pro در ۱ ژانویه](evidence/P04-ELEMENTOR-DISC-001/summary.md#pro372)، از ۵۴۳ کارت محصول، ۵۱۷ مورد `DONE`، ۱۳ مورد `BLOCKED` و ۱۳ مورد `AWAITING_MANUAL_QA` هستند. از [۲۹ مورد باز قبلی](evidence/P10-PWA-A11Y-022/open.md) سه کارت Elementor بسته شد. مگامنو و [گیت المنتور](evidence/P04-ELEMENTOR-QA-012/summary.md) بازند. کارهای ممیزی جدا هستند. [گیت Plugin Check](evidence/AUDIT-P04-POLICY/summary.md) روی نسخهٔ فعلی رد شد.
- [بازآزمایی همهٔ موانع ۱ ژانویهٔ ۲۰۲۷](evidence/AUDIT-BLOCKERS-20270101/summary.md) نتیجهٔ آزمون‌ها و پیش‌نیاز بستن ۲۳ کارت مسدود را ثبت می‌کند.
- [موجودی Android](evidence/P11-ANDROID-DISC-001/review.md) با تأیید پیشین مالک تطبیق یافت. وضعیت اجرای کارت‌های بعدی در جدول هر فاز ثبت می‌شود.
- ترتیب فازها اولویت اجراست؛ dependencyهای شروع iOS/Desktop/LMS/Clinic به محصول نامرتبط وابسته نیستند. فروش هر ترکیب محصول/فیچر/backend/پلتفرم فقط پس از Gate همان ترکیب؛ fixture یا mock خروجی قابل فروش نیست.
- P04 فقط kernel/میزبان/SKU و قرارداد آزمایشی Builder را آماده می‌کند. build واقعی Android/Web/PWA در P12 و تکمیل iOS/Desktop در P16/P17 است. Gate پایه P04 به آینده وابسته نمی‌شود.

[گزارش پیگیری تک‌تک تسک‌ها](TASK_FOLLOWUP_FA.html) شامل اقدام بعدی، معیار قبول و پیوند شواهد هر کارتِ باز است.

## Prompt اولیه برای AI

```text
این فایل صف اجرای Taskها است.
1. برای شروع هر کارت، اولین ردیف READY را طبق ترتیب صف انتخاب کن.
2. اگر READY نیست، آخرین فعالیت و وابستگی‌ها را بررسی کن. اولین کارت مجاز در محدوده را به ترتیب صف READY و اجرا کن. مانع واقعی را ثبت کن و کار مستقل بعدی را ادامه بده.
3. فایل docs/tasks/<TASK-ID>.md و docs/INDEPENDENT_PRODUCTS_SPEC_FA.md را کامل بخوان؛Prompt کارت همراه قرارداد فعال مرجع اجرا است.
4. بدون Evidence و گذر از معیارهای پذیرش،معیار پذیرش همین فایل را DONE نکن. اگر AI سناریوی کامل را در محیط نماینده اجرا و نتیجه واقعی را با شواهد بازتولیدپذیر بررسی کرد، می‌تواند QA فنی را تأیید و Task را DONE کند؛ تست واحد یا فراخوانی مستقیم تابع به‌تنهایی جای تست HTTP/UI یا مهاجرت را نمی‌گیرد.
5. تأیید مالک را فقط برای تصمیم تجاری، Gate صریح مالک، تجربه‌ای که AI واقعاً نمی‌تواند بسنجد، حساب/دستگاه خارجی، داده/عملیات production یا محیط در دسترس‌نبوده لازم بدان؛ عبارت قدیمی «تست دستی/تأیید مالک» بدون نیاز انسانی مشخص، مانع اتمام QA فنیِ کامل توسط AI نیست. اگر اقدام انسانی واقعاً لازم است،مراحل دقیق،محیط،داده و انتظار را به فارسی همین‌جا در چت بگو و Status را AWAITING_MANUAL_QA یا BLOCKED بگذار.
6. پس از تکمیل واقعی،فقط row همین Task و Completion record کارت را به‌روزرسانی کن؛سپس اگر dependency پاس است،Task بعدی را READY کن.
7. تغییرات کاربر را حفظ کن.
8. هر بار در چت گزارش بده چه چیزی تغییر کرد، دقیقاً چه تست‌هایی با چه نتیجه‌ای اجرا شد، Evidence/Commit کجاست، چه ریسک یا مانعی باقی است و قدم بعدی چیست.
```

### دامنه مجاز و پذیرش مشترک کارهای باقی‌مانده

این قرارداد برای TODO/READYهای مرتبط به P04/P05/P06/P07/P13/P14 و تست‌های آن‌ها، scope قدیمی «فقط مسیر افزونه» را در حد **همان قابلیت کارت** اصلاح می‌کند: `wordpress/packages/carmilla-core/**`، adapter همان قابلیت در `wordpress/carmilla-theme/**` و `wordpress/carmilla-bridge/**` و تست مربوط مجازند. این مجوز refactor سایر دامنه‌ها یا گسترش اندازه کارت نیست. Secret فقط در خدمات PHP سمت سرور مدیریت می‌شود و نباید به template خروجی،مرورگر یا KMP برسد. تغییر متن قدیمی «Theme هیچ secret ندارد» به معنی حذف نیاز backend داخلی پوسته به تنظیم provider نیست.

| فاز | قرارداد اضافه برای پذیرش |
|---|---|
| P03 | تنظیمات ساخت از برند جدا؛ runtime مؤثر به UI/route/عملیات وصل؛ WORDPRESS/SPRING فقط دو profile |
| P04 | manifest ساخت ZIP شامل features و چهار builder target مستقل؛ ماژول false واقعاً بسته نشود؛ API اتصال از خرید builder جدا |
| P05/P06/P07 | خدمات پرداخت/پیام/import از هسته مشترک هر دو میزبان؛ حفظ Woo و داده؛ کنترل SKU هنگام import |
| P08/P11 | Web/PWA/Android artifact مستقل؛ WP سه mode واقعی؛ Spring fixture فقط در مرحله contract و شاهد واقعی در P15 |
| P09/P10 | ماتریس آزمون و فروش per محصول/SKU/قابلیت/backend/target؛ هیچ فروش بیلد mock |
| P12 | build واقعی Android/Web/PWA از Theme تنها،Plugin تنها و portal؛ حق هر target جدا |
| P13/P14 | منطق و UI دو محصول + کلاینت؛ booking از consultation/psych/data خصوصی تفکیک؛ Gate تخصصی حفظ |
| P15 | backend Spring مستقل،manifest/enforcement و QA واقعی Android/Web/PWA؛ سرویس build وابستگی runtime سرور نیست |
| P16/P17 | اپ مستقل و Gate خودش؛ سپس adapter اپ‌ساز هر target از دو میزبان و portal؛ استقلال مسیر انتشار حفظ |
| CT/CB | کاتالوگ و قیمت خانواده محصول + feature + builder target؛ update/release/support مطابق بسته واقعی |

ابزار قدیمی `tools/generate_task_cards.ps1 -Overwrite` روی صف فعال اجرا نشود؛ ممکن است scope و dependency اختصاصی این بازبرنامه‌ریزی را با الگوی تاریخی جایگزین کند. تغییر generator اگر لازم شد کارت محدود جدا می‌خواهد.

## وضعیت‌ها

- READY: تنها Task مجاز برای شروع AI.
- TODO: dependency یا تصمیم لازم هنوز آماده نیست.
- CODE_COMPLETE: کد/تست خودکار انجام شده،اما تست دستی یا Review باقی است.
- AWAITING_MANUAL_QA: فقط وقتی بخش پذیرش واقعاً به انسان/محیط خارجی نیاز دارد و AI نمی‌تواند آن را کامل بسنجد؛ AI باید مراحل دقیق فارسی را در چت به کاربر بدهد.
- DONE: فقط پس از Evidence و authority لازم؛آن‌وقت checkbox Master هم تیک می‌خورد.
- BLOCKED: دلیل،Evidence و اقدام لازم برای رفع blocker ثبت شود.

### سابقهٔ همگام‌سازی وضعیت P00 — ۱۸ اکتبر ۲۰۲۶

- ۱۹ کارت اصلی و PASS تاریخی Gate در جای خود حفظ شده‌اند؛ این به معنی تکمیل بازبینی جاری، اصلاح ورود PWA یا PASS جدید نیست. در ثبت ۱۹ اکتبر، ردیف‌های P00 شامل ۵۰ `DONE`، ۹ `TODO`، ۹ `BLOCKED` و ۶ `AWAITING_MANUAL_QA` هستند؛ والدها و زیرکارت‌ها جدا شمرده شده‌اند و این اعداد درصد پیشرفت نیستند. dependency حل‌نشده به‌معنی مجوز فعال‌سازی نیست.
- بازبینی جاری در [راهنمای تست دستی، بخش فاز صفر](#manual-00) شامل smoke و تأیید انسانی Web/PWA (`P00-T05`)، روشن‌شدن قرارداد و تست سازگاری (`P00-T07`) و تأییدهای انسانی/خارجی کسب‌وکار (`P00-T08`) باز است. Android، Desktop و iOS خارج از چرخه مورد تأیید فعلی‌اند، نه PASS آن.
- زنجیره `P00-PWA-AUTH-WP-021`، یکپارچه‌سازی نشست وب `P00-PWA-AUTH-WEB-022` و QA انسانی انتهابه‌انتها `P00-PWA-AUTH-QA-023` تکمیل نشده‌اند. مانع فعلی حذف وردپرس در `P00-PWA-AUTH-WP-021C04B03C02` است؛ آزمایش ساختگی جای اصلاح و QA واقعی را نمی‌گیرد.
- مسیر Evidence تاریخی Gate که در Master آمده در این بازبینی موجود نبود؛ ثبت PASS قبلی حفظ می‌شود ولی جزئیات آن مستقلاً قابل بازیابی نبود. گزارش تطبیق، مغایرت نسخه‌ها و مسیر مدارک را در [گزارش همگام‌سازی](evidence/P00-STATUS-SYNC-20261018/summary.md) ببینید. وردپرس‌ها و پایگاه‌داده‌های نگهداری‌شده نباید برای این بازبینی حذف یا بازنشانی شوند.

## ممیزی مستقل فازهای ۰۰ تا ۱۰ — ۳۰ دسامبر ۲۰۲۶

این زیرکارها برای بازبینی مستقل‌اند و در آمار کارت‌های محصول شمرده نمی‌شوند. اتمام بازبینی به معنی عبور از گیت محصول نیست.

| Status | Task | Owner | Depends on | Card |
|---|---|---|---|---|
| DONE | AUDIT-00-10-INDEX | AI | — | [AUDIT-00-10-INDEX](tasks/AUDIT-00-10-INDEX.md) · [شواهد](evidence/AUDIT-00-10-INDEX/summary.md) |
| DONE | AUDIT-P00 | AI | AUDIT-00-10-INDEX | [AUDIT-P00](tasks/AUDIT-P00.md) · [شواهد](evidence/AUDIT-P00/summary.md) |
| DONE | AUDIT-P01 | AI | AUDIT-00-10-INDEX | [AUDIT-P01](tasks/AUDIT-P01.md) · [شواهد](evidence/AUDIT-P01/summary.md) |
| DONE | P01-WPPLUGIN-SEC-018A | AI | P01-PAYMENT-SEC-017 | [P01-WPPLUGIN-SEC-018A](tasks/P01-WPPLUGIN-SEC-018A.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-018A/summary.md) |
| DONE | P01-QA-REDACT-01 | AI | AUDIT-P01 | [P01-QA-REDACT-01](tasks/P01-QA-REDACT-01.md) · [شواهد](evidence/P01-QA-REDACT-01/summary.md) |
| DONE | P01-QA-EXPORT-02 | AI | AUDIT-P01 | [P01-QA-EXPORT-02](tasks/P01-QA-EXPORT-02.md) · [شواهد](evidence/P01-QA-EXPORT-02/summary.md) |
| DONE | AUDIT-P02 | AI | AUDIT-00-10-INDEX | [AUDIT-P02](tasks/AUDIT-P02.md) · [شواهد](evidence/AUDIT-P02/summary.md) |
| DONE | AUDIT-P03 | AI | AUDIT-00-10-INDEX | [AUDIT-P03](tasks/AUDIT-P03.md) · [شواهد](evidence/AUDIT-P03/summary.md) |
| DONE | AUDIT-P03-ETAG | AI | AUDIT-P03 | [AUDIT-P03-ETAG](tasks/AUDIT-P03-ETAG.md) · [شواهد](evidence/AUDIT-P03-ETAG/summary.md) |
| DONE | AUDIT-P04 | AI | AUDIT-00-10-INDEX | [AUDIT-P04](tasks/AUDIT-P04.md) · [شواهد](evidence/AUDIT-P04/summary.md) |
| DONE | AUDIT-P05 | AI | AUDIT-00-10-INDEX | [AUDIT-P05](tasks/AUDIT-P05.md) · [شواهد](evidence/AUDIT-P05/summary.md) |
| DONE | AUDIT-P06 | AI | AUDIT-00-10-INDEX | [AUDIT-P06](tasks/AUDIT-P06.md) · [شواهد](evidence/AUDIT-P06/summary.md) |
| DONE | AUDIT-P06-PHP74 | AI | AUDIT-P06 | [AUDIT-P06-PHP74](tasks/AUDIT-P06-PHP74.md) · [شواهد](evidence/AUDIT-P06-PHP74/summary.md) |
| DONE | AUDIT-P07 | AI | AUDIT-00-10-INDEX | [AUDIT-P07](tasks/AUDIT-P07.md) · [شواهد](evidence/AUDIT-P07/summary.md) |
| DONE | AUDIT-P07-SCHEMA | AI | AUDIT-P07 | [AUDIT-P07-SCHEMA](tasks/AUDIT-P07-SCHEMA.md) · [شواهد](evidence/AUDIT-P07-SCHEMA/summary.md) |
| DONE | AUDIT-P07-EXPORT | AI | AUDIT-P07-SCHEMA | [AUDIT-P07-EXPORT](tasks/AUDIT-P07-EXPORT.md) · [شواهد](evidence/AUDIT-P07-EXPORT/summary.md) |
| DONE | AUDIT-P08 | AI | AUDIT-00-10-INDEX | [AUDIT-P08](tasks/AUDIT-P08.md) · [شواهد](evidence/AUDIT-P08/summary.md) |
| DONE | AUDIT-P09 | AI | AUDIT-00-10-INDEX | [AUDIT-P09](tasks/AUDIT-P09.md) · [شواهد](evidence/AUDIT-P09/summary.md) |
| DONE | AUDIT-P10 | AI | AUDIT-00-10-INDEX | [AUDIT-P10](tasks/AUDIT-P10.md) · [شواهد](evidence/AUDIT-P10/summary.md) |
| DONE | AUDIT-P10-ZIP | AI | AUDIT-P10 | [AUDIT-P10-ZIP](tasks/AUDIT-P10-ZIP.md) · [شواهد](evidence/AUDIT-P10-ZIP/summary.md) |
| DONE | AUDIT-P10-THEME | AI | AUDIT-P10-ZIP | [AUDIT-P10-THEME](tasks/AUDIT-P10-THEME.md) · [شواهد](evidence/AUDIT-P10-THEME/summary.md) |
| DONE | AUDIT-P10-COMMERCE | AI | AUDIT-P10-THEME | [AUDIT-P10-COMMERCE](tasks/AUDIT-P10-COMMERCE.md) · [شواهد](evidence/AUDIT-P10-COMMERCE/summary.md) |
| DONE | AUDIT-P10-REPORT | AI | AUDIT-P10-COMMERCE | [AUDIT-P10-REPORT](tasks/AUDIT-P10-REPORT.md) · [شواهد](evidence/AUDIT-P10-REPORT/summary.md) |
| DONE | AUDIT-P08-NOTIFICATION | AI | AUDIT-P10-REPORT | [AUDIT-P08-NOTIFICATION](tasks/AUDIT-P08-NOTIFICATION.md) · [شواهد](evidence/AUDIT-P08-NOTIFICATION/summary.md) |
| DONE | AUDIT-P10-BUILDER | AI | AUDIT-P08-NOTIFICATION | [AUDIT-P10-BUILDER](tasks/AUDIT-P10-BUILDER.md) · [شواهد](evidence/AUDIT-P10-BUILDER/summary.md) |
| DONE | AUDIT-P04-BUILDER-RIGHTS | AI | AUDIT-P10-BUILDER | [AUDIT-P04-BUILDER-RIGHTS](tasks/AUDIT-P04-BUILDER-RIGHTS.md) · [شواهد](evidence/AUDIT-P04-BUILDER-RIGHTS/summary.md) |
| DONE | AUDIT-P10-WOO | AI | AUDIT-P04-BUILDER-RIGHTS | [AUDIT-P10-WOO](tasks/AUDIT-P10-WOO.md) · [شواهد](evidence/AUDIT-P10-WOO/summary.md) |
| DONE | AUDIT-P10-INVENTORY | AI | P04-CI-CODE-043 | [AUDIT-P10-INVENTORY](tasks/AUDIT-P10-INVENTORY.md) · [شواهد](evidence/AUDIT-P10-INVENTORY/summary.md) |
| DONE | AUDIT-00-10-FINAL | AI | AUDIT-P10-INVENTORY | [AUDIT-00-10-FINAL](tasks/AUDIT-00-10-FINAL.md) · [شواهد](evidence/AUDIT-00-10-FINAL/summary.md) |
| DONE | AUDIT-WEB-ANDROIDX | AI | P10-PWA-BUILD-023 | [AUDIT-WEB-ANDROIDX](tasks/AUDIT-WEB-ANDROIDX.md) · [شواهد](evidence/AUDIT-WEB-ANDROIDX/summary.md) |
| DONE | AUDIT-WEB-DIST | AI | AUDIT-WEB-ANDROIDX | [AUDIT-WEB-DIST](tasks/AUDIT-WEB-DIST.md) · [شواهد](evidence/AUDIT-WEB-DIST/summary.md) |
| DONE | AUDIT-PWA-MANIFEST | AI | P08-PWA-CODE-004 | [AUDIT-PWA-MANIFEST](tasks/AUDIT-PWA-MANIFEST.md) · [شواهد](evidence/AUDIT-PWA-MANIFEST/summary.md) |
| DONE | AUDIT-SEP-CALLBACK | AI | P05-PAYMENT-CODE-019 | [AUDIT-SEP-CALLBACK](tasks/AUDIT-SEP-CALLBACK.md) · [شواهد](evidence/AUDIT-SEP-CALLBACK/summary.md) |
| DONE | AUDIT-P10-NAV-A11Y | AI | P09-QA-GATE-018 | [AUDIT-P10-NAV-A11Y](tasks/AUDIT-P10-NAV-A11Y.md) · [شواهد](evidence/AUDIT-P10-NAV-A11Y/summary.md) |
| DONE | AUDIT-P08-OFFLINE-ROOT | AI | P08-PWA-CODE-004 | [AUDIT-P08-OFFLINE-ROOT](tasks/AUDIT-P08-OFFLINE-ROOT.md) · [شواهد](evidence/AUDIT-P08-OFFLINE-ROOT/summary.md) |
| DONE | AUDIT-P08-SPRING-BOOT | AI | AUDIT-P08-OFFLINE-ROOT | [AUDIT-P08-SPRING-BOOT](tasks/AUDIT-P08-SPRING-BOOT.md) · [شواهد](evidence/AUDIT-P08-SPRING-BOOT/summary.md) |
| DONE | AUDIT-P08-WP-MANIFEST | AI | AUDIT-P08-SPRING-BOOT | [AUDIT-P08-WP-MANIFEST](tasks/AUDIT-P08-WP-MANIFEST.md) · [شواهد](evidence/AUDIT-P08-WP-MANIFEST/summary.md) |
| DONE | AUDIT-P04-ZIP | AI | P04-CI-CODE-043 | [AUDIT-P04-ZIP](tasks/AUDIT-P04-ZIP.md) · [شواهد](evidence/AUDIT-P04-ZIP/summary.md) |
| DONE | AUDIT-P04-WIDGETS | AI | P04-ELEMENTOR-CODE-010 | [AUDIT-P04-WIDGETS](tasks/AUDIT-P04-WIDGETS.md) · [شواهد](evidence/AUDIT-P04-WIDGETS/summary.md) |
| DONE | AUDIT-P07-PREPARE | AI | AUDIT-P07-SCHEMA | [AUDIT-P07-PREPARE](tasks/AUDIT-P07-PREPARE.md) · [شواهد](evidence/AUDIT-P07-PREPARE/summary.md) |
| DONE | ZH-TERMS-001 | AI | P09-QA-GATE-018 | [ZH-TERMS-001](tasks/ZH-TERMS-001.md) · [شواهد](evidence/ZH-TERMS-001/summary.md) |
| DONE | ZH-PACK-002 | AI | ZH-TERMS-001, P04-WORDPRESS-GATE-037 | [ZH-PACK-002](tasks/ZH-PACK-002.md) · [شواهد](evidence/ZH-PACK-002/summary.md) |
| DONE | ZH-README-003A | AI | ZH-PACK-002 | [ZH-README-003A](tasks/ZH-README-003A.md) · [شواهد](evidence/ZH-README-003A/summary.md) |
| DONE | ZH-PRICE-003B | AI | ZH-README-003A | [ZH-PRICE-003B](tasks/ZH-PRICE-003B.md) · [شواهد](evidence/ZH-PRICE-003B/summary.md) |
| DONE | ZH-TIMER-003C | AI | ZH-PRICE-003B | [ZH-TIMER-003C](tasks/ZH-TIMER-003C.md) · [شواهد](evidence/ZH-TIMER-003C/summary.md) |
| DONE | ZH-QA-003 | AI | ZH-TIMER-003C | [ZH-QA-003](tasks/ZH-QA-003.md) · [شواهد](evidence/ZH-QA-003/summary.md) |
| DONE | ZH-DELIVERY-004 | AI | ZH-QA-003 | [ZH-DELIVERY-004](tasks/ZH-DELIVERY-004.md) · [شواهد](evidence/ZH-DELIVERY-004/summary.md) |
| DONE | ZH-CART-005A | AI | ZH-DELIVERY-004 | [ZH-CART-005A](tasks/ZH-CART-005A.md) · [شواهد](evidence/ZH-CART-005A/summary.md) |
| DONE | ZH-DEMO-005 | AI | ZH-CART-005A | [ZH-DEMO-005](tasks/ZH-DEMO-005.md) · [شواهد](evidence/ZH-DEMO-005/summary.md) |
| DONE | AUDIT-P04-POLICY | AI | AUDIT-P07-PREPARE | [AUDIT-P04-POLICY](tasks/AUDIT-P04-POLICY.md) · [شواهد](evidence/AUDIT-P04-POLICY/summary.md) |
| DONE | AUDIT-P08-UPDATE | AI | AUDIT-PWA-MANIFEST | [AUDIT-P08-UPDATE](tasks/AUDIT-P08-UPDATE.md) · [شواهد](evidence/AUDIT-P08-UPDATE/summary.md) |
| DONE | AUDIT-00-10-FOLLOWUP | AI | AUDIT-P08-UPDATE | [AUDIT-00-10-FOLLOWUP](tasks/AUDIT-00-10-FOLLOWUP.md) · [شواهد](evidence/AUDIT-00-10-FOLLOWUP/summary.md) |
| DONE | AUDIT-P08-CDP | AI | AUDIT-00-10-FOLLOWUP | [AUDIT-P08-CDP](tasks/AUDIT-P08-CDP.md) · [شواهد](evidence/AUDIT-P08-CDP/summary.md) |
| DONE | AUDIT-P08-SUBSCRIBE | AI | AUDIT-P08-CDP | [AUDIT-P08-SUBSCRIBE](tasks/AUDIT-P08-SUBSCRIBE.md) · [شواهد](evidence/AUDIT-P08-SUBSCRIBE/summary.md) |
| DONE | AUDIT-P08-DELIVERY | AI | AUDIT-P08-SUBSCRIBE | [AUDIT-P08-DELIVERY](tasks/AUDIT-P08-DELIVERY.md) · [شواهد](evidence/AUDIT-P08-DELIVERY/summary.md) |
| DONE | AUDIT-P08-ROUTE | AI | AUDIT-P08-DELIVERY | [AUDIT-P08-ROUTE](tasks/AUDIT-P08-ROUTE.md) · [شواهد](evidence/AUDIT-P08-ROUTE/summary.md) |
| DONE | AUDIT-P08-HTTPS | AI | AUDIT-P08-ROUTE | [AUDIT-P08-HTTPS](tasks/AUDIT-P08-HTTPS.md) · [شواهد](evidence/AUDIT-P08-HTTPS/summary.md) |
| DONE | AUDIT-P10-ORCA | AI | P09-QA-GATE-018 | [AUDIT-P10-ORCA](tasks/AUDIT-P10-ORCA.md) · [شواهد](evidence/AUDIT-P10-ORCA/summary.md) |
| DONE | AUDIT-P10-FOCUS | AI | AUDIT-P10-ORCA | [AUDIT-P10-FOCUS](tasks/AUDIT-P10-FOCUS.md) · [شواهد](evidence/AUDIT-P10-FOCUS/summary.md) |
| DONE | AUDIT-P10-PROXY | AI | P09-QA-GATE-018 | [AUDIT-P10-PROXY](tasks/AUDIT-P10-PROXY.md) · [شواهد](evidence/AUDIT-P10-PROXY/summary.md) |
| DONE | AUDIT-P04-EDITOR | AI | AUDIT-P04-WIDGETS | [AUDIT-P04-EDITOR](tasks/AUDIT-P04-EDITOR.md) · [شواهد](evidence/AUDIT-P04-EDITOR/summary.md) |
| DONE | AUDIT-00-10-DIST | AI | AUDIT-P04-EDITOR, P10-PWA-A11Y-022, P08-PWA-CODE-011 | [AUDIT-00-10-DIST](tasks/AUDIT-00-10-DIST.md) · [شواهد](evidence/AUDIT-00-10-DIST/summary.md) |
| DONE | AUDIT-P12-QUEUE | AI | P04-WORDPRESS-GATE-037 | [AUDIT-P12-QUEUE](tasks/AUDIT-P12-QUEUE.md) · [شواهد](evidence/AUDIT-P12-QUEUE/summary.md) |

## Taskهای فازی

<a id="queue-00"></a>

### P00 — کنترل پروژه، Baseline، QA و Business Foundation

بازبینی ۱۷ اکتبر ۲۰۲۶: با تأیید مالک، رفع اشکال ورود PWA به چند کارت جبرانی شکسته شد. این کارت‌ها جایگزین تأیید دستی P00-T05 نیستند و پیش از اتمامشان ورود موفق ادعا نمی‌شود.

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P00-PWA-AUTH-CODE-020 | AI | P00-QA-MANUAL-018 | [P00-PWA-AUTH-CODE-020](tasks/P00-PWA-AUTH-CODE-020.md) · [شواهد](evidence/P00-PWA-AUTH-CODE-020/verification.md) |
| DONE | P00-PWA-AUTH-WP-021A | AI | P00-PWA-AUTH-CODE-020 | [P00-PWA-AUTH-WP-021A](tasks/P00-PWA-AUTH-WP-021A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021A/security-contract.md) |
| DONE | P00-PWA-AUTH-WP-021B | AI | P00-PWA-AUTH-WP-021A | [P00-PWA-AUTH-WP-021B](tasks/P00-PWA-AUTH-WP-021B.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021B/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C01 | AI | P00-PWA-AUTH-WP-021B | [P00-PWA-AUTH-WP-021C01](tasks/P00-PWA-AUTH-WP-021C01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C01/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C02 | AI | P00-PWA-AUTH-WP-021C01 | [P00-PWA-AUTH-WP-021C02](tasks/P00-PWA-AUTH-WP-021C02.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C02/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C03 | AI | P00-PWA-AUTH-WP-021C02 | [P00-PWA-AUTH-WP-021C03](tasks/P00-PWA-AUTH-WP-021C03.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C03/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04A | AI | P00-PWA-AUTH-WP-021C03 | [P00-PWA-AUTH-WP-021C04A](tasks/P00-PWA-AUTH-WP-021C04A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04A/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B01 | AI | P00-PWA-AUTH-WP-021C04A | [P00-PWA-AUTH-WP-021C04B01](tasks/P00-PWA-AUTH-WP-021C04B01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B01/inventory.md) |
| DONE | P00-PWA-AUTH-WP-021C04B02 | AI | P00-PWA-AUTH-WP-021C04B01 | [P00-PWA-AUTH-WP-021C04B02](tasks/P00-PWA-AUTH-WP-021C04B02.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B02/identity-contract.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03A | AI | P00-PWA-AUTH-WP-021C04B02 | [P00-PWA-AUTH-WP-021C04B03A](tasks/P00-PWA-AUTH-WP-021C04B03A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03A/insert-experiment.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03B | AI | P00-PWA-AUTH-WP-021C04B03A | [P00-PWA-AUTH-WP-021C04B03B](tasks/P00-PWA-AUTH-WP-021C04B03B.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03B/lifecycle-experiment.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C01 | AI | P00-PWA-AUTH-WP-021C04B03B | [P00-PWA-AUTH-WP-021C04B03C01](tasks/P00-PWA-AUTH-WP-021C04B03C01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C01/shared-reference-experiment.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02A | AI | P00-PWA-AUTH-WP-021C04B03C01 | [P00-PWA-AUTH-WP-021C04B03C02A](tasks/P00-PWA-AUTH-WP-021C04B03C02A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02A/managed-deletion.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02B | AI | P00-PWA-AUTH-WP-021C04B03C02A | [P00-PWA-AUTH-WP-021C04B03C02B](tasks/P00-PWA-AUTH-WP-021C04B03C02B.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02B/identity-lifecycle-comparison.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02C | AI | P00-PWA-AUTH-WP-021C04B03C02B | [P00-PWA-AUTH-WP-021C04B03C02C](tasks/P00-PWA-AUTH-WP-021C04B03C02C.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02C/native-deletion-observer.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02D | AI | P00-PWA-AUTH-WP-021C04B03C02C | [P00-PWA-AUTH-WP-021C04B03C02D](tasks/P00-PWA-AUTH-WP-021C04B03C02D.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02D/synthetic-recovery.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02E | AI | P00-PWA-AUTH-WP-021C04B03C02C, P00-PWA-AUTH-WP-021C04B03C02D | [P00-PWA-AUTH-WP-021C04B03C02E](tasks/P00-PWA-AUTH-WP-021C04B03C02E.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02E/synthetic-incident.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02F | AI | P00-PWA-AUTH-WP-021C04B03C02D, P00-PWA-AUTH-WP-021C04B03C02E | [P00-PWA-AUTH-WP-021C04B03C02F](tasks/P00-PWA-AUTH-WP-021C04B03C02F.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02F/incident-access.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02G | AI | P00-PWA-AUTH-WP-021C04B03C02F | [P00-PWA-AUTH-WP-021C04B03C02G](tasks/P00-PWA-AUTH-WP-021C04B03C02G.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02G/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02H | AI | P00-PWA-AUTH-WP-021C04B03C02G, P00-PWA-AUTH-WP-021C04B03C02C | [P00-PWA-AUTH-WP-021C04B03C02H](tasks/P00-PWA-AUTH-WP-021C04B03C02H.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02H/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02I | AI | P00-PWA-AUTH-WP-021C04B03C02H | [P00-PWA-AUTH-WP-021C04B03C02I](tasks/P00-PWA-AUTH-WP-021C04B03C02I.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02I/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02J | BOTH | P00-PWA-AUTH-WP-021C04B03C02I | [P00-PWA-AUTH-WP-021C04B03C02J](tasks/P00-PWA-AUTH-WP-021C04B03C02J.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C02J/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C02 | BOTH | P00-PWA-AUTH-WP-021C04B03C01, P00-PWA-AUTH-WP-021C04B03C02A, P00-PWA-AUTH-WP-021C04B03C02B, P00-PWA-AUTH-WP-021C04B03C02C, P00-PWA-AUTH-WP-021C04B03C02D, P00-PWA-AUTH-WP-021C04B03C02E, P00-PWA-AUTH-WP-021C04B03C02F | [P00-PWA-AUTH-WP-021C04B03C02](tasks/P00-PWA-AUTH-WP-021C04B03C02.md) · [concurrency-and-failure](evidence/P00-PWA-AUTH-WP-021C04B03C02/concurrency-and-failure.md) · [managed-deletion](evidence/P00-PWA-AUTH-WP-021C04B03C02/managed-deletion.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03C | AI | P00-PWA-AUTH-WP-021C04B03C02 | [P00-PWA-AUTH-WP-021C04B03C](tasks/P00-PWA-AUTH-WP-021C04B03C.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03C/mobile-baseline.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03D | AI | P00-PWA-AUTH-WP-021C04B03C | [P00-PWA-AUTH-WP-021C04B03D](tasks/P00-PWA-AUTH-WP-021C04B03D.md) · [composite-reassessment](evidence/P00-PWA-AUTH-WP-021C04B03D/composite-reassessment.md) · [supported-writer-preparation](evidence/P00-PWA-AUTH-WP-021C04B03D/supported-writer-preparation.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03D01 | BOTH | P00-PWA-AUTH-WP-021C04B03D | [P00-PWA-AUTH-WP-021C04B03D01](tasks/P00-PWA-AUTH-WP-021C04B03D01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B03D01/pwa-registration-route-and-ui-2026-10-20.md) |
| DONE | P00-PWA-AUTH-WP-021C04B03 | AI | P00-PWA-AUTH-WP-021C04B03D | [P00-PWA-AUTH-WP-021C04B03](tasks/P00-PWA-AUTH-WP-021C04B03.md) · [completion](evidence/P00-PWA-AUTH-WP-021C04B03/completion.md) · [scope-review](evidence/P00-PWA-AUTH-WP-021C04B03/scope-review.md) |
| DONE | P00-PWA-AUTH-WP-021C04B04A | AI | P00-PWA-AUTH-WP-021C04B02 | [P00-PWA-AUTH-WP-021C04B04A](tasks/P00-PWA-AUTH-WP-021C04B04A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B04A/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B04 | BOTH | P00-PWA-AUTH-WP-021C04B03 | [P00-PWA-AUTH-WP-021C04B04](tasks/P00-PWA-AUTH-WP-021C04B04.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B04/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B05 | AI | P00-PWA-AUTH-WP-021C04B04 | [P00-PWA-AUTH-WP-021C04B05](tasks/P00-PWA-AUTH-WP-021C04B05.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B05/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04B06 | AI | P00-PWA-AUTH-WP-021C04B05 | [P00-PWA-AUTH-WP-021C04B06](tasks/P00-PWA-AUTH-WP-021C04B06.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B06/reconciliation.md) |
| DONE | P00-PWA-AUTH-WP-021C04B | AI | P00-PWA-AUTH-WP-021C04B06 | [P00-PWA-AUTH-WP-021C04B](tasks/P00-PWA-AUTH-WP-021C04B.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04B/identity-race.md) |
| DONE | P00-PWA-AUTH-WP-021C04C01 | AI | P00-PWA-AUTH-WP-021A | [P00-PWA-AUTH-WP-021C04C01](tasks/P00-PWA-AUTH-WP-021C04C01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04C01/otp-concurrency.md) |
| DONE | P00-PWA-AUTH-WP-021C04C02 | AI | P00-PWA-AUTH-WP-021C04C01 | [P00-PWA-AUTH-WP-021C04C02](tasks/P00-PWA-AUTH-WP-021C04C02.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04C02/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04C03 | BOTH | P00-PWA-AUTH-WP-021C04C | [P00-PWA-AUTH-WP-021C04C03](tasks/P00-PWA-AUTH-WP-021C04C03.md) · [local-sink-verification](evidence/P00-PWA-AUTH-WP-021C04C03/local-sink-verification.md) · [otp-error-message-remediation-2026-10-20](evidence/P00-PWA-AUTH-WP-021C04C03/otp-error-message-remediation-2026-10-20.md) |
| DONE | P00-PWA-AUTH-WP-021C04C | AI | P00-PWA-AUTH-WP-021C04B | [P00-PWA-AUTH-WP-021C04C](tasks/P00-PWA-AUTH-WP-021C04C.md) · [pwa-guarded-otp-route-2026-10-20](evidence/P00-PWA-AUTH-WP-021C04C/pwa-guarded-otp-route-2026-10-20.md) · [verification](evidence/P00-PWA-AUTH-WP-021C04C/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C04D | AI | P00-PWA-AUTH-WP-021C04C | [P00-PWA-AUTH-WP-021C04D](tasks/P00-PWA-AUTH-WP-021C04D.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04D/reconciliation.md) |
| DONE | P00-PWA-AUTH-WP-021C04 | AI | P00-PWA-AUTH-WP-021C04D | [P00-PWA-AUTH-WP-021C04](tasks/P00-PWA-AUTH-WP-021C04.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C04/scope-review.md) |
| DONE | P00-PWA-AUTH-WP-021C05A | AI | P00-PWA-AUTH-WP-021C02, P00-PWA-AUTH-WP-021C03, P00-PWA-AUTH-WP-021C04A | [P00-PWA-AUTH-WP-021C05A](tasks/P00-PWA-AUTH-WP-021C05A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C05A/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C05B01 | AI | P00-PWA-AUTH-WP-021A | [P00-PWA-AUTH-WP-021C05B01](tasks/P00-PWA-AUTH-WP-021C05B01.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C05B01/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C05 | AI | P00-PWA-AUTH-WP-021C04 | [P00-PWA-AUTH-WP-021C05](tasks/P00-PWA-AUTH-WP-021C05.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C05/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C06 | BOTH | P00-PWA-AUTH-WP-021C05 | [P00-PWA-AUTH-WP-021C06](tasks/P00-PWA-AUTH-WP-021C06.md) · [recovery](evidence/P00-PWA-AUTH-WP-021C06/recovery.md) · [verification](evidence/P00-PWA-AUTH-WP-021C06/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C07 | BOTH | P00-PWA-AUTH-WP-021C07C | [P00-PWA-AUTH-WP-021C07](tasks/P00-PWA-AUTH-WP-021C07.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C07/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C07A | AI | P00-PWA-AUTH-WP-021C06 | [P00-PWA-AUTH-WP-021C07A](tasks/P00-PWA-AUTH-WP-021C07A.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C07A/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C07B | AI | P00-PWA-AUTH-WP-021C07A | [P00-PWA-AUTH-WP-021C07B](tasks/P00-PWA-AUTH-WP-021C07B.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C07B/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C07C | BOTH | P00-PWA-AUTH-WP-021C07B | [P00-PWA-AUTH-WP-021C07C](tasks/P00-PWA-AUTH-WP-021C07C.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C07C/verification.md) |
| DONE | P00-PWA-AUTH-WP-021C08 | AI | P00-PWA-AUTH-WP-021C07 | [P00-PWA-AUTH-WP-021C08](tasks/P00-PWA-AUTH-WP-021C08.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C08/evidence-map.md) |
| DONE | P00-PWA-AUTH-WP-021C | BOTH | P00-PWA-AUTH-WP-021C08 | [P00-PWA-AUTH-WP-021C](tasks/P00-PWA-AUTH-WP-021C.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021C/scope-review.md) |
| DONE | P00-PWA-AUTH-WP-021 | AI | P00-PWA-AUTH-WP-021C | [P00-PWA-AUTH-WP-021](tasks/P00-PWA-AUTH-WP-021.md) · [شواهد](evidence/P00-PWA-AUTH-WP-021/scope-review.md) |
| DONE | P00-PWA-AUTH-WEB-022A | BOTH | P00-PWA-AUTH-WP-021C07C | [P00-PWA-AUTH-WEB-022A](tasks/P00-PWA-AUTH-WEB-022A.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022A/verification.md) |
| DONE | P00-PWA-AUTH-WEB-022B | BOTH | P00-PWA-AUTH-WEB-022A | [P00-PWA-AUTH-WEB-022B](tasks/P00-PWA-AUTH-WEB-022B.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022B/verification.md) |
| DONE | P00-PWA-AUTH-WEB-022C | BOTH | P00-PWA-AUTH-WEB-022B | [P00-PWA-AUTH-WEB-022C](tasks/P00-PWA-AUTH-WEB-022C.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022C/verification.md) |
| DONE | P00-PWA-AUTH-WEB-022D | BOTH | P00-PWA-AUTH-WEB-022C | [P00-PWA-AUTH-WEB-022D](tasks/P00-PWA-AUTH-WEB-022D.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022D/verification.md) |
| DONE | P00-PWA-AUTH-WEB-022E | AI | P00-PWA-AUTH-WEB-022D | [P00-PWA-AUTH-WEB-022E](tasks/P00-PWA-AUTH-WEB-022E.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022E/verification.md) |
| DONE | P00-PWA-AUTH-WEB-022 | AI | P00-PWA-AUTH-WEB-022F, P00-PWA-AUTH-WEB-022G, P00-PWA-AUTH-WEB-022H | [P00-PWA-AUTH-WEB-022](tasks/P00-PWA-AUTH-WEB-022.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022/evidence-map.md) |
| DONE | P00-PWA-AUTH-WEB-022F | BOTH | P00-PWA-AUTH-WP-021 | [P00-PWA-AUTH-WEB-022F](tasks/P00-PWA-AUTH-WEB-022F.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022F/evidence-map.md) |
| DONE | P00-PWA-AUTH-WEB-022G | AI | P00-PWA-AUTH-WEB-022F | [P00-PWA-AUTH-WEB-022G](tasks/P00-PWA-AUTH-WEB-022G.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022G/evidence-map.md) |
| DONE | P00-PWA-AUTH-WEB-022H | AI | P00-PWA-AUTH-WEB-022G | [P00-PWA-AUTH-WEB-022H](tasks/P00-PWA-AUTH-WEB-022H.md) · [شواهد](evidence/P00-PWA-AUTH-WEB-022H/evidence-map.md) |
| DONE | P00-PWA-AUTH-QA-023 | BOTH | P00-PWA-AUTH-WEB-022 | [P00-PWA-AUTH-QA-023](tasks/P00-PWA-AUTH-QA-023.md) · [شواهد](evidence/P00-PWA-AUTH-QA-023/evidence-map.md) |
| DONE | P00-API-ERROR-CONTRACT-028 | BOTH | P00-PWA-AUTH-CODE-020 | [P00-API-ERROR-CONTRACT-028](tasks/P00-API-ERROR-CONTRACT-028.md) · [شواهد](evidence/P00-API-ERROR-CONTRACT-028/verification.md) |
| DONE | P00-QA-COMPAT-024 | AI | P00-QA-MANUAL-018 | [P00-QA-COMPAT-024](tasks/P00-QA-COMPAT-024.md) · [شواهد](evidence/P00-QA-COMPAT-024/verification.md) |
| DONE | P00-QA-COMPAT-025 | AI | P00-QA-COMPAT-024 | [P00-QA-COMPAT-025](tasks/P00-QA-COMPAT-025.md) · [شواهد](evidence/P00-QA-COMPAT-025/verification.md) |
| DONE | P00-QA-COMPAT-026 | AI | P00-QA-COMPAT-024, P00-QA-COMPAT-025 | [P00-QA-COMPAT-026](tasks/P00-QA-COMPAT-026.md) · [شواهد](evidence/P00-QA-COMPAT-026/verification.md) |
| DONE | P00-QA-COMPAT-027 | BOTH | P00-QA-COMPAT-026 | [P00-QA-COMPAT-027](tasks/P00-QA-COMPAT-027.md) · [شواهد](evidence/P00-QA-COMPAT-027/verification.md) |
| DONE | P00-PROGRAM-DISC-001 | BOTH | — | [P00-PROGRAM-DISC-001](tasks/P00-PROGRAM-DISC-001.md) · [شواهد](evidence/P00-PROGRAM-DISC-001/summary.md) |
| DONE | P00-PROGRAM-DISC-002 | BOTH | P00-PROGRAM-DISC-001 | [P00-PROGRAM-DISC-002](tasks/P00-PROGRAM-DISC-002.md) · [شواهد](evidence/P00-PROGRAM-DISC-002/summary.md) |
| DONE | P00-PROGRAM-ADR-003 | BOTH | P00-PROGRAM-DISC-002 | [P00-PROGRAM-ADR-003](tasks/P00-PROGRAM-ADR-003.md) · [شواهد](evidence/P00-PROGRAM-ADR-003/summary.md) |
| DONE | P00-ARCH-ADR-004 | BOTH | P00-PROGRAM-ADR-003 | [P00-ARCH-ADR-004](tasks/P00-ARCH-ADR-004.md) · [شواهد](evidence/P00-ARCH-ADR-004/summary.md) |
| DONE | P00-MANIFEST-DISC-005 | AI | P00-ARCH-ADR-004 | [P00-MANIFEST-DISC-005](tasks/P00-MANIFEST-DISC-005.md) · [شواهد](evidence/P00-MANIFEST-DISC-005/summary.md) |
| DONE | P00-CORE-DISC-006 | AI | P00-MANIFEST-DISC-005 | [P00-CORE-DISC-006](tasks/P00-CORE-DISC-006.md) · [شواهد](evidence/P00-CORE-DISC-006/summary.md) |
| DONE | P00-QA-DISC-007 | BOTH | P00-CORE-DISC-006 | [P00-QA-DISC-007](tasks/P00-QA-DISC-007.md) · [شواهد](evidence/P00-QA-DISC-007/summary.md) |
| DONE | P00-QA-DATA-008 | BOTH | P00-QA-DISC-007 | [P00-QA-DATA-008](tasks/P00-QA-DATA-008.md) · [شواهد](evidence/P00-QA-DATA-008/summary.md) |
| DONE | P00-QA-OPS-009 | AI | P00-QA-DATA-008 | [P00-QA-OPS-009](tasks/P00-QA-OPS-009.md) · [شواهد](evidence/P00-QA-OPS-009/summary.md) |
| DONE | P00-QA-OPS-010 | BOTH | P00-QA-OPS-009 | [P00-QA-OPS-010](tasks/P00-QA-OPS-010.md) · [شواهد](evidence/P00-QA-OPS-010/summary.md) |
| DONE | P00-PROGRAM-CODE-011 | AI | P00-QA-OPS-010 | [P00-PROGRAM-CODE-011](tasks/P00-PROGRAM-CODE-011.md) · [شواهد](evidence/P00-PROGRAM-CODE-011/summary.md) |
| DONE | P00-PROGRAM-OPS-012 | BOTH | P00-PROGRAM-CODE-011 | [P00-PROGRAM-OPS-012](tasks/P00-PROGRAM-OPS-012.md) · [شواهد](evidence/P00-PROGRAM-OPS-012/summary.md) |
| DONE | P00-SECURITY-DISC-013 | BOTH | P00-PROGRAM-OPS-012 | [P00-SECURITY-DISC-013](tasks/P00-SECURITY-DISC-013.md) · [شواهد](evidence/P00-SECURITY-DISC-013/summary.md) |
| DONE | P00-OBSERVABILITY-ADR-014 | BOTH | P00-SECURITY-DISC-013 | [P00-OBSERVABILITY-ADR-014](tasks/P00-OBSERVABILITY-ADR-014.md) · [شواهد](evidence/P00-OBSERVABILITY-ADR-014/summary.md) |
| DONE | P00-BUSINESS-BIZ-015 | HUMAN | P00-OBSERVABILITY-ADR-014 | [P00-BUSINESS-BIZ-015](tasks/P00-BUSINESS-BIZ-015.md) · [شواهد](evidence/P00-BUSINESS-BIZ-015/summary.md) |
| DONE | P00-BUSINESS-BIZ-016 | HUMAN | P00-BUSINESS-BIZ-015 | [P00-BUSINESS-BIZ-016](tasks/P00-BUSINESS-BIZ-016.md) · [مستند بررسی](business/LEADS_PARTNERS.md) |
| DONE | P00-BUSINESS-BIZ-017 | HUMAN/EXTERNAL | P00-BUSINESS-BIZ-016 | [P00-BUSINESS-BIZ-017](tasks/P00-BUSINESS-BIZ-017.md) · [مستند بررسی](business/MARKETPLACE_TERMS.md) |
| DONE | P00-QA-MANUAL-018 | BOTH | P00-BUSINESS-BIZ-017 | [P00-QA-MANUAL-018](tasks/P00-QA-MANUAL-018.md) · [backend-profiles-20261014](evidence/P00-QA-MANUAL-018/backend-profiles-20261014.md) · [business-validity-20261014](evidence/P00-QA-MANUAL-018/business-validity-20261014.md) · [inventory-20261014](evidence/P00-QA-MANUAL-018/inventory-20261014.md) · [ios-status-20261014](evidence/P00-QA-MANUAL-018/ios-status-20261014.md) · [pwa-auth-error-and-session-gap-20261020](evidence/P00-QA-MANUAL-018/pwa-auth-error-and-session-gap-20261020.md) · [pwa-commerce-fixture-20261020](evidence/P00-QA-MANUAL-018/pwa-commerce-fixture-20261020.md) · [reference-environments-20261014](evidence/P00-QA-MANUAL-018/reference-environments-20261014.md) · [revalidation-20261014](evidence/P00-QA-MANUAL-018/revalidation-20261014.md) · [secret-scan-20261014](evidence/P00-QA-MANUAL-018/secret-scan-20261014.md) · [web-smoke-20261014](evidence/P00-QA-MANUAL-018/web-smoke-20261014.md) · [wordpress-compatibility-20261014](evidence/P00-QA-MANUAL-018/wordpress-compatibility-20261014.md) |
| DONE | P00-PROGRAM-GATE-019 | HUMAN | P00-QA-MANUAL-018 | [P00-PROGRAM-GATE-019](tasks/P00-PROGRAM-GATE-019.md) · [شواهد](evidence/P00-PROGRAM-GATE-019/summary.md) |

<a id="queue-01"></a>

### P01 — Stop-Ship Security و صحت تراکنش

> تصمیم مالک در ۲۰۲۶-۱۰-۲۸: این فاز به‌صورت baseline و routing بسته شده است. `DONE` در این جدول برای کارت‌های انتقال‌یافته فقط یعنی «دامنه و مسئولیت به کارت مقصد منتقل شد»؛ PASS امنیتی، پرداخت یا انتشار نیست. منطق کسب‌وکار، policy و state-machine تا حد امکان در `core/**`/feature یا kernel مشترک backend پیاده می‌شود و هر platform فقط adapter، lifecycle و secure storage بومی خود را دارد. مرجع کامل مقصدها: `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md`.

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P01-SECURITY-DISC-001 | BOTH | P00-PROGRAM-GATE-019 | [P01-SECURITY-DISC-001](tasks/P01-SECURITY-DISC-001.md) · [گزارش تکمیل](tasks/P01-SECURITY-DISC-001.md#completion-record) |
| DONE | P01-SECURITY-OPS-002 | HUMAN | P01-SECURITY-DISC-001 | [P01-SECURITY-OPS-002](tasks/P01-SECURITY-OPS-002.md) · [MANUAL_QA](evidence/P01-SECURITY-OPS-002/MANUAL_QA.md) · [revalidation-20261027](evidence/P01-SECURITY-OPS-002/revalidation-20261027.md) |
| DONE | P01-QA-OPS-003A01 | AI | P01-SECURITY-OPS-002 | [P01-QA-OPS-003A01](tasks/P01-QA-OPS-003A01.md) · [شواهد](evidence/P01-QA-OPS-003A01/summary.md) |
| DONE | P01-QA-OPS-003A02 | AI | P01-QA-OPS-003A01 | [P01-QA-OPS-003A02](tasks/P01-QA-OPS-003A02.md) · [شواهد](evidence/P01-QA-OPS-003A02/summary.md) |
| DONE | P01-QA-OPS-003A | AI | P01-SECURITY-OPS-002 | [P01-QA-OPS-003A](tasks/P01-QA-OPS-003A.md) · [مستند بررسی](evidence/P01-QA-OPS-003A02/summary.md) |
| DONE | P01-SECURITY-CODE-003 | AI | P01-QA-OPS-003A02 | [P01-SECURITY-CODE-003](tasks/P01-SECURITY-CODE-003.md) · [RESULTS](evidence/P01-SECURITY-CODE-003/RESULTS.md) · [manual-qa-20261028](evidence/P01-SECURITY-CODE-003/manual-qa-20261028.md) · [revalidation-20261027](evidence/P01-SECURITY-CODE-003/revalidation-20261027.md) |
| DONE | P01-SECURITY-CODE-004 | BOTH | P01-SECURITY-CODE-003 | [P01-SECURITY-CODE-004](tasks/P01-SECURITY-CODE-004.md) · [RESULTS](evidence/P01-SECURITY-CODE-004/RESULTS.md) · [manual-qa-20261028](evidence/P01-SECURITY-CODE-004/manual-qa-20261028.md) |
| DONE | P01-SECURITY-CODE-005 | BOTH | P01-SECURITY-CODE-004 | [P01-SECURITY-CODE-005](tasks/P01-SECURITY-CODE-005.md) · [شواهد](evidence/P01-SECURITY-CODE-005/platform-scope-transfer-20261028.md) |
| DONE | P01-SECURITY-CODE-005A | AI | P01-SECURITY-CODE-004 | [P01-SECURITY-CODE-005A](tasks/P01-SECURITY-CODE-005A.md) · [مستند بررسی](../core/data/src/androidMain/kotlin/com/kazemieh/data/local/SettingsFactory.android.kt) |
| DONE | P01-SECURITY-CODE-005B | AI | P01-SECURITY-CODE-005A | [P01-SECURITY-CODE-005B](tasks/P01-SECURITY-CODE-005B.md) · [شواهد](evidence/P01-SECURITY-CODE-005B/deferral-decision-20261028.md) |
| DONE | P01-SECURITY-CODE-005C | BOTH | P01-SECURITY-CODE-005B | [P01-SECURITY-CODE-005C](tasks/P01-SECURITY-CODE-005C.md) · [deferral-decision-20261028](evidence/P01-SECURITY-CODE-005C/deferral-decision-20261028.md) · [verification](evidence/P01-SECURITY-CODE-005C/verification.md) |
| DONE | P01-SECURITY-CODE-005D | AI | P01-SECURITY-CODE-005C | [P01-SECURITY-CODE-005D](tasks/P01-SECURITY-CODE-005D.md) · [verification-20261028](evidence/P01-SECURITY-CODE-005D/verification-20261028.md) · [verification](evidence/P01-SECURITY-CODE-005D/verification.md) |
| DONE | P01-SECURITY-ADR-030 | BOTH | P01-SECURITY-CODE-005D | [P01-SECURITY-ADR-030](tasks/P01-SECURITY-ADR-030.md) · [شواهد](evidence/P01-SECURITY-ADR-030/decision-20261028.md) |
| DONE | P01-SECURITY-CODE-005E | AI | P01-SECURITY-CODE-005D | [P01-SECURITY-CODE-005E](tasks/P01-SECURITY-CODE-005E.md) · [شواهد](evidence/P01-SECURITY-CODE-005E/verification.md) |
| DONE | P01-SECURITY-CODE-006 | AI | P01-SECURITY-CODE-005 | [P01-SECURITY-CODE-006](tasks/P01-SECURITY-CODE-006.md) · [EVIDENCE](evidence/P01-SECURITY-CODE-006/EVIDENCE.md) · [evidence-map](evidence/P01-SECURITY-CODE-006/evidence-map.md) |
| DONE | P01-PAYMENT-CODE-007 | BOTH | P01-SECURITY-CODE-006 | [P01-PAYMENT-CODE-007](tasks/P01-PAYMENT-CODE-007.md) · [EVIDENCE](evidence/P01-PAYMENT-CODE-007/EVIDENCE.md) · [platform-scope-transfer-20261028](evidence/P01-PAYMENT-CODE-007/platform-scope-transfer-20261028.md) |
| DONE | P01-PAYMENT-CODE-008 | BOTH | P01-PAYMENT-CODE-007 | [P01-PAYMENT-CODE-008](tasks/P01-PAYMENT-CODE-008.md) · [شواهد](evidence/P01-PAYMENT-CODE-008/EVIDENCE.md) |
| DONE | P01-PAYMENT-CODE-009 | BOTH | P01-PAYMENT-CODE-008 | [P01-PAYMENT-CODE-009](tasks/P01-PAYMENT-CODE-009.md) · [شواهد](evidence/P01-PAYMENT-CODE-009/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-010 | BOTH | P01-PAYMENT-CODE-009 | [P01-WPPLUGIN-SEC-010](tasks/P01-WPPLUGIN-SEC-010.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-010/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-011 | BOTH | P01-WPPLUGIN-SEC-010 | [P01-WPPLUGIN-SEC-011](tasks/P01-WPPLUGIN-SEC-011.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-011/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-012 | BOTH | P01-WPPLUGIN-SEC-011 | [P01-WPPLUGIN-SEC-012](tasks/P01-WPPLUGIN-SEC-012.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-012/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-013 | BOTH | P01-WPPLUGIN-SEC-012 | [P01-WPPLUGIN-SEC-013](tasks/P01-WPPLUGIN-SEC-013.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-013/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-014 | BOTH | P01-WPPLUGIN-SEC-013 | [P01-WPPLUGIN-SEC-014](tasks/P01-WPPLUGIN-SEC-014.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-014/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-CODE-015 | BOTH | P01-WPPLUGIN-SEC-014 | [P01-WPPLUGIN-CODE-015](tasks/P01-WPPLUGIN-CODE-015.md) · [شواهد](evidence/P01-WPPLUGIN-CODE-015/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-CODE-016 | BOTH | P01-WPPLUGIN-CODE-015 | [P01-WPPLUGIN-CODE-016](tasks/P01-WPPLUGIN-CODE-016.md) · [شواهد](evidence/P01-WPPLUGIN-CODE-016/EVIDENCE.md) |
| DONE | P01-PAYMENT-SEC-017 | BOTH | P01-WPPLUGIN-CODE-016 | [P01-PAYMENT-SEC-017](tasks/P01-PAYMENT-SEC-017.md) · [شواهد](evidence/P01-PAYMENT-SEC-017/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-SEC-018 | BOTH | P01-PAYMENT-SEC-017 | [P01-WPPLUGIN-SEC-018](tasks/P01-WPPLUGIN-SEC-018.md) · [شواهد](evidence/P01-WPPLUGIN-SEC-018/EVIDENCE.md) |
| DONE | P01-SECURITY-CODE-019 | AI | P01-WPPLUGIN-SEC-018 | [P01-SECURITY-CODE-019](tasks/P01-SECURITY-CODE-019.md) · [شواهد](evidence/P01-SECURITY-CODE-019/EVIDENCE.md) |
| DONE | P01-QA-AUTO-020 | AI | P01-SECURITY-CODE-019 | [P01-QA-AUTO-020](tasks/P01-QA-AUTO-020.md) · [شواهد](evidence/P01-QA-AUTO-020/EVIDENCE.md) |
| DONE | P01-QA-MANUAL-021 | HUMAN | P01-QA-AUTO-020 | [P01-QA-MANUAL-021](tasks/P01-QA-MANUAL-021.md) · [شواهد](evidence/P01-QA-MANUAL-021/EVIDENCE.md) |
| DONE | P01-SPRING-SEC-024 | BOTH | P01-QA-MANUAL-021 | [P01-SPRING-SEC-024](tasks/P01-SPRING-SEC-024.md) · [شواهد](evidence/P01-SPRING-SEC-024/EVIDENCE.md) |
| DONE | P01-SPRING-SEC-025 | BOTH | P01-SPRING-SEC-024 | [P01-SPRING-SEC-025](tasks/P01-SPRING-SEC-025.md) · [شواهد](evidence/P01-SPRING-SEC-025/EVIDENCE.md) |
| DONE | P01-SPRING-SEC-026 | BOTH | P01-SPRING-SEC-025 | [P01-SPRING-SEC-026](tasks/P01-SPRING-SEC-026.md) · [شواهد](evidence/P01-SPRING-SEC-026/EVIDENCE.md) |
| DONE | P01-SPRING-DATA-027 | BOTH | P01-SPRING-SEC-026 | [P01-SPRING-DATA-027](tasks/P01-SPRING-DATA-027.md) · [شواهد](evidence/P01-SPRING-DATA-027/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-DATA-028 | BOTH | P01-SPRING-DATA-027 | [P01-WPPLUGIN-DATA-028](tasks/P01-WPPLUGIN-DATA-028.md) · [شواهد](evidence/P01-WPPLUGIN-DATA-028/EVIDENCE.md) |
| DONE | P01-WPPLUGIN-ARCH-029 | BOTH | P01-WPPLUGIN-DATA-028 | [P01-WPPLUGIN-ARCH-029](tasks/P01-WPPLUGIN-ARCH-029.md) · [شواهد](evidence/P01-WPPLUGIN-ARCH-029/EVIDENCE.md) |
| DONE | P01-SECURITY-SEC-022 | BOTH | P01-WPPLUGIN-ARCH-029 | [P01-SECURITY-SEC-022](tasks/P01-SECURITY-SEC-022.md) · [شواهد](evidence/P01-SECURITY-SEC-022/EVIDENCE.md) |
| DONE | P01-SECURITY-GATE-023 | HUMAN | P01-SECURITY-SEC-022 | [P01-SECURITY-GATE-023](tasks/P01-SECURITY-GATE-023.md) · [شواهد](evidence/P01-SECURITY-GATE-023/EVIDENCE.md) |

<a id="queue-02"></a>

### P02 — Engineering Foundation و Quality Harness

بازبینی ۲۷ دسامبر ۲۰۲۶: اجرای کنترل وابستگی فیچرها در مسیر عادی build و PR، بازتولید قفل مانیفست‌های Plugin Check در checkout ویندوز و بازبینی جاری گیت Foundation باز هستند. [شواهد ممیزی](evidence/P02-STATUS-AUDIT-20261227/summary.md).

| Status | Task ID | Owner | Depends on | کارت |
|--------|---|---|---|---|
| DONE   | P02-CORE-DISC-001 | AI | P01-SECURITY-GATE-023 | [P02-CORE-DISC-001](tasks/P02-CORE-DISC-001.md) · [شواهد](evidence/P02-CORE-DISC-001/EVIDENCE.md) |
| DONE   | P02-CORE-CODE-002 | AI | P02-CORE-DISC-001 | [P02-CORE-CODE-002](tasks/P02-CORE-CODE-002.md) · [شواهد](evidence/P02-CORE-CODE-002/EVIDENCE.md) |
| DONE   | P02-CORE-ADR-003 | BOTH | P02-CORE-CODE-002 | [P02-CORE-ADR-003](tasks/P02-CORE-ADR-003.md) · [شواهد](evidence/P02-CORE-ADR-003/EVIDENCE.md) |
| DONE   | P02-CORE-CODE-004 | AI | P02-CORE-ADR-003 | [P02-CORE-CODE-004](tasks/P02-CORE-CODE-004.md) · [شواهد](evidence/P02-CORE-CODE-004/EVIDENCE.md) |
| DONE   | P02-CORE-CODE-005A | AI | P02-CORE-CODE-004 | [P02-CORE-CODE-005A](tasks/P02-CORE-CODE-005A.md) · [شواهد](evidence/P02-CORE-CODE-005A/EVIDENCE.md) |
| DONE   | P02-CORE-CODE-005B | AI | P02-CORE-CODE-005A | [P02-CORE-CODE-005B](tasks/P02-CORE-CODE-005B.md) · [شواهد](evidence/P02-CORE-CODE-005B/EVIDENCE.md) |
| DONE   | P02-CORE-CODE-005C | AI | P02-CORE-CODE-005B | [P02-CORE-CODE-005C](tasks/P02-CORE-CODE-005C.md) · [شواهد](evidence/P02-CORE-CODE-005C/EVIDENCE.md) |
| DONE | P02-QA-CODE-006 | AI | P02-CORE-CODE-005C | [P02-QA-CODE-006](tasks/P02-QA-CODE-006.md) · [EVIDENCE](evidence/P02-QA-CODE-006/EVIDENCE.md) · [verification-20261028](evidence/P02-QA-CODE-006/verification-20261028.md) |
| DONE | P02-QA-CODE-007A | AI | P02-QA-CODE-006 | [P02-QA-CODE-007A](tasks/P02-QA-CODE-007A.md) · [شواهد](evidence/P02-QA-CODE-007A/inventory-20261031.md) |
| DONE | P02-QA-CODE-007B1 | AI | P02-QA-CODE-007A | [P02-QA-CODE-007B1](tasks/P02-QA-CODE-007B1.md) · [شواهد](evidence/P02-QA-CODE-007B1/verification-20261031.md) |
| DONE | P02-QA-CODE-007B | AI | P02-QA-CODE-007B1 | [P02-QA-CODE-007B](tasks/P02-QA-CODE-007B.md) · [شواهد](evidence/P02-QA-CODE-007B/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C1 | AI | P02-QA-CODE-007B | [P02-QA-CODE-007C1](tasks/P02-QA-CODE-007C1.md) · [شواهد](evidence/P02-QA-CODE-007C1/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C2 | AI | P02-QA-CODE-007C1 | [P02-QA-CODE-007C2](tasks/P02-QA-CODE-007C2.md) · [شواهد](evidence/P02-QA-CODE-007C2/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C3 | AI | P02-QA-CODE-007C2 | [P02-QA-CODE-007C3](tasks/P02-QA-CODE-007C3.md) · [شواهد](evidence/P02-QA-CODE-007C3/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C4 | AI | P02-QA-CODE-007C3 | [P02-QA-CODE-007C4](tasks/P02-QA-CODE-007C4.md) · [شواهد](evidence/P02-QA-CODE-007C4/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C5 | AI | P02-QA-CODE-007C4 | [P02-QA-CODE-007C5](tasks/P02-QA-CODE-007C5.md) · [شواهد](evidence/P02-QA-CODE-007C5/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C6A | AI | P02-QA-CODE-007C5 | [P02-QA-CODE-007C6A](tasks/P02-QA-CODE-007C6A.md) · [شواهد](evidence/P02-QA-CODE-007C6A/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C6B | AI | P02-QA-CODE-007C6A | [P02-QA-CODE-007C6B](tasks/P02-QA-CODE-007C6B.md) · [شواهد](evidence/P02-QA-CODE-007C6B/checkpoint-20261031.md) |
| DONE | P02-QA-CODE-007C6 | AI | P02-QA-CODE-007C6B | [P02-QA-CODE-007C6](tasks/P02-QA-CODE-007C6.md) · [decomposition-20261031](evidence/P02-QA-CODE-007C6/decomposition-20261031.md) · [verification-20261031](evidence/P02-QA-CODE-007C6/verification-20261031.md) |
| DONE | P02-QA-CODE-007C | AI | P02-QA-CODE-007C6 | [P02-QA-CODE-007C](tasks/P02-QA-CODE-007C.md) · [decomposition-20261031](evidence/P02-QA-CODE-007C/decomposition-20261031.md) · [verification-20261031](evidence/P02-QA-CODE-007C/verification-20261031.md) |
| DONE | P02-QA-CODE-007 | AI | P02-QA-CODE-007C | [P02-QA-CODE-007](tasks/P02-QA-CODE-007.md) · [EVIDENCE](evidence/P02-QA-CODE-007/EVIDENCE.md) · [scope-review-20261028](evidence/P02-QA-CODE-007/scope-review-20261028.md) · [verification-20261031](evidence/P02-QA-CODE-007/verification-20261031.md) |
| DONE   | P02-QA-CODE-008 | AI | P02-QA-CODE-007 | [P02-QA-CODE-008](tasks/P02-QA-CODE-008.md) · [شواهد](evidence/P02-QA-CODE-008/EVIDENCE.md) |
| DONE | P02-CI-CODE-009A | AI | P02-QA-CODE-008 | [P02-CI-CODE-009A](tasks/P02-CI-CODE-009A.md) · [شواهد](evidence/P02-CI-CODE-009A/checkpoint-20261031.md) |
| DONE | P02-CI-CODE-009B | AI | P02-CI-CODE-009A | [P02-CI-CODE-009B](tasks/P02-CI-CODE-009B.md) · [شواهد](evidence/P02-CI-CODE-009B/verification-20261031.md) |
| DONE | P02-CI-CODE-009 | AI | P02-CI-CODE-009B | [P02-CI-CODE-009](tasks/P02-CI-CODE-009.md) · [EVIDENCE](evidence/P02-CI-CODE-009/EVIDENCE.md) · [decomposition-20261031](evidence/P02-CI-CODE-009/decomposition-20261031.md) · [verification-20261031](evidence/P02-CI-CODE-009/verification-20261031.md) |
| DONE | P02-CI-CODE-010A | AI | P02-CI-CODE-009 | [P02-CI-CODE-010A](tasks/P02-CI-CODE-010A.md) · [شواهد](evidence/P02-CI-CODE-010A/checkpoint-20261031.md) |
| DONE | P02-CI-CODE-010B | AI | P02-CI-CODE-010A | [P02-CI-CODE-010B](tasks/P02-CI-CODE-010B.md) · [شواهد](evidence/P02-CI-CODE-010B/checkpoint-20261031.md) |
| DONE | P02-CI-CODE-010C1 | AI | P02-CI-CODE-010B | [P02-CI-CODE-010C1](tasks/P02-CI-CODE-010C1.md) · [شواهد](evidence/P02-CI-CODE-010C1/triage-20261031.md) |
| DONE | P02-SEC-CODE-010C1A | AI | P02-CI-CODE-010C1 | [P02-SEC-CODE-010C1A](tasks/P02-SEC-CODE-010C1A.md) · [شواهد](evidence/P02-SEC-CODE-010C1A/verification.md) |
| DONE | P02-SEC-CODE-010C1B | AI | P02-CI-CODE-010C1 | [P02-SEC-CODE-010C1B](tasks/P02-SEC-CODE-010C1B.md) · [شواهد](evidence/P02-SEC-CODE-010C1B/verification.md) |
| DONE | P02-CI-CODE-010C2A | AI | P02-SEC-CODE-010C1A, P02-SEC-CODE-010C1B | [P02-CI-CODE-010C2A](tasks/P02-CI-CODE-010C2A.md) · [شواهد](evidence/P02-CI-CODE-010C2A/detekt-baseline-20261101.md) |
| DONE | P02-CI-CODE-010C2B1 | AI | P02-CI-CODE-010C2A | [P02-CI-CODE-010C2B1](tasks/P02-CI-CODE-010C2B1.md) · [شواهد](evidence/P02-CI-CODE-010C2B1/triage-20261101.md) |
| DONE | P02-SEC-CODE-010C2B1A | AI | P02-CI-CODE-010C2B1 | [P02-SEC-CODE-010C2B1A](tasks/P02-SEC-CODE-010C2B1A.md) · [شواهد](evidence/P02-SEC-CODE-010C2B1A/qa-20261101.md) |
| DONE | P02-CI-CODE-010C2B2 | AI | P02-CI-CODE-010C2B1 | [P02-CI-CODE-010C2B2](tasks/P02-CI-CODE-010C2B2.md) · [شواهد](evidence/P02-CI-CODE-010C2B2/triage-20261101.md) |
| DONE | P02-SEC-CODE-010C2B2A1 | AI | P02-CI-CODE-010C2B2 | [P02-SEC-CODE-010C2B2A1](tasks/P02-SEC-CODE-010C2B2A1.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A1/qa-20261101.md) |
| DONE | P02-SEC-CODE-010C2B2A2 | AI | P02-SEC-CODE-010C2B2A1 | [P02-SEC-CODE-010C2B2A2](tasks/P02-SEC-CODE-010C2B2A2.md) · [blocker](evidence/P02-SEC-CODE-010C2B2A2/blocker.md) · [verification](evidence/P02-SEC-CODE-010C2B2A2/verification.md) |
| DONE | P02-SEC-DISC-010C2B2A2A | AI | P02-SEC-CODE-010C2B2A1 | [P02-SEC-DISC-010C2B2A2A](tasks/P02-SEC-DISC-010C2B2A2A.md) · [شواهد](evidence/P02-SEC-DISC-010C2B2A2A/design.md) |
| DONE | P02-SEC-CODE-010C2B2A2B | AI | P02-SEC-DISC-010C2B2A2A | [P02-SEC-CODE-010C2B2A2B](tasks/P02-SEC-CODE-010C2B2A2B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B/verification.md) |
| DONE | P02-SEC-CODE-010C2B2A2B1 | AI | P02-SEC-DISC-010C2B2A2A | [P02-SEC-CODE-010C2B2A2B1](tasks/P02-SEC-CODE-010C2B2A2B1.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B1/verification.md) |
| DONE | P02-SEC-CODE-010C2B2A2B2 | AI | P02-SEC-CODE-010C2B2A2B1 | [P02-SEC-CODE-010C2B2A2B2](tasks/P02-SEC-CODE-010C2B2A2B2.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B2/verification.md) |
| DONE | P02-SEC-CODE-010C2B2A2B2A | AI | P02-SEC-CODE-010C2B2A2B1 | [P02-SEC-CODE-010C2B2A2B2A](tasks/P02-SEC-CODE-010C2B2A2B2A.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B2A/verification.md) |
| DONE | P02-SEC-CODE-010C2B2A2B2B | AI | P02-SEC-CODE-010C2B2A2B2A | [P02-SEC-CODE-010C2B2A2B2B](tasks/P02-SEC-CODE-010C2B2A2B2B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B2B/verification.md) |
| DONE | P02-SEC-REVIEW-010C2B2A2B2D | AI | P02-SEC-CODE-010C2B2A2B2B | [P02-SEC-REVIEW-010C2B2A2B2D](tasks/P02-SEC-REVIEW-010C2B2A2B2D.md) · [شواهد](evidence/P02-SEC-REVIEW-010C2B2A2B2D/design.md) |
| DONE | P02-SEC-CODE-010C2B2A2B2E | AI | P02-SEC-CODE-010C2B2A2B3 | [P02-SEC-CODE-010C2B2A2B2E](tasks/P02-SEC-CODE-010C2B2A2B2E.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B2E/verification.md) |
| DONE | P02-SEC-QA-010C2B2A2B2C | AI | P02-SEC-CODE-010C2B2A2B2E | [P02-SEC-QA-010C2B2A2B2C](tasks/P02-SEC-QA-010C2B2A2B2C.md) · [native-compatibility-failure](evidence/P02-SEC-QA-010C2B2A2B2C/native-compatibility-failure.md) · [verification](evidence/P02-SEC-QA-010C2B2A2B2C/verification.md) |
| DONE | P02-SEC-CODE-010C2B2A2B3 | AI | P02-SEC-CODE-010C2B2A2B2B | [P02-SEC-CODE-010C2B2A2B3](tasks/P02-SEC-CODE-010C2B2A2B3.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2A2B3/verification.md) |
| DONE | P02-SEC-QA-010C2B2A2C | AI | P02-SEC-CODE-010C2B2A2B | [P02-SEC-QA-010C2B2A2C](tasks/P02-SEC-QA-010C2B2A2C.md) · [شواهد](evidence/P02-SEC-QA-010C2B2A2C/verification.md) |
| DONE | P02-SEC-CODE-010C2B2B | AI | P02-CI-CODE-010C2B2 | [P02-SEC-CODE-010C2B2B](tasks/P02-SEC-CODE-010C2B2B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B2B/qa-20261101.md) |
| DONE | P02-CI-CODE-010C2B3 | AI | P02-CI-CODE-010C2B2 | [P02-CI-CODE-010C2B3](tasks/P02-CI-CODE-010C2B3.md) · [شواهد](evidence/P02-CI-CODE-010C2B3/triage-20261101.md) |
| DONE | P02-SEC-CODE-010C2B3A1 | AI | P02-CI-CODE-010C2B3 | [P02-SEC-CODE-010C2B3A1](tasks/P02-SEC-CODE-010C2B3A1.md) · [شواهد](evidence/P02-SEC-CODE-010C2B3A1/verification.md) |
| DONE | P02-SEC-REVIEW-010C2B3A2A | AI | P02-CI-CODE-010C2B3 | [P02-SEC-REVIEW-010C2B3A2A](tasks/P02-SEC-REVIEW-010C2B3A2A.md) · [شواهد](evidence/P02-SEC-REVIEW-010C2B3A2A/verification.md) |
| DONE | P02-SEC-CODE-010C2B3A2B | AI | P02-SEC-REVIEW-010C2B3A2A | [P02-SEC-CODE-010C2B3A2B](tasks/P02-SEC-CODE-010C2B3A2B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B3A2B/verification.md) |
| DONE | P02-SEC-CODE-010C2B3A3 | AI | P02-CI-CODE-010C2B3 | [P02-SEC-CODE-010C2B3A3](tasks/P02-SEC-CODE-010C2B3A3.md) · [شواهد](evidence/P02-SEC-CODE-010C2B3A3/verification.md) |
| DONE | P02-PERF-REVIEW-010C2B3B1 | AI | P02-CI-CODE-010C2B3 | [P02-PERF-REVIEW-010C2B3B1](tasks/P02-PERF-REVIEW-010C2B3B1.md) · [شواهد](evidence/P02-PERF-REVIEW-010C2B3B1/verification.md) |
| DONE | P02-PERF-DISC-010C2B3B1A | AI | P02-PERF-REVIEW-010C2B3B1 | [P02-PERF-DISC-010C2B3B1A](tasks/P02-PERF-DISC-010C2B3B1A.md) · [شواهد](evidence/P02-PERF-DISC-010C2B3B1A/decision.md) |
| DONE | P02-PERF-REVIEW-010C2B3B2 | AI | P02-PERF-REVIEW-010C2B3B1 | [P02-PERF-REVIEW-010C2B3B2](tasks/P02-PERF-REVIEW-010C2B3B2.md) · [شواهد](evidence/P02-PERF-REVIEW-010C2B3B2/verification.md) |
| DONE | P02-PERF-REVIEW-010C2B3B3 | AI | P02-PERF-REVIEW-010C2B3B2 | [P02-PERF-REVIEW-010C2B3B3](tasks/P02-PERF-REVIEW-010C2B3B3.md) · [شواهد](evidence/P02-PERF-REVIEW-010C2B3B3/verification.md) |
| DONE | P02-CI-CODE-010C2B4 | AI | P02-CI-CODE-010C2B3 | [P02-CI-CODE-010C2B4](tasks/P02-CI-CODE-010C2B4.md) · [شواهد](evidence/P02-CI-CODE-010C2B4/triage.md) |
| DONE | P02-SEC-CODE-010C2B4A | AI | P02-CI-CODE-010C2B4 | [P02-SEC-CODE-010C2B4A](tasks/P02-SEC-CODE-010C2B4A.md) · [شواهد](evidence/P02-SEC-CODE-010C2B4A/verification.md) |
| DONE | P02-SEC-CODE-010C2B4B | AI | P02-SEC-CODE-010C2B4A | [P02-SEC-CODE-010C2B4B](tasks/P02-SEC-CODE-010C2B4B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B4B/verification.md) |
| DONE | P02-PERF-REVIEW-010C2B4C | AI | P02-SEC-CODE-010C2B4B | [P02-PERF-REVIEW-010C2B4C](tasks/P02-PERF-REVIEW-010C2B4C.md) · [شواهد](evidence/P02-PERF-REVIEW-010C2B4C/verification.md) |
| DONE | P02-PERF-REVIEW-010C2B4D | AI | P02-PERF-REVIEW-010C2B4C | [P02-PERF-REVIEW-010C2B4D](tasks/P02-PERF-REVIEW-010C2B4D.md) · [شواهد](evidence/P02-PERF-REVIEW-010C2B4D/verification.md) |
| DONE | P02-CI-CODE-010C2B5 | AI | P02-PERF-REVIEW-010C2B4D | [P02-CI-CODE-010C2B5](tasks/P02-CI-CODE-010C2B5.md) · [شواهد](evidence/P02-CI-CODE-010C2B5/triage.md) |
| DONE | P02-SEC-CODE-010C2B5A | AI | P02-CI-CODE-010C2B5 | [P02-SEC-CODE-010C2B5A](tasks/P02-SEC-CODE-010C2B5A.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5A/verification.md) |
| DONE | P02-SEC-CODE-010C2B5B | AI | P02-SEC-CODE-010C2B5A | [P02-SEC-CODE-010C2B5B](tasks/P02-SEC-CODE-010C2B5B.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5B/verification.md) |
| DONE | P02-SEC-CODE-010C2B5C | AI | P02-SEC-CODE-010C2B5B | [P02-SEC-CODE-010C2B5C](tasks/P02-SEC-CODE-010C2B5C.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5C/verification.md) |
| DONE | P02-SEC-CODE-010C2B5D1 | AI | P02-SEC-CODE-010C2B5C | [P02-SEC-CODE-010C2B5D1](tasks/P02-SEC-CODE-010C2B5D1.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5D1/verification.md) |
| DONE | P02-SEC-CODE-010C2B5D2 | AI | P02-SEC-CODE-010C2B5D1 | [P02-SEC-CODE-010C2B5D2](tasks/P02-SEC-CODE-010C2B5D2.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5D2/verification.md) |
| DONE | P02-SEC-CODE-010C2B5D3 | AI | P02-SEC-CODE-010C2B5D2 | [P02-SEC-CODE-010C2B5D3](tasks/P02-SEC-CODE-010C2B5D3.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5D3/verification.md) |
| DONE | P02-SEC-CODE-010C2B5D | AI | P02-SEC-CODE-010C2B5D3 | [P02-SEC-CODE-010C2B5D](tasks/P02-SEC-CODE-010C2B5D.md) · [شواهد](evidence/P02-SEC-CODE-010C2B5D/verification.md) |
| DONE | P02-CI-CODE-010C2B6 | AI | P02-SEC-CODE-010C2B5D | [P02-CI-CODE-010C2B6](tasks/P02-CI-CODE-010C2B6.md) · [شواهد](evidence/P02-CI-CODE-010C2B6/triage.md) |
| DONE | P02-CI-CODE-010C2C | AI | P02-CI-CODE-010C2B6 | [P02-CI-CODE-010C2C](tasks/P02-CI-CODE-010C2C.md) · [شواهد](evidence/P02-CI-CODE-010C2C/verification.md) |
| DONE | P02-CI-CODE-010C2D | AI | P02-CI-CODE-010C2C | [P02-CI-CODE-010C2D](tasks/P02-CI-CODE-010C2D.md) · [blocker](evidence/P02-CI-CODE-010C2D/blocker.md) · [phase-triage-20261109](evidence/P02-CI-CODE-010C2D/phase-triage-20261109.md) · [remote-ci](evidence/P02-CI-CODE-010C2D/remote-ci.md) |
| DONE | P02-CI-CODE-010C2 | AI | P02-CI-CODE-010C2D | [P02-CI-CODE-010C2](tasks/P02-CI-CODE-010C2.md) · [size-gate-20261101](evidence/P02-CI-CODE-010C2/size-gate-20261101.md) · [verification](evidence/P02-CI-CODE-010C2/verification.md) |
| DONE | P02-CI-CODE-010C3A | AI | P02-CI-CODE-010C2 | [P02-CI-CODE-010C3A](tasks/P02-CI-CODE-010C3A.md) · [شواهد](evidence/P02-CI-CODE-010C3A/summary.md) |
| DONE | P02-CI-CODE-010C3A1 | AI | P02-CI-CODE-010C3A | [P02-CI-CODE-010C3A1](tasks/P02-CI-CODE-010C3A1.md) · [شواهد](evidence/P02-CI-CODE-010C3A1/summary.md) |
| DONE | P02-CI-CODE-010C3B1A1 | AI | P02-CI-CODE-010C3A1 | [P02-CI-CODE-010C3B1A1](tasks/P02-CI-CODE-010C3B1A1.md) · [شواهد](evidence/P02-CI-CODE-010C3B1A1/summary.md) |
| DONE | P02-CI-CODE-010C3B1A2 | AI | P02-CI-CODE-010C3B1A1 | [P02-CI-CODE-010C3B1A2](tasks/P02-CI-CODE-010C3B1A2.md) · [شواهد](evidence/P02-CI-CODE-010C3B1A2/summary.md) |
| DONE | P02-CI-CODE-010C3B1B | AI | P02-CI-CODE-010C3B1A2 | [P02-CI-CODE-010C3B1B](tasks/P02-CI-CODE-010C3B1B.md) · [شواهد](evidence/P02-CI-CODE-010C3B1B/summary.md) |
| DONE | P02-CI-CODE-010C3B1C | AI | P02-CI-CODE-010C3B1B | [P02-CI-CODE-010C3B1C](tasks/P02-CI-CODE-010C3B1C.md) · [شواهد](evidence/P02-CI-CODE-010C3B1C/summary.md) |
| DONE | P02-CI-CODE-010C3B1D | AI | P02-CI-CODE-010C3B1C | [P02-CI-CODE-010C3B1D](tasks/P02-CI-CODE-010C3B1D.md) · [شواهد](evidence/P02-CI-CODE-010C3B1D/summary.md) |
| DONE | P02-CI-CODE-010C3B1E | AI | P02-CI-CODE-010C3B1D | [P02-CI-CODE-010C3B1E](tasks/P02-CI-CODE-010C3B1E.md) · [شواهد](evidence/P02-CI-CODE-010C3B1E/summary.md) |
| DONE | P02-CI-CODE-010C3B1 | AI | P02-CI-CODE-010C3B1E | [P02-CI-CODE-010C3B1](tasks/P02-CI-CODE-010C3B1.md) · [شواهد](evidence/P02-CI-CODE-010C3B1/summary.md) |
| DONE | P02-CI-CODE-010C3B2A1 | AI | P02-CI-CODE-010C3B1 | [P02-CI-CODE-010C3B2A1](tasks/P02-CI-CODE-010C3B2A1.md) · [شواهد](evidence/P02-CI-CODE-010C3B2A1/summary.md) |
| DONE | P02-CI-CODE-010C3B2A2 | AI | P02-CI-CODE-010C3B2A1 | [P02-CI-CODE-010C3B2A2](tasks/P02-CI-CODE-010C3B2A2.md) · [شواهد](evidence/P02-CI-CODE-010C3B2A2/summary.md) |
| DONE | P02-CI-CODE-010C3B2B | AI | P02-CI-CODE-010C3B2A2 | [P02-CI-CODE-010C3B2B](tasks/P02-CI-CODE-010C3B2B.md) · [شواهد](evidence/P02-CI-CODE-010C3B2B/summary.md) |
| DONE | P02-CI-CODE-010C3B2C | AI | P02-CI-CODE-010C3B2B | [P02-CI-CODE-010C3B2C](tasks/P02-CI-CODE-010C3B2C.md) · [شواهد](evidence/P02-CI-CODE-010C3B2C/summary.md) |
| DONE | P02-CI-CODE-010C3B2D | AI | P02-CI-CODE-010C3B2C | [P02-CI-CODE-010C3B2D](tasks/P02-CI-CODE-010C3B2D.md) · [شواهد](evidence/P02-CI-CODE-010C3B2D/summary.md) |
| DONE | P02-CI-CODE-010C3B2E | AI | P02-CI-CODE-010C3B2D | [P02-CI-CODE-010C3B2E](tasks/P02-CI-CODE-010C3B2E.md) · [شواهد](evidence/P02-CI-CODE-010C3B2E/summary.md) |
| DONE | P02-SEC-CODE-010C3B2E1 | AI | P02-CI-CODE-010C3B2E | [P02-SEC-CODE-010C3B2E1](tasks/P02-SEC-CODE-010C3B2E1.md) · [شواهد](evidence/P02-SEC-CODE-010C3B2E1/summary.md) |
| DONE | P02-CI-CODE-010C3B2F | AI | P02-CI-CODE-010C3B2E; wallet QA held for phase gate | [P02-CI-CODE-010C3B2F](tasks/P02-CI-CODE-010C3B2F.md) · [شواهد](evidence/P02-CI-CODE-010C3B2F/summary.md) |
| DONE | P02-CI-CODE-010C3B2G1 | AI | P02-CI-CODE-010C3B2F | [P02-CI-CODE-010C3B2G1](tasks/P02-CI-CODE-010C3B2G1.md) · [شواهد](evidence/P02-CI-CODE-010C3B2G1/summary.md) |
| DONE | P02-CI-CODE-010C3B2G2 | AI | P02-CI-CODE-010C3B2G1 | [P02-CI-CODE-010C3B2G2](tasks/P02-CI-CODE-010C3B2G2.md) · [شواهد](evidence/P02-CI-CODE-010C3B2G2/summary.md) |
| DONE | P02-CI-CODE-010C3B2H | AI | P02-CI-CODE-010C3B2G2 | [P02-CI-CODE-010C3B2H](tasks/P02-CI-CODE-010C3B2H.md) · [شواهد](evidence/P02-CI-CODE-010C3B2H/summary.md) |
| DONE | P02-CI-CODE-010C3B2 | AI | P02-CI-CODE-010C3B2H | [P02-CI-CODE-010C3B2](tasks/P02-CI-CODE-010C3B2.md) · [شواهد](evidence/P02-CI-CODE-010C3B2/summary.md) |
| DONE | P02-CI-CODE-010C3B3A1 | AI | P02-CI-CODE-010C3B2 | [P02-CI-CODE-010C3B3A1](tasks/P02-CI-CODE-010C3B3A1.md) · [شواهد](evidence/P02-CI-CODE-010C3B3A1/summary.md) |
| DONE | P02-CI-CODE-010C3B3A2 | AI | P02-CI-CODE-010C3B3A1 | [P02-CI-CODE-010C3B3A2](tasks/P02-CI-CODE-010C3B3A2.md) · [شواهد](evidence/P02-CI-CODE-010C3B3A2/summary.md) |
| DONE | P02-CI-CODE-010C3B3B | AI | P02-CI-CODE-010C3B3A2 | [P02-CI-CODE-010C3B3B](tasks/P02-CI-CODE-010C3B3B.md) · [شواهد](evidence/P02-CI-CODE-010C3B3B/summary.md) |
| DONE | P02-CI-CODE-010C3B3C | AI | P02-CI-CODE-010C3B3B | [P02-CI-CODE-010C3B3C](tasks/P02-CI-CODE-010C3B3C.md) · [شواهد](evidence/P02-CI-CODE-010C3B3C/summary.md) |
| DONE | P02-SEC-CODE-010C3B3C1 | AI | P02-CI-CODE-010C3B3C | [P02-SEC-CODE-010C3B3C1](tasks/P02-SEC-CODE-010C3B3C1.md) · [شواهد](evidence/P02-SEC-CODE-010C3B3C1/summary.md) |
| DONE | P02-CI-CODE-010C3B3D | AI | P02-CI-CODE-010C3B3C | [P02-CI-CODE-010C3B3D](tasks/P02-CI-CODE-010C3B3D.md) · [شواهد](evidence/P02-CI-CODE-010C3B3D/summary.md) |
| DONE | P02-SEC-CODE-010C3B3D1 | AI | P02-CI-CODE-010C3B3D | [P02-SEC-CODE-010C3B3D1](tasks/P02-SEC-CODE-010C3B3D1.md) · [شواهد](evidence/P02-SEC-CODE-010C3B3D1/summary.md) |
| DONE | P02-CI-CODE-010C3B3E | AI | P02-CI-CODE-010C3B3D | [P02-CI-CODE-010C3B3E](tasks/P02-CI-CODE-010C3B3E.md) · [شواهد](evidence/P02-CI-CODE-010C3B3E/summary.md) |
| DONE | P02-CI-CODE-010C3B3 | AI | P02-CI-CODE-010C3B3E | [P02-CI-CODE-010C3B3](tasks/P02-CI-CODE-010C3B3.md) · [شواهد](evidence/P02-CI-CODE-010C3B3/summary.md) |
| DONE | P02-CI-CODE-010C3C1 | AI | P02-CI-CODE-010C3B3, P02-SEC-CODE-010C3B3C1, P02-SEC-CODE-010C3B3D1 | [P02-CI-CODE-010C3C1](tasks/P02-CI-CODE-010C3C1.md) · [شواهد](evidence/P02-CI-CODE-010C3C1/summary.md) |
| DONE | P02-CI-CODE-010C3C2 | AI | P02-CI-CODE-010C3C1 | [P02-CI-CODE-010C3C2](tasks/P02-CI-CODE-010C3C2.md) · [شواهد](evidence/P02-CI-CODE-010C3C2/summary.md) |
| DONE | P02-CI-CODE-010C3C3 | AI | P02-CI-CODE-010C3C2 | [P02-CI-CODE-010C3C3](tasks/P02-CI-CODE-010C3C3.md) · [شواهد](evidence/P02-CI-CODE-010C3C3/summary.md) |
| DONE | P02-SEC-CODE-010C3C4A | AI | P02-CI-CODE-010C3C3 | [P02-SEC-CODE-010C3C4A](tasks/P02-SEC-CODE-010C3C4A.md) · [شواهد](evidence/P02-SEC-CODE-010C3C4A/summary.md) |
| DONE | P02-CI-CODE-010C3C4B | AI | P02-SEC-CODE-010C3C4A | [P02-CI-CODE-010C3C4B](tasks/P02-CI-CODE-010C3C4B.md) · [شواهد](evidence/P02-CI-CODE-010C3C4B/summary.md) |
| DONE | P02-SEC-CODE-010C3C4C | AI | P02-CI-CODE-010C3C4B | [P02-SEC-CODE-010C3C4C](tasks/P02-SEC-CODE-010C3C4C.md) · [شواهد](evidence/P02-SEC-CODE-010C3C4C/summary.md) |
| DONE | P02-CI-CODE-010C3C4D | AI | P02-SEC-CODE-010C3C4A, P02-CI-CODE-010C3C4B, P02-SEC-CODE-010C3C4C | [P02-CI-CODE-010C3C4D](tasks/P02-CI-CODE-010C3C4D.md) · [شواهد](evidence/P02-CI-CODE-010C3C4D/summary.md) |
| DONE | P02-CI-CODE-010C3C | AI | P02-CI-CODE-010C3C3, P02-CI-CODE-010C3C4D, P02-SEC-CODE-010C3B2E1 | [P02-CI-CODE-010C3C](tasks/P02-CI-CODE-010C3C.md) · [blocker-20261110](evidence/P02-CI-CODE-010C3C/blocker-20261110.md) · [size-gate-20261110](evidence/P02-CI-CODE-010C3C/size-gate-20261110.md) |
| DONE | P02-CI-CODE-010C3D | AI | P02-CI-CODE-010C3A1 | [P02-CI-CODE-010C3D](tasks/P02-CI-CODE-010C3D.md) · [شواهد](evidence/P02-CI-CODE-010C3D/summary.md) |
| DONE | P02-SEC-CODE-010C3D1 | AI | P02-CI-CODE-010C3D | [P02-SEC-CODE-010C3D1](tasks/P02-SEC-CODE-010C3D1.md) · [شواهد](evidence/P02-SEC-CODE-010C3D1/summary.md) |
| DONE | P02-THEME-CODE-010C3D2 | AI | P02-SEC-CODE-010C3D1 | [P02-THEME-CODE-010C3D2](tasks/P02-THEME-CODE-010C3D2.md) · [شواهد](evidence/P02-THEME-CODE-010C3D2/summary.md) |
| DONE | P02-THEME-CODE-010C3D3 | AI | P02-THEME-CODE-010C3D2 | [P02-THEME-CODE-010C3D3](tasks/P02-THEME-CODE-010C3D3.md) · [شواهد](evidence/P02-THEME-CODE-010C3D3/summary.md) |
| DONE | P02-CORE-CODE-010C3D4 | AI | P02-THEME-CODE-010C3D3 | [P02-CORE-CODE-010C3D4](tasks/P02-CORE-CODE-010C3D4.md) · [شواهد](evidence/P02-CORE-CODE-010C3D4/summary.md) |
| DONE | P02-CI-CODE-010C3E | AI | P02-CORE-CODE-010C3D4 | [P02-CI-CODE-010C3E](tasks/P02-CI-CODE-010C3E.md) · [شواهد](evidence/P02-CI-CODE-010C3E/summary.md) |
| DONE | P02-CI-CODE-010C3 | AI | P02-CI-CODE-010C3E | [P02-CI-CODE-010C3](tasks/P02-CI-CODE-010C3.md) · [شواهد](evidence/P02-CI-CODE-010C3/summary.md) |
| DONE | P02-CI-CODE-010C4 | BOTH | P02-CI-CODE-010C3 | [P02-CI-CODE-010C4](tasks/P02-CI-CODE-010C4.md) · [شواهد](evidence/P02-CI-CODE-010C4/summary.md) |
| DONE | P02-CI-CODE-010C | AI | P02-CI-CODE-010C4 | [P02-CI-CODE-010C](tasks/P02-CI-CODE-010C.md) · [شواهد](evidence/P02-CI-CODE-010C/summary.md) |
| DONE | P02-CI-CODE-010 | AI | P02-CI-CODE-010C, P02-T05-FOLLOWUP-CLINIC, P02-T05-FOLLOWUP-MIGRATION-IMPORT, P02-T05-FOLLOWUP-WP-COMPAT-I18N, P02-T05-FOLLOWUP-SLOW-QUERIES | [P02-CI-CODE-010](tasks/P02-CI-CODE-010.md) · [شواهد](evidence/P02-CI-CODE-010/summary.md) |
| DONE | P02-CI-CODE-011 | AI | P02-CI-CODE-010 | [P02-CI-CODE-011](tasks/P02-CI-CODE-011.md) · [شواهد](evidence/P02-CI-CODE-011/summary.md) |
| DONE   | P02-ARCH-ADR-012 | BOTH | P02-CI-CODE-011 | [P02-ARCH-ADR-012](tasks/P02-ARCH-ADR-012.md) · [شواهد](evidence/P02-ARCH-ADR-012/ADR-002-Android-App-Shell-AGP9.md) |
| DONE | P02-ARCH-CODE-013 | BOTH | P02-ARCH-ADR-012 | [P02-ARCH-CODE-013](tasks/P02-ARCH-CODE-013.md) · [شواهد](evidence/P02-ARCH-CODE-013/summary.md) |
| DONE   | P02-ARCH-CODE-014 | AI | P02-ARCH-CODE-013 | [P02-ARCH-CODE-014](tasks/P02-ARCH-CODE-014.md) · [شواهد](evidence/P02-ARCH-CODE-014/summary.md) |
| DONE | P02-CORE-CODE-015 | AI | P02-CORE-CODE-015A, P02-CORE-CODE-015B | [P02-CORE-CODE-015](tasks/P02-CORE-CODE-015.md) · [شواهد](evidence/P02-CORE-CODE-015/summary.md) |
| DONE | P02-CORE-CODE-015A | AI | P02-ARCH-CODE-014 | [P02-CORE-CODE-015A](tasks/P02-CORE-CODE-015A.md) · [شواهد](evidence/P02-CORE-CODE-015A/summary.md) |
| DONE | P02-CORE-CODE-015B | AI | P02-CORE-CODE-015A | [P02-CORE-CODE-015B](tasks/P02-CORE-CODE-015B.md) · [شواهد](evidence/P02-CORE-CODE-015B/summary.md) |
| DONE | P02-CI-OPS-016 | BOTH | P02-CORE-CODE-015B | [P02-CI-OPS-016](tasks/P02-CI-OPS-016.md) · [شواهد](evidence/P02-CI-OPS-016/summary.md) |
| DONE | P02-QA-MANUAL-017 | BOTH | P02-CI-OPS-016 | [P02-QA-MANUAL-017](tasks/P02-QA-MANUAL-017.md) · [شواهد](evidence/P02-QA-MANUAL-017/summary.md) |
| DONE | P02-CORE-GATE-018 | HUMAN | P02-QA-MANUAL-017, P02-CORE-CODE-015, P02-CI-CODE-010 | [P02-CORE-GATE-018](tasks/P02-CORE-GATE-018.md) · [شواهد](evidence/P02-CORE-GATE-018/summary.md) |
| DONE | P02-T05-G9-REVIEW | AI | P02-CORE-GATE-018 | [P02-T05-G9-REVIEW](tasks/P02-T05-G9-REVIEW.md) · [شواهد](evidence/P02-T05-G9-REVIEW/summary.md) |
| DONE | P02-T05-G1-REVIEW | AI | P02-T05-G9-REVIEW | [P02-T05-G1-REVIEW](tasks/P02-T05-G1-REVIEW.md) · [شواهد](evidence/P02-T05-G1-REVIEW/summary.md) |
| DONE | P02-T05-G9-OPEN6 | AI | P02-T05-G9-REVIEW | [P02-T05-G9-OPEN6](tasks/P02-T05-G9-OPEN6.md) · [شواهد](evidence/P02-T05-G9-OPEN6/summary.md) |
| DONE | P02-T05-G5-REVIEW | AI | P02-T05-G1-REVIEW | [P02-T05-G5-REVIEW](tasks/P02-T05-G5-REVIEW.md) · [شواهد](evidence/P02-T05-G5-REVIEW/summary.md) |
| DONE | P02-T05-G7-REVIEW | AI | P02-T05-G5-REVIEW | [P02-T05-G7-REVIEW](tasks/P02-T05-G7-REVIEW.md) · [شواهد](evidence/P02-T05-G7-REVIEW/summary.md) |
| DONE | P02-T05-G4-REVIEW | AI | P02-T05-G7-REVIEW | [P02-T05-G4-REVIEW](tasks/P02-T05-G4-REVIEW.md) · [شواهد](evidence/P02-T05-G4-REVIEW/summary.md) |
| DONE | P02-T05-G3-REVIEW | AI | P02-T05-G7-REVIEW | [P02-T05-G3-REVIEW](tasks/P02-T05-G3-REVIEW.md) · [شواهد](evidence/P02-T05-G3-REVIEW/summary.md) |
| DONE | P02-T05-G2-REVIEW | AI | P02-T05-G7-REVIEW | [P02-T05-G2-REVIEW](tasks/P02-T05-G2-REVIEW.md) · [شواهد](evidence/P02-T05-G2-REVIEW/summary.md) |
| DONE | P02-T05-G6-REVIEW | AI | P02-T05-G7-REVIEW | [P02-T05-G6-REVIEW](tasks/P02-T05-G6-REVIEW.md) · [شواهد](evidence/P02-T05-G6-REVIEW/summary.md) |
| DONE | P02-T05-G8-REVIEW | AI | P02-T05-G7-REVIEW | [P02-T05-G8-REVIEW](tasks/P02-T05-G8-REVIEW.md) · [شواهد](evidence/P02-T05-G8-REVIEW/summary.md) |
| DONE | P02-T05-G8B-CANCEL | AI | P02-T05-G8-REVIEW | [P02-T05-G8B-CANCEL](tasks/P02-T05-G8B-CANCEL.md) · [شواهد](evidence/P02-T05-G8B-CANCEL/summary.md) |
| DONE | P02-T05-G8C-SLOTS | AI | P02-T05-G8B-CANCEL | [P02-T05-G8C-SLOTS](tasks/P02-T05-G8C-SLOTS.md) · [شواهد](evidence/P02-T05-G8C-SLOTS/summary.md) |
| DONE | P02-T05-G8D-LEGACY-CTRL | AI | P02-T05-G8C-SLOTS | [P02-T05-G8D-LEGACY-CTRL](tasks/P02-T05-G8D-LEGACY-CTRL.md) · [شواهد](evidence/P02-T05-G8D-LEGACY-CTRL/summary.md) |
| DONE | P02-T05-G8E-CLEANUP | AI | P02-T05-G8D-LEGACY-CTRL | [P02-T05-G8E-CLEANUP](tasks/P02-T05-G8E-CLEANUP.md) · [شواهد](evidence/P02-T05-G8E-CLEANUP/summary.md) |
| DONE | P02-T05-FOLLOWUP-CLINIC | AI | P02-T05-G8E-CLEANUP | [P02-T05-FOLLOWUP-CLINIC](tasks/P02-T05-FOLLOWUP-CLINIC.md) · [شواهد](evidence/P02-T05-FOLLOWUP-CLINIC/summary.md) |
| DONE | P02-T05-FOLLOWUP-MIGRATION-IMPORT | AI | P02-T05-FOLLOWUP-CLINIC | [P02-T05-FOLLOWUP-MIGRATION-IMPORT](tasks/P02-T05-FOLLOWUP-MIGRATION-IMPORT.md) · [شواهد](evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT/summary.md) |
| DONE | P02-T05-FOLLOWUP-WP-COMPAT-I18N | AI | P02-T05-FOLLOWUP-CLINIC | [P02-T05-FOLLOWUP-WP-COMPAT-I18N](tasks/P02-T05-FOLLOWUP-WP-COMPAT-I18N.md) · [شواهد](evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N/summary.md) |
| DONE | P02-T05-FOLLOWUP-SLOW-QUERIES | AI | P02-T05-FOLLOWUP-CLINIC | [P02-T05-FOLLOWUP-SLOW-QUERIES](tasks/P02-T05-FOLLOWUP-SLOW-QUERIES.md) · [شواهد](evidence/P02-T05-FOLLOWUP-SLOW-QUERIES/summary.md) |

<a id="queue-03"></a>

### P03 — دو پروفایل داده، BuildSpec مستقل و Manifest مؤثر انتها‌به‌انتها

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P03-MANIFEST-ADR-001 | BOTH | P02-CORE-GATE-018 | [P03-MANIFEST-ADR-001](tasks/P03-MANIFEST-ADR-001.md) · [شواهد](evidence/P03-MANIFEST-ADR-001/summary.md) |
| DONE | P03-ARCH-CODE-002 | AI | P03-MANIFEST-ADR-001 | [P03-ARCH-CODE-002](tasks/P03-ARCH-CODE-002.md) · [شواهد](evidence/P03-ARCH-CODE-002/summary.md) |
| DONE | P03-ARCH-CODE-003 | AI | P03-ARCH-CODE-002 | [P03-ARCH-CODE-003](tasks/P03-ARCH-CODE-003.md) · [شواهد](evidence/P03-ARCH-CODE-003/summary.md) |
| DONE | P03-ARCH-CODE-004 | AI | P03-ARCH-CODE-003 | [P03-ARCH-CODE-004](tasks/P03-ARCH-CODE-004.md) · [شواهد](evidence/P03-ARCH-CODE-004/summary.md) |
| DONE | P03-ARCH-CODE-005 | AI | P03-ARCH-CODE-004 | [P03-ARCH-CODE-005](tasks/P03-ARCH-CODE-005.md) · [شواهد](evidence/P03-ARCH-CODE-005/summary.md) |
| DONE | P03-SECURITY-CODE-006 | BOTH | P03-ARCH-CODE-005 | [P03-SECURITY-CODE-006](tasks/P03-SECURITY-CODE-006.md) · [شواهد](evidence/P03-SECURITY-CODE-006/summary.md) |
| DONE | P03-MANIFEST-CODE-007 | AI | P03-SECURITY-CODE-006 | [P03-MANIFEST-CODE-007](tasks/P03-MANIFEST-CODE-007.md) · [شواهد](evidence/P03-MANIFEST-CODE-007/summary.md) |
| DONE | P03-MANIFEST-CODE-008 | AI | P03-MANIFEST-CODE-007 | [P03-MANIFEST-CODE-008](tasks/P03-MANIFEST-CODE-008.md) · [شواهد](evidence/P03-MANIFEST-CODE-008/summary.md) |
| DONE | P03-WPPLUGIN-CODE-009 | BOTH | P03-MANIFEST-CODE-008 | [P03-WPPLUGIN-CODE-009](tasks/P03-WPPLUGIN-CODE-009.md) · [شواهد](evidence/P03-WPPLUGIN-CODE-009/summary.md) |
| DONE | P03-WPPLUGIN-CODE-010 | BOTH | P03-WPPLUGIN-CODE-009 | [P03-WPPLUGIN-CODE-010](tasks/P03-WPPLUGIN-CODE-010.md) · [شواهد](evidence/P03-WPPLUGIN-CODE-010/summary.md) |
| DONE | P03-MANIFEST-CODE-011 | AI | P03-WPPLUGIN-CODE-010, P03-MANIFEST-CODE-011B | [P03-MANIFEST-CODE-011](tasks/P03-MANIFEST-CODE-011.md) · [شواهد](evidence/P03-MANIFEST-CODE-011/summary.md) |
| DONE | P03-MANIFEST-CODE-011A | AI | P03-WPPLUGIN-CODE-010 | [P03-MANIFEST-CODE-011A](tasks/P03-MANIFEST-CODE-011A.md) · [شواهد](evidence/P03-MANIFEST-CODE-011A/summary.md) |
| DONE | P03-MANIFEST-CODE-011B | AI | P03-MANIFEST-CODE-011A | [P03-MANIFEST-CODE-011B](tasks/P03-MANIFEST-CODE-011B.md) · [شواهد](evidence/P03-MANIFEST-CODE-011B/summary.md) |
| DONE | P03-MANIFEST-CODE-011C | AI | P03-MANIFEST-CODE-011B | [P03-MANIFEST-CODE-011C](tasks/P03-MANIFEST-CODE-011C.md) · [شواهد](evidence/P03-MANIFEST-CODE-011C/summary.md) |
| DONE | P03-MANIFEST-CODE-011D | AI | P03-MANIFEST-CODE-011C | [P03-MANIFEST-CODE-011D](tasks/P03-MANIFEST-CODE-011D.md) · [شواهد](evidence/P03-MANIFEST-CODE-011D/summary.md) |
| DONE | P03-MANIFEST-CODE-011E | AI | P03-MANIFEST-CODE-011D | [P03-MANIFEST-CODE-011E](tasks/P03-MANIFEST-CODE-011E.md) · [شواهد](evidence/P03-MANIFEST-CODE-011E/summary.md) |
| DONE | P03-MANIFEST-CODE-012 | AI | P03-MANIFEST-CODE-011E | [P03-MANIFEST-CODE-012](tasks/P03-MANIFEST-CODE-012.md) · [شواهد](evidence/P03-MANIFEST-CODE-012/summary.md) |
| DONE | P03-MANIFEST-CODE-013 | AI | P03-MANIFEST-CODE-012 | [P03-MANIFEST-CODE-013](tasks/P03-MANIFEST-CODE-013.md) · [شواهد](evidence/P03-MANIFEST-CODE-013/summary.md) |
| DONE | P03-MANIFEST-CODE-014 | AI | P03-MANIFEST-CODE-013 | [P03-MANIFEST-CODE-014](tasks/P03-MANIFEST-CODE-014.md) · [شواهد](evidence/P03-MANIFEST-CODE-014/summary.md) |
| DONE | P03-WPPLUGIN-SEC-015 | BOTH | P03-MANIFEST-CODE-014 | [P03-WPPLUGIN-SEC-015](tasks/P03-WPPLUGIN-SEC-015.md) · [شواهد](evidence/P03-WPPLUGIN-SEC-015/summary.md) |
| DONE | P03-WPTHEME-CODE-016 | AI | P03-WPPLUGIN-SEC-015 | [P03-WPTHEME-CODE-016](tasks/P03-WPTHEME-CODE-016.md) · [شواهد](evidence/P03-WPTHEME-CODE-016/summary.md) |
| DONE | P03-ANDROID-CODE-017 | BOTH | P03-WPTHEME-CODE-016 | [P03-ANDROID-CODE-017](tasks/P03-ANDROID-CODE-017.md) · [شواهد](evidence/P03-ANDROID-CODE-017/summary.md) |
| DONE | P03-MIGRATION-DATA-018 | BOTH | P03-ANDROID-CODE-017 | [P03-MIGRATION-DATA-018](tasks/P03-MIGRATION-DATA-018.md) · [شواهد](evidence/P03-MIGRATION-DATA-018/summary.md) |
| DONE | P03-QA-AUTO-019 | AI | P03-MIGRATION-DATA-018 | [P03-QA-AUTO-019](tasks/P03-QA-AUTO-019.md) · [شواهد](evidence/P03-QA-AUTO-019/summary.md) |
| DONE | P03-QA-MANUAL-020 | HUMAN | P03-QA-AUTO-019, P03-QA-MANUAL-027 | [P03-QA-MANUAL-020](tasks/P03-QA-MANUAL-020.md) · [شواهد](evidence/P03-QA-MANUAL-020/summary.md) |
| DONE | P03-QA-REVIEW-023 | AI | P03-QA-AUTO-019 | [P03-QA-REVIEW-023](tasks/P03-QA-REVIEW-023.md) · [شواهد](evidence/P03-QA-REVIEW-023/summary.md) |
| DONE | P03-MANIFEST-OPS-021 | BOTH | P03-QA-REVIEW-023 | [P03-MANIFEST-OPS-021](tasks/P03-MANIFEST-OPS-021.md) · [شواهد](evidence/P03-MANIFEST-OPS-021/summary.md) |
| DONE | P03-ARCH-CODE-024 | BOTH | P03-MANIFEST-OPS-021 | [P03-ARCH-CODE-024](tasks/P03-ARCH-CODE-024.md) · [شواهد](evidence/P03-ARCH-CODE-024/summary.md) |
| DONE | P03-ARCH-CODE-024A | BOTH | P03-ARCH-CODE-024 | [P03-ARCH-CODE-024A](tasks/P03-ARCH-CODE-024A.md) · [شواهد](evidence/P03-ARCH-CODE-024A/summary.md) |
| DONE | P03-ARCH-CODE-024B | BOTH | P03-ARCH-CODE-024A | [P03-ARCH-CODE-024B](tasks/P03-ARCH-CODE-024B.md) · [شواهد](evidence/P03-ARCH-CODE-024B/summary.md) |
| DONE | P03-ARCH-ADR-026 | BOTH | P03-ARCH-CODE-024B | [P03-ARCH-ADR-026](tasks/P03-ARCH-ADR-026.md) · [شواهد](evidence/P03-ARCH-ADR-026/summary.md) |
| DONE | P03-MANIFEST-CODE-025 | BOTH | P03-ARCH-ADR-026, P03-MANIFEST-CODE-011 | [P03-MANIFEST-CODE-025](tasks/P03-MANIFEST-CODE-025.md) · [شواهد](evidence/P03-MANIFEST-CODE-025/summary.md) |
| DONE | P03-MANIFEST-CODE-025A | BOTH | P03-MANIFEST-CODE-025 | [P03-MANIFEST-CODE-025A](tasks/P03-MANIFEST-CODE-025A.md) · [شواهد](evidence/P03-MANIFEST-CODE-025A/summary.md) |
| DONE | P03-MANIFEST-CODE-025B | BOTH | P03-MANIFEST-CODE-025A | [P03-MANIFEST-CODE-025B](tasks/P03-MANIFEST-CODE-025B.md) · [شواهد](evidence/P03-MANIFEST-CODE-025B/summary.md) |
| DONE | P03-MANIFEST-CODE-025C | BOTH | P03-MANIFEST-CODE-025B | [P03-MANIFEST-CODE-025C](tasks/P03-MANIFEST-CODE-025C.md) · [شواهد](evidence/P03-MANIFEST-CODE-025C/summary.md) |
| DONE | P03-MANIFEST-CODE-025D | BOTH | P03-MANIFEST-CODE-025C | [P03-MANIFEST-CODE-025D](tasks/P03-MANIFEST-CODE-025D.md) · [شواهد](evidence/P03-MANIFEST-CODE-025D/summary.md) |
| DONE | P03-MANIFEST-CODE-025E | BOTH | P03-MANIFEST-CODE-025D | [P03-MANIFEST-CODE-025E](tasks/P03-MANIFEST-CODE-025E.md) · [شواهد](evidence/P03-MANIFEST-CODE-025E/summary.md) |
| DONE | P03-QA-AUTO-026 | BOTH | P03-MANIFEST-CODE-025E | [P03-QA-AUTO-026](tasks/P03-QA-AUTO-026.md) · [شواهد](evidence/P03-QA-AUTO-026/summary.md) |
| DONE | P03-QA-MANUAL-027 | HUMAN | P03-QA-AUTO-026, P03-MANIFEST-CODE-011B, P03-MANIFEST-CODE-025A, P03-MIGRATION-DATA-018 | [P03-QA-MANUAL-027](tasks/P03-QA-MANUAL-027.md) · [شواهد](evidence/P03-QA-MANUAL-027/summary.md) |
| DONE | P03-MANIFEST-GATE-022 | HUMAN | P03-MANIFEST-OPS-021, P03-QA-MANUAL-027 | [P03-MANIFEST-GATE-022](tasks/P03-MANIFEST-GATE-022.md) · [شواهد](evidence/P03-MANIFEST-GATE-022/summary.md) |

<a id="queue-04"></a>

### P04 — پوسته و افزونه مستقل، فروش قابلیت‌ها و سازگاری نصب هم‌زمان

ترتیب داخلی این فاز: **قرارداد و Foundation → قرارداد داده/UI پایه → انتقال vertical featureها → استقلال Theme/Bridge و App Builder → Package/QA → سه Gate مستقل**. ترتیب ردیف‌ها ترتیب پیشنهادی اجرا است؛شماره‌های قدیمی مانند 019 تا 025 برای حفظ لینک و Evidence قبلی renumber نشده‌اند.

| Status | Task ID | Owner | Depends on | کارت |
|--------|---|---|---|---|
| DONE   | P04-WPPLUGIN-ADR-001 | BOTH | P03-MANIFEST-GATE-022 | [P04-WPPLUGIN-ADR-001](tasks/P04-WPPLUGIN-ADR-001.md) · [شواهد](evidence/P04-WPPLUGIN-ADR-001/summary.md) |
| DONE | P04-PRODUCT-ADR-038 | BOTH | P03-MANIFEST-GATE-022, P04-WPPLUGIN-ADR-001 | [P04-PRODUCT-ADR-038](tasks/P04-PRODUCT-ADR-038.md) · [شواهد](evidence/P04-PRODUCT-ADR-038/summary.md) |
| DONE | P04-WPPLUGIN-ADR-002 | BOTH | P04-PRODUCT-ADR-038, P03-MANIFEST-GATE-022 | [P04-WPPLUGIN-ADR-002](tasks/P04-WPPLUGIN-ADR-002.md) · [شواهد](evidence/P04-WPPLUGIN-ADR-002/summary.md) |
| DONE | P04-ENTITLEMENT-DATA-039 | BOTH | P04-WPPLUGIN-ADR-002 | [P04-ENTITLEMENT-DATA-039](tasks/P04-ENTITLEMENT-DATA-039.md) · [شواهد](evidence/P04-ENTITLEMENT-DATA-039/summary.md) |
| DONE | P04-WPPLUGIN-CODE-003 | AI | P04-ENTITLEMENT-DATA-039 | [P04-WPPLUGIN-CODE-003](tasks/P04-WPPLUGIN-CODE-003.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-003/summary.md) |
| DONE | P04-WPPLUGIN-CODE-004 | BOTH | P04-WPPLUGIN-CODE-003 | [P04-WPPLUGIN-CODE-004](tasks/P04-WPPLUGIN-CODE-004.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-004/summary.md) |
| DONE | P04-WPTHEME-CODE-005 | AI | P04-WPPLUGIN-CODE-004 | [P04-WPTHEME-CODE-005](tasks/P04-WPTHEME-CODE-005.md) · [شواهد](evidence/P04-WPTHEME-CODE-005/summary.md) |
| DONE | P04-WPPLUGIN-CODE-006 | AI | P04-WPTHEME-CODE-005 | [P04-WPPLUGIN-CODE-006](tasks/P04-WPPLUGIN-CODE-006.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-006/summary.md) |
| DONE | P04-ENTITLEMENT-CODE-040 | BOTH | P04-WPPLUGIN-CODE-006, P04-ENTITLEMENT-DATA-039 | [P04-ENTITLEMENT-CODE-040](tasks/P04-ENTITLEMENT-CODE-040.md) · [شواهد](evidence/P04-ENTITLEMENT-CODE-040/summary.md) |
| DONE | P04-WPPLUGIN-CODE-007 | BOTH | P04-ENTITLEMENT-CODE-040 | [P04-WPPLUGIN-CODE-007](tasks/P04-WPPLUGIN-CODE-007.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-007/summary.md) |
| DONE | P04-WPPLUGIN-CODE-008 | BOTH | P04-WPPLUGIN-CODE-007 | [P04-WPPLUGIN-CODE-008](tasks/P04-WPPLUGIN-CODE-008.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-008/summary.md) |
| DONE | P04-WPPLUGIN-CODE-009 | BOTH | P04-WPPLUGIN-CODE-008 | [P04-WPPLUGIN-CODE-009](tasks/P04-WPPLUGIN-CODE-009.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-009/summary.md) |
| DONE | P04-WPPLUGIN-CODE-010 | BOTH | P04-WPPLUGIN-CODE-009 | [P04-WPPLUGIN-CODE-010](tasks/P04-WPPLUGIN-CODE-010.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-010/summary.md) |
| DONE | P04-WPPLUGIN-CODE-011 | AI | P04-WPPLUGIN-CODE-010 | [P04-WPPLUGIN-CODE-011](tasks/P04-WPPLUGIN-CODE-011.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-011/summary.md) |
| DONE | P04-WPPLUGIN-CODE-012 | BOTH | P04-WPPLUGIN-CODE-011 | [P04-WPPLUGIN-CODE-012](tasks/P04-WPPLUGIN-CODE-012.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-012/summary.md) |
| DONE | P04-WPPLUGIN-CODE-013 | BOTH | P04-WPPLUGIN-CODE-012 | [P04-WPPLUGIN-CODE-013](tasks/P04-WPPLUGIN-CODE-013.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-013/summary.md) |
| DONE | P04-WPPLUGIN-CODE-014 | AI | P04-WPPLUGIN-CODE-013 | [P04-WPPLUGIN-CODE-014](tasks/P04-WPPLUGIN-CODE-014.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-014/summary.md) |
| DONE | P04-ENTITLEMENT-CODE-041 | BOTH | P04-WPPLUGIN-CODE-014, P04-ENTITLEMENT-CODE-040 | [P04-ENTITLEMENT-CODE-041](tasks/P04-ENTITLEMENT-CODE-041.md) · [شواهد](evidence/P04-ENTITLEMENT-CODE-041/summary.md) |
| DONE | P04-WPPLUGIN-CODE-015 | BOTH | P04-ENTITLEMENT-CODE-041 | [P04-WPPLUGIN-CODE-015](tasks/P04-WPPLUGIN-CODE-015.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-015/summary.md) |
| DONE | P04-WPTHEME-CODE-016 | AI | P04-WPPLUGIN-CODE-015 | [P04-WPTHEME-CODE-016](tasks/P04-WPTHEME-CODE-016.md) · [شواهد](evidence/P04-WPTHEME-CODE-016/summary.md) |
| DONE | P04-WPTHEME-CODE-017 | BOTH | P04-WPTHEME-CODE-016 | [P04-WPTHEME-CODE-017](tasks/P04-WPTHEME-CODE-017.md) · [شواهد](evidence/P04-WPTHEME-CODE-017/summary.md) |
| DONE | P04-WPTHEME-CODE-025 | AI | P04-WPTHEME-CODE-017 | [P04-WPTHEME-CODE-025](tasks/P04-WPTHEME-CODE-025.md) · [شواهد](evidence/P04-WPTHEME-CODE-025/summary.md) |
| DONE | P04-WPPLUGIN-CODE-018 | AI | P04-WPTHEME-CODE-025 | [P04-WPPLUGIN-CODE-018](tasks/P04-WPPLUGIN-CODE-018.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-018/summary.md) |
| DONE | P04-WPPLUGIN-CODE-045 | BOTH | P04-WPPLUGIN-CODE-018 | [P04-WPPLUGIN-CODE-045](tasks/P04-WPPLUGIN-CODE-045.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-045/summary.md) |
| DONE | P04-WORDPRESS-CODE-026 | BOTH | P04-WPPLUGIN-CODE-045 | [P04-WORDPRESS-CODE-026](tasks/P04-WORDPRESS-CODE-026.md) · [شواهد](evidence/P04-WORDPRESS-CODE-026/summary.md) |
| DONE | P04-WORDPRESS-CODE-026A | BOTH | P04-WORDPRESS-CODE-026 | [P04-WORDPRESS-CODE-026A](tasks/P04-WORDPRESS-CODE-026A.md) · [شواهد](evidence/P04-WORDPRESS-CODE-026A/summary.md) |
| DONE | P04-WORDPRESS-CODE-026B | BOTH | P04-WORDPRESS-CODE-026A | [P04-WORDPRESS-CODE-026B](tasks/P04-WORDPRESS-CODE-026B.md) · [شواهد](evidence/P04-WORDPRESS-CODE-026B/summary.md) |
| DONE | P04-WORDPRESS-CODE-027 | BOTH | P04-WORDPRESS-CODE-026B | [P04-WORDPRESS-CODE-027](tasks/P04-WORDPRESS-CODE-027.md) · [شواهد](evidence/P04-WORDPRESS-CODE-027/summary.md) |
| DONE | P04-WORDPRESS-CODE-027A | BOTH | P04-WORDPRESS-CODE-027 | [P04-WORDPRESS-CODE-027A](tasks/P04-WORDPRESS-CODE-027A.md) · [شواهد](evidence/P04-WORDPRESS-CODE-027A/summary.md) |
| DONE | P04-WORDPRESS-CODE-027B | BOTH | P04-WORDPRESS-CODE-027A | [P04-WORDPRESS-CODE-027B](tasks/P04-WORDPRESS-CODE-027B.md) · [شواهد](evidence/P04-WORDPRESS-CODE-027B/summary.md) |
| DONE | P04-WORDPRESS-CODE-028 | BOTH | P04-WORDPRESS-CODE-027B | [P04-WORDPRESS-CODE-028](tasks/P04-WORDPRESS-CODE-028.md) · [شواهد](evidence/P04-WORDPRESS-CODE-028/summary.md) |
| DONE | P04-WORDPRESS-CODE-028A | BOTH | P04-WORDPRESS-CODE-028 | [P04-WORDPRESS-CODE-028A](tasks/P04-WORDPRESS-CODE-028A.md) · [شواهد](evidence/P04-WORDPRESS-CODE-028A/summary.md) |
| DONE | P04-WORDPRESS-CODE-029 | BOTH | P04-WORDPRESS-CODE-028A | [P04-WORDPRESS-CODE-029](tasks/P04-WORDPRESS-CODE-029.md) · [شواهد](evidence/P04-WORDPRESS-CODE-029/summary.md) |
| DONE | P04-WORDPRESS-CODE-029A | BOTH | P04-WORDPRESS-CODE-029 | [P04-WORDPRESS-CODE-029A](tasks/P04-WORDPRESS-CODE-029A.md) · [شواهد](evidence/P04-WORDPRESS-CODE-029A/summary.md) |
| DONE | P04-WORDPRESS-CODE-029B | BOTH | P04-WORDPRESS-CODE-029A | [P04-WORDPRESS-CODE-029B](tasks/P04-WORDPRESS-CODE-029B.md) · [شواهد](evidence/P04-WORDPRESS-CODE-029B/summary.md) |
| DONE | P04-WPTHEME-CODE-030 | BOTH | P04-WORDPRESS-CODE-029B | [P04-WPTHEME-CODE-030](tasks/P04-WPTHEME-CODE-030.md) · [شواهد](evidence/P04-WPTHEME-CODE-030/summary.md) |
| DONE | P04-WPPLUGIN-CODE-031 | BOTH | P04-WPTHEME-CODE-030 | [P04-WPPLUGIN-CODE-031](tasks/P04-WPPLUGIN-CODE-031.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-031/summary.md) |
| DONE | P04-WORDPRESS-DATA-042 | BOTH | P04-WPPLUGIN-CODE-031 | [P04-WORDPRESS-DATA-042](tasks/P04-WORDPRESS-DATA-042.md) · [شواهد](evidence/P04-WORDPRESS-DATA-042/summary.md) |
| DONE | P04-WORDPRESS-CODE-032 | BOTH | P04-WORDPRESS-DATA-042 | [P04-WORDPRESS-CODE-032](tasks/P04-WORDPRESS-CODE-032.md) · [شواهد](evidence/P04-WORDPRESS-CODE-032/summary.md) |
| DONE | P04-WPPLUGIN-CODE-033 | BOTH | P04-WORDPRESS-CODE-032 | [P04-WPPLUGIN-CODE-033](tasks/P04-WPPLUGIN-CODE-033.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-033/summary.md) |
| DONE | P04-WORDPRESS-CODE-033A | BOTH | P04-WPPLUGIN-CODE-033 | [P04-WORDPRESS-CODE-033A](tasks/P04-WORDPRESS-CODE-033A.md) · [شواهد](evidence/P04-WORDPRESS-CODE-033A/summary.md) |
| DONE | P04-WPTHEME-CODE-046 | BOTH | P04-WORDPRESS-CODE-033A | [P04-WPTHEME-CODE-046](tasks/P04-WPTHEME-CODE-046.md) · [شواهد](evidence/P04-WPTHEME-CODE-046/summary.md) |
| DONE | P04-WPPLUGIN-CODE-047 | BOTH | P04-WPTHEME-CODE-046 | [P04-WPPLUGIN-CODE-047](tasks/P04-WPPLUGIN-CODE-047.md) · [شواهد](evidence/P04-WPPLUGIN-CODE-047/summary.md) |
| DONE | P04-STOREFRONT-CODE-049 | BOTH | P04-WPPLUGIN-CODE-047 | [P04-STOREFRONT-CODE-049](tasks/P04-STOREFRONT-CODE-049.md) · [شواهد](evidence/P04-STOREFRONT-CODE-049/summary.md) |
| DONE | P04-FEATURE-CODE-050 | BOTH | P04-STOREFRONT-CODE-049 | [P04-FEATURE-CODE-050](tasks/P04-FEATURE-CODE-050.md) · [شواهد](evidence/P04-FEATURE-CODE-050/summary.md) |
| DONE | P04-WORDPRESS-CODE-051 | BOTH | P04-FEATURE-CODE-050 | [P04-WORDPRESS-CODE-051](tasks/P04-WORDPRESS-CODE-051.md) · [شواهد](evidence/P04-WORDPRESS-CODE-051/summary.md) |
| DONE | P04-CI-CODE-043 | BOTH | P04-WORDPRESS-CODE-051, P04-ENTITLEMENT-DATA-039 | [P04-CI-CODE-043](tasks/P04-CI-CODE-043.md) · [شواهد](evidence/P04-CI-CODE-043/summary.md) |
| DONE | P04-ENTITLEMENT-CODE-044 | BOTH | P04-CI-CODE-043 | [P04-ENTITLEMENT-CODE-044](tasks/P04-ENTITLEMENT-CODE-044.md) · [شواهد](evidence/P04-ENTITLEMENT-CODE-044/summary.md) |
| DONE | P04-WP-ADMIN-DATA-052 | AI | P04-ENTITLEMENT-CODE-044 | [P04-WP-ADMIN-DATA-052](tasks/P04-WP-ADMIN-DATA-052.md) · [شواهد](evidence/P04-WP-ADMIN-DATA-052/summary.md) |
| DONE | P04-WP-ADMIN-CODE-053 | AI | P04-WP-ADMIN-DATA-052 | [P04-WP-ADMIN-CODE-053](tasks/P04-WP-ADMIN-CODE-053.md) · [شواهد](evidence/P04-WP-ADMIN-CODE-053/summary.md) |
| DONE | P04-WP-ADMIN-CODE-054 | AI | P04-WP-ADMIN-CODE-053 | [P04-WP-ADMIN-CODE-054](tasks/P04-WP-ADMIN-CODE-054.md) · [شواهد](evidence/P04-WP-ADMIN-CODE-054/summary.md) |
| DONE | P04-WP-CATALOG-CODE-055 | AI | P04-WP-ADMIN-CODE-054 | [P04-WP-CATALOG-CODE-055](tasks/P04-WP-CATALOG-CODE-055.md) · [شواهد](evidence/P04-WP-CATALOG-CODE-055/summary.md) |
| DONE | P04-WP-CONTENT-PERF-CODE-056 | AI | P04-WP-CATALOG-CODE-055 | [P04-WP-CONTENT-PERF-CODE-056](tasks/P04-WP-CONTENT-PERF-CODE-056.md) · [شواهد](evidence/P04-WP-CONTENT-PERF-CODE-056/summary.md) |
| DONE | P04-WP-CONTENT-PERF-CODE-057 | AI | P04-WP-CONTENT-PERF-CODE-056 | [P04-WP-CONTENT-PERF-CODE-057](tasks/P04-WP-CONTENT-PERF-CODE-057.md) · [شواهد](evidence/P04-WP-CONTENT-PERF-CODE-057/summary.md) |
| DONE | P04-WP-PREFIX-CODE-058A | AI | P04-WP-ADMIN-CODE-054 | [P04-WP-PREFIX-CODE-058A](tasks/P04-WP-PREFIX-CODE-058A.md) · [شواهد](evidence/P04-WP-PREFIX-CODE-058A/summary.md) |
| DONE | P04-WP-PREFIX-CODE-058B | AI | P04-WP-PREFIX-CODE-058A | [P04-WP-PREFIX-CODE-058B](tasks/P04-WP-PREFIX-CODE-058B.md) · [شواهد](evidence/P04-WP-PREFIX-CODE-058B/summary.md) |
| DONE | P04-WP-PREFIX-CODE-058C | AI | P04-WP-PREFIX-CODE-058B | [P04-WP-PREFIX-CODE-058C](tasks/P04-WP-PREFIX-CODE-058C.md) · [شواهد](evidence/P04-WP-PREFIX-CODE-058C/summary.md) |
| DONE | P04-WP-PREFIX-CODE-058 | AI | P04-WP-PREFIX-CODE-058C | [P04-WP-PREFIX-CODE-058](tasks/P04-WP-PREFIX-CODE-058.md) · [شواهد](evidence/P04-WP-PREFIX-CODE-058/summary.md) |
| DONE | P04-WP-I18N-CODE-059A | AI | P04-WP-ADMIN-CODE-054 | [P04-WP-I18N-CODE-059A](tasks/P04-WP-I18N-CODE-059A.md) · [شواهد](evidence/P04-WP-I18N-CODE-059A/summary.md) |
| DONE | P04-WP-I18N-CODE-059B | AI | P04-WP-I18N-CODE-059A | [P04-WP-I18N-CODE-059B](tasks/P04-WP-I18N-CODE-059B.md) · [شواهد](evidence/P04-WP-I18N-CODE-059B/summary.md) |
| DONE | P04-WP-I18N-CODE-059C | AI | P04-WP-I18N-CODE-059B | [P04-WP-I18N-CODE-059C](tasks/P04-WP-I18N-CODE-059C.md) · [شواهد](evidence/P04-WP-I18N-CODE-059C/summary.md) |
| DONE | P04-WP-I18N-CODE-059 | AI | P04-WP-I18N-CODE-059C | [P04-WP-I18N-CODE-059](tasks/P04-WP-I18N-CODE-059.md) · [شواهد](evidence/P04-WP-I18N-CODE-059/summary.md) |
| DONE | P04-WP-README-CODE-060 | AI | P04-WP-ADMIN-CODE-054 | [P04-WP-README-CODE-060](tasks/P04-WP-README-CODE-060.md) · [شواهد](evidence/P04-WP-README-CODE-060/summary.md) |
| DONE | P04-WP-RELATED-PERF-CODE-061 | AI | P04-WP-CONTENT-PERF-CODE-057 | [P04-WP-RELATED-PERF-CODE-061](tasks/P04-WP-RELATED-PERF-CODE-061.md) · [شواهد](evidence/P04-WP-RELATED-PERF-CODE-061/summary.md) |
| DONE | P04-CI-CODE-019 | AI | P04-WP-CONTENT-PERF-CODE-057, P04-WP-PREFIX-CODE-058, P04-WP-I18N-CODE-059, P04-WP-README-CODE-060, P04-WP-RELATED-PERF-CODE-061 | [P04-CI-CODE-019](tasks/P04-CI-CODE-019.md) · [شواهد](evidence/P04-CI-CODE-019/summary.md) |
| DONE | P04-QA-AUTO-048 | BOTH | P04-CI-CODE-019 | [P04-QA-AUTO-048](tasks/P04-QA-AUTO-048.md) · [شواهد](evidence/P04-QA-AUTO-048/summary.md) |
| DONE | P04-QA-AUTO-020 | AI | P04-QA-AUTO-048 | [P04-QA-AUTO-020](tasks/P04-QA-AUTO-020.md) · [شواهد](evidence/P04-QA-AUTO-020/summary.md) |
| DONE | P04-QA-MANUAL-021 | HUMAN | P04-QA-AUTO-020 | [P04-QA-MANUAL-021](tasks/P04-QA-MANUAL-021.md) · [شواهد](evidence/P04-QA-MANUAL-021/summary.md) |
| DONE | P04-WPPLUGIN-MANUAL-034 | HUMAN | P04-QA-MANUAL-021 | [P04-WPPLUGIN-MANUAL-034](tasks/P04-WPPLUGIN-MANUAL-034.md) · [شواهد](evidence/P04-WPPLUGIN-MANUAL-034/summary.md) |
| DONE | P04-WORDPRESS-MANUAL-035 | HUMAN | P04-WPPLUGIN-MANUAL-034 | [P04-WORDPRESS-MANUAL-035](tasks/P04-WORDPRESS-MANUAL-035.md) · [شواهد](evidence/P04-WORDPRESS-MANUAL-035/summary.md) |
| DONE | P04-QA-MANUAL-022 | HUMAN | P04-WORDPRESS-MANUAL-035 | [P04-QA-MANUAL-022](tasks/P04-QA-MANUAL-022.md) · [شواهد](evidence/P04-QA-MANUAL-022/summary.md) |
| DONE | P04-WPPLUGIN-DOC-023 | AI | P04-QA-MANUAL-022 | [P04-WPPLUGIN-DOC-023](tasks/P04-WPPLUGIN-DOC-023.md) · [شواهد](evidence/P04-WPPLUGIN-DOC-023/summary.md) |
| DONE | P04-WPTHEME-GATE-036 | HUMAN | P04-WPPLUGIN-DOC-023, P04-QA-MANUAL-021 | [P04-WPTHEME-GATE-036](tasks/P04-WPTHEME-GATE-036.md) · [شواهد](evidence/P04-WPTHEME-GATE-036/summary.md) |
| DONE | P04-WPPLUGIN-GATE-024 | HUMAN | P04-WPPLUGIN-DOC-023, P04-WPPLUGIN-MANUAL-034 | [P04-WPPLUGIN-GATE-024](tasks/P04-WPPLUGIN-GATE-024.md) · [شواهد](evidence/P04-WPPLUGIN-GATE-024/summary.md) |
| DONE | P04-WORDPRESS-GATE-037 | HUMAN | P04-WPTHEME-GATE-036, P04-WPPLUGIN-GATE-024, P04-WORDPRESS-MANUAL-035 | [P04-WORDPRESS-GATE-037](tasks/P04-WORDPRESS-GATE-037.md) · [شواهد](evidence/P04-WORDPRESS-GATE-037/summary.md) |

<a id="queue-05"></a>

### P05 — Payment Platform، زرین‌پال، BNPL و بانک مستقیم

گیت `024` برای هسته و زرین‌پال پاس شده است. برای `025`، مدرک رسمی قرارداد دیجی‌پی در `P05-PAYMENT-MANUAL-015` نیز لازم است. گیت‌های مستقل `025` تا `027` تا رفع پیش‌نیازهای بیرونی باز می‌مانند. [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md)

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P05-PAYMENT-ADR-001 | BOTH | P04-WORDPRESS-GATE-037 | [P05-PAYMENT-ADR-001](tasks/P05-PAYMENT-ADR-001.md) · [شواهد](evidence/P05-PAYMENT-ADR-001/summary.md) |
| DONE | P05-PAYMENT-CODE-002 | BOTH | P05-PAYMENT-ADR-001 | [P05-PAYMENT-CODE-002](tasks/P05-PAYMENT-CODE-002.md) · [شواهد](evidence/P05-PAYMENT-CODE-002/summary.md) |
| DONE | P05-PAYMENT-DATA-003 | BOTH | P05-PAYMENT-CODE-002 | [P05-PAYMENT-DATA-003](tasks/P05-PAYMENT-DATA-003.md) · [شواهد](evidence/P05-PAYMENT-DATA-003/summary.md) |
| DONE | P05-PAYMENT-CODE-004 | BOTH | P05-PAYMENT-DATA-003 | [P05-PAYMENT-CODE-004](tasks/P05-PAYMENT-CODE-004.md) · [شواهد](evidence/P05-PAYMENT-CODE-004/summary.md) |
| DONE | P05-PAYMENT-CODE-005 | BOTH | P05-PAYMENT-CODE-004 | [P05-PAYMENT-CODE-005](tasks/P05-PAYMENT-CODE-005.md) · [شواهد](evidence/P05-PAYMENT-CODE-005/summary.md) |
| DONE | P05-PAYMENT-CODE-006 | BOTH | P05-PAYMENT-CODE-005 | [P05-PAYMENT-CODE-006](tasks/P05-PAYMENT-CODE-006.md) · [شواهد](evidence/P05-PAYMENT-CODE-006/summary.md) |
| DONE | P05-PAYMENT-CODE-007 | BOTH | P05-PAYMENT-CODE-006 | [P05-PAYMENT-CODE-007](tasks/P05-PAYMENT-CODE-007.md) · [شواهد](evidence/P05-PAYMENT-CODE-007/summary.md) |
| DONE | P05-PAYMENT-CODE-008 | BOTH | P05-PAYMENT-CODE-007 | [P05-PAYMENT-CODE-008](tasks/P05-PAYMENT-CODE-008.md) · [شواهد](evidence/P05-PAYMENT-CODE-008/summary.md) |
| DONE | P05-PAYMENT-CODE-009 | BOTH | P05-PAYMENT-CODE-008 | [P05-PAYMENT-CODE-009](tasks/P05-PAYMENT-CODE-009.md) · [شواهد](evidence/P05-PAYMENT-CODE-009/summary.md) |
| DONE | P05-PAYMENT-CODE-010 | BOTH | P05-PAYMENT-CODE-009 | [P05-PAYMENT-CODE-010](tasks/P05-PAYMENT-CODE-010.md) · [شواهد](evidence/P05-PAYMENT-CODE-010/summary.md) |
| DONE | P05-PAYMENT-CODE-011 | BOTH | P05-PAYMENT-CODE-010 | [P05-PAYMENT-CODE-011](tasks/P05-PAYMENT-CODE-011.md) · [شواهد](evidence/P05-PAYMENT-CODE-011/summary.md) |
| DONE | P05-PAYMENT-OPS-012 | BOTH | P05-PAYMENT-CODE-011 | [P05-PAYMENT-OPS-012](tasks/P05-PAYMENT-OPS-012.md) · [شواهد](evidence/P05-PAYMENT-OPS-012/summary.md) |
| DONE | P05-PAYMENT-OPS-013 | BOTH | P05-PAYMENT-OPS-012 | [P05-PAYMENT-OPS-013](tasks/P05-PAYMENT-OPS-013.md) · [شواهد](evidence/P05-PAYMENT-OPS-013/summary.md) |
| DONE | P05-PAYMENT-CODE-014 | BOTH | P05-PAYMENT-OPS-013 | [P05-PAYMENT-CODE-014](tasks/P05-PAYMENT-CODE-014.md) · [شواهد](evidence/P05-PAYMENT-CODE-014/summary.md) |
| BLOCKED | P05-PAYMENT-MANUAL-015 | HUMAN/EXTERNAL | P05-PAYMENT-CODE-014 | [P05-PAYMENT-MANUAL-015](tasks/P05-PAYMENT-MANUAL-015.md) · [شواهد](evidence/P05-PAYMENT-MANUAL-015/summary.md) |
| DONE | P05-PAYMENT-DISC-016 | HUMAN/EXTERNAL | P05-PAYMENT-CODE-014 | [P05-PAYMENT-DISC-016](tasks/P05-PAYMENT-DISC-016.md) · [شواهد](evidence/P05-PAYMENT-DISC-016/summary.md) |
| DONE | P05-PAYMENT-CODE-017 | BOTH | P05-PAYMENT-DISC-016 | [P05-PAYMENT-CODE-017](tasks/P05-PAYMENT-CODE-017.md) · [شواهد](evidence/P05-PAYMENT-CODE-017/summary.md) |
| DONE | P05-PAYMENT-ADR-018 | HUMAN/EXTERNAL | P05-PAYMENT-CODE-017 | [P05-PAYMENT-ADR-018](tasks/P05-PAYMENT-ADR-018.md) · [شواهد](evidence/P05-PAYMENT-ADR-018/summary.md) |
| DONE | P05-PAYMENT-CODE-019 | BOTH | P05-PAYMENT-ADR-018 | [P05-PAYMENT-CODE-019](tasks/P05-PAYMENT-CODE-019.md) · [شواهد](evidence/P05-PAYMENT-CODE-019/summary.md) |
| DONE | P05-PAYMENT-CODE-020 | BOTH | P05-PAYMENT-CODE-019 | [P05-PAYMENT-CODE-020](tasks/P05-PAYMENT-CODE-020.md) · [شواهد](evidence/P05-PAYMENT-CODE-020/summary.md) |
| DONE | P05-QA-AUTO-021 | AI | P05-PAYMENT-CODE-020 | [P05-QA-AUTO-021](tasks/P05-QA-AUTO-021.md) · [شواهد](evidence/P05-QA-AUTO-021/summary.md) |
| DONE | P05-QA-MANUAL-022 | HUMAN | P05-QA-AUTO-021 | [P05-QA-MANUAL-022](tasks/P05-QA-MANUAL-022.md) · [شواهد](evidence/P05-QA-MANUAL-022/summary.md) |
| DONE | P05-SECURITY-SEC-023 | BOTH | P05-QA-MANUAL-022 | [P05-SECURITY-SEC-023](tasks/P05-SECURITY-SEC-023.md) · [شواهد](evidence/P05-SECURITY-SEC-023/summary.md) |
| DONE | P05-PAYMENT-GATE-024 | HUMAN | P05-SECURITY-SEC-023 | [P05-PAYMENT-GATE-024](tasks/P05-PAYMENT-GATE-024.md) · [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| BLOCKED | P05-PAYMENT-GATE-025 | HUMAN/EXTERNAL | P05-PAYMENT-GATE-024 | [P05-PAYMENT-GATE-025](tasks/P05-PAYMENT-GATE-025.md) · [شواهد](evidence/P05-PAYMENT-GATE-025/summary.md) |
| BLOCKED | P05-PAYMENT-GATE-026 | HUMAN/EXTERNAL | P05-PAYMENT-GATE-025 | [P05-PAYMENT-GATE-026](tasks/P05-PAYMENT-GATE-026.md) · [شواهد](evidence/P05-PAYMENT-GATE-026/summary.md) |
| BLOCKED | P05-PAYMENT-GATE-027 | HUMAN/EXTERNAL | P05-PAYMENT-GATE-026 | [P05-PAYMENT-GATE-027](tasks/P05-PAYMENT-GATE-027.md) · [شواهد](evidence/P05-PAYMENT-GATE-027/summary.md) |

<a id="queue-06"></a>

### P06 — SMS، Email، Generic HTTP و Secret Management

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P06-MESSAGE-ADR-001 | BOTH | P05-PAYMENT-GATE-024 | [P06-MESSAGE-ADR-001](tasks/P06-MESSAGE-ADR-001.md) · [شواهد](evidence/P06-MESSAGE-ADR-001/summary.md) |
| DONE | P06-MESSAGE-DATA-002 | BOTH | P06-MESSAGE-ADR-001 | [P06-MESSAGE-DATA-002](tasks/P06-MESSAGE-DATA-002.md) · [شواهد](evidence/P06-MESSAGE-DATA-002/summary.md) |
| DONE | P06-MESSAGE-CODE-003 | BOTH | P06-MESSAGE-DATA-002 | [P06-MESSAGE-CODE-003](tasks/P06-MESSAGE-CODE-003.md) · [شواهد](evidence/P06-MESSAGE-CODE-003/summary.md) |
| DONE | P06-MESSAGE-CODE-004 | AI | P06-MESSAGE-CODE-003 | [P06-MESSAGE-CODE-004](tasks/P06-MESSAGE-CODE-004.md) · [شواهد](evidence/P06-MESSAGE-CODE-004/summary.md) |
| DONE | P06-MESSAGE-CODE-005 | BOTH | P06-MESSAGE-CODE-004 | [P06-MESSAGE-CODE-005](tasks/P06-MESSAGE-CODE-005.md) · [شواهد](evidence/P06-MESSAGE-CODE-005/summary.md) |
| DONE | P06-MESSAGE-CODE-006 | BOTH | P06-MESSAGE-CODE-005 | [P06-MESSAGE-CODE-006](tasks/P06-MESSAGE-CODE-006.md) · [شواهد](evidence/P06-MESSAGE-CODE-006/summary.md) |
| DONE | P06-SECURITY-CODE-007 | BOTH | P06-MESSAGE-CODE-006 | [P06-SECURITY-CODE-007](tasks/P06-SECURITY-CODE-007.md) · [شواهد](evidence/P06-SECURITY-CODE-007/summary.md) |
| DONE | P06-SECURITY-SEC-008 | BOTH | P06-SECURITY-CODE-007 | [P06-SECURITY-SEC-008](tasks/P06-SECURITY-SEC-008.md) · [شواهد](evidence/P06-SECURITY-SEC-008/summary.md) |
| DONE | P06-MESSAGE-CODE-009 | AI | P06-SECURITY-SEC-008 | [P06-MESSAGE-CODE-009](tasks/P06-MESSAGE-CODE-009.md) · [شواهد](evidence/P06-MESSAGE-CODE-009/summary.md) |
| DONE | P06-MESSAGE-CODE-010 | BOTH | P06-MESSAGE-CODE-009 | [P06-MESSAGE-CODE-010](tasks/P06-MESSAGE-CODE-010.md) · [شواهد](evidence/P06-MESSAGE-CODE-010/summary.md) |
| DONE | P06-MESSAGE-CODE-011 | BOTH | P06-MESSAGE-CODE-010 | [P06-MESSAGE-CODE-011](tasks/P06-MESSAGE-CODE-011.md) · [شواهد](evidence/P06-MESSAGE-CODE-011/summary.md) |
| DONE | P06-MESSAGE-CODE-012 | AI | P06-MESSAGE-CODE-011 | [P06-MESSAGE-CODE-012](tasks/P06-MESSAGE-CODE-012.md) · [شواهد](evidence/P06-MESSAGE-CODE-012/summary.md) |
| DONE | P06-QA-AUTO-013 | AI | P06-MESSAGE-CODE-012 | [P06-QA-AUTO-013](tasks/P06-QA-AUTO-013.md) · [شواهد](evidence/P06-QA-AUTO-013/summary.md) |
| DONE | P06-QA-MANUAL-014 | HUMAN | P06-QA-AUTO-013 | [P06-QA-MANUAL-014](tasks/P06-QA-MANUAL-014.md) · [شواهد](evidence/P06-QA-MANUAL-014/summary.md) |
| DONE | P06-MESSAGE-DOC-015 | AI | P06-QA-MANUAL-014 | [P06-MESSAGE-DOC-015](tasks/P06-MESSAGE-DOC-015.md) · [شواهد](evidence/P06-MESSAGE-DOC-015/summary.md) |
| DONE | P06-MESSAGE-GATE-016 | HUMAN | P06-MESSAGE-DOC-015 | [P06-MESSAGE-GATE-016](tasks/P06-MESSAGE-GATE-016.md) · [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md) |

<a id="queue-07"></a>

### P07 — Seed Pack، Import/Export و Customer Migration

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P07-SEED-ADR-001 | BOTH | P06-MESSAGE-GATE-016 | [P07-SEED-ADR-001](tasks/P07-SEED-ADR-001.md) · [شواهد](evidence/P07-SEED-ADR-001/summary.md) |
| DONE | P07-SEED-CODE-002 | BOTH | P07-SEED-ADR-001 | [P07-SEED-CODE-002](tasks/P07-SEED-CODE-002.md) · [شواهد](evidence/P07-SEED-CODE-002/summary.md) |
| DONE | P07-SEED-DATA-003 | BOTH | P07-SEED-CODE-002 | [P07-SEED-DATA-003](tasks/P07-SEED-DATA-003.md) · [شواهد](evidence/P07-SEED-DATA-003/summary.md) |
| DONE | P07-SEED-CODE-004 | AI | P07-SEED-DATA-003 | [P07-SEED-CODE-004](tasks/P07-SEED-CODE-004.md) · [شواهد](evidence/P07-SEED-CODE-004/summary.md) |
| DONE | P07-SEED-CODE-005 | BOTH | P07-SEED-CODE-004 | [P07-SEED-CODE-005](tasks/P07-SEED-CODE-005.md) · [شواهد](evidence/P07-SEED-CODE-005/summary.md) |
| DONE | P07-SEED-CODE-006 | BOTH | P07-SEED-CODE-005 | [P07-SEED-CODE-006](tasks/P07-SEED-CODE-006.md) · [شواهد](evidence/P07-SEED-CODE-006/summary.md) |
| DONE | P07-SEED-CODE-007 | BOTH | P07-SEED-CODE-006 | [P07-SEED-CODE-007](tasks/P07-SEED-CODE-007.md) · [شواهد](evidence/P07-SEED-CODE-007/summary.md) |
| DONE | P07-SEED-CODE-008 | BOTH | P07-SEED-CODE-007 | [P07-SEED-CODE-008](tasks/P07-SEED-CODE-008.md) · [شواهد](evidence/P07-SEED-CODE-008/summary.md) |
| DONE | P07-SEED-CODE-009 | BOTH | P07-SEED-CODE-008 | [P07-SEED-CODE-009](tasks/P07-SEED-CODE-009.md) · [شواهد](evidence/P07-SEED-CODE-009/summary.md) |
| DONE | P07-SEED-DATA-010 | BOTH | P07-SEED-CODE-009 | [P07-SEED-DATA-010](tasks/P07-SEED-DATA-010.md) · [شواهد](evidence/P07-SEED-DATA-010/summary.md) |
| DONE | P07-SEED-DATA-011 | BOTH | P07-SEED-DATA-010 | [P07-SEED-DATA-011](tasks/P07-SEED-DATA-011.md) · [شواهد](evidence/P07-SEED-DATA-011/summary.md) |
| DONE | P07-SEED-DATA-012 | BOTH | P07-SEED-DATA-011 | [P07-SEED-DATA-012](tasks/P07-SEED-DATA-012.md) · [شواهد](evidence/P07-SEED-DATA-012/summary.md) |
| DONE | P07-SEED-DATA-013 | BOTH | P07-SEED-DATA-012 | [P07-SEED-DATA-013](tasks/P07-SEED-DATA-013.md) · [شواهد](evidence/P07-SEED-DATA-013/summary.md) |
| DONE | P07-SEED-DATA-014 | BOTH | P07-SEED-DATA-013 | [P07-SEED-DATA-014](tasks/P07-SEED-DATA-014.md) · [شواهد](evidence/P07-SEED-DATA-014/summary.md) |
| DONE | P07-SEED-DATA-015 | AI | P07-SEED-DATA-014 | [P07-SEED-DATA-015](tasks/P07-SEED-DATA-015.md) · [شواهد](evidence/P07-SEED-DATA-015/summary.md) |
| DONE | P07-MIGRATION-ADR-016 | BOTH | P07-SEED-DATA-015 | [P07-MIGRATION-ADR-016](tasks/P07-MIGRATION-ADR-016.md) · [شواهد](evidence/P07-MIGRATION-ADR-016/summary.md) |
| DONE | P07-MIGRATION-DATA-017 | BOTH | P07-MIGRATION-ADR-016 | [P07-MIGRATION-DATA-017](tasks/P07-MIGRATION-DATA-017.md) · [شواهد](evidence/P07-MIGRATION-DATA-017/summary.md) |
| DONE | P07-MIGRATION-CODE-018 | BOTH | P07-MIGRATION-DATA-017 | [P07-MIGRATION-CODE-018](tasks/P07-MIGRATION-CODE-018.md) · [شواهد](evidence/P07-MIGRATION-CODE-018/summary.md) |
| DONE | P07-MIGRATION-CODE-019 | BOTH | P07-MIGRATION-CODE-018 | [P07-MIGRATION-CODE-019](tasks/P07-MIGRATION-CODE-019.md) · [شواهد](evidence/P07-MIGRATION-CODE-019/summary.md) |
| DONE | P07-MIGRATION-DATA-020 | BOTH | P07-MIGRATION-CODE-019 | [P07-MIGRATION-DATA-020](tasks/P07-MIGRATION-DATA-020.md) · [شواهد](evidence/P07-MIGRATION-DATA-020/summary.md) |
| DONE | P07-MIGRATION-SEC-021 | BOTH | P07-MIGRATION-DATA-020 | [P07-MIGRATION-SEC-021](tasks/P07-MIGRATION-SEC-021.md) · [شواهد](evidence/P07-MIGRATION-SEC-021/summary.md) |
| DONE | P07-MIGRATION-SEC-022 | BOTH | P07-MIGRATION-SEC-021 | [P07-MIGRATION-SEC-022](tasks/P07-MIGRATION-SEC-022.md) · [شواهد](evidence/P07-MIGRATION-SEC-022/summary.md) |
| DONE | P07-QA-AUTO-023 | AI | P07-MIGRATION-SEC-022 | [P07-QA-AUTO-023](tasks/P07-QA-AUTO-023.md) · [شواهد](evidence/P07-QA-AUTO-023/summary.md) |
| DONE | P07-QA-MANUAL-024 | HUMAN | P07-QA-AUTO-023 | [P07-QA-MANUAL-024](tasks/P07-QA-MANUAL-024.md) · [شواهد](evidence/P07-QA-MANUAL-024/summary.md) |
| DONE | P07-SEED-DOC-025 | AI | P07-QA-MANUAL-024 | [P07-SEED-DOC-025](tasks/P07-SEED-DOC-025.md) · [شواهد](evidence/P07-SEED-DOC-025/summary.md) |
| DONE | P07-SEED-SEC-CODE-030 | AI | P07-SEED-CODE-002 | [P07-SEED-SEC-CODE-030](tasks/P07-SEED-SEC-CODE-030.md) · [شواهد](evidence/P07-SEED-SEC-CODE-030/summary.md) |
| DONE | P07-SEED-GATE-026 | HUMAN | P07-SEED-DOC-025, P07-SEED-SEC-CODE-030 | [P07-SEED-GATE-026](tasks/P07-SEED-GATE-026.md) · [شواهد](evidence/P07-SEED-GATE-026/summary.md) |
| DONE | P07-MIGRATION-SEC-CODE-028 | AI | P07-MIGRATION-CODE-019 | [P07-MIGRATION-SEC-CODE-028](tasks/P07-MIGRATION-SEC-CODE-028.md) · [شواهد](evidence/P07-MIGRATION-SEC-CODE-028/summary.md) |
| DONE | P07-MIGRATION-PERF-REVIEW-029 | AI | P07-MIGRATION-SEC-CODE-028 | [P07-MIGRATION-PERF-REVIEW-029](tasks/P07-MIGRATION-PERF-REVIEW-029.md) · [شواهد](evidence/P07-MIGRATION-PERF-REVIEW-029/summary.md) |
| DONE | P07-MIGRATION-GATE-027 | HUMAN | P07-SEED-GATE-026, P07-MIGRATION-PERF-REVIEW-029 | [P07-MIGRATION-GATE-027](tasks/P07-MIGRATION-GATE-027.md) · [شواهد](evidence/P07-MIGRATION-GATE-027/summary.md) |

<a id="queue-08"></a>

### P08 — Web و PWA مستقل با دو پروفایل داده

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P08-PWA-ADR-001 | BOTH | P07-SEED-GATE-026 | [P08-PWA-ADR-001](tasks/P08-PWA-ADR-001.md) · [شواهد](evidence/P08-PWA-ADR-001/summary.md) |
| DONE | P08-PWA-CODE-002 | BOTH | P08-PWA-ADR-001 | [P08-PWA-CODE-002](tasks/P08-PWA-CODE-002.md) · [شواهد](evidence/P08-PWA-CODE-002/summary.md) |
| DONE | P08-PWA-CODE-003 | BOTH | P08-PWA-CODE-002 | [P08-PWA-CODE-003](tasks/P08-PWA-CODE-003.md) · [شواهد](evidence/P08-PWA-CODE-003/summary.md) |
| DONE | P08-PWA-CODE-004 | AI | P08-PWA-CODE-003 | [P08-PWA-CODE-004](tasks/P08-PWA-CODE-004.md) · [شواهد](evidence/P08-PWA-CODE-004/summary.md) |
| DONE | P08-PWA-CODE-005 | BOTH | P08-PWA-CODE-004 | [P08-PWA-CODE-005](tasks/P08-PWA-CODE-005.md) · [شواهد](evidence/P08-PWA-CODE-005/summary.md) |
| DONE | P08-PWA-CODE-006 | BOTH | P08-PWA-CODE-005 | [P08-PWA-CODE-006](tasks/P08-PWA-CODE-006.md) · [شواهد](evidence/P08-PWA-CODE-006/summary.md) |
| DONE | P08-PWA-CODE-007 | AI | P08-PWA-CODE-006 | [P08-PWA-CODE-007](tasks/P08-PWA-CODE-007.md) · [شواهد](evidence/P08-PWA-CODE-007/summary.md) |
| DONE | P08-PWA-CODE-008 | BOTH | P08-PWA-CODE-007 | [P08-PWA-CODE-008](tasks/P08-PWA-CODE-008.md) · [شواهد](evidence/P08-PWA-CODE-008/summary.md) |
| DONE | P08-PWA-CODE-009 | BOTH | P08-PWA-CODE-008 | [P08-PWA-CODE-009](tasks/P08-PWA-CODE-009.md) · [شواهد](evidence/P08-PWA-CODE-009/summary.md) |
| DONE | P08-PWA-SEC-010 | BOTH | P08-PWA-CODE-009 | [P08-PWA-SEC-010](tasks/P08-PWA-SEC-010.md) · [شواهد](evidence/P08-PWA-SEC-010/summary.md) |
| DONE | P08-PWA-CODE-011 | BOTH | P08-PWA-SEC-010 | [P08-PWA-CODE-011](tasks/P08-PWA-CODE-011.md) · [شواهد](evidence/P08-PWA-CODE-011/summary.md) |
| DONE | P08-PWA-CODE-012 | AI | P08-PWA-CODE-011 | [P08-PWA-CODE-012](tasks/P08-PWA-CODE-012.md) · [شواهد](evidence/P08-PWA-CODE-012/summary.md) |
| DONE | P08-OBSERVABILITY-CODE-013 | BOTH | P08-PWA-CODE-012 | [P08-OBSERVABILITY-CODE-013](tasks/P08-OBSERVABILITY-CODE-013.md) · [شواهد](evidence/P08-OBSERVABILITY-CODE-013/summary.md) |
| DONE | P08-PWA-PERF-014 | BOTH | P08-OBSERVABILITY-CODE-013 | [P08-PWA-PERF-014](tasks/P08-PWA-PERF-014.md) · [شواهد](evidence/P08-PWA-PERF-014/summary.md) |
| DONE | P08-QA-AUTO-015A | AI | P08-PWA-PERF-014 | [P08-QA-AUTO-015A](tasks/P08-QA-AUTO-015A.md) · [شواهد](evidence/P08-QA-AUTO-015A/summary.md) |
| DONE | P08-QA-AUTO-015B | AI | P08-QA-AUTO-015A | [P08-QA-AUTO-015B](tasks/P08-QA-AUTO-015B.md) · [شواهد](evidence/P08-QA-AUTO-015B/summary.md) |
| DONE | P08-QA-AUTO-015C | AI | P08-QA-AUTO-015B | [P08-QA-AUTO-015C](tasks/P08-QA-AUTO-015C.md) · [شواهد](evidence/P08-QA-AUTO-015C/summary.md) |
| DONE | P08-QA-AUTO-015D | AI | P08-QA-AUTO-015C | [P08-QA-AUTO-015D](tasks/P08-QA-AUTO-015D.md) · [شواهد](evidence/P08-QA-AUTO-015D/summary.md) |
| DONE | P08-QA-AUTO-015E | AI | P08-QA-AUTO-015D | [P08-QA-AUTO-015E](tasks/P08-QA-AUTO-015E.md) · [شواهد](evidence/P08-QA-AUTO-015E/summary.md) |
| DONE | P08-QA-AUTO-015F | AI | P08-QA-AUTO-015E | [P08-QA-AUTO-015F](tasks/P08-QA-AUTO-015F.md) · [شواهد](evidence/P08-QA-AUTO-015F/summary.md) |
| DONE | P08-QA-MANUAL-016 | HUMAN | P08-QA-AUTO-015F | [P08-QA-MANUAL-016](tasks/P08-QA-MANUAL-016.md) · [شواهد](evidence/P08-QA-MANUAL-016/summary.md) |
| DONE | P08-QA-MANUAL-017 | HUMAN | P08-QA-MANUAL-016 | [P08-QA-MANUAL-017](tasks/P08-QA-MANUAL-017.md) · [شواهد](evidence/P08-QA-MANUAL-017/summary.md) |
| DONE | P08-PWA-OPS-018 | BOTH | P08-QA-MANUAL-017 | [P08-PWA-OPS-018](tasks/P08-PWA-OPS-018.md) · [مستند بررسی](operations/PWA_DEPLOYMENT_RUNBOOK.md) |
| DONE | P08-PWA-GATE-019 | HUMAN | P08-PWA-OPS-018 | [P08-PWA-GATE-019](tasks/P08-PWA-GATE-019.md) · [شواهد](evidence/P08-PWA-GATE-019/summary.md) |
| DONE | P08-PWA-SEC-020 | BOTH | P08-PWA-GATE-019 | [P08-PWA-SEC-020](tasks/P08-PWA-SEC-020.md) · [شواهد](evidence/P08-PWA-SEC-020/summary.md) |

<a id="queue-09"></a>

### P09 — Regression کامل، Observability و Closed Beta مرحله‌ای

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P09-QA-DOC-001 | BOTH | P08-PWA-GATE-019 | [P09-QA-DOC-001](tasks/P09-QA-DOC-001.md) · [شواهد](evidence/P09-QA-DOC-001/summary.md) |
| BLOCKED | P09-QA-AUTO-002 | AI | P09-QA-DOC-001 | [P09-QA-AUTO-002](tasks/P09-QA-AUTO-002.md) · [شواهد](evidence/P09-QA-AUTO-002/summary.md) |
| DONE | P09-QA-MANUAL-003 | HUMAN | P09-QA-AUTO-002 | [P09-QA-MANUAL-003](tasks/P09-QA-MANUAL-003.md) · [شواهد](evidence/P09-QA-MANUAL-003/summary.md) |
| DONE | P09-QA-MANUAL-004 | HUMAN | P09-QA-MANUAL-003 | [P09-QA-MANUAL-004](tasks/P09-QA-MANUAL-004.md) · [شواهد](evidence/P09-QA-MANUAL-004/summary.md) |
| DONE | P09-QA-MANUAL-005 | HUMAN | P09-QA-MANUAL-004 | [P09-QA-MANUAL-005](tasks/P09-QA-MANUAL-005.md) · [شواهد](evidence/P09-QA-MANUAL-005/summary.md) |
| DONE | P09-QA-MANUAL-006 | HUMAN | P09-QA-MANUAL-005 | [P09-QA-MANUAL-006](tasks/P09-QA-MANUAL-006.md) · [شواهد](evidence/P09-QA-MANUAL-006/summary.md) |
| DONE | P09-QA-MANUAL-006B | HUMAN | P09-QA-MANUAL-006 | [P09-QA-MANUAL-006B](tasks/P09-QA-MANUAL-006B.md) · [شواهد](evidence/P09-QA-MANUAL-006B/summary.md) |
| DONE | P09-SECURITY-SEC-007 | BOTH | P09-QA-MANUAL-006B | [P09-SECURITY-SEC-007](tasks/P09-SECURITY-SEC-007.md) · [شواهد](evidence/P09-SECURITY-SEC-007/summary.md) |
| DONE | P09-OBSERVABILITY-CODE-008 | BOTH | P09-SECURITY-SEC-007 | [P09-OBSERVABILITY-CODE-008](tasks/P09-OBSERVABILITY-CODE-008.md) · [شواهد](evidence/P09-OBSERVABILITY-CODE-008/summary.md) |
| DONE | P09-OBSERVABILITY-SEC-009 | BOTH | P09-OBSERVABILITY-CODE-008 | [P09-OBSERVABILITY-SEC-009](tasks/P09-OBSERVABILITY-SEC-009.md) · [شواهد](evidence/P09-OBSERVABILITY-SEC-009/summary.md) |
| DONE | P09-TELEMETRY-ADR-019 | BOTH | P09-OBSERVABILITY-SEC-009 | [P09-TELEMETRY-ADR-019](tasks/P09-TELEMETRY-ADR-019.md) · [مستند بررسی](architecture/adr/ADR-013-INTERNAL-TELEMETRY.md) |
| DONE | P09-TELEMETRY-CODE-020 | BOTH | P09-TELEMETRY-ADR-019 | [P09-TELEMETRY-CODE-020](tasks/P09-TELEMETRY-CODE-020.md) · [شواهد](evidence/P09-TELEMETRY-CODE-020/summary.md) |
| DONE | P09-TELEMETRY-CODE-021 | BOTH | P09-TELEMETRY-CODE-020 | [P09-TELEMETRY-CODE-021](tasks/P09-TELEMETRY-CODE-021.md) · [شواهد](evidence/P09-TELEMETRY-CODE-021/summary.md) |
| DONE | P09-TELEMETRY-QA-022 | BOTH | P09-TELEMETRY-CODE-021 | [P09-TELEMETRY-QA-022](tasks/P09-TELEMETRY-QA-022.md) · [شواهد](evidence/P09-TELEMETRY-QA-022/summary.md) |
| DONE | P09-BUSINESS-BIZ-010 | HUMAN | P09-OBSERVABILITY-SEC-009 | [P09-BUSINESS-BIZ-010](tasks/P09-BUSINESS-BIZ-010.md) · [شواهد](evidence/P09-BUSINESS-BIZ-010/summary.md) |
| DONE | P09-BUSINESS-OPS-011 | HUMAN | P09-BUSINESS-BIZ-010 | [P09-BUSINESS-OPS-011](tasks/P09-BUSINESS-OPS-011.md) · [شواهد](evidence/P09-BUSINESS-OPS-011/summary.md) |
| DONE | P09-BUSINESS-BIZ-012 | BOTH | P09-BUSINESS-OPS-011 | [P09-BUSINESS-BIZ-012](tasks/P09-BUSINESS-BIZ-012.md) · [شواهد](evidence/P09-BUSINESS-BIZ-012/summary.md) |
| DONE | P09-QA-MANUAL-013 | HUMAN | P09-BUSINESS-BIZ-012 | [P09-QA-MANUAL-013](tasks/P09-QA-MANUAL-013.md) · [شواهد](evidence/P09-QA-MANUAL-013/summary.md) |
| DONE | P09-OBSERVABILITY-BIZ-014 | HUMAN | P09-QA-MANUAL-013 | [P09-OBSERVABILITY-BIZ-014](tasks/P09-OBSERVABILITY-BIZ-014.md) · [شواهد](evidence/P09-OBSERVABILITY-BIZ-014/summary.md) |
| DONE | P09-QA-MANUAL-015 | HUMAN | P09-OBSERVABILITY-BIZ-014 | [P09-QA-MANUAL-015](tasks/P09-QA-MANUAL-015.md) · [شواهد](evidence/P09-QA-MANUAL-015/summary.md) |
| DONE | P09-BUSINESS-BIZ-016 | HUMAN | P09-QA-MANUAL-015 | [P09-BUSINESS-BIZ-016](tasks/P09-BUSINESS-BIZ-016.md) · [شواهد](evidence/P09-BUSINESS-BIZ-016/summary.md) |
| DONE | P09-QA-OPS-017 | BOTH | P09-BUSINESS-BIZ-016 | [P09-QA-OPS-017](tasks/P09-QA-OPS-017.md) · [شواهد](evidence/P09-QA-OPS-017/summary.md) |
| DONE | P09-QA-GATE-018 | HUMAN | P09-QA-OPS-017 | [P09-QA-GATE-018](tasks/P09-QA-GATE-018.md) · [شواهد](evidence/P09-QA-GATE-018/summary.md) |

<a id="queue-10"></a>

### P10 — انتشار محدود WordPress/PWA، Marketplace و Partner Pilot

ثبت DONE برای مستندات پوسته (`004`) و آماده‌سازی دمو (`008`) به خروجی همان کارت محدود است. تصمیم قیمت‌گذاری (`003`) و ویدئو (`007`) بازند. کارت‌های انتشار `012` و `019` به ترتیب منتظر تأیید submission (`011`) و گیت فروش (`018`) و شواهد اجرای انتشار هستند. [مدرک تطبیق](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md)

> [!IMPORTANT]
> **شرط لازم پیش از شروع (Business Traceability):**
> تمامی مستندات موجود در پوشه `docs/business/` (شامل قیمت‌گذاری، لیست پارتنرها و قوانین مارکت‌پلیس) باید توسط مالک محصول بازبینی شده و از حالت Baseline/R&D به حالت **عملیاتی (Operational)** تغییر یابند.


| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-001 | HUMAN | P09-QA-GATE-018 | [P10-BUSINESS-BIZ-001](tasks/P10-BUSINESS-BIZ-001.md) · [شواهد](evidence/P10-BUSINESS-BIZ-001/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-002 | HUMAN | P10-BUSINESS-BIZ-001 | [P10-BUSINESS-BIZ-002](tasks/P10-BUSINESS-BIZ-002.md) · [شواهد](evidence/P10-BUSINESS-BIZ-002/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-003 | HUMAN | P10-BUSINESS-BIZ-002 | [P10-BUSINESS-BIZ-003](tasks/P10-BUSINESS-BIZ-003.md) · [شواهد](evidence/P10-BUSINESS-BIZ-003/summary.md) |
| DONE | P10-WPTHEME-DOC-004 | AI | P10-BUSINESS-BIZ-003 | [P10-WPTHEME-DOC-004](tasks/P10-WPTHEME-DOC-004.md) · [شواهد](evidence/P10-WPTHEME-DOC-004/summary.md) |
| DONE | P10-WPPLUGIN-DOC-005 | AI | P10-WPTHEME-DOC-004 | [P10-WPPLUGIN-DOC-005](tasks/P10-WPPLUGIN-DOC-005.md) · [شواهد](evidence/P10-WPPLUGIN-DOC-005/summary.md) |
| DONE | P10-BUSINESS-DOC-006 | BOTH | P10-WPPLUGIN-DOC-005 | [P10-BUSINESS-DOC-006](tasks/P10-BUSINESS-DOC-006.md) · [شواهد](evidence/P10-BUSINESS-DOC-006/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-DOC-007 | HUMAN | P10-BUSINESS-DOC-006 | [P10-BUSINESS-DOC-007](tasks/P10-BUSINESS-DOC-007.md) · [شواهد](evidence/P10-BUSINESS-DOC-007/summary.md) |
| BLOCKED | P10-BUSINESS-OPS-008 | BOTH | P10-BUSINESS-DOC-007 | [P10-BUSINESS-OPS-008](tasks/P10-BUSINESS-OPS-008.md) · [شواهد](evidence/P10-BUSINESS-OPS-008/summary.md) |
| DONE | P10-BUSINESS-OPS-008A | AI | P10-BUSINESS-DOC-007 | [P10-BUSINESS-OPS-008A](tasks/P10-BUSINESS-OPS-008A.md) · [شواهد](evidence/P10-BUSINESS-OPS-008A/summary.md) |
| BLOCKED | P10-CI-OPS-009 | BOTH | P10-BUSINESS-OPS-008 | [P10-CI-OPS-009](tasks/P10-CI-OPS-009.md) · [شواهد](evidence/P10-CI-OPS-009/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-OPS-010 | HUMAN | P10-CI-OPS-009 | [P10-BUSINESS-OPS-010](tasks/P10-BUSINESS-OPS-010.md) · [شواهد](evidence/P10-BUSINESS-OPS-010/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-011 | HUMAN/EXTERNAL | P10-BUSINESS-OPS-010 | [P10-BUSINESS-BIZ-011](tasks/P10-BUSINESS-BIZ-011.md) · [شواهد](evidence/P10-BUSINESS-BIZ-011/summary.md) |
| BLOCKED | P10-PROGRAM-OPS-012 | BOTH | P10-BUSINESS-BIZ-011 | [P10-PROGRAM-OPS-012](tasks/P10-PROGRAM-OPS-012.md) · [شواهد](evidence/P10-PROGRAM-OPS-012/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-013 | HUMAN | P10-PROGRAM-OPS-012 | [P10-BUSINESS-BIZ-013](tasks/P10-BUSINESS-BIZ-013.md) · [شواهد](evidence/P10-BUSINESS-BIZ-013/summary.md) |
| AWAITING_MANUAL_QA | P10-OBSERVABILITY-BIZ-014 | HUMAN | P10-BUSINESS-BIZ-013 | [P10-OBSERVABILITY-BIZ-014](tasks/P10-OBSERVABILITY-BIZ-014.md) · [شواهد](evidence/P10-OBSERVABILITY-BIZ-014/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-EXPERIMENT-015 | HUMAN | P10-OBSERVABILITY-BIZ-014 | [P10-BUSINESS-EXPERIMENT-015](tasks/P10-BUSINESS-EXPERIMENT-015.md) · [شواهد](evidence/P10-BUSINESS-EXPERIMENT-015/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-016 | HUMAN | P10-BUSINESS-EXPERIMENT-015 | [P10-BUSINESS-BIZ-016](tasks/P10-BUSINESS-BIZ-016.md) · [شواهد](evidence/P10-BUSINESS-BIZ-016/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-BIZ-017 | HUMAN/EXTERNAL | P10-BUSINESS-BIZ-016 | [P10-BUSINESS-BIZ-017](tasks/P10-BUSINESS-BIZ-017.md) · [شواهد](evidence/P10-BUSINESS-BIZ-017/summary.md) |
| AWAITING_MANUAL_QA | P10-BUSINESS-GATE-018 | HUMAN | P10-BUSINESS-BIZ-017 | [P10-BUSINESS-GATE-018](tasks/P10-BUSINESS-GATE-018.md) · [شواهد](evidence/P10-BUSINESS-GATE-018/summary.md) |
| BLOCKED | P10-RELEASE-SEC-020 | BOTH | P10-BUSINESS-GATE-018 | [P10-RELEASE-SEC-020](tasks/P10-RELEASE-SEC-020.md) · [شواهد](evidence/P10-RELEASE-SEC-020/summary.md) |
| BLOCKED | P10-RELEASE-SEC-021 | BOTH | P10-RELEASE-SEC-020 | [P10-RELEASE-SEC-021](tasks/P10-RELEASE-SEC-021.md) · [شواهد](evidence/P10-RELEASE-SEC-021/summary.md) |
| BLOCKED | P10-PROGRAM-OPS-019 | BOTH | P10-BUSINESS-GATE-018 | [P10-PROGRAM-OPS-019](tasks/P10-PROGRAM-OPS-019.md) · [شواهد](evidence/P10-PROGRAM-OPS-019/summary.md) |
| DONE | P10-PWA-A11Y-022 | BOTH | P09-QA-GATE-018 | [P10-PWA-A11Y-022](tasks/P10-PWA-A11Y-022.md) · [شواهد](evidence/P10-PWA-A11Y-022/summary.md) |
| DONE | P10-PWA-BUILD-023 | AI | P09-QA-GATE-018 | [P10-PWA-BUILD-023](tasks/P10-PWA-BUILD-023.md) · [شواهد](evidence/P10-PWA-BUILD-023/summary.md) |
| AWAITING_MANUAL_QA | P10-PWA-SEC-024 | BOTH | P09-QA-GATE-018 | [P10-PWA-SEC-024](tasks/P10-PWA-SEC-024.md) · [شواهد](evidence/P10-PWA-SEC-024/summary.md) |

### یکپارچگی تکمیلی Elementor — پس از فاز ۱۰

به درخواست مالک در ۳۰ دسامبر، کشف و توسعهٔ محلی پس از بیلد وب مقدم است. انتشار همچنان وابسته به P10-BUSINESS-GATE-018، P10-PROGRAM-OPS-019 و P10-RELEASE-SEC-021 است. پیش‌نیاز سرویس‌های دامنه باید جداگانه احراز شود. [طرح و منابع](ELEMENTOR_INTEGRATION_PLAN_FA.md).

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P04-ELEMENTOR-DISC-001 | AI | P04-WPTHEME-CODE-025, AUDIT-WEB-DIST | [P04-ELEMENTOR-DISC-001](tasks/P04-ELEMENTOR-DISC-001.md) · [شواهد](evidence/P04-ELEMENTOR-DISC-001/summary.md) |
| DONE | P04-ELEMENTOR-ADR-002 | AI | AUDIT-WEB-DIST, P04-WPTHEME-CODE-025 | [P04-ELEMENTOR-ADR-002](tasks/P04-ELEMENTOR-ADR-002.md) · [شواهد](evidence/P04-ELEMENTOR-ADR-002/summary.md) |
| DONE | P04-ELEMENTOR-CODE-003 | AI | P04-ELEMENTOR-ADR-002 | [P04-ELEMENTOR-CODE-003](tasks/P04-ELEMENTOR-CODE-003.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-003/summary.md) |
| DONE | P04-ELEMENTOR-CODE-004 | AI | P04-ELEMENTOR-CODE-003, P04-WPTHEME-CODE-025 | [P04-ELEMENTOR-CODE-004](tasks/P04-ELEMENTOR-CODE-004.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-004/summary.md) |
| DONE | P04-ELEMENTOR-CODE-005 | AI | P04-ELEMENTOR-CODE-003, P04-WPTHEME-CODE-025 | [P04-ELEMENTOR-CODE-005](tasks/P04-ELEMENTOR-CODE-005.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-005/summary.md) |
| BLOCKED | P04-ELEMENTOR-CODE-006 | AI | P04-ELEMENTOR-CODE-003, P04-WPTHEME-CODE-025 | [P04-ELEMENTOR-CODE-006](tasks/P04-ELEMENTOR-CODE-006.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-006/summary.md) |
| DONE | P04-ELEMENTOR-CODE-007 | AI | P04-ELEMENTOR-CODE-003 | [P04-ELEMENTOR-CODE-007](tasks/P04-ELEMENTOR-CODE-007.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-007/summary.md) |
| DONE | P04-ELEMENTOR-CODE-008 | AI | P04-ELEMENTOR-CODE-003 | [P04-ELEMENTOR-CODE-008](tasks/P04-ELEMENTOR-CODE-008.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-008/summary.md) |
| DONE | P04-ELEMENTOR-CODE-009 | AI | P04-ELEMENTOR-CODE-003 | [P04-ELEMENTOR-CODE-009](tasks/P04-ELEMENTOR-CODE-009.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-009/summary.md) |
| DONE | P04-ELEMENTOR-CODE-010 | AI | P04-ELEMENTOR-CODE-003 | [P04-ELEMENTOR-CODE-010](tasks/P04-ELEMENTOR-CODE-010.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-010/summary.md) |
| DONE | P04-ELEMENTOR-CODE-011 | AI | P04-ELEMENTOR-ADR-002, P04-ELEMENTOR-CODE-003 | [P04-ELEMENTOR-CODE-011](tasks/P04-ELEMENTOR-CODE-011.md) · [شواهد](evidence/P04-ELEMENTOR-CODE-011/summary.md) |
| BLOCKED | P04-ELEMENTOR-QA-012 | AI | P04-ELEMENTOR-DISC-001, P04-ELEMENTOR-CODE-004, P04-ELEMENTOR-CODE-005, P04-ELEMENTOR-CODE-006, P04-ELEMENTOR-CODE-007, P04-ELEMENTOR-CODE-008, P04-ELEMENTOR-CODE-009, P04-ELEMENTOR-CODE-010, P04-ELEMENTOR-CODE-011 | [P04-ELEMENTOR-QA-012](tasks/P04-ELEMENTOR-QA-012.md) · [شواهد](evidence/P04-ELEMENTOR-QA-012/summary.md) |

<a id="queue-11"></a>

### P11 — Android مستقل با دو پروفایل و تحویل مدیریت‌شده

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P11-ANDROID-DISC-001 | HUMAN | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P08-PWA-GATE-019 | [P11-ANDROID-DISC-001](tasks/P11-ANDROID-DISC-001.md) · [شواهد](evidence/P11-ANDROID-DISC-001/summary.md) |
| DONE | P11-ANDROID-CODE-002A | AI | P11-ANDROID-DISC-001 | [P11-ANDROID-CODE-002A](tasks/P11-ANDROID-CODE-002A.md) · [شواهد](evidence/P11-ANDROID-CODE-002A/summary.md) |
| DONE | P11-ANDROID-CODE-002B | AI | P11-ANDROID-CODE-002A | [P11-ANDROID-CODE-002B](tasks/P11-ANDROID-CODE-002B.md) · [شواهد](evidence/P11-ANDROID-CODE-002B/summary.md) |
| DONE | P11-ANDROID-CODE-002C1 | AI | P11-ANDROID-CODE-002B | [P11-ANDROID-CODE-002C1](tasks/P11-ANDROID-CODE-002C1.md) · [شواهد](evidence/P11-ANDROID-CODE-002C1/summary.md) |
| DONE | P11-ANDROID-CODE-002C | AI | P11-ANDROID-CODE-002C1 | [P11-ANDROID-CODE-002C](tasks/P11-ANDROID-CODE-002C.md) · [شواهد](evidence/P11-ANDROID-CODE-002C/summary.md) |
| DONE | P11-ANDROID-CODE-002 | AI | P11-ANDROID-CODE-002C | [P11-ANDROID-CODE-002](tasks/P11-ANDROID-CODE-002.md) · [شواهد](evidence/P11-ANDROID-CODE-002/summary.md) |
| DONE | P11-ANDROID-CODE-003 | BOTH | P11-ANDROID-CODE-002B | [P11-ANDROID-CODE-003](tasks/P11-ANDROID-CODE-003.md) · [شواهد](evidence/P11-ANDROID-CODE-003/summary.md) |
| AWAITING_MANUAL_QA | P11-ANDROID-SEC-004 | BOTH | P11-ANDROID-CODE-003 | [P11-ANDROID-SEC-004](tasks/P11-ANDROID-SEC-004.md) · [شواهد](evidence/P11-ANDROID-SEC-004/summary.md) |
| DONE | P11-ANDROID-CODE-005 | AI | P11-ANDROID-CODE-003 | [P11-ANDROID-CODE-005](tasks/P11-ANDROID-CODE-005.md) · [شواهد](evidence/P11-ANDROID-CODE-005/summary.md) |
| AWAITING_MANUAL_QA | P11-ANDROID-CODE-006 | BOTH | P11-ANDROID-CODE-003 | [P11-ANDROID-CODE-006](tasks/P11-ANDROID-CODE-006.md) · [شواهد](evidence/P11-ANDROID-CODE-006/summary.md) |
| DONE | P11-ANDROID-SEC-007 | BOTH | P11-ANDROID-CODE-002B | [P11-ANDROID-SEC-007](tasks/P11-ANDROID-SEC-007.md) · [شواهد](evidence/P11-ANDROID-SEC-007/summary.md) |
| DONE | P11-ANDROID-CODE-008 | BOTH | P11-ANDROID-SEC-007 | [P11-ANDROID-CODE-008](tasks/P11-ANDROID-CODE-008.md) · [شواهد](evidence/P11-ANDROID-CODE-008/summary.md) |
| DONE | P11-ANDROID-CODE-009 | BOTH | P11-ANDROID-CODE-008 | [P11-ANDROID-CODE-009](tasks/P11-ANDROID-CODE-009.md) · [شواهد](evidence/P11-ANDROID-CODE-009/summary.md) |
| DONE | P11-ANDROID-CODE-009B | AI | P11-ANDROID-CODE-009 | [P11-ANDROID-CODE-009B](tasks/P11-ANDROID-CODE-009B.md) · [شواهد](evidence/P11-ANDROID-CODE-009B/summary.md) |
| DONE | P11-OBSERVABILITY-CODE-010 | BOTH | P11-ANDROID-CODE-009B | [P11-OBSERVABILITY-CODE-010](tasks/P11-OBSERVABILITY-CODE-010.md) · [شواهد](evidence/P11-OBSERVABILITY-CODE-010/summary.md) |
| DONE | P11-ANDROID-CODE-011A | AI | P04-WPPLUGIN-CODE-013 | [P11-ANDROID-CODE-011A](tasks/P11-ANDROID-CODE-011A.md) · [شواهد](evidence/P11-ANDROID-CODE-011A/summary.md) |
| DONE | P11-ANDROID-CODE-011 | BOTH | P11-OBSERVABILITY-CODE-010, P11-ANDROID-CODE-011A | [P11-ANDROID-CODE-011](tasks/P11-ANDROID-CODE-011.md) · [شواهد](evidence/P11-ANDROID-CODE-011/summary.md) |
| AWAITING_MANUAL_QA | P11-ANDROID-DOC-012 | HUMAN | P11-ANDROID-CODE-011 | [P11-ANDROID-DOC-012](tasks/P11-ANDROID-DOC-012.md) · [شواهد](evidence/P11-ANDROID-DOC-012/summary.md) |
| AWAITING_MANUAL_QA | P11-ANDROID-OPS-013 | BOTH | P11-ANDROID-CODE-011 | [P11-ANDROID-OPS-013](tasks/P11-ANDROID-OPS-013.md) · [شواهد](evidence/P11-ANDROID-OPS-013/summary.md) |
| DONE | P11-QA-AUTO-014 | AI | P11-ANDROID-CODE-011 | [P11-QA-AUTO-014](tasks/P11-QA-AUTO-014.md) · [شواهد](evidence/P11-QA-AUTO-014/summary.md) |
| AWAITING_MANUAL_QA | P11-QA-MANUAL-015 | HUMAN | P11-QA-AUTO-014 | [P11-QA-MANUAL-015](tasks/P11-QA-MANUAL-015.md) · [شواهد](evidence/P11-QA-MANUAL-015/summary.md) |
| AWAITING_MANUAL_QA | P11-QA-MANUAL-016 | HUMAN | P11-QA-AUTO-014 | [P11-QA-MANUAL-016](tasks/P11-QA-MANUAL-016.md) · [شواهد](evidence/P11-QA-MANUAL-016/summary.md) |
| AWAITING_MANUAL_QA | P11-ANDROID-OPS-017 | HUMAN | P11-QA-AUTO-014 | [P11-ANDROID-OPS-017](tasks/P11-ANDROID-OPS-017.md) · [شواهد](evidence/P11-ANDROID-OPS-017/summary.md) |
| TODO | P11-ANDROID-BIZ-018 | HUMAN | P11-ANDROID-OPS-017 | [P11-ANDROID-BIZ-018](tasks/P11-ANDROID-BIZ-018.md) |
| TODO | P11-ANDROID-OPS-019 | HUMAN/EXTERNAL | P11-ANDROID-BIZ-018 | [P11-ANDROID-OPS-019](tasks/P11-ANDROID-OPS-019.md) |
| TODO | P11-OBSERVABILITY-BIZ-020 | HUMAN | P11-ANDROID-OPS-019 | [P11-OBSERVABILITY-BIZ-020](tasks/P11-OBSERVABILITY-BIZ-020.md) |
| TODO | P11-ANDROID-GATE-021 | HUMAN | P11-OBSERVABILITY-BIZ-020, P11-ANDROID-CODE-002, P11-ANDROID-SEC-004, P11-ANDROID-CODE-005, P11-ANDROID-CODE-006, P11-ANDROID-DOC-012, P11-ANDROID-OPS-013, P11-QA-MANUAL-015, P11-QA-MANUAL-016 | [P11-ANDROID-GATE-021](tasks/P11-ANDROID-GATE-021.md) |

<a id="queue-12"></a>

### P12 — اپ‌ساز قابل خرید از هر دو میزبان؛ خروجی واقعی Android و Web/PWA

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P12-BUILDER-ADR-001 | BOTH | P04-WORDPRESS-GATE-037 | [P12-BUILDER-ADR-001](tasks/P12-BUILDER-ADR-001.md) · [شواهد](evidence/P12-BUILDER-ADR-001/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-DATA-002 | BOTH | P04-WORDPRESS-GATE-037 | [P12-BUILDER-DATA-002](tasks/P12-BUILDER-DATA-002.md) · [شواهد](evidence/P12-BUILDER-DATA-002/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-003 | BOTH | P04-WORDPRESS-GATE-037 | [P12-BUILDER-CODE-003](tasks/P12-BUILDER-CODE-003.md) · [شواهد](evidence/P12-BUILDER-CODE-003/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-004 | AI | P04-WORDPRESS-GATE-037 | [P12-BUILDER-CODE-004](tasks/P12-BUILDER-CODE-004.md) · [شواهد](evidence/P12-BUILDER-CODE-004/summary.md) |
| DONE | P12-BUILDER-CODE-005 | BOTH | P04-WORDPRESS-GATE-037 | [P12-BUILDER-CODE-005](tasks/P12-BUILDER-CODE-005.md) · [شواهد](evidence/P12-BUILDER-CODE-005/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-OPS-006 | BOTH | P12-BUILDER-CODE-005 | [P12-BUILDER-OPS-006](tasks/P12-BUILDER-OPS-006.md) · [شواهد](evidence/P12-BUILDER-OPS-006/summary.md) |
| DONE | P12-BUILDER-SEC-007 | BOTH | P12-BUILDER-CODE-005 | [P12-BUILDER-SEC-007](tasks/P12-BUILDER-SEC-007.md) · [شواهد](evidence/P12-BUILDER-SEC-007/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-008 | AI | P12-BUILDER-SEC-007 | [P12-BUILDER-CODE-008](tasks/P12-BUILDER-CODE-008.md) · [شواهد](evidence/P12-BUILDER-CODE-008/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-020 | BOTH | P12-BUILDER-SEC-007, P08-PWA-GATE-019 | [P12-BUILDER-CODE-020](tasks/P12-BUILDER-CODE-020.md) · [شواهد](evidence/P12-BUILDER-CODE-020/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-021 | BOTH | P11-ANDROID-CODE-002, P12-BUILDER-SEC-007 | [P12-BUILDER-CODE-021](tasks/P12-BUILDER-CODE-021.md) · [شواهد](evidence/P12-BUILDER-CODE-021/summary.md) |
| DONE | P12-BUILDER-OPS-009 | BOTH | P12-BUILDER-CODE-005 | [P12-BUILDER-OPS-009](tasks/P12-BUILDER-OPS-009.md) · [شواهد](evidence/P12-BUILDER-OPS-009/summary.md) |
| DONE | P12-BUILDER-CODE-010 | AI | P12-BUILDER-OPS-009 | [P12-BUILDER-CODE-010](tasks/P12-BUILDER-CODE-010.md) · [شواهد](evidence/P12-BUILDER-CODE-010/summary.md) |
| DONE | P12-BUILDER-CODE-011 | BOTH | P12-BUILDER-CODE-010 | [P12-BUILDER-CODE-011](tasks/P12-BUILDER-CODE-011.md) · [شواهد](evidence/P12-BUILDER-CODE-011/summary.md) |
| AWAITING_MANUAL_QA | P12-BUILDER-CODE-012 | BOTH | P12-BUILDER-CODE-011 | [P12-BUILDER-CODE-012](tasks/P12-BUILDER-CODE-012.md) · [شواهد](evidence/P12-BUILDER-CODE-012/summary.md) |
| DONE | P12-BUILDER-OPS-013 | BOTH | P12-BUILDER-CODE-011 | [P12-BUILDER-OPS-013](tasks/P12-BUILDER-OPS-013.md) · [شواهد](evidence/P12-BUILDER-OPS-013/summary.md) |
| BLOCKED | P12-BUILDER-BIZ-014 | HUMAN | P12-BUILDER-OPS-013 | [P12-BUILDER-BIZ-014](tasks/P12-BUILDER-BIZ-014.md) · [شواهد](evidence/P12-BUILDER-BIZ-014/summary.md) |
| DONE | P12-BUILDER-OPS-015 | BOTH | P12-BUILDER-OPS-013 | [P12-BUILDER-OPS-015](tasks/P12-BUILDER-OPS-015.md) · [شواهد](evidence/P12-BUILDER-OPS-015/summary.md) |
| AWAITING_MANUAL_QA | P12-QA-AUTO-016 | AI | P12-BUILDER-OPS-015 | [P12-QA-AUTO-016](tasks/P12-QA-AUTO-016.md) · [شواهد](evidence/P12-QA-AUTO-016/summary.md) |
| TODO | P12-QA-MANUAL-022 | HUMAN | P12-QA-AUTO-016, P12-BUILDER-CODE-021, P12-BUILDER-DATA-002, P12-BUILDER-CODE-003, P12-BUILDER-CODE-004, P12-BUILDER-OPS-006, P12-BUILDER-CODE-008, P12-BUILDER-CODE-020, P11-ANDROID-GATE-021, P12-BUILDER-CODE-012 | [P12-QA-MANUAL-022](tasks/P12-QA-MANUAL-022.md) |
| AWAITING_MANUAL_QA | P12-STOREFRONT-DESIGN-023 | BOTH | P04-STOREFRONT-CODE-049, P04-WORDPRESS-GATE-037 | [P12-STOREFRONT-DESIGN-023](tasks/P12-STOREFRONT-DESIGN-023.md) · [شواهد](evidence/P12-STOREFRONT-DESIGN-023/summary.md) |
| AWAITING_MANUAL_QA | P12-FEATURE-LIFECYCLE-024 | BOTH | P04-FEATURE-CODE-050, P04-WORDPRESS-GATE-037 | [P12-FEATURE-LIFECYCLE-024](tasks/P12-FEATURE-LIFECYCLE-024.md) · [شواهد](evidence/P12-FEATURE-LIFECYCLE-024/summary.md) |
| AWAITING_MANUAL_QA | P12-CLIENT-HOST-ADAPTER-025 | BOTH | P04-WORDPRESS-CODE-051 | [P12-CLIENT-HOST-ADAPTER-025](tasks/P12-CLIENT-HOST-ADAPTER-025.md) · [شواهد](evidence/P12-CLIENT-HOST-ADAPTER-025/summary.md) |
| BLOCKED | P12-SECURITY-SEC-017 | BOTH | P12-BUILDER-OPS-015 | [P12-SECURITY-SEC-017](tasks/P12-SECURITY-SEC-017.md) · [شواهد](evidence/P12-SECURITY-SEC-017/summary.md) |
| TODO | P12-BUILDER-BIZ-018 | HUMAN | P12-SECURITY-SEC-017 | [P12-BUILDER-BIZ-018](tasks/P12-BUILDER-BIZ-018.md) |
| TODO | P12-BUILDER-GATE-019 | HUMAN | P12-BUILDER-BIZ-018, P12-BUILDER-ADR-001, P12-BUILDER-BIZ-014, P12-QA-MANUAL-022, P12-STOREFRONT-DESIGN-023, P12-FEATURE-LIFECYCLE-024, P12-CLIENT-HOST-ADAPTER-025 | [P12-BUILDER-GATE-019](tasks/P12-BUILDER-GATE-019.md) |

<a id="queue-13"></a>

### P13 — بسته آموزشی/LMS

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P13-LMS-DISC-001 | HUMAN | P04-WORDPRESS-GATE-037, P05-PAYMENT-GATE-024, P07-SEED-GATE-026 | [P13-LMS-DISC-001](tasks/P13-LMS-DISC-001.md) · [شواهد](evidence/P13-LMS-DISC-001/summary.md) |
| DONE | P13-LMS-ADR-002 | BOTH | P04-WORDPRESS-GATE-037, P05-PAYMENT-GATE-024, P07-SEED-GATE-026 | [P13-LMS-ADR-002](tasks/P13-LMS-ADR-002.md) · [شواهد](evidence/P13-LMS-ADR-002/summary.md) |
| DONE | P13-LMS-DATA-003 | AI | P04-WORDPRESS-GATE-037 | [P13-LMS-DATA-003](tasks/P13-LMS-DATA-003.md) · [شواهد](evidence/P13-LMS-DATA-003/summary.md) |
| DONE | P13-LMS-DATA-004 | AI | P04-WORDPRESS-GATE-037 | [P13-LMS-DATA-004](tasks/P13-LMS-DATA-004.md) · [شواهد](evidence/P13-LMS-DATA-004/summary.md) |
| DONE | P13-LMS-SEC-005 | BOTH | P04-WORDPRESS-GATE-037 | [P13-LMS-SEC-005](tasks/P13-LMS-SEC-005.md) · [شواهد](evidence/P13-LMS-SEC-005/summary.md) |
| DONE | P13-LMS-CODE-006 | AI | P13-LMS-SEC-005 | [P13-LMS-CODE-006](tasks/P13-LMS-CODE-006.md) · [شواهد](evidence/P13-LMS-CODE-006/summary.md) |
| DONE | P13-LMS-CODE-007 | BOTH | P13-LMS-SEC-005 | [P13-LMS-CODE-007](tasks/P13-LMS-CODE-007.md) · [شواهد](evidence/P13-LMS-CODE-007/summary.md) |
| DONE | P13-LMS-SEC-008 | BOTH | P13-LMS-SEC-005 | [P13-LMS-SEC-008](tasks/P13-LMS-SEC-008.md) · [شواهد](evidence/P13-LMS-SEC-008/summary.md) |
| DONE | P13-LMS-CODE-009 | AI | P13-LMS-SEC-005 | [P13-LMS-CODE-009](tasks/P13-LMS-CODE-009.md) · [شواهد](evidence/P13-LMS-CODE-009/summary.md) |
| DONE | P13-LMS-PERF-CODE-029 | AI | P13-LMS-SEC-005 | [P13-LMS-PERF-CODE-029](tasks/P13-LMS-PERF-CODE-029.md) · [شواهد](evidence/P13-LMS-PERF-CODE-029/summary.md) |
| AWAITING_MANUAL_QA | P13-LMS-CODE-028 | BOTH | P13-LMS-SEC-005 | [P13-LMS-CODE-028](tasks/P13-LMS-CODE-028.md) · [شواهد](evidence/P13-LMS-CODE-028/summary.md) |
| DONE | P13-LMS-DATA-010 | BOTH | P13-LMS-SEC-005 | [P13-LMS-DATA-010](tasks/P13-LMS-DATA-010.md) · [شواهد](evidence/P13-LMS-DATA-010/summary.md) |
| DONE | P13-LMS-CODE-011 | AI | P13-LMS-DATA-010 | [P13-LMS-CODE-011](tasks/P13-LMS-CODE-011.md) · [شواهد](evidence/P13-LMS-CODE-011/summary.md) |
| DONE | P13-LMS-SEC-012 | BOTH | P13-LMS-CODE-011 | [P13-LMS-SEC-012](tasks/P13-LMS-SEC-012.md) · [شواهد](evidence/P13-LMS-SEC-012/summary.md) |
| DONE | P13-LMS-CODE-013 | AI | P13-LMS-SEC-012 | [P13-LMS-CODE-013](tasks/P13-LMS-CODE-013.md) · [شواهد](evidence/P13-LMS-CODE-013/summary.md) |
| DONE | P13-LMS-CODE-014 | BOTH | P13-LMS-CODE-013 | [P13-LMS-CODE-014](tasks/P13-LMS-CODE-014.md) · [شواهد](evidence/P13-LMS-CODE-014/summary.md) |
| DONE | P13-LMS-CODE-015 | AI | P13-LMS-CODE-014 | [P13-LMS-CODE-015](tasks/P13-LMS-CODE-015.md) · [شواهد](evidence/P13-LMS-CODE-015/summary.md) |
| DONE | P13-LMS-CODE-016 | BOTH | P13-LMS-CODE-015 | [P13-LMS-CODE-016](tasks/P13-LMS-CODE-016.md) · [شواهد](evidence/P13-LMS-CODE-016/summary.md) |
| DONE | P13-LMS-DATA-017 | AI | P13-LMS-CODE-016 | [P13-LMS-DATA-017](tasks/P13-LMS-DATA-017.md) · [شواهد](evidence/P13-LMS-DATA-017/summary.md) |
| DONE | P13-LMS-CODE-018 | BOTH | P13-LMS-DATA-017 | [P13-LMS-CODE-018](tasks/P13-LMS-CODE-018.md) · [شواهد](evidence/P13-LMS-CODE-018/summary.md) |
| DONE | P13-OBSERVABILITY-CODE-019 | BOTH | P13-LMS-CODE-018 | [P13-OBSERVABILITY-CODE-019](tasks/P13-OBSERVABILITY-CODE-019.md) · [شواهد](evidence/P13-OBSERVABILITY-CODE-019/summary.md) |
| BLOCKED | P13-LMS-LEGAL-020 | HUMAN/EXTERNAL | P13-OBSERVABILITY-CODE-019 | [P13-LMS-LEGAL-020](tasks/P13-LMS-LEGAL-020.md) · [شواهد](evidence/P13-LMS-LEGAL-020/summary.md) |
| BLOCKED | P13-QA-AUTO-021 | AI | P13-OBSERVABILITY-CODE-019 | [P13-QA-AUTO-021](tasks/P13-QA-AUTO-021.md) · [شواهد](evidence/P13-QA-AUTO-021/summary.md) |
| DONE | P13-QA-AUTO-021A | AI | P13-LMS-DATA-010 | [P13-QA-AUTO-021A](tasks/P13-QA-AUTO-021A.md) · [شواهد](evidence/P13-QA-AUTO-021A/summary.md) |
| DONE | P13-QA-MANUAL-022 | HUMAN | P13-QA-AUTO-021A, P13-LMS-CODE-015 | [P13-QA-MANUAL-022](tasks/P13-QA-MANUAL-022.md) · [شواهد](evidence/P13-QA-MANUAL-022/summary.md) |
| AWAITING_MANUAL_QA | P13-QA-MANUAL-023 | HUMAN | P13-LMS-CODE-015, P13-QA-AUTO-021A | [P13-QA-MANUAL-023](tasks/P13-QA-MANUAL-023.md) · [شواهد](evidence/P13-QA-MANUAL-023/summary.md) |
| BLOCKED | P13-LMS-BIZ-024 | HUMAN | P13-LMS-CODE-015 | [P13-LMS-BIZ-024](tasks/P13-LMS-BIZ-024.md) · [شواهد](evidence/P13-LMS-BIZ-024/summary.md) |
| BLOCKED | P13-LMS-BIZ-025 | HUMAN | P13-LMS-CODE-015 | [P13-LMS-BIZ-025](tasks/P13-LMS-BIZ-025.md) · [شواهد](evidence/P13-LMS-BIZ-025/summary.md) |
| DONE | P13-LMS-DOC-026 | BOTH | P13-LMS-CODE-015 | [P13-LMS-DOC-026](tasks/P13-LMS-DOC-026.md) · [شواهد](evidence/P13-LMS-DOC-026/summary.md) |
| TODO | P13-LMS-GATE-027 | HUMAN | P13-LMS-DOC-026, P13-LMS-DISC-001, P13-LMS-ADR-002, P13-LMS-DATA-003, P13-LMS-DATA-004, P13-LMS-CODE-006, P13-LMS-CODE-007, P13-LMS-SEC-008, P13-LMS-CODE-009, P13-LMS-PERF-CODE-029, P13-LMS-CODE-028, P13-LMS-LEGAL-020, P13-QA-AUTO-021, P13-QA-AUTO-021A, P13-QA-MANUAL-022, P13-QA-MANUAL-023, P13-LMS-BIZ-024, P13-LMS-BIZ-025 | [P13-LMS-GATE-027](tasks/P13-LMS-GATE-027.md) |

<a id="queue-14"></a>

### P14 — بسته کلینیک/مشاوره و تست‌های روان‌شناختی

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| AWAITING_MANUAL_QA | P14-CLINIC-DISC-001 | HUMAN/EXTERNAL | P04-WORDPRESS-GATE-037, P05-PAYMENT-GATE-024, P06-MESSAGE-GATE-016, P07-SEED-GATE-026 | [P14-CLINIC-DISC-001](tasks/P14-CLINIC-DISC-001.md) · [شواهد](evidence/P14-CLINIC-DISC-001/summary.md) |
| DONE | P14-CLINIC-ADR-002 | BOTH | P04-ENTITLEMENT-DATA-039 | [P14-CLINIC-ADR-002](tasks/P14-CLINIC-ADR-002.md) · [شواهد](evidence/P14-CLINIC-ADR-002/summary.md) |
| BLOCKED | P14-CLINIC-PRIVACY-003 | HUMAN/EXTERNAL | P04-ENTITLEMENT-DATA-039 | [P14-CLINIC-PRIVACY-003](tasks/P14-CLINIC-PRIVACY-003.md) · [شواهد](evidence/P14-CLINIC-PRIVACY-003/summary.md) |
| DONE | P14-CLINIC-SEC-004 | BOTH | P04-ENTITLEMENT-CODE-040 | [P14-CLINIC-SEC-004](tasks/P14-CLINIC-SEC-004.md) · [شواهد](evidence/P14-CLINIC-SEC-004/summary.md) |
| DONE | P14-CLINIC-DATA-005 | AI | P14-CLINIC-SEC-004 | [P14-CLINIC-DATA-005](tasks/P14-CLINIC-DATA-005.md) · [شواهد](evidence/P14-CLINIC-DATA-005/summary.md) |
| DONE | P14-CLINIC-CODE-033A | BOTH | P14-CLINIC-SEC-004, P04-ENTITLEMENT-DATA-039 | [P14-CLINIC-CODE-033A](tasks/P14-CLINIC-CODE-033A.md) · [شواهد](evidence/P14-CLINIC-CODE-033A/summary.md) |
| DONE | P14-CLINIC-CODE-033B | BOTH | P14-CLINIC-CODE-033A | [P14-CLINIC-CODE-033B](tasks/P14-CLINIC-CODE-033B.md) · [شواهد](evidence/P14-CLINIC-CODE-033B/summary.md) |
| DONE | P14-CLINIC-CODE-033C | BOTH | P14-CLINIC-CODE-033A, P14-CLINIC-CODE-033B | [P14-CLINIC-CODE-033C](tasks/P14-CLINIC-CODE-033C.md) · [شواهد](evidence/P14-CLINIC-CODE-033C/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-CODE-033 | BOTH | P14-CLINIC-CODE-033A, P14-CLINIC-CODE-033B, P14-CLINIC-CODE-033C | [P14-CLINIC-CODE-033](tasks/P14-CLINIC-CODE-033.md) · [شواهد](evidence/P14-CLINIC-CODE-033/summary.md) |
| DONE | P14-CLINIC-CODE-006 | BOTH | P14-CLINIC-CODE-033A, P14-CLINIC-CODE-033B, P14-CLINIC-CODE-033C | [P14-CLINIC-CODE-006](tasks/P14-CLINIC-CODE-006.md) · [شواهد](evidence/P14-CLINIC-CODE-006/summary.md) |
| DONE | P14-CLINIC-CODE-007 | BOTH | P14-CLINIC-CODE-006 | [P14-CLINIC-CODE-007](tasks/P14-CLINIC-CODE-007.md) · [شواهد](evidence/P14-CLINIC-CODE-007/summary.md) |
| DONE | P14-CLINIC-CODE-008A | BOTH | P14-CLINIC-CODE-007 | [P14-CLINIC-CODE-008A](tasks/P14-CLINIC-CODE-008A.md) · [شواهد](evidence/P14-CLINIC-CODE-008A/summary.md) |
| DONE | P14-CLINIC-CODE-008B | BOTH | P14-CLINIC-CODE-008A | [P14-CLINIC-CODE-008B](tasks/P14-CLINIC-CODE-008B.md) · [شواهد](evidence/P14-CLINIC-CODE-008B/summary.md) |
| DONE | P14-CLINIC-CODE-008 | BOTH | P14-CLINIC-CODE-008B | [P14-CLINIC-CODE-008](tasks/P14-CLINIC-CODE-008.md) · [شواهد](evidence/P14-CLINIC-CODE-008/summary.md) |
| DONE | P14-CLINIC-CODE-009 | BOTH | P14-CLINIC-CODE-008 | [P14-CLINIC-CODE-009](tasks/P14-CLINIC-CODE-009.md) · [شواهد](evidence/P14-CLINIC-CODE-009/summary.md) |
| DONE | P14-CLINIC-CODE-010A | BOTH | P14-CLINIC-CODE-009 | [P14-CLINIC-CODE-010A](tasks/P14-CLINIC-CODE-010A.md) · [شواهد](evidence/P14-CLINIC-CODE-010A/summary.md) |
| DONE | P14-CLINIC-CODE-010B | BOTH | P14-CLINIC-CODE-010A | [P14-CLINIC-CODE-010B](tasks/P14-CLINIC-CODE-010B.md) · [شواهد](evidence/P14-CLINIC-CODE-010B/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-CODE-010 | BOTH | P14-CLINIC-CODE-010B | [P14-CLINIC-CODE-010](tasks/P14-CLINIC-CODE-010.md) · [شواهد](evidence/P14-CLINIC-CODE-010/summary.md) |
| DONE | P14-CLINIC-SEC-011A | BOTH | P14-CLINIC-CODE-010A, P14-CLINIC-CODE-010B | [P14-CLINIC-SEC-011A](tasks/P14-CLINIC-SEC-011A.md) · [شواهد](evidence/P14-CLINIC-SEC-011A/summary.md) |
| DONE | P14-CLINIC-SEC-011B | BOTH | P14-CLINIC-SEC-011A | [P14-CLINIC-SEC-011B](tasks/P14-CLINIC-SEC-011B.md) · [شواهد](evidence/P14-CLINIC-SEC-011B/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-SEC-011 | BOTH | P14-CLINIC-SEC-011B | [P14-CLINIC-SEC-011](tasks/P14-CLINIC-SEC-011.md) · [شواهد](evidence/P14-CLINIC-SEC-011/summary.md) |
| DONE | P14-CLINIC-DATA-012 | BOTH | P14-CLINIC-SEC-011A, P14-CLINIC-SEC-011B | [P14-CLINIC-DATA-012](tasks/P14-CLINIC-DATA-012.md) · [شواهد](evidence/P14-CLINIC-DATA-012/summary.md) |
| DONE | P14-PSYCH-DATA-013 | BOTH | P14-CLINIC-DATA-012 | [P14-PSYCH-DATA-013](tasks/P14-PSYCH-DATA-013.md) · [شواهد](evidence/P14-PSYCH-DATA-013/summary.md) |
| DONE | P14-PSYCH-CODE-014A | BOTH | P14-PSYCH-DATA-013 | [P14-PSYCH-CODE-014A](tasks/P14-PSYCH-CODE-014A.md) · [شواهد](evidence/P14-PSYCH-CODE-014A/summary.md) |
| DONE | P14-PSYCH-CODE-014B | BOTH | P14-PSYCH-CODE-014A | [P14-PSYCH-CODE-014B](tasks/P14-PSYCH-CODE-014B.md) · [شواهد](evidence/P14-PSYCH-CODE-014B/summary.md) |
| DONE | P14-PSYCH-CODE-014C | BOTH | P14-PSYCH-CODE-014B | [P14-PSYCH-CODE-014C](tasks/P14-PSYCH-CODE-014C.md) · [شواهد](evidence/P14-PSYCH-CODE-014C/summary.md) |
| DONE | P14-PSYCH-CODE-014 | BOTH | P14-PSYCH-CODE-014C | [P14-PSYCH-CODE-014](tasks/P14-PSYCH-CODE-014.md) · [شواهد](evidence/P14-PSYCH-CODE-014/summary.md) |
| BLOCKED | P14-PSYCH-CODE-015 | HUMAN/EXTERNAL | P14-PSYCH-CODE-014 | [P14-PSYCH-CODE-015](tasks/P14-PSYCH-CODE-015.md) · [شواهد](evidence/P14-PSYCH-CODE-015/summary.md) |
| DONE | P14-PSYCH-CODE-016 | BOTH | P14-PSYCH-CODE-014 | [P14-PSYCH-CODE-016](tasks/P14-PSYCH-CODE-016.md) · [شواهد](evidence/P14-PSYCH-CODE-016/summary.md) |
| DONE | P14-CLINIC-CODE-017A | BOTH | P14-PSYCH-CODE-016 | [P14-CLINIC-CODE-017A](tasks/P14-CLINIC-CODE-017A.md) · [شواهد](evidence/P14-CLINIC-CODE-017A/summary.md) |
| DONE | P14-CLINIC-CODE-017B | BOTH | P14-CLINIC-CODE-017A | [P14-CLINIC-CODE-017B](tasks/P14-CLINIC-CODE-017B.md) · [شواهد](evidence/P14-CLINIC-CODE-017B/summary.md) |
| DONE | P14-CLINIC-CODE-017C | BOTH | P14-CLINIC-CODE-017B | [P14-CLINIC-CODE-017C](tasks/P14-CLINIC-CODE-017C.md) · [شواهد](evidence/P14-CLINIC-CODE-017C/summary.md) |
| DONE | P14-CLINIC-CODE-017 | BOTH | P14-CLINIC-CODE-017C | [P14-CLINIC-CODE-017](tasks/P14-CLINIC-CODE-017.md) · [شواهد](evidence/P14-CLINIC-CODE-017/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-SAFETY-018 | HUMAN/EXTERNAL | P14-CLINIC-CODE-017 | [P14-CLINIC-SAFETY-018](tasks/P14-CLINIC-SAFETY-018.md) · [شواهد](evidence/P14-CLINIC-SAFETY-018/summary.md) |
| DONE | P14-MESSAGE-SEC-019 | BOTH | P14-CLINIC-CODE-017 | [P14-MESSAGE-SEC-019](tasks/P14-MESSAGE-SEC-019.md) · [شواهد](evidence/P14-MESSAGE-SEC-019/summary.md) |
| DONE | P14-CLINIC-SEC-020A | BOTH | P14-MESSAGE-SEC-019 | [P14-CLINIC-SEC-020A](tasks/P14-CLINIC-SEC-020A.md) · [شواهد](evidence/P14-CLINIC-SEC-020A/summary.md) |
| DONE | P14-CLINIC-SEC-020B | BOTH | P14-CLINIC-SEC-020A | [P14-CLINIC-SEC-020B](tasks/P14-CLINIC-SEC-020B.md) · [شواهد](evidence/P14-CLINIC-SEC-020B/summary.md) |
| DONE | P14-CLINIC-SEC-020C1 | BOTH | P14-CLINIC-SEC-020B | [P14-CLINIC-SEC-020C1](tasks/P14-CLINIC-SEC-020C1.md) · [شواهد](evidence/P14-CLINIC-SEC-020C1/summary.md) |
| DONE | P14-CLINIC-SEC-020C2A | BOTH | P14-CLINIC-SEC-020C1 | [P14-CLINIC-SEC-020C2A](tasks/P14-CLINIC-SEC-020C2A.md) · [شواهد](evidence/P14-CLINIC-SEC-020C2A/summary.md) |
| DONE | P14-CLINIC-SEC-020C2B | BOTH | P14-CLINIC-SEC-020C2A | [P14-CLINIC-SEC-020C2B](tasks/P14-CLINIC-SEC-020C2B.md) · [شواهد](evidence/P14-CLINIC-SEC-020C2B/summary.md) |
| DONE | P14-CLINIC-SEC-020C2 | BOTH | P14-CLINIC-SEC-020C2B | [P14-CLINIC-SEC-020C2](tasks/P14-CLINIC-SEC-020C2.md) · [شواهد](evidence/P14-CLINIC-SEC-020C2/summary.md) |
| DONE | P14-CLINIC-SEC-020C3 | BOTH | P14-CLINIC-SEC-020C2 | [P14-CLINIC-SEC-020C3](tasks/P14-CLINIC-SEC-020C3.md) · [شواهد](evidence/P14-CLINIC-SEC-020C3/summary.md) |
| DONE | P14-CLINIC-SEC-020C | BOTH | P14-CLINIC-SEC-020C3 | [P14-CLINIC-SEC-020C](tasks/P14-CLINIC-SEC-020C.md) · [شواهد](evidence/P14-CLINIC-SEC-020C/summary.md) |
| DONE | P14-CLINIC-SEC-020D | BOTH | P14-CLINIC-SEC-020C | [P14-CLINIC-SEC-020D](tasks/P14-CLINIC-SEC-020D.md) · [شواهد](evidence/P14-CLINIC-SEC-020D/summary.md) |
| DONE | P14-CLINIC-SEC-020E | BOTH | P14-CLINIC-SEC-020D | [P14-CLINIC-SEC-020E](tasks/P14-CLINIC-SEC-020E.md) · [شواهد](evidence/P14-CLINIC-SEC-020E/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-SEC-020 | BOTH | P14-CLINIC-SEC-020E | [P14-CLINIC-SEC-020](tasks/P14-CLINIC-SEC-020.md) · [شواهد](evidence/P14-CLINIC-SEC-020/summary.md) |
| TODO | P14-CLINIC-PRIVACY-021 | BOTH | P14-CLINIC-SEC-020 | [P14-CLINIC-PRIVACY-021](tasks/P14-CLINIC-PRIVACY-021.md) |
| TODO | P14-CLINIC-OPS-022 | BOTH | P14-CLINIC-PRIVACY-021 | [P14-CLINIC-OPS-022](tasks/P14-CLINIC-OPS-022.md) |
| DONE | P14-CLINIC-DATA-023 | AI | P07-SEED-DATA-013, P07-SEED-DATA-014 | [P14-CLINIC-DATA-023](tasks/P14-CLINIC-DATA-023.md) · [شواهد](evidence/P14-CLINIC-DATA-023/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034A | AI | P14-CLINIC-DATA-023 | [P14-CLINIC-PERF-CODE-034A](tasks/P14-CLINIC-PERF-CODE-034A.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034A/summary.md) |
| TODO | P14-CLINIC-PERF-CODE-034B | AI | P14-CLINIC-PERF-CODE-034B05 | [P14-CLINIC-PERF-CODE-034B](tasks/P14-CLINIC-PERF-CODE-034B.md) |
| DONE | P14-CLINIC-PERF-CODE-034B01 | AI | P14-CLINIC-PERF-CODE-034A | [P14-CLINIC-PERF-CODE-034B01](tasks/P14-CLINIC-PERF-CODE-034B01.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B01/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034B02 | AI | P14-CLINIC-PERF-CODE-034B01 | [P14-CLINIC-PERF-CODE-034B02](tasks/P14-CLINIC-PERF-CODE-034B02.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B02/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034B03 | AI | P14-CLINIC-PERF-CODE-034B02 | [P14-CLINIC-PERF-CODE-034B03](tasks/P14-CLINIC-PERF-CODE-034B03.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B03/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034B04A | AI | P14-CLINIC-PERF-CODE-034B03 | [P14-CLINIC-PERF-CODE-034B04A](tasks/P14-CLINIC-PERF-CODE-034B04A.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B04A/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034B04B | AI | P14-CLINIC-PERF-CODE-034B04A | [P14-CLINIC-PERF-CODE-034B04B](tasks/P14-CLINIC-PERF-CODE-034B04B.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B04B/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034B04 | AI | P14-CLINIC-PERF-CODE-034B04B | [P14-CLINIC-PERF-CODE-034B04](tasks/P14-CLINIC-PERF-CODE-034B04.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B04/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-PERF-CODE-034B05 | AI | P14-CLINIC-PERF-CODE-034B04 | [P14-CLINIC-PERF-CODE-034B05](tasks/P14-CLINIC-PERF-CODE-034B05.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034B05/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034C | AI | P14-CLINIC-PERF-CODE-034B04B | [P14-CLINIC-PERF-CODE-034C](tasks/P14-CLINIC-PERF-CODE-034C.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034C/summary.md) |
| TODO | P14-CLINIC-PERF-CODE-034D | AI | P14-CLINIC-PERF-CODE-034D04 | [P14-CLINIC-PERF-CODE-034D](tasks/P14-CLINIC-PERF-CODE-034D.md) |
| DONE | P14-CLINIC-PERF-CODE-034D01 | AI | P14-CLINIC-PERF-CODE-034C | [P14-CLINIC-PERF-CODE-034D01](tasks/P14-CLINIC-PERF-CODE-034D01.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034D01/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034D02 | AI | P14-CLINIC-PERF-CODE-034D01 | [P14-CLINIC-PERF-CODE-034D02](tasks/P14-CLINIC-PERF-CODE-034D02.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034D02/summary.md) |
| DONE | P14-CLINIC-PERF-CODE-034D03 | AI | P14-CLINIC-PERF-CODE-034D02 | [P14-CLINIC-PERF-CODE-034D03](tasks/P14-CLINIC-PERF-CODE-034D03.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034D03/summary.md) |
| AWAITING_MANUAL_QA | P14-CLINIC-PERF-CODE-034D04 | AI | P14-CLINIC-PERF-CODE-034D03 | [P14-CLINIC-PERF-CODE-034D04](tasks/P14-CLINIC-PERF-CODE-034D04.md) · [شواهد](evidence/P14-CLINIC-PERF-CODE-034D04/summary.md) |
| DONE | P14-QA-AUTO-024 | AI | P14-CLINIC-DATA-023 | [P14-QA-AUTO-024](tasks/P14-QA-AUTO-024.md) · [شواهد](evidence/P14-QA-AUTO-024/summary.md) |
| DONE | P14-QA-AUTO-025 | AI | P14-QA-AUTO-024 | [P14-QA-AUTO-025](tasks/P14-QA-AUTO-025.md) · [شواهد](evidence/P14-QA-AUTO-025/summary.md) |
| DONE | P14-CLINIC-QA-025A01 | AI | P14-QA-AUTO-025 | [P14-CLINIC-QA-025A01](tasks/P14-CLINIC-QA-025A01.md) · [شواهد](evidence/P14-CLINIC-QA-025A01/summary.md) |
| DONE | P14-CLINIC-QA-025A | AI | P14-CLINIC-QA-025A01 | [P14-CLINIC-QA-025A](tasks/P14-CLINIC-QA-025A.md) · [شواهد](evidence/P14-CLINIC-QA-025A/summary.md) |
| DONE | P14-CLINIC-QA-025B | AI | P14-CLINIC-QA-025A | [P14-CLINIC-QA-025B](tasks/P14-CLINIC-QA-025B.md) · [شواهد](evidence/P14-CLINIC-QA-025B/summary.md) |
| BLOCKED | P14-QA-MANUAL-026 | HUMAN | P14-CLINIC-QA-025B, P14-CLINIC-PRIVACY-003, P14-CLINIC-CODE-010, P14-CLINIC-PRIVACY-021 | [P14-QA-MANUAL-026](tasks/P14-QA-MANUAL-026.md) · [شواهد](evidence/P14-QA-MANUAL-026/summary.md) |
| TODO | P14-SECURITY-SEC-027 | EXTERNAL | P14-QA-MANUAL-026 | [P14-SECURITY-SEC-027](tasks/P14-SECURITY-SEC-027.md) |
| TODO | P14-CLINIC-REVIEW-028 | EXTERNAL | P14-SECURITY-SEC-027 | [P14-CLINIC-REVIEW-028](tasks/P14-CLINIC-REVIEW-028.md) |
| TODO | P14-CLINIC-BIZ-029 | HUMAN | P14-CLINIC-REVIEW-028 | [P14-CLINIC-BIZ-029](tasks/P14-CLINIC-BIZ-029.md) |
| TODO | P14-CLINIC-BIZ-030 | HUMAN | P14-CLINIC-BIZ-029 | [P14-CLINIC-BIZ-030](tasks/P14-CLINIC-BIZ-030.md) |
| TODO | P14-CLINIC-DOC-031 | BOTH | P14-CLINIC-BIZ-030 | [P14-CLINIC-DOC-031](tasks/P14-CLINIC-DOC-031.md) |
| TODO | P14-CLINIC-GATE-032 | HUMAN/EXTERNAL | P14-CLINIC-DOC-031, P14-CLINIC-DISC-001, P14-CLINIC-ADR-002, P14-CLINIC-PRIVACY-003, P14-CLINIC-DATA-005, P14-CLINIC-CODE-033, P14-CLINIC-CODE-010, P14-CLINIC-SEC-011, P14-PSYCH-CODE-015, P14-CLINIC-SAFETY-018 | [P14-CLINIC-GATE-032](tasks/P14-CLINIC-GATE-032.md) |

<a id="queue-15"></a>

### P15 — سرور Spring مستقل و کلاینت‌های بدون نیاز به WordPress

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| AWAITING_MANUAL_QA | P15-SPRING-BIZ-001 | HUMAN | P03-MANIFEST-GATE-022 | [P15-SPRING-BIZ-001](tasks/P15-SPRING-BIZ-001.md) · [شواهد](evidence/P15-SPRING-BIZ-001/summary.md) |
| DONE | P15-SPRING-DISC-002 | BOTH | P03-MANIFEST-GATE-022 | [P15-SPRING-DISC-002](tasks/P15-SPRING-DISC-002.md) · [شواهد](evidence/P15-SPRING-DISC-002/summary.md) |
| AWAITING_MANUAL_QA | P15-SPRING-ADR-003 | BOTH | P03-MANIFEST-GATE-022 | [P15-SPRING-ADR-003](tasks/P15-SPRING-ADR-003.md) · [شواهد](evidence/P15-SPRING-ADR-003/summary.md) |
| TODO | P15-SPRING-API-004 | BOTH | P15-SPRING-ADR-003, P15-SPRING-API-004D | [P15-SPRING-API-004](tasks/P15-SPRING-API-004.md) |
| DONE | P15-SPRING-API-004A | AI | P03-MANIFEST-GATE-022 | [P15-SPRING-API-004A](tasks/P15-SPRING-API-004A.md) · [شواهد](evidence/P15-SPRING-API-004A/summary.md) |
| TODO | P15-SPRING-API-004B | AI | P15-SPRING-ADR-003, P15-SPRING-API-004A | [P15-SPRING-API-004B](tasks/P15-SPRING-API-004B.md) |
| TODO | P15-SPRING-API-004C | AI | P15-SPRING-API-004B | [P15-SPRING-API-004C](tasks/P15-SPRING-API-004C.md) |
| TODO | P15-SPRING-API-004D | AI | P15-SPRING-API-004C | [P15-SPRING-API-004D](tasks/P15-SPRING-API-004D.md) |
| TODO | P15-SPRING-CODE-005 | AI | P15-SPRING-API-004 | [P15-SPRING-CODE-005](tasks/P15-SPRING-CODE-005.md) |
| DONE | P15-SPRING-DATA-006A | AI | P03-MANIFEST-GATE-022 | [P15-SPRING-DATA-006A](tasks/P15-SPRING-DATA-006A.md) · [شواهد](evidence/P15-SPRING-DATA-006A/summary.md) |
| DONE | P15-SPRING-DATA-006B | AI | P15-SPRING-DATA-006A | [P15-SPRING-DATA-006B](tasks/P15-SPRING-DATA-006B.md) · [شواهد](evidence/P15-SPRING-DATA-006B/summary.md) |
| TODO | P15-SPRING-DATA-006 | BOTH | P15-SPRING-CODE-005, P15-SPRING-DATA-006A, P15-SPRING-DATA-006B | [P15-SPRING-DATA-006](tasks/P15-SPRING-DATA-006.md) |
| TODO | P15-SPRING-DATA-007 | BOTH | P15-SPRING-DATA-006 | [P15-SPRING-DATA-007](tasks/P15-SPRING-DATA-007.md) |
| TODO | P15-SPRING-SEC-008 | BOTH | P15-SPRING-DATA-007 | [P15-SPRING-SEC-008](tasks/P15-SPRING-SEC-008.md) |
| TODO | P15-SPRING-SEC-009 | BOTH | P15-SPRING-SEC-008 | [P15-SPRING-SEC-009](tasks/P15-SPRING-SEC-009.md) |
| TODO | P15-SPRING-SEC-010 | BOTH | P15-SPRING-SEC-009 | [P15-SPRING-SEC-010](tasks/P15-SPRING-SEC-010.md) |
| TODO | P15-SPRING-CODE-011 | BOTH | P15-SPRING-SEC-010 | [P15-SPRING-CODE-011](tasks/P15-SPRING-CODE-011.md) |
| TODO | P15-SPRING-CODE-012 | BOTH | P15-SPRING-CODE-011 | [P15-SPRING-CODE-012](tasks/P15-SPRING-CODE-012.md) |
| TODO | P15-SPRING-CODE-013 | BOTH | P15-SPRING-CODE-012 | [P15-SPRING-CODE-013](tasks/P15-SPRING-CODE-013.md) |
| TODO | P15-SPRING-SEC-014 | BOTH | P15-SPRING-CODE-013 | [P15-SPRING-SEC-014](tasks/P15-SPRING-SEC-014.md) |
| TODO | P15-SPRING-CODE-015 | BOTH | P15-SPRING-SEC-014 | [P15-SPRING-CODE-015](tasks/P15-SPRING-CODE-015.md) |
| TODO | P15-SPRING-OPS-016 | BOTH | P15-SPRING-CODE-015 | [P15-SPRING-OPS-016](tasks/P15-SPRING-OPS-016.md) |
| TODO | P15-SPRING-OPS-017 | BOTH | P15-SPRING-OPS-016 | [P15-SPRING-OPS-017](tasks/P15-SPRING-OPS-017.md) |
| TODO | P15-SPRING-OPS-018 | BOTH | P15-SPRING-OPS-017 | [P15-SPRING-OPS-018](tasks/P15-SPRING-OPS-018.md) |
| TODO | P15-SPRING-OPS-019 | BOTH | P15-SPRING-OPS-018 | [P15-SPRING-OPS-019](tasks/P15-SPRING-OPS-019.md) |
| TODO | P15-SPRING-OPS-020 | BOTH | P15-SPRING-OPS-019 | [P15-SPRING-OPS-020](tasks/P15-SPRING-OPS-020.md) |
| TODO | P15-SPRING-OPS-021 | BOTH | P15-SPRING-OPS-020 | [P15-SPRING-OPS-021](tasks/P15-SPRING-OPS-021.md) |
| TODO | P15-QA-AUTO-022 | AI | P15-SPRING-OPS-021 | [P15-QA-AUTO-022](tasks/P15-QA-AUTO-022.md) |
| TODO | P15-QA-AUTO-023 | AI | P15-QA-AUTO-022 | [P15-QA-AUTO-023](tasks/P15-QA-AUTO-023.md) |
| TODO | P15-SECURITY-SEC-024 | EXTERNAL | P15-QA-AUTO-023 | [P15-SECURITY-SEC-024](tasks/P15-SECURITY-SEC-024.md) |
| TODO | P15-QA-MANUAL-025 | HUMAN | P15-SECURITY-SEC-024 | [P15-QA-MANUAL-025](tasks/P15-QA-MANUAL-025.md) |
| TODO | P15-SPRING-OPS-026 | HUMAN | P15-QA-MANUAL-025 | [P15-SPRING-OPS-026](tasks/P15-SPRING-OPS-026.md) |
| TODO | P15-SPRING-BIZ-027 | HUMAN | P15-SPRING-OPS-026 | [P15-SPRING-BIZ-027](tasks/P15-SPRING-BIZ-027.md) |
| TODO | P15-SPRING-DOC-028 | BOTH | P15-SPRING-BIZ-027 | [P15-SPRING-DOC-028](tasks/P15-SPRING-DOC-028.md) |
| TODO | P15-SPRING-GATE-029 | HUMAN | P15-SPRING-DOC-028, P15-SPRING-BIZ-001, P15-SPRING-DISC-002 | [P15-SPRING-GATE-029](tasks/P15-SPRING-GATE-029.md) |
| TODO | P15-BUILDER-CODE-030 | BOTH | P15-SPRING-GATE-029, P12-BUILDER-GATE-019 | [P15-BUILDER-CODE-030](tasks/P15-BUILDER-CODE-030.md) |

<a id="queue-16"></a>

### P16 — iOS مستقل و اتصال اپ‌ساز

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P16-IOS-CODE-001A | AI | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018 | [P16-IOS-CODE-001A](tasks/P16-IOS-CODE-001A.md) · [شواهد](evidence/P16-IOS-CODE-001A/summary.md) |
| DONE | P16-IOS-CODE-001B | AI | P16-IOS-CODE-001A | [P16-IOS-CODE-001B](tasks/P16-IOS-CODE-001B.md) · [شواهد](evidence/P16-IOS-CODE-001B/summary.md) |
| AWAITING_MANUAL_QA | P16-IOS-BIZ-001 | HUMAN | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018, P16-IOS-CODE-001A, P16-IOS-CODE-001B | [P16-IOS-BIZ-001](tasks/P16-IOS-BIZ-001.md) · [شواهد](evidence/P16-IOS-BIZ-001/summary.md) |
| DONE | P16-IOS-DISC-002 | BOTH | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018, P16-IOS-CODE-001A, P16-IOS-CODE-001B | [P16-IOS-DISC-002](tasks/P16-IOS-DISC-002.md) · [شواهد](evidence/P16-IOS-DISC-002/summary.md) |
| AWAITING_MANUAL_QA | P16-IOS-ADR-003 | BOTH | P03-MANIFEST-GATE-022 | [P16-IOS-ADR-003](tasks/P16-IOS-ADR-003.md) · [شواهد](evidence/P16-IOS-ADR-003/summary.md) |
| TODO | P16-IOS-CODE-004 | AI | P16-IOS-ADR-003 | [P16-IOS-CODE-004](tasks/P16-IOS-CODE-004.md) |
| TODO | P16-IOS-OPS-005 | BOTH | P16-IOS-CODE-004 | [P16-IOS-OPS-005](tasks/P16-IOS-OPS-005.md) |
| TODO | P16-IOS-SEC-006 | BOTH | P16-IOS-OPS-005 | [P16-IOS-SEC-006](tasks/P16-IOS-SEC-006.md) |
| TODO | P16-IOS-CODE-007 | BOTH | P16-IOS-SEC-006 | [P16-IOS-CODE-007](tasks/P16-IOS-CODE-007.md) |
| TODO | P16-IOS-LEGAL-008 | HUMAN/EXTERNAL | P16-IOS-CODE-007 | [P16-IOS-LEGAL-008](tasks/P16-IOS-LEGAL-008.md) |
| TODO | P16-IOS-CODE-009 | BOTH | P16-IOS-LEGAL-008 | [P16-IOS-CODE-009](tasks/P16-IOS-CODE-009.md) |
| TODO | P16-IOS-CODE-010 | BOTH | P16-IOS-CODE-009 | [P16-IOS-CODE-010](tasks/P16-IOS-CODE-010.md) |
| TODO | P16-IOS-CODE-011 | BOTH | P16-IOS-CODE-010 | [P16-IOS-CODE-011](tasks/P16-IOS-CODE-011.md) |
| TODO | P16-IOS-CODE-012 | BOTH | P16-IOS-CODE-011 | [P16-IOS-CODE-012](tasks/P16-IOS-CODE-012.md) |
| TODO | P16-IOS-CODE-013 | AI | P16-IOS-CODE-012 | [P16-IOS-CODE-013](tasks/P16-IOS-CODE-013.md) |
| TODO | P16-OBSERVABILITY-CODE-014 | BOTH | P16-IOS-CODE-013 | [P16-OBSERVABILITY-CODE-014](tasks/P16-OBSERVABILITY-CODE-014.md) |
| TODO | P16-QA-AUTO-015 | AI | P16-OBSERVABILITY-CODE-014 | [P16-QA-AUTO-015](tasks/P16-QA-AUTO-015.md) |
| TODO | P16-QA-MANUAL-016 | HUMAN | P16-QA-AUTO-015 | [P16-QA-MANUAL-016](tasks/P16-QA-MANUAL-016.md) |
| TODO | P16-QA-MANUAL-017 | HUMAN | P16-QA-MANUAL-016 | [P16-QA-MANUAL-017](tasks/P16-QA-MANUAL-017.md) |
| TODO | P16-IOS-OPS-018 | BOTH | P16-QA-MANUAL-017 | [P16-IOS-OPS-018](tasks/P16-IOS-OPS-018.md) |
| TODO | P16-IOS-DOC-019 | HUMAN | P16-IOS-OPS-018 | [P16-IOS-DOC-019](tasks/P16-IOS-DOC-019.md) |
| TODO | P16-IOS-BIZ-020 | HUMAN | P16-IOS-DOC-019 | [P16-IOS-BIZ-020](tasks/P16-IOS-BIZ-020.md) |
| TODO | P16-IOS-OPS-021 | HUMAN/EXTERNAL | P16-IOS-BIZ-020 | [P16-IOS-OPS-021](tasks/P16-IOS-OPS-021.md) |
| TODO | P16-IOS-SEC-023 | HUMAN | P16-IOS-OPS-021 | [P16-IOS-SEC-023](tasks/P16-IOS-SEC-023.md) |
| TODO | P16-IOS-GATE-022 | HUMAN | P16-IOS-SEC-023, P16-IOS-BIZ-001, P16-IOS-DISC-002 | [P16-IOS-GATE-022](tasks/P16-IOS-GATE-022.md) |
| TODO | P16-BUILDER-CODE-024 | BOTH | P16-IOS-GATE-022, P12-BUILDER-GATE-019 | [P16-BUILDER-CODE-024](tasks/P16-BUILDER-CODE-024.md) |

<a id="queue-17"></a>

### P17 — Desktop مستقل و اتصال اپ‌ساز

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| DONE | P17-DESKTOP-OPS-001A | AI | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018 | [P17-DESKTOP-OPS-001A](tasks/P17-DESKTOP-OPS-001A.md) · [شواهد](evidence/P17-DESKTOP-OPS-001A/summary.md) |
| DONE | P17-DESKTOP-BIZ-001 | HUMAN | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018, P17-DESKTOP-OPS-001A | [P17-DESKTOP-BIZ-001](tasks/P17-DESKTOP-BIZ-001.md) · [شواهد](evidence/P17-DESKTOP-BIZ-001/summary.md) |
| AWAITING_MANUAL_QA | P17-DESKTOP-DISC-002 | BOTH | P03-MANIFEST-GATE-022, P05-PAYMENT-GATE-024, P09-QA-GATE-018, P17-DESKTOP-OPS-001A | [P17-DESKTOP-DISC-002](tasks/P17-DESKTOP-DISC-002.md) · [شواهد](evidence/P17-DESKTOP-DISC-002/summary.md) |
| DONE | P17-DESKTOP-ADR-003 | BOTH | P17-DESKTOP-BIZ-001 | [P17-DESKTOP-ADR-003](tasks/P17-DESKTOP-ADR-003.md) · [شواهد](evidence/P17-DESKTOP-ADR-003/summary.md) |
| TODO | P17-DESKTOP-CODE-004 | AI | P17-DESKTOP-ADR-003, P17-DESKTOP-CODE-004C | [P17-DESKTOP-CODE-004](tasks/P17-DESKTOP-CODE-004.md) |
| DONE | P17-DESKTOP-CODE-004A | AI | P17-DESKTOP-BIZ-001 | [P17-DESKTOP-CODE-004A](tasks/P17-DESKTOP-CODE-004A.md) · [شواهد](evidence/P17-DESKTOP-CODE-004A/summary.md) |
| DONE | P17-DESKTOP-CODE-004B | AI | P17-DESKTOP-CODE-004A | [P17-DESKTOP-CODE-004B](tasks/P17-DESKTOP-CODE-004B.md) · [شواهد](evidence/P17-DESKTOP-CODE-004B/summary.md) |
| BLOCKED | P17-DESKTOP-CODE-004C | AI | P17-DESKTOP-CODE-004B, P17-DESKTOP-DISC-002, P17-DESKTOP-ADR-003 | [P17-DESKTOP-CODE-004C](tasks/P17-DESKTOP-CODE-004C.md) · [شواهد](evidence/P17-DESKTOP-CODE-004C/summary.md) |
| TODO | P17-DESKTOP-SEC-005 | BOTH | P17-DESKTOP-CODE-004 | [P17-DESKTOP-SEC-005](tasks/P17-DESKTOP-SEC-005.md) |
| TODO | P17-DESKTOP-CODE-006 | BOTH | P17-DESKTOP-SEC-005 | [P17-DESKTOP-CODE-006](tasks/P17-DESKTOP-CODE-006.md) |
| TODO | P17-DESKTOP-CODE-007 | BOTH | P17-DESKTOP-CODE-006 | [P17-DESKTOP-CODE-007](tasks/P17-DESKTOP-CODE-007.md) |
| TODO | P17-DESKTOP-CODE-008 | BOTH | P17-DESKTOP-CODE-007 | [P17-DESKTOP-CODE-008](tasks/P17-DESKTOP-CODE-008.md) |
| TODO | P17-DESKTOP-CODE-021 | BOTH | P17-DESKTOP-CODE-008 | [P17-DESKTOP-CODE-021](tasks/P17-DESKTOP-CODE-021.md) |
| TODO | P17-DESKTOP-OPS-009 | BOTH | P17-DESKTOP-CODE-021 | [P17-DESKTOP-OPS-009](tasks/P17-DESKTOP-OPS-009.md) |
| TODO | P17-DESKTOP-OPS-010 | BOTH | P17-DESKTOP-OPS-009 | [P17-DESKTOP-OPS-010](tasks/P17-DESKTOP-OPS-010.md) |
| TODO | P17-DESKTOP-OPS-011 | BOTH | P17-DESKTOP-OPS-010 | [P17-DESKTOP-OPS-011](tasks/P17-DESKTOP-OPS-011.md) |
| TODO | P17-OBSERVABILITY-CODE-012 | BOTH | P17-DESKTOP-OPS-011 | [P17-OBSERVABILITY-CODE-012](tasks/P17-OBSERVABILITY-CODE-012.md) |
| TODO | P17-QA-AUTO-013 | AI | P17-OBSERVABILITY-CODE-012, P17-DESKTOP-DISC-002 | [P17-QA-AUTO-013](tasks/P17-QA-AUTO-013.md) |
| TODO | P17-QA-MANUAL-014 | HUMAN | P17-QA-AUTO-013 | [P17-QA-MANUAL-014](tasks/P17-QA-MANUAL-014.md) |
| TODO | P17-QA-MANUAL-015 | HUMAN | P17-QA-MANUAL-014 | [P17-QA-MANUAL-015](tasks/P17-QA-MANUAL-015.md) |
| TODO | P17-DESKTOP-OPS-016 | HUMAN | P17-QA-MANUAL-015 | [P17-DESKTOP-OPS-016](tasks/P17-DESKTOP-OPS-016.md) |
| TODO | P17-DESKTOP-BIZ-017 | HUMAN | P17-DESKTOP-OPS-016 | [P17-DESKTOP-BIZ-017](tasks/P17-DESKTOP-BIZ-017.md) |
| TODO | P17-DESKTOP-DOC-018 | BOTH | P17-DESKTOP-BIZ-017 | [P17-DESKTOP-DOC-018](tasks/P17-DESKTOP-DOC-018.md) |
| TODO | P17-DESKTOP-GATE-019 | HUMAN | P17-DESKTOP-DOC-018 | [P17-DESKTOP-GATE-019](tasks/P17-DESKTOP-GATE-019.md) |
| TODO | P17-BUILDER-CODE-020 | BOTH | P17-DESKTOP-GATE-019, P12-BUILDER-GATE-019 | [P17-BUILDER-CODE-020](tasks/P17-BUILDER-CODE-020.md) |

<a id="queue-18"></a>

### P18 — پذیرش نهایی استقلال بسته‌ها و چهار کلاینت

این فاز چیزی را دوباره پیاده نمی‌کند؛ شواهد قطعی خواسته سه‌بخشی مالک را پس از تکمیل componentها یک‌جا می‌بندد.

| Status | Task ID | Owner | Depends on | کارت |
|---|---|---|---|---|
| TODO | P18-QA-AUTO-001 | AI | P04-WORDPRESS-GATE-037, P08-PWA-GATE-019, P11-ANDROID-GATE-021, P12-BUILDER-GATE-019, P13-LMS-GATE-027, P14-CLINIC-GATE-032, P15-BUILDER-CODE-030, P16-BUILDER-CODE-024, P17-BUILDER-CODE-020 | [P18-QA-AUTO-001](tasks/P18-QA-AUTO-001.md) |
| TODO | P18-QA-MANUAL-002 | HUMAN | P18-QA-AUTO-001 | [P18-QA-MANUAL-002](tasks/P18-QA-MANUAL-002.md) |
| TODO | P18-QA-MANUAL-003 | HUMAN | P18-QA-MANUAL-002 | [P18-QA-MANUAL-003](tasks/P18-QA-MANUAL-003.md) |
| TODO | P18-QA-MANUAL-004 | HUMAN | P18-QA-MANUAL-003, P15-SPRING-GATE-029 | [P18-QA-MANUAL-004](tasks/P18-QA-MANUAL-004.md) |
| TODO | P18-PRODUCT-GATE-005 | HUMAN | P18-QA-MANUAL-004 | [P18-PRODUCT-GATE-005](tasks/P18-PRODUCT-GATE-005.md) |

<a id="controls"></a>

## کنترل‌های دائمی CT و CB

این‌ها فقط وقتی READY می‌شوند که گیت مربوط در بخش پذیرش آن‌ها را لازم کرده یا کاربر صریحاً انتخابشان کند.

- TODO — [CB-BRAND-BIZ-029](tasks/CB-BRAND-BIZ-029.md) — naming،positioning،proof و ادعاهای قابل اثبات
- TODO — [CB-CHANNEL-BIZ-009](tasks/CB-CHANNEL-BIZ-009.md) — دریافت قوانین جاری ژاکت و راست‌چین از منبع رسمی
- TODO — [CB-CHANNEL-BIZ-010](tasks/CB-CHANNEL-BIZ-010.md) — انتخاب Marketplace اول با scorecard
- TODO — [CB-CONTENT-BIZ-031](tasks/CB-CONTENT-BIZ-031.md) — تقویم landing،مستند،ویدئو،FAQ،comparison و case study
- TODO — [CB-CUSTOMER-BIZ-018](tasks/CB-CUSTOMER-BIZ-018.md) — سفارش‌نامه شامل domain،مالک داده،Scope،مقصد،retention و مسئول تأیید
- TODO — [CB-CUSTOMER-BIZ-027](tasks/CB-CUSTOMER-BIZ-027.md) — هزینه migration/customization/support جدا از SKU عمومی
- TODO — [CB-CUSTOMER-CODE-024](tasks/CB-CUSTOMER-CODE-024.md) — هویت مشتری فقط در overlay/config/resources
- TODO — [CB-CUSTOMER-DATA-020](tasks/CB-CUSTOMER-DATA-020.md) — export استاندارد سایت مشتری با manifest/checksum
- TODO — [CB-CUSTOMER-DATA-021](tasks/CB-CUSTOMER-DATA-021.md) — preflight + dry-run + mapping + conflict report
- TODO — [CB-CUSTOMER-DATA-022](tasks/CB-CUSTOMER-DATA-022.md) — انتقال فقط entityهای مجاز با resume/rollback
- TODO — [CB-CUSTOMER-OPS-025](tasks/CB-CUSTOMER-OPS-025.md) — Build/Release fingerprint برای هر تحویل
- TODO — [CB-CUSTOMER-PRIVACY-023](tasks/CB-CUSTOMER-PRIVACY-023.md) — حذف فایل موقت/دسترسی طبق retention قرارداد
- TODO — [CB-CUSTOMER-QA-026](tasks/CB-CUSTOMER-QA-026.md) — UAT روی سایت و artifact همان مشتری
- TODO — [CB-CUSTOMER-SEC-019](tasks/CB-CUSTOMER-SEC-019.md) — روش دسترسی کمینه و زمان‌دار
- TODO — [CB-DEMO-BIZ-030](tasks/CB-DEMO-BIZ-030.md) — demo shop-only سریع،resettable و synthetic
- TODO — [CB-FINANCE-BIZ-038](tasks/CB-FINANCE-BIZ-038.md) — P&L و unit economics ماهانه به تفکیک SKU/channel
- TODO — [CB-MARKET-BIZ-001](tasks/CB-MARKET-BIZ-001.md) — تعریف ICP برای فروشگاه کوچک،فروشگاه درحال رشد،آموزشگاه و مرکز مشاوره
- TODO — [CB-MARKET-BIZ-002](tasks/CB-MARKET-BIZ-002.md) — benchmark تاریخ‌دار افزونه‌های اپ‌ساز WordPress داخلی و خارجی
- TODO — [CB-MARKET-BIZ-003](tasks/CB-MARKET-BIZ-003.md) — مقایسه feature،قیمت،نوع build،publish،update،support،privacy و review رقبا
- TODO — [CB-MARKET-BIZ-004](tasks/CB-MARKET-BIZ-004.md) — benchmark جداگانه حداقل ۵ اپ/پروژه فروشگاهی
- TODO — [CB-MARKET-BIZ-005](tasks/CB-MARKET-BIZ-005.md) — benchmark جداگانه حداقل ۵ LMS
- TODO — [CB-MARKET-BIZ-006](tasks/CB-MARKET-BIZ-006.md) — benchmark جداگانه حداقل ۵ محصول رزرو/مشاوره
- TODO — [CB-MARKET-BIZ-007](tasks/CB-MARKET-BIZ-007.md) — ۱۰–۱۵ مصاحبه مسئله قبل از تثبیت package/pricing
- TODO — [CB-MARKET-BIZ-008](tasks/CB-MARKET-BIZ-008.md) — scoring انتخاب بازار: demand،margin،competition،risk،support
- TODO — [CB-PARTNER-BIZ-011](tasks/CB-PARTNER-BIZ-011.md) — shortlist پوسته‌ها براساس فروش قابل‌اثبات،همپوشانی مشتری و کیفیت پشتیبانی
- TODO — [CB-PARTNER-BIZ-013](tasks/CB-PARTNER-BIZ-013.md) — پیشنهاد همکاری: co-marketing،bundle،referral یا white-label
- TODO — [CB-PARTNER-BIZ-015](tasks/CB-PARTNER-BIZ-015.md) — pilot فقط با یک partner قبل از توسعه گسترده
- TODO — [CB-PARTNER-BIZ-017](tasks/CB-PARTNER-BIZ-017.md) — توسعه به ۳–۵ partner فقط پس از pilot مثبت
- TODO — [CB-PARTNER-QA-012](tasks/CB-PARTNER-QA-012.md) — Compatibility Kit: نسخه‌های WP/Woo/PHP،fixtures و golden flow
- TODO — [CB-PARTNER-QA-016](tasks/CB-PARTNER-QA-016.md) — ادعای سازگاری فقط برای نسخه تست‌شده منتشر شود
- TODO — [CB-PARTNER-SEC-014](tasks/CB-PARTNER-SEC-014.md) — قرارداد و جریان داده/دسترسی partner
- TODO — [CB-PRICING-BIZ-028](tasks/CB-PRICING-BIZ-028.md) — سه بسته ساده با feature/support boundary و add-on روشن
- TODO — [CB-ROADMAP-BIZ-037](tasks/CB-ROADMAP-BIZ-037.md) — review ماهانه roadmap با revenue/support/usage/security
- TODO — [CB-SALES-BIZ-033](tasks/CB-SALES-BIZ-033.md) — pipeline lead→qualified→demo→trial→paid→renewed
- TODO — [CB-SEO-BIZ-032](tasks/CB-SEO-BIZ-032.md) — keyword/problem cluster و صفحات فنی/راهنما
- TODO — [CB-SUCCESS-BIZ-035](tasks/CB-SUCCESS-BIZ-035.md) — onboarding checklist و activation milestone
- TODO — [CB-SUCCESS-BIZ-036](tasks/CB-SUCCESS-BIZ-036.md) — review روز ۷/۳۰/۹۰ برای مشتری پولی
- TODO — [CB-SUPPORT-BIZ-034](tasks/CB-SUPPORT-BIZ-034.md) — channel،ساعات،SLA،severity،escalation و out-of-scope
- TODO — [CT-ACCESS-DOC-019](tasks/CT-ACCESS-DOC-019.md) — ایجاد و نگه‌داری artifact: `docs/qa/ACCESSIBILITY_RTL.md`
- TODO — [CT-API-DOC-005](tasks/CT-API-DOC-005.md) — ایجاد و نگه‌داری artifact: `docs/contracts/API_CONTRACT.md`
- TODO — [CT-ARCH-DOC-001](tasks/CT-ARCH-DOC-001.md) — ایجاد و نگه‌داری artifact: `docs/architecture/ARCHITECTURE_HANDBOOK_FA.md`
- TODO — [CT-ARCH-DOC-002](tasks/CT-ARCH-DOC-002.md) — ایجاد و نگه‌داری artifact: `docs/architecture/ADR_INDEX.md` + template
- TODO — [CT-ARCH-DOC-003](tasks/CT-ARCH-DOC-003.md) — ایجاد و نگه‌داری artifact: `docs/architecture/MODULE_MAP.md`
- TODO — [CT-ARCH-DOC-007](tasks/CT-ARCH-DOC-007.md) — ایجاد و نگه‌داری artifact: `docs/architecture/DEPENDENCY_POLICY.md`
- TODO — [CT-BUILDER-DOC-028](tasks/CT-BUILDER-DOC-028.md) — ایجاد و نگه‌داری artifact: `docs/delivery/CUSTOMER_BUILD_IDENTITY.md`
- TODO — [CT-CI-DOC-020](tasks/CT-CI-DOC-020.md) — ایجاد و نگه‌داری artifact: `docs/delivery/CI_CD.md`
- TODO — [CT-CORE-DOC-014](tasks/CT-CORE-DOC-014.md) — ایجاد و نگه‌داری artifact: `docs/engineering/CODE_STYLE.md`
- TODO — [CT-DATA-DOC-006](tasks/CT-DATA-DOC-006.md) — ایجاد و نگه‌داری artifact: `docs/contracts/DATA_OWNERSHIP.md`
- TODO — [CT-MANIFEST-DOC-004](tasks/CT-MANIFEST-DOC-004.md) — ایجاد و نگه‌داری artifact: `docs/contracts/FEATURE_MANIFEST.md`
- TODO — [CT-MIGRATION-DOC-022](tasks/CT-MIGRATION-DOC-022.md) — ایجاد و نگه‌داری artifact: `docs/delivery/MIGRATION_POLICY.md`
- TODO — [CT-OPS-DOC-023](tasks/CT-OPS-DOC-023.md) — ایجاد و نگه‌داری artifact: `docs/operations/OBSERVABILITY.md`
- TODO — [CT-OPS-DOC-024](tasks/CT-OPS-DOC-024.md) — ایجاد و نگه‌داری artifact: `docs/operations/BACKUP_RESTORE.md`
- TODO — [CT-PERF-DOC-018](tasks/CT-PERF-DOC-018.md) — ایجاد و نگه‌داری artifact: `docs/performance/BUDGETS.md`
- TODO — [CT-PRIVACY-DOC-010](tasks/CT-PRIVACY-DOC-010.md) — ایجاد و نگه‌داری artifact: `docs/privacy/DATA_MAP.md`
- TODO — [CT-PRIVACY-DOC-011](tasks/CT-PRIVACY-DOC-011.md) — ایجاد و نگه‌داری artifact: `docs/privacy/RIGHTS_AND_RETENTION.md`
- TODO — [CT-QA-DOC-015](tasks/CT-QA-DOC-015.md) — ایجاد و نگه‌داری artifact: `docs/qa/TEST_STRATEGY_FA.md`
- TODO — [CT-QA-DOC-016](tasks/CT-QA-DOC-016.md) — ایجاد و نگه‌داری artifact: `docs/qa/TRACEABILITY.md`
- TODO — [CT-QA-DOC-017](tasks/CT-QA-DOC-017.md) — ایجاد و نگه‌داری artifact: `docs/qa/MANUAL_SUITES/`
- TODO — [CT-RELEASE-DOC-021](tasks/CT-RELEASE-DOC-021.md) — ایجاد و نگه‌داری artifact: `docs/delivery/RELEASE_POLICY.md`
- TODO — [CT-SECURITY-DOC-008](tasks/CT-SECURITY-DOC-008.md) — ایجاد و نگه‌داری artifact: `docs/security/SECURITY_BASELINE.md`
- TODO — [CT-SECURITY-DOC-009](tasks/CT-SECURITY-DOC-009.md) — ایجاد و نگه‌داری artifact: `docs/security/THREAT_MODEL.md`
- TODO — [CT-SECURITY-DOC-012](tasks/CT-SECURITY-DOC-012.md) — ایجاد و نگه‌داری artifact: `docs/security/INCIDENT_RESPONSE.md`
- TODO — [CT-SECURITY-DOC-013](tasks/CT-SECURITY-DOC-013.md) — ایجاد و نگه‌داری artifact: `docs/security/SECRET_REGISTER.md`
- TODO — [CT-SUPPLY-DOC-027](tasks/CT-SUPPLY-DOC-027.md) — ایجاد و نگه‌داری artifact: `docs/security/SUPPLY_CHAIN.md`
- TODO — [CT-SUPPORT-DOC-025](tasks/CT-SUPPORT-DOC-025.md) — ایجاد و نگه‌داری artifact: `docs/support/COMPATIBILITY_MATRIX.md`
- TODO — [CT-SUPPORT-DOC-026](tasks/CT-SUPPORT-DOC-026.md) — ایجاد و نگه‌داری artifact: `docs/support/SUPPORT_AND_EOL.md`

<a id="acceptance"></a>

## چک‌لیست اجرایی مادر Carmilla

> [بازآزمایی ۳۰ دسامبر فازهای ۰۰ تا ۱۰](evidence/AUDIT-00-10-DIST/summary.md) شامل ۵۱۴ کارت بسته و [۲۹ کارت باز](evidence/P10-PWA-A11Y-022/open.md) است. [گیت فعلی Plugin Check](evidence/AUDIT-P04-POLICY/summary.md) رد شده است. گیت‌های تاریخی برای عرضهٔ فعلی کافی نیستند. [ماتریس سازگاری](PRODUCT_COMPATIBILITY_FA.md)

> بازنگری فعال: ۶ سپتامبر ۲۰۲۶ — [تعریف محصولات مستقل](INDEPENDENT_PRODUCTS_SPEC_FA.md) و [ADR-006](architecture/adr/ADR-006-INDEPENDENT-PRODUCTS-AND-ENTITLEMENTS.md) مرجع کارهای باقی‌مانده‌اند. جدول‌های این سند با صف همگام شده‌اند؛ checkboxهای تاریخی بدون مدرک جدید تیک نخورده‌اند. فصل «صف شروع دقیق» در انتهای نسخه قدیمی تاریخی است؛ اولین READY فقط از docs/tasks.md خوانده شود.
>
> قرارداد سراسری پذیرش: Theme-only،Plugin-only با UI روی قالب ثالث و co-install؛ SKU موجود/خریداری‌شده/روشن؛ App Builder مستقل هر میزبان؛ کلاینت مستقل با WORDPRESS یا SPRING. WooCommerce مجاز است. Fake runner فاز چهار و fixture Spring گواهی تحویل تجاری نیستند. انتقال قابلیت موجود در P04 جای تکمیل و Gate تخصصی P13/P14 را نمی‌گیرد.

> نسخه سند: ۱.۱ — بازبرنامه‌ریزی محصولات مستقل
> تاریخ: ۲۸ ژوئیه ۲۰۲۶
> وضعیت: سند زنده اجرای پروژه از وضعیت فعلی تا انتشار و توسعه پلتفرم‌های بعدی
> سند مرجع ممیزی: [`PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md`](./PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md)
> اولویت محصول: `WordPress Theme/Plugin → PWA → Android → LMS → Clinic/Psych → Spring → iOS/Desktop`

---

### دامنه مجاز و پذیرش مشترک کارهای باقی‌مانده

این قرارداد برای TODO/READYهای مرتبط به P04/P05/P06/P07/P13/P14 و تست‌های آن‌ها، scope قدیمی «فقط مسیر افزونه» را در حد **همان قابلیت کارت** اصلاح می‌کند: `wordpress/packages/carmilla-core/**`، adapter همان قابلیت در `wordpress/carmilla-theme/**` و `wordpress/carmilla-bridge/**` و تست مربوط مجازند. این مجوز refactor سایر دامنه‌ها یا گسترش اندازه کارت نیست. Secret فقط در خدمات PHP سمت سرور مدیریت می‌شود و نباید به template خروجی،مرورگر یا KMP برسد. تغییر متن قدیمی «Theme هیچ secret ندارد» به معنی حذف نیاز backend داخلی پوسته به تنظیم provider نیست.

| فاز | قرارداد اضافه برای پذیرش |
|---|---|
| P03 | تنظیمات ساخت از برند جدا؛ runtime مؤثر به UI/route/عملیات وصل؛ WORDPRESS/SPRING فقط دو profile |
| P04 | manifest ساخت ZIP شامل features و چهار builder target مستقل؛ ماژول false واقعاً بسته نشود؛ API اتصال از خرید builder جدا |
| P05/P06/P07 | خدمات پرداخت/پیام/import از هسته مشترک هر دو میزبان؛ حفظ Woo و داده؛ کنترل SKU هنگام import |
| P08/P11 | Web/PWA/Android artifact مستقل؛ WP سه mode واقعی؛ Spring fixture فقط در مرحله contract و شاهد واقعی در P15 |
| P09/P10 | ماتریس آزمون و فروش per محصول/SKU/قابلیت/backend/target؛ هیچ فروش بیلد mock |
| P12 | build واقعی Android/Web/PWA از Theme تنها،Plugin تنها و portal؛ حق هر target جدا |
| P13/P14 | منطق و UI دو محصول + کلاینت؛ booking از consultation/psych/data خصوصی تفکیک؛ Gate تخصصی حفظ |
| P15 | backend Spring مستقل،manifest/enforcement و QA واقعی Android/Web/PWA؛ سرویس build وابستگی runtime سرور نیست |
| P16/P17 | اپ مستقل و Gate خودش؛ سپس adapter اپ‌ساز هر target از دو میزبان و portal؛ استقلال مسیر انتشار حفظ |
| CT/CB | کاتالوگ و قیمت خانواده محصول + feature + builder target؛ update/release/support مطابق بسته واقعی |

ابزار قدیمی `tools/generate_task_cards.ps1 -Overwrite` روی صف فعال اجرا نشود؛ ممکن است scope و dependency اختصاصی این بازبرنامه‌ریزی را با الگوی تاریخی جایگزین کند. تغییر generator اگر لازم شد کارت محدود جدا می‌خواهد.

## ۱. هدف و روش استفاده

این فایل Roadmap سطح‌بالا نیست؛ **دفتر اجرای قابل ممیزی** است. هر تیک باید یک خروجی واقعی، تست اجراشده و شاهد قابل بازبینی داشته باشد. این فایل برای سه نوع استفاده نوشته شده است:

1. برنامه‌ریزی شخصی و تیمی؛
2. تحویل یک Task اتمیک به هوش مصنوعی؛
3. تصمیم Go/No-Go در انتهای هر فاز.

این سند ترتیب فازهای `wordpress/IMPLEMENTATION_PLAN.md` را از نظر اولویت انتشار و معماری جایگزین می‌کند. آن فایل برای تاریخچه و جزئیات UI مفید است، اما تصمیم‌های flavor `wp`، عدم تغییر KMP و ترتیب verticalهای آن دیگر مبنای نهایی نیستند.

### نتیجه بازبینی پلن پیشنهادی شما

هسته فکری پلن شما درست است:

```text
ساخت → بهبود → تست → انتشار → اندازه‌گیری → یادگیری
```

اصلاح اصلی این است که این چرخه باید برای **هر Feature و هر فاز** اجرا شود؛ Security، QA، Analytics، Documentation و Business نباید فقط یک فاز انتهایی باشند.

### تغییرهای ضروری نسبت به پلن اولیه

| موضوع پلن اولیه | حکم نهایی |
|---|---|
| انتشار `1.0` بعد از Foundation | نادرست؛ تا اولین محصول قابل پشتیبانی از `0.x/alpha/beta/rc` استفاده شود |
| Security بعد از refactor کامل | نادرست؛ P0های قابل exploit بلافاصله پس از baseline رفع شوند |
| App Builder قبل از Feature Manifest | برعکس شود؛ Builder مصرف‌کننده Manifest و template پایدار است |
| Manual Test در یک فاز دیرهنگام | تست هر Task همان فاز؛ یک فاز مستقل فقط برای regression سراسری باقی بماند |
| Analytics بعد از Closed Beta | taxonomy، consent و instrumentation باید قبل از beta آماده باشند |
| شروع beta با ۲۰ مشتری | ابتدا ۳ تا ۵ design partner، سپس ۸ تا ۱۲، بعد cohort تجاری ۲۰تایی |
| Android قبل از PWA | طبق اولویت تجاری، PWA زودتر به RC می‌رسد |
| Import/Export بعد از providerها | باید پیش از beta آماده باشد؛ reset، demo، migration و UAT به آن وابسته‌اند |
| Public Launch بعد از iOS/Desktop | هر SKU جداگانه GA می‌شود؛ WordPress/PWA نباید منتظر پلتفرم‌های آخر بمانند |
| یک شماره نسخه برای کل پروژه | Theme، Plugin، PWA، Android Template، Builder، Add-on و API stream مستقل دارند |
| Foundation به‌صورت refactor بزرگ | فقط refactor لازم با characterization test؛ از «بازسازی بی‌پایان» جلوگیری شود |

---

## ۲. وضعیت واقعی نقطه شروع

این موارد در تاریخ سند از خود مخزن استخراج شده‌اند:

| حوزه | وضعیت فعلی | نتیجه برای چک‌لیست |
|---|---|---|
| Version Catalog | `gradle/libs.versions.toml` موجود است | ایجاد مجدد ممنوع؛ فقط audit و انتقال versionهای inline |
| Convention Plugin | `build-logic`/convention plugin وجود ندارد | به‌صورت تدریجی و بعد از baseline اضافه شود |
| Gradle modules | حدود ۳۰ فایل `build.gradle.kts` | duplication اندازه‌گیری و فقط patternهای مشترک استخراج شوند |
| Navigation | `AppNavigation.kt` حدود ۷۹۳ خط | refactor رفتاری‌خنثی، سپس Feature Route Guard |
| Android/KMP | AGP `8.11.2` و `com.android.application` داخل KMP | برای AGP 9، Android host باید به subproject مناسب مهاجرت کند |
| Build variants | شش flavor برند/vertical | به دو Backend Profile کاهش یابد؛ هویت مشتری flavor نیست |
| تست KMP | تست معنادار `commonTest/androidTest/jsTest` پیدا نشد | قبل از refactorهای بزرگ characterization test لازم است |
| WordPress tests | smokeهای PHP و screenshot CI، نه regression واقعی | محیط integration و matrix WordPress/Woo لازم است |
| PWA | manifest/service worker/install metadata وجود ندارد | Compose Web فعلی PWA محسوب نمی‌شود |
| Plugin version | `0.7.3` | تا GA در stream `0.x` بماند |
| Theme version | header برابر `0.8.0` و constant برابر `0.7.7` | mismatch باید در فاز صفر رفع شود |
| Android version | `versionName=1.0`, `versionCode=1` | قبل از تغییر باید معلوم شود در store منتشر شده یا فقط internal است |
| CI | build/debug، ZIP و screenshot موجود؛ gate کامل نیست | به‌جای حذف، مرحله‌ای سخت‌گیرانه شود |
| Spring test | context test به PostgreSQL محلی وابسته است | full Spring مؤخر، ولی test isolation باید اصلاح شود |
| دستورهای workspace | ارجاع `@RTK.md` اعلام شده، اما `AGENTS.md`/`RTK.md` محلی در دو ریشه پیدا نشد | در `P00-PROGRAM-DISC-001` به‌عنوان ابهام ثبت شود؛ AI حق ساختن دستور فرضی ندارد |

### قاعده شروع

- تغییر موجود کاربر در `PlatformConfig.android.kt` و crash logهای untracked متعلق به کاربرند و نباید حذف یا overwrite شوند.
- قبل از هر Task، `git status --short` ثبت شود.
- هیچ Task این سند مجوز deploy، publish، پرداخت واقعی، حذف داده یا تغییر Production نیست؛ چنین عملیات‌هایی Task و تأیید انسانی جدا می‌خواهند.

---

## ۳. مدل اجرایی پروژه

### ۳.۱ فازها و جریان‌های دائمی

فازها milestoneهای برنامه‌اند؛ در کنار آن‌ها این جریان‌ها از روز اول تا پایان فعال می‌مانند:

- Architecture و ADR
- Security و Privacy
- Automated/Manual QA
- Accessibility و RTL
- Analytics/Observability
- Documentation و Support
- Pricing/Marketing/Sales/Partner
- Release/Upgrade/Rollback

### ۳.۲ چرخه اجباری هر Feature

برای هر Feature، حتی یک تغییر کوچک:

- [ ] نیاز، کاربر هدف و مسئله قابل‌اندازه‌گیری ثبت شده است.
- [ ] Acceptance Criteria و حالت‌های منفی قبل از کدنویسی نوشته شده‌اند.
- [ ] اثر Security/Privacy/Payment/Migration بررسی شده است.
- [ ] Test data و محیط اجرا معلوم‌اند.
- [ ] حداقل refactor لازم انجام شده است.
- [ ] Unit/Integration/Static test نوشته و واقعاً اجرا شده‌اند.
- [ ] تست دستی Golden Path، خطا و accessibility اجرا شده است.
- [ ] مستند، changelog و compatibility به‌روز شده‌اند.
- [ ] rollout، kill switch و rollback مشخص‌اند.
- [ ] event/KPI لازم بدون PII/secret ثبت می‌شود.
- [ ] پس از انتشار observation window و feedback review انجام شده است.
- [ ] تصمیم `KEEP / ITERATE / REMOVE` ثبت شده است.

### ۳.۳ نقشه وابستگی کلان

```mermaid
flowchart TD
    P0["فاز ۰: Baseline و برنامه"]
    P1["فاز ۱: P0 Security"]
    P2["فاز ۲: Engineering Foundation"]
    P3["فاز ۳: Backend Profile + Manifest"]
    P4["فاز ۴: WordPress Core/Theme"]
    P5["فاز ۵: Payment"]
    P6["فاز ۶: SMS/Email"]
    P7["فاز ۷: Seed/Migration"]
    P8["فاز ۸: PWA"]
    P9["فاز ۹: QA + Beta"]
    P10["فاز ۱۰: WordPress/PWA GA"]
    P11["فاز ۱۱: Android"]
    P12["فاز ۱۲: App Builder"]
    P13["فاز ۱۳: LMS"]
    P14["فاز ۱۴: Clinic/Psych"]
    P15["فاز ۱۵: Spring"]
    P16["فاز ۱۶: iOS"]
    P17["فاز ۱۷: Desktop"]

    P0 --> P1 --> P2 --> P3 --> P4
    P4 --> P5
    P4 --> P6
    P4 --> P7
    P5 --> P8
    P6 --> P8
    P7 --> P8
    P8 --> P9 --> P10
    P3 --> P11
    P5 --> P11
    P8 --> P11 --> P12
    P4 --> P13
    P5 --> P13
    P7 --> P13
    P4 --> P14
    P5 --> P14
    P6 --> P14
    P7 --> P14
    P3 --> P15
    P3 --> P16
    P5 --> P16
    P9 --> P16
    P3 --> P17
    P5 --> P17
    P9 --> P17
```

مهندسی Android می‌تواند پس از تثبیت فازهای ۳ تا ۵ موازی با beta بازار شروع شود، اما GA آن مستقل است. مذاکره بازار و partner نیز از فاز صفر آغاز می‌شود؛ این نمودار dependency تحویل است، نه ممنوعیت کار موازی.
انتخاب SPRING برای هر پروژه کلاینت اختیاری است،اما پشتیبانی واقعی آن جزو تحویل نهایی P18 است. شروع مهندسی iOS/Desktop به پایان Spring وابسته نیست؛ LMS و
Clinic/Psych نیز Add-onهای مستقل‌اند و نبود یکی، دیگری را از نظر فنی مسدود نمی‌کند.
یال فاز ۷ به PWA فقط به معنی `Seed/Import Core Gate` است؛ سرویس کامل مهاجرت مشتری
مسیر موازی و Gate مستقل دارد.

### ۳.۴ جدول فازهای نهایی

| فاز | خروجی اصلی | کانال انتشار | بازه تقریبی تیم موازی |
|---|---|---|---|
| ۰ | baseline، ADR، QA/Business setup | بدون انتشار | ۱–۲ هفته |
| ۱ | رفع P0 قابل exploit | internal security build | ۲–۴ هفته |
| ۲ | CI/test/build foundation | internal | ۲–۵ هفته |
| ۳ | دو profile و Feature Manifest | shadow/internal | ۳–۶ هفته |
| ۴ | Theme مستقل + Bridge/App Builder مستقل + Shared Core | alpha/RC | پس از تخمین Taskهای P04 |
| ۵ | Payment Platform و gatewayها | sandbox/RC | ۳–۶ هفته |
| ۶ | SMS/Email Integrations | sandbox/RC | ۲–۴ هفته |
| ۷ | Seed/Import/Export/Migration | RC | ۳–۶ هفته |
| ۸ | PWA WordPress | RC | ۳–۵ هفته |
| ۹ | regression و beta مرحله‌ای | closed beta | حداقل ۴–۸ هفته |
| ۱۰ | Theme/Plugin/PWA قابل فروش | limited GA → stable | ۲–۴ هفته |
| ۱۱ | Android WordPress | internal/closed/staged | ۴–۸ هفته |
| ۱۲ | App Builder automated | private alpha/beta | ۸–۱۶ هفته |
| ۱۳ | LMS add-on | beta/GA مستقل | ۴–۸ هفته |
| ۱۴ | Clinic/Psych | restricted pilot | وابسته به review |
| ۱۵ | Spring product | private beta | ۴–۸ هفته پس از شروع |
| ۱۶ | iOS | TestFlight/Store | بر اساس تقاضا |
| ۱۷ | Desktop | قراردادی | بر اساس تقاضا |

این تخمین‌ها تعهد زمانی نیستند. برای توسعه انفرادی باید دوباره تخمین زده شوند و فازهای پرریسک ممکن است چند برابر طول بکشند.

---

## ۴. قواعد وضعیت، مالکیت و تیک‌زدن

### ۴.۱ نوع مجری

- `[AI]`: قابل اجرا و اعتبارسنجی خودکار توسط AI در workspace
- `[HUMAN]`: نیازمند تصمیم، مشاهده، credential، قرارداد یا تست واقعی انسان
- `[BOTH]`: AI پیاده‌سازی/شاهد را آماده می‌کند؛ انسان تکمیل را تأیید می‌کند
- `[EXTERNAL]`: وابسته به marketplace، بانک، provider، مشتری یا reviewer بیرونی
- `[HUMAN/EXTERNAL]`: مالک تصمیم داخلی است، اما Evidence یا اقدام طرف بیرونی هم لازم است

### ۴.۲ وضعیت‌های مجاز

```text
TODO
READY
IN_PROGRESS
BLOCKED
CODE_COMPLETE
AWAITING_MANUAL_QA
IN_REVIEW
DONE
DEFERRED
CANCELLED
```

- `[x]` فقط معادل `DONE` است.
- Task با وضعیت دیگر `[ ]` باقی می‌ماند.
- AI نمی‌تواند Task دستی را بدون نام Tester، تاریخ، محیط و Evidence تیک بزند.
- `CODE_COMPLETE` به‌معنای `DONE` نیست.
- `DEFERRED` به‌صورت پیش‌فرض Gate را پاس نمی‌کند؛ Risk Acceptance انسانی لازم است.

### ۴.۳ شناسه Task

```text
P{Phase}-{Area}-{Type}-{Number}
```

Areaهای ثابت:

```text
PROGRAM, ARCH, CORE, SECURITY, QA, CI, MANIFEST,
WPPLUGIN, WPTHEME, PAYMENT, MESSAGE, SEED, MIGRATION,
PWA, ANDROID, BUILDER, LMS, CLINIC, PSYCH,
OBSERVABILITY, BUSINESS, SPRING, IOS, DESKTOP
```

Typeها:

```text
DISC, ADR, CODE, AUTO, MANUAL, SEC, PERF, DATA,
OPS, DOC, BIZ, EXPERIMENT, API, LEGAL, PRIVACY,
REVIEW, SAFETY, GATE
```

### ۴.۴ اندازه Task

| Size | تعریف | حکم |
|---|---|---|
| XS | مستند/تنظیم کوچک، بدون contract/migration | مناسب AI |
| S | یک رفتار در یک ماژول، حدود ۱ تا ۴ فایل | اندازه ایده‌آل |
| M | vertical slice محدود به دو boundary | با checkpoint |
| L | چند module/platform یا migration + UI + API | قبل از اجرا شکسته شود |
| XL | Epic یا یک فاز کامل | هرگز به‌عنوان یک prompt اجرا نشود |

Auth، Payment، Wallet، Migration، Encryption، Signing و Health Data حتی با diff کوچک حداقل `Risk=HIGH` و `Completion authority=BOTH` دارند.

جدول‌های فازی خلاصه backlog هستند و عمداً ستون Size ندارند. هر ردیفی که هنوز
Task Card و Size ندارد، به‌صورت پیش‌فرض `L / NOT_READY` تلقی می‌شود؛ قبل از تحویل
به AI باید Size تعیین و هر مورد بزرگ‌تر از `M` به child Task شکسته شود.

---

## ۵. پروتکل واگذاری Task به AI

### ۵.۱ قبل از اجرا

- [ ] شناسهٔ هر Task طبق ترتیب صف انتخاب شده است.
- [ ] dependencyهای آن `DONE` هستند.
- [ ] Task Card کامل شده است.
- [ ] allowed scope و forbidden actions نوشته شده‌اند.
- [ ] `git status` و تغییرات کاربر ثبت شده‌اند.
- [ ] baseline command واقعاً اجرا شده یا blocker ثبت شده است.
- [ ] برای Task پرریسک ADR/contract تصویب شده است.

### ۵.۲ Prompt استاندارد

```text
نقش تو Implementer و Verifier این Task است.

Repository:
D:\Android\AndroidStudioProjects\kmp-shop

Master checklist:
docs/tasks.md#acceptance

Source audit:
D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md

Task ID:
<TASK-ID>

قبل از تغییر:
1. AGENTS.md و هر دستور ارجاع‌شده‌ای که واقعاً وجود دارد را بخوان.
2. Task، dependency، scope، acceptance و source reference را کامل بخوان.
3. git status را بررسی و تغییرات موجود کاربر را حفظ کن.
4. baseline test مشخص‌شده را اجرا کن.
5. کار بزرگ‌تر از M را خودکار به کارت‌های مرتب XS/S/M با محدوده، پیش‌نیاز، معیار پذیرش و شواهد تقسیم کن و اولین کارت مجاز را READY و اجرا کن.

قواعد:
- کمترین diff لازم را بساز.
- خارج از Allowed scope تغییر نده.
- dependency upgrade، refactor جانبی یا تغییر API contract انجام نده.
- secret یا داده واقعی ایجاد/ثبت نکن.
- deploy/publish/production/payment واقعی انجام نده مگر Task صریح و تأییدشده باشد.
- ابتدا تست شکست یا characterization مناسب را اضافه کن.
- همه commandهای verification را واقعاً اجرا کن.
- تست دستی اجرا‌نشده را تیک نزن و وضعیت را AWAITING_MANUAL_QA بگذار.
- بدون Evidence Task را DONE نکن.
- فقط checkbox/status/evidence همین Task را به‌روزرسانی کن.

شرایط توقف:
- تداخل با تغییرات حل‌نشده کاربر
- نبود credential/contract/تصمیم ضروری
- نیاز به عملیات مخرب یا Production
- baseline failure مرتبط
- نیاز به تغییر contract خارج از Scope

پاسخ نهایی:
1. Outcome
2. Changed files
3. Automated tests و نتیجه واقعی
4. Manual test status
5. Acceptance Criteria status
6. Evidence paths
7. Checklist status change
8. Remaining risks/blockers
9. Rollback instructions
```

### ۵.۳ Task Card اجباری

قبل از اجرای Taskهای `CODE/SEC/DATA/OPS`، یک فایل مانند زیر ساخته شود:

```text
docs/tasks/<TASK-ID>.md
```

قالب:

```markdown
# <TASK-ID> — <عنوان>

- Status:
- Phase/Area/Type:
- Priority/Risk/Size:
- Owner:
- Completion authority:
- Depends on:
- Blocks:
- Requirement source:

## هدف قابل اندازه‌گیری
## خروجی مورد انتظار
## خارج از محدوده
## Preconditions
## Allowed files/directories
## Forbidden actions
## مراحل پیاده‌سازی
## Automated tests با command و expected result
## Manual tests با environment/data/steps/expected
## Acceptance Criteria
## Security/Privacy/Migration checks
## Evidence
## Rollback
## Completion record
```

### ۵.۴ Definition of Ready

- [ ] هدف observable و قابل تست است.
- [ ] dependencyها Done هستند.
- [ ] scope و non-goal روشن است.
- [ ] command تست یا دلیل نبود آن مشخص است.
- [ ] fixture/environment معلوم است.
- [ ] مسئول Manual QA و Review تعیین شده است.
- [ ] rollback اولیه وجود دارد.

### ۵.۵ Definition of Done

- [ ] خروجی واقعاً ایجاد شده است.
- [ ] همه Acceptance Criteria پاس شده‌اند.
- [ ] تست‌ها نوشته و اجرا شده‌اند.
- [ ] تست دستی لازم توسط انسان اجرا شده است.
- [ ] Security/Privacy/Migration checks پاس شده‌اند.
- [ ] diff داخل scope است.
- [ ] مستند/changelog/compatibility هماهنگ‌اند.
- [ ] Evidence فاقد secret/PII ثبت شده است.
- [ ] rollback در حد ریسک Task قابل اجراست.
- [ ] blocker/critical باز وجود ندارد.
- [ ] completion authority تأیید کرده است.

---

## ۶. سیاست Version و Release

نسخه نام فاز نیست. تغییر major فقط برای contract شکسته یا محصول GA بعدی است.

### streamهای مستقل

- `Carmilla Theme`
- `Carmilla Core/Connector`
- `PWA Template`
- `Android Template`
- `App Builder`
- `LMS Add-on`
- `Clinic/Psych Add-on`
- `Spring API`
- `Feature Manifest schemaVersion`
- `Seed/Export formatVersion`

### الگوی pre-GA

```text
0.x.y-internal
0.x.y-beta.n
0.9.y-rc.n
1.0.0 stable
```

### کانال‌ها

```text
nightly/internal → alpha → beta → release-candidate → stable
                                              ↘ security-hotfix
```

### قواعد

- [ ] mismatch نسخه Theme header و constant در فاز صفر رفع شود.
- [ ] اگر Android قبلاً منتشر شده، applicationId/signing/versionCode حفظ شود.
- [ ] هر artifact مشتری fingerprint زیر را داشته باشد:

```text
templateVersion
connectorVersion
featureManifestRevision
customerOverlayVersion
buildNumber/versionCode
artifactChecksum
```

- [ ] برای هر مشتری branch دائمی ساخته نشود؛ customization در overlay نسخه‌دار باشد.
- [ ] `1.0.0` Theme/Plugin/PWA فقط پس از Gate فاز ۱۰.
- [ ] Android، Builder و add-onها مستقل از نسخه WordPress GA شوند.

---

<a id="criteria-00"></a>

## ۷. فاز ۰ — کنترل پروژه، Baseline، QA و Business Foundation

### هدف


بدون تغییر گسترده رفتار، نقطه شروع تکرارپذیر، scope نسخه اول، تصمیم‌های معماری، محیط تست و معیار موفقیت ساخته شود.

### Entry

- مخزن فعلی قابل خواندن است.
- سند ممیزی نسخه ۲ پذیرفته شده است.
- هنوز هیچ تعهد عمومی برای release جدید داده نشده است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی قابل مشاهده | اعتبارسنجی و Evidence |
|---|---|---|---|---|---|
| [x] | `P00-PROGRAM-DISC-001` | BOTH | P0/HIGH | AI وضعیت فنی و فایل baseline را read-only تهیه کند؛ انسان مالکیت repo/artifact و درستی نتیجه را تأیید کند | `git status`, branch و آخرین commit در `docs/baseline/repository-state.md`؛ هیچ تغییری حذف نشود |
| [x] | `P00-PROGRAM-DISC-002` | BOTH | P0/HIGH | inventory همه applicationId/bundleId، signing key owner، store track، domain و artifact قبلی | جدول امضاشده انسانی؛ موارد نامعلوم `UNKNOWN` بمانند، حدس زده نشوند |
| [x] | `P00-PROGRAM-ADR-003` | BOTH | P0/MEDIUM | scope اولین release روی `shop-only + WordPress + Theme + PWA` freeze شود | ADR با in-scope/out-of-scope؛ LMS/Clinic/Spring/iOS/Desktop صریحاً خارج نسخه اول |
| [x] | `P00-ARCH-ADR-004` | BOTH | P0/HIGH | ADR دو `BackendProfile`، Feature Manifest hybrid، Theme/Core boundary و customer overlay تصویب شود | امضای Product/Tech؛ ارجاع به بخش‌های ۲۱ تا ۲۹ سند ممیزی |
| [x] | `P00-MANIFEST-DISC-005` | AI | P0/MEDIUM | catalog همه featureهای فعلی و consumerهای UI/route/API/DI تهیه شود | فهرست path/line و dependency graph؛ feature بدون owner مشخص نباشد |
| [x] | `P00-CORE-DISC-006` | AI | P0/HIGH | snapshot قرارداد API فعلی KMP/WordPress/Spring و mismatchها تهیه شود | response/schema نمونه redacted؛ endpointهای `/api` و deep link mismatch ثبت شوند |
| [x] | `P00-QA-DISC-007` | BOTH | P0/MEDIUM | Test Strategy، severity، test case template و traceability تعریف شود | فایل `docs/qa/TEST_STRATEGY_FA.md` و حداقل smoke suite shop-only |
| [x] | `P00-QA-DATA-008` | BOTH | P0/HIGH | حساب‌ها و داده synthetic برای Guest/Customer/Admin/Shop Manager تعریف شوند | هیچ شماره، سفارش، payment یا health data واقعی؛ reset procedure مستند |
| [x] | `P00-QA-OPS-009` | AI | P0/MEDIUM | baseline build/test فعلی اجرا و command/result ثبت شود | KMP JS/JVM compile، Android task موجود، PHP CI/smoke و Spring test result با exit code |
| [x] | `P00-QA-OPS-010` | BOTH | P0/MEDIUM | محیط‌های مرجع `F0 minimal`, `F1 shop`, `F2 academy`, `F3 clinic/psych`, `F4 all` طراحی شوند | versionهای OS/PHP/WP/Woo/browser/device و روش reset ثبت |
| [x] | `P00-PROGRAM-CODE-011` | AI | P0/LOW | mismatch نسخه Theme (`style.css`/constant) بدون تغییر رفتار رفع شود | یک منبع نسخه یا validation؛ ZIP نام صحیح؛ smoke بدون regression |
| [x] | `P00-PROGRAM-OPS-012` | BOTH | P0/HIGH | policy backup/restore و محل artifact/evidence تعریف شود | restore آزمایشی روی داده synthetic؛ مسیر `docs/evidence/P00/...` |
| [x] | `P00-SECURITY-DISC-013` | BOTH | P0/HIGH | data classification، retention اولیه، threat surfaces و secret inventory ساخته شود | Public/Internal/PII/Financial/Health/Secret؛ secret value در سند نباشد |
| [x] | `P00-OBSERVABILITY-ADR-014` | BOTH | P1/MEDIUM | تفکیک audit log، operational log و product analytics + event dictionary نسخه صفر | eventهای onboarding/import/PWA/checkout/build؛ هیچ PII/PHI/secret |
| [x] | `P00-BUSINESS-BIZ-015` | HUMAN | P1/MEDIUM | SKU اولیه، pricing hypothesis، support scope، refund taxonomy و unit economics sheet | Theme، PWA Pack، Android Service جدا؛ سهم بازار و هزینه پشتیبانی پارامتر باشند |
| [x] | `P00-BUSINESS-BIZ-016` | HUMAN | P1/MEDIUM | ۱۰ lead بالقوه و ۳ تا ۵ design partner کاندید شناسایی شوند | رضایت تماس و segment ثبت؛ هیچ داده مشتری در repo |
| [x] | `P00-BUSINESS-BIZ-017` | HUMAN/EXTERNAL | P1/MEDIUM | شرایط کتبی ژاکت/راست‌چین برای سهم، انحصار، تسویه، refund و support درخواست شود | سند تاریخ‌دار؛ انتخاب marketplace هنوز نهایی نشود |
| [x] | `P00-QA-MANUAL-018` | BOTH | P0/HIGH | exploratory baseline نسخه فعلی روی WordPress Theme/Plugin و targetهای قابل اجرای Android/Web/Desktop؛ iOS بدون محیط `BLOCKED` ثبت شود | tester/date/build/matrix، screenshot/video و defect inventory؛ در همین Task fix انجام نشود |
| [x] | `P00-PROGRAM-GATE-019` | HUMAN | P0/HIGH | Gate خروج فاز صفر | تمام P0های بالا Done، baseline خودکار/دستی تکرارپذیر و backlog امنیتی ownerدار |

### Baseline commandهای پیشنهادی

Task Card باید command دقیق محیط را ثبت کند؛ نمونه Windows:

```powershell
git status --short
$env:GRADLE_USER_HOME = Join-Path (Get-Location) '.gradle-user-home'
.\gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm
.\gradlew.bat :composeApp:tasks --all
```

PHP CLI در ممیزی محلی موجود نبود؛ نتیجه WordPress باید در container/CI اجرا شود، نه اینکه به‌دلیل نبود PHP تیک بخورد.

### Gate فاز صفر

- [x] baseline commit/hash و build result ثبت شده است.
- [x] تغییرات کاربر حفظ شده‌اند.
- [x] scope `shop-only` و non-goalها تأیید شده‌اند.
- [x] ADRهای اصلی تصویب شده‌اند.
- [x] test environment و synthetic fixture تعریف شده است.
- [x] P0ها owner، priority و acceptance دارند.
- [x] انتشار عمومی freeze است.
- Gate decision: `PASS`
- Approved by: USER (تأیید نهایی مجدد با شواهد کامل در ۲۷ اکتبر ۲۰۲۶)
- Evidence index ثبت‌شده: `docs/evidence/P00-PROGRAM-GATE-019/summary.md`؛ پوشه بازیابی و گواهی جامع خروج فاز ۰۰ همراه با تأیید تست دستی P00-T05 و تصمیم P00-T07 در ۲۷ اکتبر ۲۰۲۶ ثبت شد.

### سابقهٔ بازبینی فاز صفر — ۱۸ اکتبر ۲۰۲۶

تیک‌های ۱۹ کارت اصلی و Gate بالا تاریخچه‌اند، نه تأیید خودکار برای build و دامنه جاری. در ثبت ۲۰ اکتبر، [صف](tasks.md) شامل ۵۰ `DONE`، ۹ `TODO`، ۹ `BLOCKED` و ۷ `AWAITING_MANUAL_QA` برای P00 است؛ بعضی والد و فرزند یک زنجیره‌اند و نباید مستقل یا درصد پیشرفت شمرده شوند. بازبینی زودهنگام مدارک ورود در [۰۲۱C08](evidence/P00-PWA-AUTH-WP-021C08/evidence-map.md) موانع را مشخص کرده و جمع‌بندی نهایی نیست.

- بازبینی Web/PWA در دامنه shop-only، از جمله محصول، سبد و ورود/ثبت‌نام/نشست و تأیید انسانی روی build مشخص، باز است (`P00-T05` و `P00-PWA-AUTH-QA-023`). Android، Desktop و iOS در این چرخه تأیید نشده‌اند و به Gateهای مربوط موکول‌اند.
- مانع اصلی زنجیره ورود/ثبت‌نام `P00-PWA-AUTH-WP-021C04B03C02` است. آزمایش‌های ساختگی A تا I و اجزای غیرفعال گزارش انجام شده‌اند، اما اصلاح واقعی، هشدار/بازیابی عملیاتی و یکپارچه‌سازی محصول و نشست اثبات نشده‌اند.
- مهاجرت اولیه نشست در [۰۲۱C06](evidence/P00-PWA-AUTH-WP-021C06/verification.md) فقط به‌صورت غیرفعال و ساختگی آزموده شده؛ بررسی دستی و dependency آن هنوز باقی است و به معنای آمادگی مسیر ورود نیست.
- محدودسازی bearer در [WEB-022A](evidence/P00-PWA-AUTH-WEB-022A/verification.md) پیاده‌سازی شده اما تأیید دستی پس از یکپارچه‌سازی و سازگاری Spring/WordPress، به‌ویژه برای redirect، و بررسی Android/iOS باقی است.
- بازآزمایی [B03D](evidence/P00-PWA-AUTH-WP-021C04B03D/composite-reassessment.md) مشکل نتیجه و callback عملیات شکست‌خورده WordPress را در schema مشترک بازتولید کرد. نویسندهٔ محدود و تست‌شدهٔ مسیر ثبت‌نام اکنون به API موجود وصل شده، اما [QA دستی آن](tasks/P00-PWA-AUTH-WP-021C04B03D01.md)، ترکیب کامل و راهکار سازگار با writerهای بیرونی و recovery هنوز اثبات نشده‌اند.
- در [C04C01](evidence/P00-PWA-AUTH-WP-021C04C01/otp-concurrency.md) دو ورود هم‌زمان با یک OTP ساختگی در مسیر فعلی موبایل بازتولید شد؛ رفع و تأیید امنیت آن هنوز انجام نشده است.
- [C04C02](evidence/P00-PWA-AUTH-WP-021C04C02/verification.md) و [اتصال محدود مسیر](evidence/P00-PWA-AUTH-WP-021C04C/verification.md) مصرف اتمی OTP را در سه وردپرس ساختگی آزموده‌اند: اولین مصرف مجاز و استفادهٔ مجدد/رقابت/خطای DB/cache رد می‌شود. مسیر cache خارجی عمداً fail-closed است و تأیید دستی `C04C03` و blocker هویت همچنان بازند.
- [C05](evidence/P00-PWA-AUTH-WP-021C05/verification.md) در سطح ساختگی، reset ایمیلی را به همان کلیدِ ارسال‌شده توسط WordPress متصل و یک‌بارمصرف کرده است؛ refresh/logout و prerequisiteهای والد هنوز کامل نیستند.
- [B04A](evidence/P00-PWA-AUTH-WP-021C04B04A/verification.md) فقط ممیزی خواندنی تطابق دقیق ASCII را در وردپرس ساختگی آزموده؛ یکسان‌سازی واقعی و مهاجرت هویت همچنان مانده‌اند.
- [WEB-022B](evidence/P00-PWA-AUTH-WEB-022B/verification.md) خطای بررسی URL در مرورگر و نوسازی نشست پس از ۴۰۱ را در سطح محدود اصلاح کرده است؛ اتصال واقعی و تأیید دستی هنوز مانده‌اند.
- [WEB-022C](evidence/P00-PWA-AUTH-WEB-022C/verification.md) هدر محدود سمت مرورگر را اضافه کرده؛ محافظ سمت سرور و سازگاری واقعی هنوز تأیید نشده‌اند.
- [WEB-022D](evidence/P00-PWA-AUTH-WEB-022D/verification.md) فقط درخواست خروج غیرفعال را آماده کرده؛ دکمه، پاک‌سازی و race نشست هنوز تکمیل نشده‌اند.
- [WEB-022E](evidence/P00-PWA-AUTH-WEB-022E/verification.md) نقص خروج با توکن قدیمی پس از نوسازی را بازتولید و سپس در Spring با migration خانوادهٔ refresh-token و آزمون PostgreSQL واقعی رفع کرده است؛ HTTP/browser/cookie و یکپارچه‌سازی WordPress هنوز بازند.
- `P00-API-ERROR-CONTRACT-028` برای علت‌یابی و رفع قرارداد خطای PWA/WordPress افزوده شد: parser فعلی PWA برای `status` متنی ساخته شده اما WordPress عدد می‌فرستد، لذا ممکن است `errorCode` معتبر حذف و پیام عمومی نمایش داده شود. کارت باید loading پایان‌نیافته، علت دقیق ثبت‌نام ناموفق و تمام کدهای خطای فعال WordPress را نیز یکپارچه و آزمون کند؛ parity نهایی Spring/WordPress در P15 انجام می‌شود.
- [C02J](evidence/P00-PWA-AUTH-WP-021C04B03C02J/verification.md) اکنون observer، migration جدول رخداد و هشدار مدیر را به‌صورت عملیاتی وصل کرده است؛ ثبت خارج از DB، بازیابی خودکار و تأیید دستی هنوز بازند.
- سازگاری و قرارداد نسخه‌ها (`P00-T07`) و تأییدهای تاریخ‌دار کسب‌وکار/بازار/پشتیبانی/همکار (`P00-T08`) باز است. آزمون‌های محدود نسخه‌ها و ZIP در [۰۲۴](evidence/P00-QA-COMPAT-024/verification.md)، [۰۲۵](evidence/P00-QA-COMPAT-025/verification.md) و [۰۲۶](evidence/P00-QA-COMPAT-026/verification.md) ثبت شده‌اند. مرورگر واقعی و تأیید مالک با پرداخت آفلاین ساختگی فقط روی ترکیب مرجع در [۰۲۷](evidence/P00-QA-COMPAT-027/verification.md) ثبت شده؛ ماتریس کامل و تصمیم قرارداد همچنان باقی‌اند.
- معیارهای Gate بازبینی جاری، مدارک و اقدام انسانی در [راهنمای جامع تست دستی، بخش فاز صفر](#manual-00) و [گزارش تطبیق](evidence/P00-STATUS-SYNC-20261018/summary.md) ثبت شده‌اند.

### تکمیل و خروج قطعی فاز صفر — ۲۷ اکتبر ۲۰۲۶

- تأیید آزمون تست دستی انسانی مرورگر واقعی PWA (`P00-T05` و `P00-PWA-AUTH-QA-023`) توسط مالک محصول با موفقیت کامل ثبت شد.
- حداقل نسخه‌های سازگاری (`P00-T07`) با تصمیم قطعی مالک بر مبنای PHP 7.4 تا 8.2، وردپرس 6.3+ و ووکامرس 8.3+ تثبیت گردید.
- گواهی جامع خروج و مدارک Gate در `docs/evidence/P00-PROGRAM-GATE-019/summary.md` مستند شد و خروج رسمی فاز ۰۰ محقق گردید.

---

<a id="criteria-01"></a>

## ۸. فاز ۱ — Stop-Ship Security و صحت تراکنش

### هدف

مسیرهای قابل‌دسترسی WordPress/KMP/Payment ایمن شوند، بدون اینکه منتظر refactor بزرگ Foundation بمانند. Security پس از این فاز نیز در DoD هر Task ادامه دارد.

> تصمیم برنامه‌ریزی ۲۰۲۶-۱۰-۲۸: صف P01 به‌عنوان baseline/routing بسته شده است. تیک‌های جدول زیر وضعیت `DONE` صف را نشان می‌دهند؛ برای کارت‌های انتقال‌یافته این تیک فقط تکمیل انتقال دامنه است، نه Evidence اجرای کنترل؛ کنترل انتقال‌یافته تا Evidence در کارت مالک، PASS یا مجوز انتشار نمی‌گیرد. منطق مشترک (policy،validation،state-machine و contract) باید در KMP `core/**`/feature یا kernel مشترک backend پیاده شود و platformها فقط adapter/lifecycle/vault بومی داشته باشند. مقصد و مرز هر انتقال در `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` ثبت شده است.

### Entry

- Gate فاز صفر Pass است.
- مسیرهای در معرض اینترنت و محیط‌های واقعاً فعال معلوم‌اند.
- characterization tests حداقلی قبل از تغییر نوشته می‌شوند.
- اگر harness لازم برای یک regression وجود ندارد، همان Security Task باید حداقل
  harness hermetic و محدود به surface خود را بسازد؛ رفع امنیت منتظر فاز ۲ نمی‌ماند.

### Tasks

| انجام | Task ID                 | مجری  | اولویت/ریسک | کار و خروجی                                                                                                                                                       | اعتبارسنجی                                                                                |
|-------|-------------------------|-------|-------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------------------------------------|
| [x]   | `P01-SECURITY-DISC-001` | BOTH  | P0/HIGH     | تمام یافته‌های P0 سند ممیزی به ticketهای اتمیک خصوصی تبدیل شوند                                                                                                   | هر ticket owner، exploit surface، test و rollback دارد                                    |
| [x] | `P01-SECURITY-OPS-002`  | HUMAN | P0/HIGH     | اگر Spring فعلی public است، تا hardening allowlist/خاموش یا محدود شود                                                                                             | شواهد local-only ثبت شد؛ اسکن سطح خارجی پیش از انتشار در `P10-RELEASE-SEC-020` الزامی است |
| [x] | `P01-SECURITY-CODE-003` | AI    | P0/HIGH     | request/response/token logging کلاینت redacted و debug-only شود                                                                                                   | تست عدم ثبت Authorization، OTP، payment و health fields                                   |
| [x] | `P01-SECURITY-CODE-004` | BOTH  | P0/HIGH     | cleartext و trust-all TLS حذف؛ debug exception صریح و محدود                                                                                                       | HTTPS production pass؛ MITM/invalid cert fail                                             |
| [x]   | `P01-SECURITY-CODE-005` | BOTH  | P0/HIGH     | token storage پلتفرم‌ها امن‌تر و Bearer فقط به host مجاز ارسال شود                                                                                                | foreign host test فاقد header؛ logout/expiry/rotation test                                |
| [x] | `P01-SECURITY-CODE-006` | AI    | P0/HIGH     | `?api=` و override origin آزاد از production حذف یا allowlist شود                                                                                                 | localhost/private/foreign URL در release رد شود                                           |
| [x] | `P01-PAYMENT-CODE-007`  | BOTH  | P0/HIGH     | نتیجه deep link فقط trigger query باشد؛ status کلاینت trusted نباشد                                                                                               | success جعلی سفارش/cart را تغییر ندهد                                                     |
| [x] | `P01-PAYMENT-CODE-008`  | BOTH  | P0/HIGH     | پاک‌شدن cart فقط بعد از verify authoritative موفق انجام شود                                                                                                       | fail/cancel/timeout cart را حفظ کنند؛ retry duplicate نسازد                               |
| [x] | `P01-PAYMENT-CODE-009`  | BOTH  | P0/HIGH     | قرارداد callback و نام پارامتر Android/PWA/WP یکسان و opaque شود                                                                                                  | cold/warm start، app killed و browser fallback دستی تست                                   |
| [x] | `P01-WPPLUGIN-SEC-010`  | BOTH  | P0/HIGH     | JWT secret/default، issuer/audience/expiry/rotation/revocation اصلاح شود                                                                                          | tamper/expired/wrong audience/revoked token رد شوند                                       |
| [x] | `P01-WPPLUGIN-SEC-011`  | BOTH  | P0/HIGH     | OTP hash، purpose، expiry، attempts، resend cooldown و debug-off                                                                                                  | brute force/rate/account enumeration tests                                                |
| [x] | `P01-WPPLUGIN-SEC-012`  | BOTH  | P0/HIGH     | CORS default بسته و origin دقیق tenant allowlist شود                                                                                                              | unapproved origin رد؛ credential policy روشن                                              |
| [x] | `P01-WPPLUGIN-SEC-013`  | BOTH  | P0/HIGH     | role/capability matrix granular؛ `shop_manager` ادمین سلامت نباشد                                                                                                 | تست نقش‌ها روی همه endpointهای حساس                                                       |
| [x]   | `P01-WPPLUGIN-SEC-014`  | BOTH  | P0/HIGH     | ownership/IDOR و post type validation برای read/write/delete                                                                                                      | user A به resource user B دسترسی ندارد                                                    |
| [x]   | `P01-WPPLUGIN-CODE-015` | BOTH  | P0/HIGH     | Wallet/session-credit خارج Scope shop-only از route/job/API production غیرفعال و fail-closed شود؛ فقط اگر legacy فعال/فروخته شده است ledger/transaction اتمیک شود | feature خاموش دسترسی صفر؛ در حالت legacy concurrency test و موجودی منفی/credit تکراری صفر |
| [x]   | `P01-WPPLUGIN-CODE-016` | BOTH  | P0/HIGH     | Booking خارج Scope نسخه اول deregister/fail-closed شود؛ hardening کامل فقط اگر surface فعلی قابل دسترس است                                                        | feature خاموش endpoint/job صفر؛ legacy فعال دو رزرو هم‌زمان فقط یک winner                 |
| [x]   | `P01-PAYMENT-SEC-017`   | BOTH  | P0/HIGH     | amount/currency/order/reference قبل از verify تطبیق و replay مسدود شود                                                                                            | wrong amount و duplicate callback هر دو fail/idempotent                                   |
| [x]   | `P01-WPPLUGIN-SEC-018`  | BOTH  | P0/HIGH     | LMS/Clinic/Psych پیش‌فرض خاموش و endpoint/media/job آن‌ها fail-closed شود؛ entitlement کامل به فازهای ۱۳/۱۴ موکول شود                                             | با toggle خاموش URL مستقیم/API discovery دسترسی ندهد                                      |
| [x]   | `P01-SECURITY-CODE-019` | AI    | P0/HIGH     | hardcoded/demo secret و credential پیش‌فرض از artifactها حذف شوند                                                                                                 | secret scan؛ production بدون secret لازم fail-closed                                      |
| [x]   | `P01-QA-AUTO-020`       | AI    | P0/HIGH     | حداقل harness hermetic موردنیاز و regression خودکار یافته‌های ۰۰۳ تا ۰۱۹ اضافه شود                                                                                | تست قبل از fix fail و بعد از fix pass؛ بدون DB/service دستی؛ report ذخیره                 |
| [x]   | `P01-QA-MANUAL-021`     | HUMAN | P0/HIGH     | تست دستی auth/IDOR/payment و اثبات بسته‌بودن Wallet/Booking/LMS/Clinic خارج Scope                                                                                 | tester/date/device/request IDs redacted ثبت                                               |
| [x]   | `P01-SECURITY-SEC-022`  | BOTH  | P0/HIGH     | review مستقل diffهای امنیتی و threat model به‌روز شود                                                                                                             | هیچ Sev0/Sev1 باز در surface منتشرشدنی                                                    |
| [x]   | `P01-SECURITY-GATE-023` | HUMAN | P0/HIGH     | Gate خروج امنیت                                                                                                                                                   | P0 باز صفر؛ rollback و hotfix artifact آماده                                              |
| [x]   | `P01-SPRING-SEC-024`    | BOTH  | P0/HIGH     | Spring Boot RBAC / Admin Controllers                                                                                                                              | All admin controllers require ADMIN role                                                  |
| [x]   | `P01-SPRING-SEC-025`    | BOTH  | P0/HIGH     | Spring Boot Paywall / Private Files                                                                                                                               | Files in /uploads/ require authentication                                                 |
| [x]   | `P01-SPRING-SEC-026`    | BOTH  | P0/HIGH     | Spring Boot IDOR Prevention                                                                                                                                       | Service methods check ownership (e.g. Orders, Addresses)                                  |
| [x]   | `P01-SPRING-DATA-027`   | BOTH  | P0/HIGH     | Spring Boot DB Hardening / SQLi Prevention                                                                                                                        | Ensure JPA/Hibernate parameters are safe                                                  |
| [x]   | `P01-WPPLUGIN-DATA-028` | BOTH  | P0/HIGH     | WP Plugin Data Security                                                                                                                                           | Safe queries and input sanitization in WP                                                 |
| [x]   | `P01-WPPLUGIN-ARCH-029` | BOTH  | P0/HIGH     | WP Plugin Architecture Security                                                                                                                                   | Secure internal APIs and boundaries                                                       |

### Gate فاز ۱

> Gate عملیاتی/امنیتی این فاز نیز به Gateهای مالک منتقل شده است؛ بنابراین `DONE` در صف P01 رأی PASS برای این Gate نیست. وضعیت واقعی هر بند فقط در کارت مقصد و Gateهای P04/P05/P08/P10/P11/P13/P14/P15/P16/P17 تعیین می‌شود.

> پس از تکمیل همهٔ کنترل‌های مرتبط هر بند، ثبت Evidence و اخذ تأیید انسانی لازم، کارت مقصد باید چک‌باکس همان بند و سناریوی متناظر راهنمای تست دستی فاز ۰۱ را به‌روز کند. Gate decision فقط پس از جمع‌بندی تمام بندها و تأیید مرجع انسانی تغییر می‌کند؛ نقشهٔ بازگشت نتایج در `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` است.

- [ ] تمام surfaceهای منتشرشدنی صفر P0 باز دارند.
- [ ] status callback قابل جعل نیست.
- [ ] IDOR/RBAC/role tests پاس شده‌اند.
- [ ] payment concurrency/replay تست شده و Wallet/Booking خارج Scope واقعاً بسته‌اند؛ اگر legacy فعال‌اند concurrency آن‌ها نیز تست شده است.
- [ ] secret/PII/PHI در log/artifact نیست.
- [ ] تست دستی انسانی ثبت شده است.
- [ ] Spring منتشرنشده public exposure ندارد.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-02"></a>

## ۹. فاز ۲ — Engineering Foundation و Quality Harness

### هدف

حداقل Foundation لازم برای مسیر درآمد با تست رفتاری و بدون بازنویسی بزرگ ساخته
شود. Version Catalog موجود audit می‌شود؛ Convention Plugin، AGP 9 host و تفکیک
کامل Navigation می‌توانند موازی ادامه یابند و تا قبل از Android Gate تمام شوند،
اما WordPress/PWA را بی‌دلیل مسدود نمی‌کنند.

### Tasks

| انجام | Task ID              | مجری  | اولویت/ریسک | کار و خروجی                                                                                | اعتبارسنجی                                                            |
|-------|----------------------|-------|-------------|--------------------------------------------------------------------------------------------|-----------------------------------------------------------------------|
| [x]   | `P02-CORE-DISC-001`  | AI    | P1/MEDIUM   | dependency graph ۲۹ ماژول، cycle و boundary violation مستند شود                            | graph + فهرست couplingهای profile/admin/navigation                    |
| [x]   | `P02-CORE-CODE-002`  | AI    | P1/LOW      | versionهای hardcoded به Version Catalog موجود منتقل شوند                                   | build بدون تغییر dependency resolution؛ diff lockfile بررسی           |
| [x]   | `P02-CORE-ADR-003`   | BOTH  | P1/MEDIUM   | scope convention plugin و pluginهای مجاز تصویب شود                                         | از استخراج تمام config در یک Task جلوگیری شود                         |
| [x]   | `P02-CORE-CODE-004`  | AI    | P2/MEDIUM   | `build-logic` و اولین convention plugin برای KMP library ساخته شود                         | دو ماژول pilot build؛ سپس rollout taskهای کوچک                        |
| [x]   | `P02-CORE-CODE-005A` | AI    | P2/SMALL    | Apply carmilla.kmp.library to remaining core modules                                       | All core targets compile                                              |
| [x]   | `P02-CORE-CODE-005B` | AI    | P2/MEDIUM   | Create carmilla.compose and apply to feature modules                                       | All feature targets compile                                           |
| [x]   | `P02-CORE-CODE-005C` | BOTH  | P2/SMALL    | Create carmilla.android.application and apply to composeApp                                | app module compiles                                                   |
| [x]   | `P02-QA-CODE-006`    | AI    | P0/MEDIUM   | harness امنیت فاز ۱ به `commonTest` و fixture foundation عمومی ارتقا یابد                  | یک unit test واقعی domain و یک network contract test در CI            |
| [x]   | `P02-QA-CODE-007`    | AI    | P0/MEDIUM   | harness WordPress فاز ۱ به integration environment با WP/Woo/PHP matrix ارتقا یابد         | clean install، activation و smokeهای موجود در CI واقعاً اجرا شوند     |
| [x]   | `P02-QA-CODE-008`    | AI    | P1/MEDIUM   | Spring test profile یا Testcontainers مستقل شود                                            | context test بدون PostgreSQL دستی سبز؛ production config استفاده نشود |
| [x]   | `P02-CI-CODE-009`    | AI    | P0/MEDIUM   | PR gate برای lint/unit/integration/package و artifact report                               | failure تست PR را fail کند؛ best-effort برای gate حیاتی ممنوع         |
| [x]   | `P02-CI-CODE-010`    | AI    | P1/MEDIUM   | ktlint/detekt و WPCS/Plugin Check/Theme Check تنظیم شوند                                   | baseline debt جدا؛ کد جدید violation اضافه نکند                       |
| [x]   | `P02-CI-CODE-011`    | AI    | P1/MEDIUM   | dependency locking/verification و secret scan اضافه شود                                    | tampered dependency/known secret fixture CI را fail کند               |
| [x]   | `P02-ARCH-ADR-012`   | BOTH  | P0/HIGH     | ADR جداسازی Android application shell برای AGP 9                                           | package/signing/resources/source-set migration و rollback روشن        |
| [x]   | `P02-ARCH-CODE-013`  | BOTH  | P2/HIGH     | thin `androidApp` ایجاد و application plugin از shared KMP جدا شود؛ deadline قبل از فاز ۱۱ | current applicationIdها و build behavior حفظ؛ upgrade test            |
| [x]   | `P02-ARCH-CODE-014`  | AI    | P2/MEDIUM   | Navigation تدریجی به graphهای feature تقسیم شود؛ full split پیش‌شرط Manifest نیست          | navigation characterization/deep-link tests قبل و بعد یکسان           |
| [x]   | `P02-CORE-CODE-015`  | AI    | P1/MEDIUM   | dependency inversionهای navigation/profile/admin به‌صورت Taskهای کوچک                      | architecture test مانع import معکوس جدید شود                          |
| [x]   | `P02-CORE-CODE-015A` | AI    | P1/MEDIUM   | ایجاد اسکریپت تست معماری در گریدل برای جلوگیری از وابستگی مستقیم فیچرها                    | fail شدن بیلد در صورت وجود وابستگی غیرمجاز                            |
| [x] | `P02-CORE-CODE-015B` | AI    | P1/MEDIUM   | حل Dependency Inversion‌های ماژول‌های Profile و Admin                                      | رفع کامل وابستگی‌های متقاطع فیچرها و سبز شدن تست معماری               |
| [x] | `P02-CI-OPS-016`     | BOTH  | P1/MEDIUM   | release artifact workflow از debug build جدا شود                                           | artifact دارای version/checksum/SBOM و retention                      |
| [x]   | `P02-QA-MANUAL-017`  | BOTH  | P0/MEDIUM   | smoke کامل رفتار قبل/بعد Foundation                                                        | auth/home/product/cart/payment-return روی fixture                     |
| [x]   | `P02-CORE-GATE-018`  | HUMAN | P0/HIGH     | Gate حداقل Foundation برای ورود به Manifest/WordPress                                      | کنترل‌های باقی‌مانده به P09-QA-GATE-018 منتقل شده‌اند                |

### Gate فاز ۲

- بازبینی ۲۶ دسامبر ۲۰۲۶: پس از اصلاح خطای راه‌اندازی JUnit و اجرای دوبارهٔ مجموعه‌های JVM، Android، مرورگری و WordPress، بند `P02-T02` در راهنمای دستی دوباره پاس شد. فایل‌های Skiko در اجرای عادی تست مرورگری به‌صورت خودکار در Gradle آماده شدند. [شواهد اجرای خودکار](evidence/P02-T02-SKIKO-20261226/summary.md)

- Gate decision جاری: `PASS` — ۲۷ دسامبر ۲۰۲۶. کنترل معماری در build و PR الزامی شد، قفل LF فایل‌های Plugin Check در checkout ویندوز بازآزمایی شد و PR #45 با ۳۶/۳۶ کنترل سبز بسته شد. [شواهد بازتأیید](evidence/P02-CORE-GATE-018/summary-20261227.md)
- Gate decision تاریخی: `PASS` — ۲۱ دسامبر ۲۰۲۶ (تأیید نهایی پس از تکمیل `P02-CI-CODE-011`، `P02-CI-OPS-016`، مقایسهٔ واقعی دو build `9ab5ff85` و `ae512a38` در `P02-QA-MANUAL-017`، تمرین ارتقا/بازیابی `f71a2aa2` و `fa64fe20` و نصب و فعال‌سازی کامل بستهٔ واقعی `f71a2aa2` روی کپی تازهٔ snapshot `1.0.3` همراه با اجرای REST، صفحات مدیریت و `wp carmilla export-overlay` در `P02-CORE-GATE-018`). شواهد در `docs/evidence/P02-CORE-GATE-018/summary.md` و `docs/evidence/P02-CORE-GATE-018/old_plugin_activation_report.json`.
---

<a id="criteria-03"></a>

## ۱۰. فاز ۳ — دو Backend Profile و Feature Manifest انتها‌به‌انتها

### هدف

فقط `WORDPRESS` و `SPRING` در build باقی بمانند؛ برند/tenant/vertical از flavor جدا و قابلیت مؤثر در UI، route، use-case و backend enforce شود.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P03-MANIFEST-ADR-001` | BOTH | P0/HIGH | schema نهایی `FeatureManifest v1`، dependency و fail-closed rules freeze شود | JSON Schema + examples F0–F4 + backward policy |
| [x] | `P03-ARCH-CODE-002` | AI | P0/MEDIUM | ماژول `core:config/capabilities` ساخته شود | designSystem دیگر مالک backend config نباشد |
| [x] | `P03-ARCH-CODE-003` | AI | P0/HIGH | `BackendProfile`, `BrandingConfig`, `BuildIdentity`, `FeatureManifest` جدا شوند | unit tests serialization/validation |
| [x] | `P03-ARCH-CODE-004` | AI | P0/HIGH | `BackendProfile` immutable با apiRoot/assetRoot/allowedAuthHosts | remote manifest نتواند origin/auth host را عوض کند |
| [x] | `P03-ARCH-CODE-005` | AI | P0/HIGH | `EndpointResolver` و `AssetUrlResolver` تزریق و global/fallbackها حذف شوند | mapperها `PlatformConfig.baseUrl` نخوانند؛ path relative |
| [x] | `P03-SECURITY-CODE-006` | BOTH | P0/HIGH | token/cache namespace بر اساس backend+tenant+origin | تغییر tenant logout و purge cache خصوصی ایجاد کند |
| [x] | `P03-MANIFEST-CODE-007` | AI | P0/HIGH | feature catalog و dependency resolver پیاده شود | parent خاموش child را خاموش؛ cycle/unknown schema رد |
| [x] | `P03-MANIFEST-CODE-008` | AI | P0/HIGH | compiled feature ceiling و platform policy اضافه شود | Clinic/Psych/Admin/Payment خارج ceiling روشن نشوند |
| [x] | `P03-WPPLUGIN-CODE-009` | BOTH | P0/HIGH | endpoint canonical `client-manifest` در WordPress | ETag/version/minClient؛ بدون secret؛ disabled feature واقعی |
| [x] | `P03-WPPLUGIN-CODE-010` | BOTH | P0/HIGH | پنل toggle و dependency validation در wp-admin | invalid combination ذخیره نشود؛ audit ثبت |
| [x] | `P03-MANIFEST-CODE-011` | AI | P0/HIGH | bootstrap state و source precedence: فایل generated/local قابل ویرایش برای هر app، سپس manifest معتبر tenant؛ قبل از NavHost و با last-known-good محدود | چهار boolean اصلی بدون تغییر source پراکنده قابل تنظیم؛ invalid/remote-over-ceiling fail-closed؛ retry/error UX |
| [x] | `P03-MANIFEST-CODE-012` | AI | P0/HIGH | shadow mode و telemetry اختلاف flag قدیم/جدید | ابتدا رفتار عوض نشود؛ اختلاف‌ها redacted |
| [x] | `P03-MANIFEST-CODE-013` | AI | P0/HIGH | central route/deep-link guard | لینک مستقیم feature خاموش safe error/home |
| [x] | `P03-MANIFEST-CODE-014` | AI | P0/HIGH | use-case/repository/background guard | feature خاموش network call نداشته باشد |
| [x] | `P03-WPPLUGIN-SEC-015` | BOTH | P0/HIGH | backend endpoint enforcement بر همان policy | پنهان‌سازی UI تنها کنترل نباشد؛ `FEATURE_DISABLED` استاندارد |
| [x] | `P03-WPTHEME-CODE-016` | AI | P0/MEDIUM | Theme visibility از manifest/plugin config واحد | Theme Mod موازی منبع حقیقت نباشد |
| [x] | `P03-ANDROID-CODE-017` | BOTH | P0/HIGH | dimension backend فقط `wordpress/spring`؛ tenant config جدا | دو profile build؛ شش brand flavor حذف مرحله‌ای |
| [x] | `P03-MIGRATION-DATA-018` | BOTH | P0/HIGH | mapping flavor/package/token legacy و one-time migration | هر package منتشرشده upgrade؛ ID/signing/versionCode حفظ |
| [x] | `P03-QA-AUTO-019` | AI | P0/HIGH | matrix tests برای F0/F1/F2/F3/F4 و دو profile fixture | UI/route/network/backend expectations |
| [x] | `P03-QA-MANUAL-020` | HUMAN | P0/HIGH | toggle واقعی بدون rebuild در WordPress/PWA/client internal | خاموش/روشن، stale/invalid، deep link و process restart |
| [x] | `P03-QA-REVIEW-023` | AI | P0/HIGH | تطبیق شواهد تاریخی Manifest و ثبت مبنای QA جایگزین | گزارش ادعا/شاهد/وضعیت واقعی/کارت جبرانی کامل؛ DONE گذشته بدون بازنویسی؛ عدم استفاده از آن به‌عنوان مجوز Gate جدید. |
| [x] | `P03-MANIFEST-OPS-021` | BOTH | P1/MEDIUM | aliasهای legacy با deprecation/telemetry نگه داشته شوند | یک client cycle؛ حذف در Task جدا |
| [x] | `P03-ARCH-CODE-024` | BOTH | P0/HIGH | مدل نسخه‌دار ProductBuildSpec مستقل از برند | serialization roundtrip؛ برند یکسان با هر دو backend؛ tenant واقعی اجباری در release؛ SKU نامعتبر/feature ناشناخته و تغییر origin از remote رد شود. |
| [x] | `P03-ARCH-CODE-024A` | BOTH | P0/HIGH | تولید deterministic تنظیمات و سقف قابلیت کلاینت | دو اجرای ورودی یکسان خروجی یکسان؛ دو SKU سقف متفاوت؛ secret در output صفر؛ بسته فاقد قابلیت با remote روشن نشود. |
| [x] | `P03-ARCH-CODE-024B` | BOTH | P0/HIGH | تزریق BuildSpec صریح در bootstrap همه targetها | نام برند دلخواه روی هر دو profile درست؛ تغییر tenant logout/cache purge؛ entrypointهای فعلی و packageهای منتشرشده حفظ شوند. |
| [x] | `P03-ARCH-ADR-026` | BOTH | P0/HIGH | قرارداد trusted برای BackendProfile و WordPress host mode | `WORDPRESS/SPRING` از `Theme-only/Plugin-only/co-install` جداست؛ query/branding/remote origin یا mode را عوض نمی‌کند؛ manifest/endpoint canonical و isolation tenant مشخص است. |
| [x] | `P03-MANIFEST-CODE-025` | BOTH | P0/HIGH | ذخیره وضعیت مؤثر واکنشی و خروج کنترل‌شده از shadow | تغییر remote معتبر store جاری را تغییر دهد؛ stale/invalid fail-closed؛ replay revision رد؛ هیچ افزایش بالاتر از ceiling. |
| [x] | `P03-MANIFEST-CODE-025A` | BOTH | P0/HIGH | اتصال منو و route/deep link به وضعیت مؤثر | toggle منو و deep link را بدون rebuild هم‌زمان ببندد؛ restart و back stack مسیر ممنوع باز نکنند. |
| [x] | `P03-MANIFEST-CODE-025B` | BOTH | P0/HIGH | اعمال guard عملیاتی فروشگاه | با transport شمارنده واقعی در DI، feature خاموش صفر request ایجاد کند؛ روشن مجاز request درست؛ auth/ownership با toggle دور زده نشود. |
| [x] | `P03-MANIFEST-CODE-025C` | BOTH | P0/HIGH | اعمال guard عملیاتی آموزش | با transport شمارنده واقعی در DI، feature خاموش صفر request ایجاد کند؛ روشن مجاز request درست؛ auth/ownership با toggle دور زده نشود. |
| [x] | `P03-MANIFEST-CODE-025D` | BOTH | P0/HIGH | اعمال guard عملیاتی کلینیک/نوبت | با transport شمارنده واقعی در DI، feature خاموش صفر request ایجاد کند؛ روشن مجاز request درست؛ auth/ownership با toggle دور زده نشود. |
| [x] | `P03-MANIFEST-CODE-025E` | BOTH | P0/HIGH | اعمال guard عملیاتی تست روان‌شناسی | با transport شمارنده واقعی در DI، feature خاموش صفر request ایجاد کند؛ روشن مجاز request درست؛ auth/ownership با toggle دور زده نشود. |
| [x] | `P03-QA-AUTO-026` | BOTH | P0/HIGH | آزمون wiring واقعی Manifest و دو پروفایل | روشن/خاموش، tenant switch، manifest stale و سقف خرید شبیه‌سازی‌شده با شمار request بررسی؛ صرف lambda fake به‌عنوان تست DI پذیرفته نیست. |
| [x] | `P03-QA-MANUAL-027` | HUMAN | P0/HIGH | QA انسانی جایگزین Manifest پس از اتصال runtime | کجا: wp-admin تنظیم قابلیت و app staging. چگونه: روشن/خاموش، refresh بدون rebuild، لینک مستقیم و قطع درخواست manifest. موفقیت: UI/route/network/API همسو؛ tester و build و نتیجه هر گام ثبت؛ تا تأیید انسان AWAITING_MANUAL_QA. |
| [x] | `P03-MANIFEST-GATE-022` | HUMAN | P0/HIGH | Gate Manifest | دو build profile، zero bypass و migration pass |

### Gate فاز ۳

- [x] فقط دو Backend Profile در dimension مربوط وجود دارد.
- [x] customer identity و branding flavor جدید نمی‌سازند.
- [x] manifest schema/version/dependency/fail-closed تست شده است. الزام امضا در نصب WordPress به فعال‌سازی امضای سمت سرور وابسته است.
- [x] feature خاموش در UI، route، deep link، background و API قابل استفاده نیست.
- [x] authorization همچنان server-side است.
- [x] نگاشت و جداسازی دادهٔ بسته‌های قبلی تأیید شد. مالک تأیید کرد شش شناسهٔ موجود صرفاً internal/debug بوده‌اند. موجودی نهایی package/signing/store در P11 ثبت می‌شود.
- [x] shadow rollout و rollback revision طبق معیارهای P03 پشتیبانی می‌شوند و بازپخش revision قدیمی و ابطال‌شده آزموده شده است.
- Gate decision جاری: `PASS` — ۲۷ دسامبر ۲۰۲۶، پس از بازگشایی ۲۶ دسامبر. WordPress زنده ۳۰/۳۰ و KMP wiring پنج از پنج. Spring در این گیت در محدودهٔ fixture قرارداد است. [شواهد](evidence/P03-MANIFEST-GATE-022/summary-20261227.md)


---

<a id="criteria-04"></a>

## ۱۱. فاز ۴ — پوسته و افزونه مستقل، فروش قابلیت‌ها و سازگاری نصب هم‌زمان

### هدف

دو artifact مستقل و قابل فروش ساخته شوند که یک هسته versioned مشترک را بسته‌بندی می‌کنند:

```text
Theme ZIP = Shared Core + SKU Modules + Full Theme UI + Optional App Builder Host + Woo integration
Plugin ZIP = Shared Core + SKU Modules + Any-Theme Public UI/Admin/API + Optional App Builder Host
```

Theme بدون Bridge تمام featureهای موجود پروژه را مطابق Feature Manifest ارائه می‌دهد. Bridge نیز بدون Carmilla Theme روی قالب ثالث، داده و featureهای سایت را به Android/PWA/Web/iOS/Desktop متصل می‌کند. پرداخت‌های provider-specific، پیام‌رسانی، import و hardening پلتفرم‌ها در فازهای تخصصی بعدی ادامه دارند، اما contract و extension point آن‌ها در این فاز تثبیت می‌شود.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P04-WPPLUGIN-ADR-001` | BOTH | P0/HIGH | قرارداد دو محصول مستقل، ownership داده و کانال انتشار freeze شود | Theme بدون Bridge؛ Bridge بدون Theme؛ داده site-owned |
| [x] | `P04-PRODUCT-ADR-038` | BOTH | P0/HIGH | قرارداد تفصیلی محصولات و نگاشت مالکیت جدید | هیچ entity بی‌مالک یا دو مسیر canonical نماند؛ Theme-only/Plugin-only/both و App Builder دو میزبان صریح؛ مشخصات نیازمند تحقیق با owner و کارت بعدی تعیین شود. |
| [x] | `P04-WPPLUGIN-ADR-002` | BOTH | P0/HIGH | قرارداد هسته مشترک، دو میزبان و انتخاب نسخه سازگار | سند تصمیم و نمودار bootstrap نشان دهند هر ZIP بدون محصول دیگر کار می‌کند و نصب هم‌زمان یک هسته سازگار دارد؛ مالکیت داده سایت و مجوز خرید از انتخاب میزبان جدا باشند. |
| [x] | `P04-ENTITLEMENT-DATA-039` | BOTH | P0/HIGH | کاتالوگ قابلیت و SKU با تفکیک حق خرید و toggle | شناسه‌های قدیمی alias معتبر؛ بسته Base بدون vertical؛ بسته Booking بدون الزام Psych؛ حق builder/platform جدا؛ offline/grace/revoke/upgrade/site transfer صریح. |
| [x] | `P04-WPPLUGIN-CODE-003` | AI | P0/HIGH | نسخه schema و runner مهاجرت مشترک و قابل ادامه | نصب تمیز، ادامه پس از شکست مصنوعی و اجرای مجدد از هر میزبان به یک schema یکسان برسد؛ در co-install مهاجرت دوباره انجام نشود. |
| [x] | `P04-WPPLUGIN-CODE-004` | BOTH | P0/HIGH | bootstrap اولیه و بسته‌بندی هسته در هر دو ZIP | Theme-only و Plugin-only بدون محصول دیگر boot شوند؛ co-install نسخه یکسان collision یا duplicate boot نداشته باشد؛ هیچ companion plugin نصب نشود. |
| [x] | `P04-WPTHEME-CODE-005` | AI | P0/HIGH | اتصال میزبان پوسته به هسته داخلی بدون Bridge | پوسته به‌تنهایی UI پایه و خدمات منتقل‌شده kernel را اجرا کند و templateها از قرارداد host استفاده کنند؛ انتقال همه verticalها در این کارت انجام نشود. |
| [x] | `P04-WPPLUGIN-CODE-006` | AI | P0/HIGH | resolver مشترک قابلیت، پیش‌نیاز و آمادگی انتشار | دو میزبان از یک resolver استفاده کنند؛ نبود WooCommerce فقط فروشگاه وابسته را محدود کند و نبود میزبان Carmilla دیگر پیش‌نیاز محسوب نشود؛ UI-only پایه قابل اجرا بماند. |
| [x] | `P04-ENTITLEMENT-CODE-040` | BOTH | P0/HIGH | resolver مجوز معتبر و قابلیت مؤثر در هسته | unsigned/tampered/wrong-site مجوز ندهد؛ POST مستقیم feature خریدنشده رد؛ co-install بدون دو برابرشدن حق یا quota؛ نبود Woo فقط commerce وابسته را ببندد. |
| [x] | `P04-WPPLUGIN-CODE-007` | BOTH | P0/HIGH | اتصال میزبان افزونه به هسته روی قالب‌های دیگر | Plugin-only یک kernel سالم و API/پیشخوان پایه دارد؛ renderer عمومی در کارت 045 و مسیرهای هر vertical در کارت همان دامنه تکمیل می‌شوند. |
| [x] | `P04-WPPLUGIN-CODE-008` | BOTH | P0/HIGH | قرارداد و adapter رسمی WooCommerce در هسته مشترک | قرارداد CRUD/Store API و مسئولیت cart با Woo روشن باشد؛ SQL مستقیم سفارش ممنوع و fixture در HPOS روشن/خاموش روی دو میزبان نتیجه یکسان بدهد. |
| [x] | `P04-WPPLUGIN-CODE-009` | BOTH | P0/HIGH | مرز REST مشترک WordPress برای هر دو میزبان | کلاینت KMP با endpoint مشترک و همان DTO به هر نصب متصل شود؛ fixture موفق/خطا/مجوز و سقف pagination یکسان،namespace و aliasهای موجود محفوظ باشند. |
| [x] | `P04-WPPLUGIN-CODE-010` | BOTH | P0/HIGH | registry نقش‌ها و مجوز عملیات در هسته مشترک | مجوز نقش کاربر،حق خرید سایت و روشن‌بودن قابلیت سه کنترل مستقل باشند؛ خرید feature به کاربر عادی اختیار مدیریت یا مشاهده داده خصوصی ندهد. |
| [x] | `P04-WPPLUGIN-CODE-011` | AI | P0/MEDIUM | راه‌اندازی و preflight مستقل هر محصول طبق SKU | پوسته پایه بدون Bridge/Woo راه‌اندازی شود؛ افزونه روی قالب دیگر پیش‌بررسی خودش را داشته باشد و خطاها راه رفع مشخص و diagnostics بدون secret بدهند. |
| [x] | `P04-WPPLUGIN-CODE-012` | BOTH | P0/HIGH | چرخه فعال‌سازی دو میزبان و پاک‌سازی صریح داده سایت | خاموشی فیچر یا میزبان داده را حذف نکند؛ با میزبان سازگار و مجاز دیگر خدمات ادامه یابند،و با خاموشی آخرین میزبان اجرای خدمات متوقف اما داده محفوظ بماند. |
| [x] | `P04-WPPLUGIN-CODE-013` | BOTH | P0/HIGH | زیرساخت مشترک export،erase و retention بدون وابستگی میزبان | یک fixture کاربر از هر میزبان export/erase مجاز شود؛ نصب هم‌زمان hook را دوباره اجرا نکند و خاموشی feature حق عملیات نگهداری مجاز را از بین نبرد. |
| [x] | `P04-WPPLUGIN-CODE-014` | AI | P1/MEDIUM | API تنظیمات مشترک سایت با کنترل دسترسی و audit | تغییر از هر ورودی میزبان یک وضعیت سایت بدهد؛ درخواست غیرمجاز،CSRF،option ناشناخته یا نوشتن مجوز خرید از settings رد شود؛ پنل toggle در 041 است. |
| [x] | `P04-ENTITLEMENT-CODE-041` | BOTH | P0/HIGH | پنل مشترک قابلیت‌های خریداری‌شده در هر دو میزبان | Theme بدون Bridge و Plugin با قالب دیگر save/read یکسان؛ non-admin/CSRF رد؛ وابستگی نامعتبر ذخیره نشود؛ خاموشی داده را حذف نکند. |
| [x] | `P04-WPPLUGIN-CODE-015` | BOTH | P0/HIGH | سازگاری Woo HPOS و Cart/Checkout Blocks در دو محصول | fixture سفارش در HPOS روشن/خاموش و classic/blocks checkout با Woo فعال یک نتیجه بدهد؛ co-install hook پرداخت/سفارش تکراری نداشته باشد. |
| [x] | `P04-WPTHEME-CODE-016` | AI | P1/MEDIUM | template hierarchy، RTL/LTR، light/dark و responsive تثبیت | 360/390/600/840/1024/1440 visual evidence |
| [x] | `P04-WPTHEME-CODE-017` | BOTH | P1/MEDIUM | accessibility فرم/checkout/menu/account | keyboard، focus، label، contrast، zoom 200% |
| [x] | `P04-WPTHEME-CODE-025` | AI | P0/MEDIUM | template hierarchy برگه و Elementor Canvas/Full Width اصلاح شود | matrix layout؛ `the_content`؛ Bridge اثری بر render ندارد |
| [x] | `P04-WPPLUGIN-CODE-018` | AI | P1/LOW | ترجمه و escaping مرزهای مشترک و میزبان‌های مستقل | ZIP پوسته و افزونه مستقل فارسی/انگلیسی را درست بارگذاری کنند؛ co-install ترجمه تکراری/گم‌شده و output escape نشده در مرزهای این کارت نداشته باشد. |
| [x] | `P04-WPPLUGIN-CODE-045` | BOTH | P0/HIGH | زیرساخت نمایش عمومی افزونه روی قالب ثالث | بدون Carmilla Theme صفحه نمونه از روی ZIP plugin رندر شود؛ سبک قالب ثالث خراب نشود؛ یک route/صفحه و permission درست. |
| [x] | `P04-WORDPRESS-CODE-026` | BOTH | P0/HIGH | انتقال نوشته، برگه و رسانه به هسته مشترک | fixture نوشته/برگه/رسانه از مدیریت و frontend هر میزبان و API مشترک پاسخ یکسان داشته باشد؛ permission،اعتبارسنجی رسانه و عدم ثبت تکراری اثبات شود. |
| [x] | `P04-WORDPRESS-CODE-026A` | BOTH | P0/HIGH | انتقال کاتالوگ و محصول به adapter مشترک Woo | شناسه محصول ثابت؛ list/detail در Theme-only/Plugin-only/both همسان؛ بدون Woo پیام پیش‌نیاز و بدون fatal. |
| [x] | `P04-WORDPRESS-CODE-026B` | BOTH | P0/HIGH | انتقال سبد و سفارش به مسیر مشترک Woo | سبد و سفارش synthetic شناسه/مبلغ یکسان؛ HPOS CRUD؛ یک write/callback؛ capability خاموش مسیر جدید را ببندد. |
| [x] | `P04-WORDPRESS-CODE-027` | BOTH | P0/HIGH | انتقال کاتالوگ دوره و محتوای درس به هسته مشترک | دوره و ساختار درس با شناسه ثابت در Theme-only و Plugin-only نمایش/مدیریت شوند؛ محتوای محافظت‌شده بدون مجوز آموزشی قبلی افشا نشود؛ ثبت‌نام/پیشرفت و آزمون جدا بمانند. |
| [x] | `P04-WORDPRESS-CODE-027A` | BOTH | P0/HIGH | انتقال ثبت‌نام و پیشرفت آموزش با view مشترک | سه mode یک نتیجه؛ شناسه و progress حفظ؛ نمایش plugin روی قالب ثالث؛ دسترسی private بدون enrollment مجاز باز نشود. |
| [x] | `P04-WORDPRESS-CODE-027B` | BOTH | P0/HIGH | انتقال آزمون آموزشی و گواهی موجود | fixture نسخه موجود قبل/بعد برابر؛ attempt تکراری کنترل؛ Theme و Plugin مسیر نمایش و مدیریت یکسان؛ توسعه engine جدید به P13. |
| [x] | `P04-WORDPRESS-CODE-028` | BOTH | P0/HIGH | انتقال معرفی متخصص و زمان‌های قابل ارائه به هسته مشترک | صفحه معرفی متخصص و زمان‌های قابل ارائه و پنل مدیریت آن در دو محصول مستقل پاسخ یکسان بدهند؛ خرید معرفی/نوبت نیازمند خرید تست یا پرونده بالینی نباشد. |
| [x] | `P04-WORDPRESS-CODE-028A` | BOTH | P0/HIGH | انتقال مسیر ثبت و مشاهده نوبت موجود | Theme-only ثبت synthetic بدون افزونه؛ Plugin-only فرم قابل استفاده؛ co-install یک نوبت؛ ID/ownership حفظ؛ readiness تولید پس از P14. |
| [x] | `P04-WORDPRESS-CODE-029` | BOTH | P0/HIGH | انتقال تعریف،اجرای تست و نتیجه خصوصی PsychTest | fixture امتیازدهی و مالکیت پاسخ/نتیجه در Theme-only و Plugin-only برابر باشد؛ PsychTest مستقل از بسته صرفاً نوبت و بدون تغییر تفسیر بالینی فروخته شود. |
| [x] | `P04-WORDPRESS-CODE-029A` | BOTH | P0/HIGH | انتقال پشتیبانی و تیکت با نمایش دو میزبان | فقط مالک/نقش مجاز thread را ببیند؛ سه mode CRUD برابر؛ فایل خصوصی در قالب ثالث افشا نشود. |
| [x] | `P04-WORDPRESS-CODE-029B` | BOTH | P0/HIGH | انتقال تعاملات محتوا و محصول | before/after fixture برابر؛ یک review/write؛ nonce/ownership و استایل scoped در دو میزبان. |
| [x] | `P04-WPTHEME-CODE-030` | BOTH | P0/HIGH | یکپارچه‌سازی UI و مدیریت آماده‌شده پوسته مستقل | capabilityهای حاضر،مجاز و آماده فاز چهار در UI و مدیریت پوسته بدون Bridge کار کنند؛ شکاف یک vertical به کارت همان دامنه ارجاع شود و Gate P13/P14 ادعا نشود. |
| [x] | `P04-WPPLUGIN-CODE-031` | BOTH | P0/HIGH | یکپارچه‌سازی frontend و مدیریت آماده افزونه روی قالب ثالث | روی قالب پیش‌فرض،Storefront و یک قالب ثالث آزموده‌شده،مسیر عمومی و مدیریت قابلیت‌های آماده مستقل باشد؛ اتصال Android/PWA فقط smoke قرارداد و نه Gate انتشار کلاینت باشد. |
| [x] | `P04-WORDPRESS-DATA-042` | BOTH | P0/HIGH | پذیرش داده موجود و جابه‌جایی میزبان بدون حذف | Theme→both→Plugin و برعکس بدون تغییر ID/count/checksum داده؛ توقف migration recovery؛ خاموشی آخرین میزبان داده را حفظ کند. |
| [x] | `P04-WORDPRESS-CODE-032` | BOTH | P0/HIGH | arbitration نصب هم‌زمان و compatibility matrix kernel پیاده شود | route/CPT/hook/migration تکراری صفر |
| [x] | `P04-WPPLUGIN-CODE-033` | BOTH | P0/HIGH | قرارداد مشترک اتصال سایت و pairing اپ‌ساز برای دو میزبان | هر میزبان مستقل با runner مصنوعی pair شود؛ اتصال سایت دیگر،token نامعتبر/replay و تغییر origin غیرمجاز رد شوند؛ هیچ خروجی واقعی یا UI کامل اپ‌ساز ادعا نشود. |
| [x] | `P04-WORDPRESS-CODE-033A` | BOTH | P0/HIGH | چرخه درخواست ساخت مشترک با runner آزمایشی | دو پنل برای یک key فقط یک job؛ cross-site و لینک منقضی رد؛ no shell/no signing key در WP؛ mock معادل artifact واقعی اعلام نشود. |
| [x] | `P04-WPTHEME-CODE-046` | BOTH | P0/HIGH | پنل اپ‌ساز مستقل در پوسته | با Bridge نصب‌نشده همه مراحل fake runner از پنل پوسته طی شود؛ admin مجاز؛ هدف نخریده/آماده‌نشده build نشود. |
| [x] | `P04-WPPLUGIN-CODE-047` | BOTH | P0/HIGH | پنل اپ‌ساز مستقل افزونه روی قالب دیگر | قالب پیش‌فرض+Plugin بدون Carmilla Theme، request تا دریافت metadata؛ هر دو نصب بدون job/quota تکراری؛ خطا قابل اقدام. |
| [x] | `P04-STOREFRONT-CODE-049` | BOTH | P0/HIGH | پیاده‌سازی قرارداد طراحی فروشگاه در Theme مستقل | catalog/detail/cart و loading/empty/error/feature-off در RTL/mobile/desktop از token و layout مشترک استفاده کنند؛ KMP در WordPress embed نشود. |
| [x] | `P04-FEATURE-CODE-050` | BOTH | P0/HIGH | چرخه دو لایه feature در Theme و Plugin | ceiling immutable هنگام ساخت + toggle مدیر همان host؛ registry مشترک route/API/admin/job را هم‌زمان enforce کند؛ Theme و Plugin وابسته به هم نباشند. |
| [x] | `P04-WORDPRESS-CODE-051` | BOTH | P0/HIGH | adapter و قرارداد canonical WordPress برای کلاینت Kotlin | Theme-only/Plugin-only/co-install manifest و REST هم‌معنا بدهند؛ sync/write یکتا،origin trusted و namespace cache/token tenant-isolated باشد. |
| [x] | `P04-CI-CODE-043` | BOTH | P0/HIGH | سازنده ZIP بر اساس SKU و فهرست قابلیت‌ها | Base و تک‌قابلیت و ترکیبی واقعاً محتوای متفاوت معتبر؛ ماژول پولی بسته‌نشده قابل load نباشد؛ install ZIP تمیز؛ دو build ورودی برابر قابل بازتولید. |
| [x] | `P04-ENTITLEMENT-CODE-044` | BOTH | P0/HIGH | ارتقای خرید و به‌روزرسانی سازگار هر SKU | Base→Booking داده/هویت حفظ؛ downgrade/revoke مطابق قرارداد و بدون purge؛ package غلط/مجوز سایت دیگر رد؛ update co-install به یک kernel سازگار. |
| [x] | `P04-CI-CODE-019` | AI | P0/HIGH | CI بسته‌های مستقل با ورودی مانیفست و بررسی محتوای ZIP | برای هر دو نوع ZIP: Base،تک‌فیچر و ترکیبی و ۱۶ ترکیب چهار بیلدر اعتبارسنجی محتوایی شوند؛ smoke نصب نماینده‌ها. WPCS/PHP/security failها بسته شوند؛ findings Theme Check درباره plugin territory طبق کانال فروش ثبت شوند، PASS جعلی برای WordPress.org ممنوع. |
| [x] | `P04-QA-AUTO-048` | BOTH | P0/HIGH | آزمون منفی مجوز، بسته و تغییر میزبان از ZIP | خریدنشده/tampered/wrong-site/خاموش بسته؛ purchased-enabled هر دو host کار کند؛ upgrade/offline grace و عدم دو job/داده آزمایش شود. |
| [x] | `P04-QA-AUTO-020` | AI | P0/HIGH | رگرسیون مستقل و هم‌زمان دو میزبان با SKU واقعی | فیچر true دارای کد/UI/API و قابل استفاده؛ false دارای هیچ module/resource/registration اختصاصی نیست. حذف یک میزبان داده را حفظ کند؛ فقط یک write/cron/build ثبت شود. |
| [x] | `P04-QA-MANUAL-021` | HUMAN | P0/HIGH | UAT پوسته تنها برای قابلیت‌ها و پنل بیلدر بسته‌شده | کجا: پوسته و پنل قابلیت‌ها/اپ‌ساز. چگونه: نوبت synthetic ثبت کن؛ قابلیت مجاز را خاموش/روشن؛ target نخریده را امتحان کن. موفقیت: ثبت مستقل،حفظ داده،نبود ماژول انتخاب‌نشده و رد target غیرمجاز؛ تأیید انسانی لازم. |
| [x] | `P04-WPPLUGIN-MANUAL-034` | HUMAN | P0/HIGH | UAT افزونه مستقل با صفحات واقعی روی قالب ثالث | کجا: سایت و wp-admin افزونه. چگونه: course/booking مجاز را طبق SKU از UI عمومی تا ثبت/مشاهده طی کن؛ یکی را خاموش کن و API مستقیم بزن. موفقیت: ظاهر قالب سالم،عملیات مجاز کامل،غیرمجاز بسته؛ mock build با artifact واقعی اشتباه نشود. |
| [x] | `P04-WORDPRESS-MANUAL-035` | HUMAN | P0/HIGH | UAT دو محصول با مانیفست‌ها و نسخه‌های متفاوت | کجا: پنل هر دو میزبان و داده قبل/بعد. چگونه: Theme Booking + Plugin Academy نصب؛ toggle و جابه‌جایی میزبان؛ دو درخواست build با key یکسان. موفقیت: داده/ID حفظ،یک job/write،مجوز سایت دیگر رد و mismatch قابل اقدام. |
| [x] | `P04-QA-MANUAL-022` | HUMAN | P1/MEDIUM | بازبینی نمایش قابلیت‌های بسته‌شده و وضعیت‌های خطا | کجا: صفحات عمومی و تنظیمات دو محصول. چگونه: keyboard/zoom و فعال‌سازی فیچر مجاز/غیرمجاز. موفقیت: وضعیت قابل فهم،بدون دکمه اجرایی ماژول حذف‌شده،focus و پیام خطای درست؛ screenshot و تأیید انسان. |
| [x] | `P04-WPPLUGIN-DOC-023` | AI | P1/MEDIUM | مستند دو ZIP، مانیفست ساخت، تنظیمات و اتصال کلاینت | دو مثال خروجی با inventory تطبیق کنند؛ اتصال app به API از خرید builder جدا؛ چهار target مستقل؛ runner آزمایشی و Gate تجاری جدا توضیح داده شوند. |
| [x] | `P04-WPTHEME-GATE-036` | HUMAN | P0/HIGH | Gate زیرساخت پوسته مستقل و بسته‌های انتخابی | شاهد ZIP/checksum و UAT همان SKU؛ builder panel مستقل با fake runner فقط قرارداد P04 را پاس می‌کند؛ فروش هدف واقعی محتاج Gate P12/P16/P17 و فروش دامنه محتاج Gate تخصصی مربوط است. |
| [x] | `P04-WPPLUGIN-GATE-024` | HUMAN | P0/HIGH | Gate زیرساخت افزونه مستقل و نمایش روی قالب ثالث | قالب پیش‌فرض و ثالث آزموده‌شده،هیچ Carmilla Theme لازم نیست؛ SKU و toggle معتبر؛ Gate خدمات آینده و امضای artifact موبایل در این Gate ادعا نشود. |
| [x] | `P04-WORDPRESS-GATE-037` | HUMAN | P0/HIGH | Gate سازگاری دو ZIP مستقل و نصب هم‌زمان | هر سه mode،دو ترتیب نصب/upgrade و SKU متفاوت با شواهد؛ بدون duplicate/data loss؛ حفظ خدمات API مستقل از روشن‌بودن builder؛ این Gate پایان همه قابلیت‌ها و پلتفرم‌ها نیست. |

### قرارداد تکمیلی فاز ۴

- نمایش پوسته و افزونه از یک kernel است؛ افزونه علاوه بر API، صفحه/فرم عمومی قابل استفاده روی قالب دیگر دارد.
- دامنه‌های انتقالی در کارت‌های 026A/B،027A/B،028A،029A/B تفکیک شده‌اند؛ کارت‌های030/031 تنها integration نهایی‌اند.
- کاتالوگ039، resolver040، تنظیمات041، migration042، بسته043 و update044 باید entitlement و داده را همسو کنند.
- اپ‌ساز هر دو میزبان در این فاز با fake runner و برچسب آزمایشی؛ فروش ساخت واقعی تا Gate P12/P16/P17 مجاز نیست.

### پوشش Elementor در فاز ۴

این کارت‌ها در صف پس از فاز ۱۰ آمده‌اند. [آزمون ویجت‌ها](evidence/AUDIT-P04-WIDGETS/summary.md) با نسخهٔ Free انجام شد. گیت کامل به Pro و بازآزمایی خطای ویرایشگر نیاز دارد.

| بررسی | کارت | موضوع | وضعیت و شواهد |
|---|---|---|---|
| [x] | `P04-ELEMENTOR-DISC-001` | کشف و ماتریس پوشش | [DONE](evidence/P04-ELEMENTOR-DISC-001/summary.md) |
| [x] | `P04-ELEMENTOR-ADR-002` | قرارداد معماری و همگام‌سازی | [DONE](evidence/P04-ELEMENTOR-ADR-002/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-003` | adapter مستقل | [DONE](evidence/P04-ELEMENTOR-CODE-003/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-004` | مکان‌های هدر و فوتر | [DONE](evidence/P04-ELEMENTOR-CODE-004/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-005` | منوهای وردپرس | [DONE](evidence/P04-ELEMENTOR-CODE-005/summary.md) |
| [ ] | `P04-ELEMENTOR-CODE-006` | مگامنو | [BLOCKED](evidence/P04-ELEMENTOR-CODE-006/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-007` | ویجت‌های پایه سایت | [DONE](evidence/P04-ELEMENTOR-CODE-007/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-008` | ویجت‌های فروشگاه | [DONE](evidence/P04-ELEMENTOR-CODE-008/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-009` | ویجت‌های آموزش | [DONE](evidence/P04-ELEMENTOR-CODE-009/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-010` | ویجت‌های رزرو | [DONE](evidence/P04-ELEMENTOR-CODE-010/summary.md) |
| [x] | `P04-ELEMENTOR-CODE-011` | انتشار و مصرف همگام‌سازی | [DONE](evidence/P04-ELEMENTOR-CODE-011/summary.md) |
| [ ] | `P04-ELEMENTOR-QA-012` | گیت آزمون Elementor | [BLOCKED](evidence/P04-ELEMENTOR-QA-012/summary.md) |

### Gate فاز ۴

- [x] Theme بدون Bridge و Bridge بدون Carmilla Theme کامل و قابل نصب‌اند.
- [x] Shared Core تنها source منطق دامنه/REST/CPT/schema است و داخل هر دو ZIP بسته‌بندی می‌شود.
- [x] نصب هم‌زمان فقط یک kernel سازگار boot می‌کند؛ duplicate route/CPT/hook/migration صفر است.
- [x] تمام featureهای موجود پروژه در capability matrix هر دو artifact وضعیت و parity اثبات‌شده دارند.
- [x] تغییر Theme یا deactivate کردن Bridge داده را حذف نمی‌کند.
- [x] App Builder در WordPress فقط control plane است و build native را روی هاست اجرا نمی‌کند.
- [x] clean install و upgrade/rollback موفق‌اند.
- [x] Woo HPOS و Checkout Blocks پاس‌اند.
- [x] privacy/export/erase/uninstall policy تست شده است.
- [x] Theme-only،Bridge-only و co-install خودکار و دستی سبزند.
- [x] ZIPهای مستقل RC versioned،reproducible و checksumدارند.
- [x] قرارداد طراحی فروشگاه، چرخهٔ دو لایهٔ قابلیت و API canonical در سه mode پیش از Gate اثبات شده‌اند؛ P12 فقط artifact واقعی ساخته‌شده را دوباره می‌پذیرد.
- Gate decision: `PASS (2026-12-14 — Product Owner + Agent Verifier, HEAD 9516e425)`

---

<a id="criteria-05"></a>

## ۱۲. فاز ۵ — Payment Platform، زرین‌پال، BNPL و بانک مستقیم

### هدف

پرداخت provider-agnostic، idempotent و قابل reconciliation شود. WooCommerce مرجع Order و کلاینت فقط hosted checkout و authoritative status را مصرف کند.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P05-PAYMENT-ADR-001` | BOTH | P0/HIGH | قرارداد پرداخت مشترک دو میزبان و ماتریس قابلیت provider | جدول owner و API برای هر عملیات؛ مجوز دامنه و capability provider جدا؛ merchant secret در UI و کلاینت صفر. |
| [x] | `P05-PAYMENT-CODE-002` | BOTH | P0/HIGH | Payment Core مشترک Theme و Plugin با مسیر نوشتن واحد | IRR/IRT با integer minor unit، تبدیل/گردکردن و transition tests؛ همان contract در سه حالت میزبان؛ duplicate اثر مالی صفر. |
| [x] | `P05-PAYMENT-DATA-003` | BOTH | P0/HIGH | جدول‌ها، unique key و migration پرداخت | idempotency/reference unique؛ rollback/forward fix |
| [x] | `P05-PAYMENT-CODE-004` | BOTH | P0/HIGH | Woo gateway base با HPOS/Blocks و capability-driven UI | روش unsupported مخفی/disabled |
| [x] | `P05-PAYMENT-CODE-005` | BOTH | P0/HIGH | checkout session endpoint با cart recalculation | client amount trusted نباشد؛ duplicate request همان intent |
| [x] | `P05-PAYMENT-CODE-006` | BOTH | P0/HIGH | hosted redirect + opaque HTTPS result session | WebView/direct card entry/merchant key در app صفر |
| [x] | `P05-PAYMENT-CODE-007` | BOTH | P0/HIGH | callback recorder و server-to-server verify | callback عمومی trusted نباشد؛ state nonce/expiry/HMAC |
| [x] | `P05-PAYMENT-CODE-008` | BOTH | P0/HIGH | idempotency و lock برای callback/refund/deliver | duplicate/out-of-order/crash recovery |
| [x] | `P05-PAYMENT-CODE-009` | BOTH | P0/HIGH | outbox fulfillment و entitlement grant/revoke | crash بین verify و grant داده را گم نکند |
| [x] | `P05-PAYMENT-CODE-010` | BOTH | P0/HIGH | `ZarinPalProvider` بر اساس مستند جاری | request/startPay/verify/inquiry؛ amount/currency match |
| [x] | `P05-PAYMENT-CODE-011` | BOTH | P0/HIGH | refund/reverse/manual-review workflow زرین‌پال | capability حساب واقعی تأیید؛ unsupported fail-safe |
| [x] | `P05-PAYMENT-OPS-012` | BOTH | P0/HIGH | retry و reconciliation نزدیک‌زمان/روزانه | pending recovery؛ mismatch queue؛ no silent loss |
| [x] | `P05-PAYMENT-OPS-013` | BOTH | P1/HIGH | settlement ledger/dashboard/CSV fallback | gross/fee/reserve/net/date جدا |
| [x] | `P05-PAYMENT-CODE-014` | BOTH | P1/HIGH | `DigiPayProvider` با OAuth/ticket/verify/deliver/refund | sandbox + providerId/amount/type match |
| [ ] | `P05-PAYMENT-MANUAL-015` | HUMAN/EXTERNAL | P1/HIGH | قرارداد زمان deliver/settlement هر SKU دیجی‌پی تأیید شود | سند پذیرنده؛ مقدار hardcode نشود |
| [x] | `P05-PAYMENT-DISC-016` | HUMAN/EXTERNAL | P1/HIGH | merchant docs رسمی اسنپ‌پی دریافت و archive شود | sandbox/signature/refund/deliver/SLA؛ سایت خارجی هم‌نام رد |
| [x] | `P05-PAYMENT-CODE-017` | BOTH | P1/HIGH | `SnappPayProvider` فقط پس از Task 016 | تا قبل از contractProfile verified، provider disabled |
| [x] | `P05-PAYMENT-ADR-018` | HUMAN/EXTERNAL | P2/HIGH | PSP مستقیم اول و شرایط terminal مشتری انتخاب شود | SEP/PEC یا PSP دیگر بر مبنای قرارداد جاری |
| [x] | `P05-PAYMENT-CODE-019` | BOTH | P2/HIGH | adapter PSP منتخب | token/redirect/callback/verify/settle/refund contract tests |
| [x] | `P05-PAYMENT-CODE-020` | BOTH | P0/HIGH | Product/Platform Payment Policy Router | physical/live/digital/mixed basket rules |
| [x] | `P05-QA-AUTO-021` | AI | P0/HIGH | رگرسیون پرداخت در دو بسته مستقل و نصب هم‌زمان | گزارش ماتریس سه میزبان؛ duplicate callback/debit صفر؛ خاموشی فروش جدید مانع رسیدگی مجاز به سفارش قبلی نشود. |
| [x] | `P05-QA-MANUAL-022` | HUMAN | P0/HIGH | QA دستی checkout و بازپرداخت هر میزبان مستقل | در checkout هر میزبان سفارش synthetic بساز، موفق/ناموفق/بازگشت/تکرار را اجرا کن؛ مبلغ و state نهایی فقط با verify سرور معتبر باشند. |
| [x] | `P05-SECURITY-SEC-023` | BOTH | P0/HIGH | review مستقل payment threat/replay/secret/log | Sev0/Sev1 صفر؛ merchant key client-side صفر ([گزارش و شواهد](evidence/P05-SECURITY-SEC-023/summary.md)) |
| [x] | `P05-PAYMENT-GATE-024` | HUMAN | P0/HIGH | Gate هسته پرداخت و زرین‌پال برای هر دو محصول | PASS فقط با مبلغ، verify، reconciliation، refund و rollback سبز؛ نام provider تأییدنشده در ادعای فروش SKU نیاید ([گزارش گیت](evidence/P05-PAYMENT-GATE-024/summary.md)). |
| [ ] | `P05-PAYMENT-GATE-025` | HUMAN/EXTERNAL | P1/HIGH | Gate مستقل DigiPay | contract+sandbox+callback/deliver/refund/settlement/kill-switch |
| [ ] | `P05-PAYMENT-GATE-026` | HUMAN/EXTERNAL | P1/HIGH | Gate مستقل SnappPay | merchant docs+sandbox+callback/deliver/refund/settlement/kill-switch |
| [ ] | `P05-PAYMENT-GATE-027` | HUMAN/EXTERNAL | P2/HIGH | Gate مستقل PSP مستقیم منتخب | terminal contract+sandbox/callback/verify/refund/settlement/kill-switch |

### Provider Gate مستقل

هر provider فقط وقتی در listing و UI production نمایش داده می‌شود که:

- [ ] contract/sandbox آن معتبر است.
- [ ] create/verify/query/cancel/refund/deliver موردنیاز تست شده است.
- [ ] callback/replay/idempotency pass است.
- [ ] settlement/fee/reserve policy مستند است.
- [ ] credential متعلق به همان tenant است.
- [ ] manual E2E tester/date/evidence دارد.
- [ ] kill switch و health status دارد.

Taskهای `P05-PAYMENT-GATE-025` تا `027` اگر provider هنوز انتخاب/قرارداد نشده است
`DEFERRED` می‌مانند و Gate Core را مسدود نمی‌کنند؛ اما Feature،UI و ادعای بازاریابی
همان provider باید خاموش بماند.

وجود Task blocked اسنپ‌پی مانع GA زرین‌پال نمی‌شود، اما ادعای «پشتیبانی اسنپ‌پی» تا Pass شدن Gate آن ممنوع است.

### Gate فاز ۵

- [x] payment success فقط پس از verify server-side است.
- [x] duplicate callback/write/refund صفر است.
- [x] Order، Payment و Entitlement state جدا و هماهنگ‌اند.
- [x] reconciliation mismatch قابل مشاهده و actionable است.
- [x] ZarinPal sandbox و recovery pass است.
- [x] هر BNPL advertised Gate مستقل دارد.
- [x] Android/PWA هیچ merchant secret ندارد.
- Gate decision: `PASS` (هسته پرداخت و زرین‌پال در سه حالت `theme`/`plugin`/`co-install` — [گزارش گیت](evidence/P05-PAYMENT-GATE-024/summary.md)؛ providerهای DigiPay، SnappPay و SEP تا Pass شدن Gateهای مستقل `025`–`027` غیرفعال/`DEFERRED` می‌مانند)

---

<a id="criteria-06"></a>

## ۱۳. فاز ۶ — SMS، Email، Generic HTTP و Secret Management

### هدف

هر سایت API key/URL/SMTP را در خدمات امن Shared Core سمت سرور تنظیم کند؛ خروجی template،مرورگر و app هیچ secretی دریافت نکنند. Theme Host نیز backend داخلی دارد و مستقل از Plugin کار می‌کند.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P06-MESSAGE-ADR-001` | BOTH | P0/HIGH | قرارداد پیام‌رسانی در Shared Core هر دو محصول | یک قرارداد provider/queue/audit در سه حالت میزبان؛ گیرنده و secret در payload کلاینت، قالب HTML و log افشا نشوند ([ADR-008](architecture/adr/ADR-008-SHARED-MESSAGING.md)، [شواهد](evidence/P06-MESSAGE-ADR-001/summary.md)). |
| [x] | `P06-MESSAGE-DATA-002` | BOTH | P0/HIGH | تنظیمات امن پیام‌رسانی با مالکیت سایت و مجوز قابلیت | دو پنل یک وضعیت داشته باشند؛ capability/nonce/sanitize و redaction؛ خاموشی یا تعویض میزبان credential و داده را حذف نکند ([شواهد](evidence/P06-MESSAGE-DATA-002/summary.md)). |
| [x] | `P06-MESSAGE-CODE-003` | BOTH | P0/HIGH | پنل `Carmilla → Integrations` با capability اختصاصی | SMS/Email/Templates/Health/Test tabs ([شواهد](evidence/P06-MESSAGE-CODE-003/summary.md)) |
| [x] | `P06-MESSAGE-CODE-004` | AI | P0/MEDIUM | `wp_mail` adapter پیش‌فرض | با SMTP plugin متداول کار کند ([شواهد](evidence/P06-MESSAGE-CODE-004/summary.md)) |
| [x] | `P06-MESSAGE-CODE-005` | BOTH | P0/HIGH | Generic SMS HTTP adapter با method/auth/header/body mapping | API key masked؛ success code/message ID configurable ([شواهد](evidence/P06-MESSAGE-CODE-005/summary.md)) |
| [x] | `P06-MESSAGE-CODE-006` | BOTH | P1/HIGH | Generic Email REST/SMTP configuration | TLS/port/from/credential validation ([شواهد](evidence/P06-MESSAGE-CODE-006/summary.md)) |
| [x] | `P06-SECURITY-CODE-007` | BOTH | P0/HIGH | secret encryption/masking/rotation؛ key خارج DB | REST/export/backup عمومی secret ندارد ([شواهد](evidence/P06-SECURITY-CODE-007/summary.md)) |
| [x] | `P06-SECURITY-SEC-008` | BOTH | P0/HIGH | SSRF defense برای URL دلخواه | HTTPS؛ private/loopback/metadata/redirect ناامن رد ([شواهد](evidence/P06-SECURITY-SEC-008/summary.md)) |
| [x] | `P06-MESSAGE-CODE-009` | AI | P0/MEDIUM | template engine با variable allowlist و RTL preview | eval/PHP template صفر؛ HTML sanitised ([شواهد](evidence/P06-MESSAGE-CODE-009/summary.md)) |
| [x] | `P06-MESSAGE-CODE-010` | BOTH | P0/HIGH | OTP flow به ProviderResult واقعی متصل شود | `sent=true` فقط پس از queue/provider acceptance ([شواهد](evidence/P06-MESSAGE-CODE-010/summary.md)) |
| [x] | `P06-MESSAGE-CODE-011` | BOTH | P1/HIGH | Action Scheduler queue، retry، dedupe و fallback | non-retryable retry نشود؛ duplicate کنترل ([شواهد](evidence/P06-MESSAGE-CODE-011/summary.md)) |
| [x] | `P06-MESSAGE-CODE-012` | AI | P1/MEDIUM | redacted health/delivery log و test connection | فقط Admin+Nonce+Capability؛ audit ([شواهد](evidence/P06-MESSAGE-CODE-012/summary.md)) |
| [x] | `P06-QA-AUTO-013` | AI | P0/HIGH | تست provider، queue و خاموشی قابلیت در سه حالت میزبان | یک ارسال برای event تکراری؛ job غیرمجاز/قابلیت خاموش رد شود؛ secret و PII در report صفر ([گزارش](evidence/P06-QA-AUTO-013/summary.md)). |
| [x] | `P06-QA-MANUAL-014` | HUMAN | P0/HIGH | QA تنظیمات و ارسال آزمایشی از هر محصول مستقل | پیام آزمایشی فقط یک‌بار به مقصد sandbox برسد؛ خطای actionable و secret مخفی؛ non-admin نتواند تنظیمات را بخواند یا عوض کند ([شواهد](evidence/P06-QA-MANUAL-014/summary.md)). |
| [x] | `P06-MESSAGE-DOC-015` | AI | P1/LOW | راهنمای تنظیم، rotation، troubleshooting و disclosure | vendor-neutral؛ داده ارسالی روشن |
| [x] | `P06-MESSAGE-GATE-016` | HUMAN | P0/HIGH | Gate پیام‌رسانی مستقل Theme و Plugin | دو ZIP بدون محصول Carmilla دیگر تنظیم و ارسال کنند؛ محدودیت provider و هزینه بیرونی هر SKU مستند باشد. |

### Gate فاز ۶

این فهرست برای بازآزمایی یا پذیرش محیط و بیلد مربوط است. دامنه و نتیجهٔ ثبت‌شدهٔ گیت در تصمیم پایین آمده است.

- [ ] صاحب سایت credential خودش را بدون تغییر کد وارد می‌کند.
- [x] config ناقص Feature وابسته را فعال نمی‌کند.
- [ ] secret در app/REST/log/export دیده نمی‌شود.
- [x] URL دلخواه SSRF controls دارد.
- [ ] templateها PII/PHI نامجاز ارسال نمی‌کنند.
- [x] OTP و retry/dedupe تست شده‌اند.
- Gate decision: `PASS` — ۲۰ دسامبر ۲۰۲۶ در Theme-only، Plugin-only و co-install. ۱۵ چک Docker و ۶ سناریوی فرم زندهٔ WordPress پاس شدند. تماس واقعی با سرویس‌دهندهٔ پولی در sandbox رهگیری شد. [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md)

---

<a id="criteria-07"></a>

## ۱۴. فاز ۷ — Seed Pack، Import/Export و Customer Migration

### هدف

داده دمو بر اساس toggleها به‌شکل idempotent ساخته و داده مجاز سایت برای مشتری مشخص، نسخه‌دار و امن منتقل شود.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P07-SEED-ADR-001` | BOTH | P0/HIGH | قرارداد Seed Pack با Shared Core و SKU مستقل | جدول pack→feature→schema→SKU؛ absent/unlicensed feature وارد نشود؛ حالت خاموش داده قبلی را پاک نکند. |
| [x] | `P07-SEED-CODE-002` | BOTH | P0/HIGH | انتقال importer به Shared Core داخل هر دو ZIP | اجرای دوباره import duplicate نسازد؛ تعویض میزبان با حفظ شناسه و checksum، continuation یک عملیات را حفظ کند. |
| [x] | `P07-SEED-DATA-003` | BOTH | P0/HIGH | `seed_runs` و `seed_objects` registry/migration | site/pack/entity unique؛ multisite decision |
| [x] | `P07-SEED-CODE-004` | AI | P0/HIGH | dry-run با create/update/skip/conflict count | preview با نتیجه واقعی برابر |
| [x] | `P07-SEED-CODE-005` | BOTH | P0/HIGH | upsert با stable key/hash و حفظ تغییر مشتری | اجرای دوم duplicate صفر |
| [x] | `P07-SEED-CODE-006` | BOTH | P0/HIGH | cursor/journal/lock و resume | قطع در ۳۰٪ → نتیجه برابر اجرای کامل |
| [x] | `P07-SEED-CODE-007` | BOTH | P0/HIGH | rollback فقط object ساخته‌شده و تغییرنکرده | داده مشتری حذف نشود |
| [x] | `P07-SEED-CODE-008` | BOTH | P0/HIGH | feature snapshot/dependency-aware import | feature خاموش صفر entity/page/route وابسته |
| [x] | `P07-SEED-CODE-009` | BOTH | P0/HIGH | media allowlist/MIME/size/hash/license/sideload | hotlink و asset بی‌مجوز صفر |
| [x] | `P07-SEED-DATA-010` | BOTH | P1/MEDIUM | `base-fa-v1`: home/about/contact/privacy/terms، menu، حداقل ۶ post و محتوای عمومی | synthetic، attribution، RTL و empty-state fixtures |
| [x] | `P07-SEED-DATA-011` | BOTH | P1/MEDIUM | `shop-fa-v1`: حداقل ۴ category و ۱۲ product شامل simple/variable/physical/digital/out-of-stock + coupon | قیمت sale معتبر؛ Woo CRUD؛ feature dependency |
| [x] | `P07-SEED-DATA-012` | BOTH | P1/MEDIUM | `academy-fa-v1`: حداقل ۲ رایگان/۲ پولی، section/lesson/quiz/certificate | محتوای دارای مجوز؛ entitlement fixture |
| [x] | `P07-SEED-DATA-013` | BOTH | P1/HIGH | `clinic-public-fa-v1`: متخصص/خدمت/slot کاملاً synthetic | patient/appointment واقعی صفر |
| [x] | `P07-SEED-DATA-014` | BOTH | P1/HIGH | `psych-synthetic-fa-v1`: نمونه غیرتشخیصی و بدون copyright نامعلوم | disclaimer؛ پاسخ/نتیجه واقعی صفر |
| [x] | `P07-SEED-DATA-015` | AI | P1/MEDIUM | `all-fa-v1` composition، نه duplicate copy | dependency resolver packها را یک‌بار اعمال کند |
| [x] | `P07-MIGRATION-ADR-016` | BOTH | P0/HIGH | Demo Import و Customer Migration به دو workflow جدا | scope/consent/retention روشن |
| [x] | `P07-MIGRATION-DATA-017` | BOTH | P0/HIGH | export NDJSON + media manifest + checksums | PHP/serialized object نامطمئن اجرا نشود |
| [x] | `P07-MIGRATION-CODE-018` | BOTH | P0/HIGH | mapping `(sourceSiteUuid, sourceObjectId)` و two-pass relations | import دوم update، نه duplicate |
| [x] | `P07-MIGRATION-CODE-019` | BOTH | P0/HIGH | delta import و URL/domain/media rewrite | count/hash/relation و مقصد URL صحیح |
| [x] | `P07-MIGRATION-DATA-020` | BOTH | P0/HIGH | Base Pack و Customer Overlay نسخه مستقل | core update customization را overwrite نکند |
| [x] | `P07-MIGRATION-SEC-021` | BOTH | P0/HIGH | AEAD encryption، signature/checksum، expiry/customer binding | key خارج bundle؛ tamper/expired/wrong customer رد |
| [x] | `P07-MIGRATION-SEC-022` | BOTH | P0/HIGH | denylist users/orders/payments/secrets/health data پیش‌فرض | export inspection و privacy test |
| [x] | `P07-QA-AUTO-023` | AI | P0/HIGH | تست Seed و Migration با ماتریس میزبان و SKU | dry-run/upsert/resume/rollback و data counts/hash؛ عدم ورود قابلیت غیرمجاز و عدم حذف داده در خاموشی یا تغییر میزبان. |
| [x] | `P07-QA-MANUAL-024` | HUMAN | P0/HIGH | staging migration کامل + delta + rollback | UAT، backup، acceptance window |
| [x] | `P07-SEED-DOC-025` | AI | P1/LOW | راهنمای pack authoring، license و migration runbook | مثال معتبر و troubleshooting |
| [x] | `P07-SEED-GATE-026` | HUMAN | P0/HIGH | Gate A: Seed/Import Core برای base+shop و PWA | feature-aware،repeat/resume/rollback و safety pass |
| [x] | `P07-MIGRATION-GATE-027` | HUMAN | P0/HIGH | Gate B: Customer Migration Service | consent/export/delta/encryption/UAT و economics pass |

Dependency دقیق این فاز:

- Gate A به Taskهای `001` تا `011`، بخش `core-seed` از `023` و مستند مرتبط `025` وابسته است.
- packهای `012` تا `015` به‌ترتیب در Gateهای LMS/Clinic/Psych مصرف می‌شوند.
- Gate B به Taskهای `016` تا `024`، بخش `customer-migration` از `023` و کنترل‌های تجاری همان مشتری وابسته است.
- Priority `P0` در lane مهاجرت به معنی P0 **هنگام فروش آن سرویس** است، نه blocker برای PWA.

### Gate A فاز ۷ — Seed/Import Core؛ پیش‌شرط PWA

این فهرست برای بازآزمایی یا پذیرش محیط و بیلد مربوط است. دامنه و نتیجهٔ ثبت‌شدهٔ گیت در تصمیم پایین آمده است.

- [ ] هر pack با feature toggle مربوط هماهنگ است.
- [ ] برای عبور PWA فقط `base-fa-v1` و `shop-fa-v1` و importer core لازم‌اند.
- [ ] packهای Academy/Clinic/Psych تا Gate Add-on خود می‌توانند `DEFERRED` بمانند.
- [x] اجرای دوم duplicate صفر دارد.
- [x] قطع و resume نتیجه یکسان می‌دهد.
- [x] rollback دادهٔ خارج از محدودهٔ Seed را در سناریوی گیت حفظ کرد.
- [ ] pack عمومی secret/PII/PHI ندارد.
- Gate A decision: `PASS` — ۲۰ دسامبر ۲۰۲۶ برای Core و بسته‌های base/shop. گیت add-onها مستقل است. [شواهد](evidence/P07-SEED-GATE-026/summary.md)

### Gate B فاز ۷ — Customer Migration Service؛ مستقل از PWA

این فهرست برای بازآزمایی یا پذیرش محیط و بیلد مربوط است. دامنه و نتیجهٔ ثبت‌شدهٔ گیت در تصمیم پایین آمده است.

- [ ] migration مشتری scope/consent/encryption/audit دارد.
- [x] delta و URL rewrite تست شده است.
- [ ] backup/restore و UAT انسانی پاس است.
- [ ] کنترل‌های `CB-CUSTOMER-BIZ-018` تا `CB-CUSTOMER-BIZ-027` برای همان engagement تکمیل شده‌اند.
- [ ] این Gate فقط پیش‌شرط فروش/اجرای migration مشتری است، نه ساخت PWA.
- Gate B decision: `PASS` — ۲۰ دسامبر ۲۰۲۶ برای سناریوهای فنی مهاجرت در Docker با دادهٔ مصنوعی. رضایت، قرارداد و UAT هر مشتری در همان engagement ثبت می‌شود. بهینه‌سازی برای ۱۰هزار رکورد به بالا در شواهد پیگیری شده است. [شواهد](evidence/P07-MIGRATION-GATE-027/summary.md)

---

<a id="criteria-08"></a>

## ۱۵. فاز ۸ — Web و PWA مستقل با دو پروفایل داده

### هدف

Compose Web به PWA نصب‌پذیر و production-ready تبدیل شود؛ WordPress Theme سطح public/SEO و PWA سطح app در `/app/` یا origin کنترل‌شده باشد.

### پیش‌شرط

- Gate فازهای ۴ تا ۶ و فقط `Gate A` فاز ۷ Pass است؛ `Gate B` مهاجرت مشتری
  می‌تواند تا زمان فروش آن سرویس موازی بماند.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P08-PWA-ADR-001` | BOTH | P0/MEDIUM | معماری استقرار مستقل Web/PWA و دو backend | CORS/cookie/auth/cache/SEO boundary برای هر استقرار ثبت شود؛ آمادگی production اتصال Spring فقط با Gate P15 ادعا شود. |
| [x] | `P08-PWA-CODE-002` | BOTH | P0/MEDIUM | خروجی مستقل Web و PWA از source set و BuildSpec | clean production build در root/subdirectory؛ دو پروژه با backend متفاوت بدون source fork؛ asset و history route سالم. |
| [x] | `P08-PWA-CODE-003` | BOTH | P0/HIGH | پیکربندی trusted وب با backend، برند و SKU مستقل | دست‌کاری apiRoot/authHosts و feature خارج از ceiling رد شود؛ artifact WORDPRESS به Theme-only و Plugin-only و both وصل شود. |
| [x] | `P08-PWA-CODE-004` | AI | P0/MEDIUM | `manifest.webmanifest` با id/scope/start_url/name/icons | [Chrome و اندازه‌های واقعی](evidence/P08-PWA-CODE-004/summary.md) |
| [x] | `P08-PWA-CODE-005` | BOTH | P0/HIGH | service worker با cache namespace tenant+revision | سایت A/B cache مشترک ندارند |
| [x] | `P08-PWA-CODE-006` | BOTH | P0/HIGH | cache policy فقط app shell/public catalog/content | auth/order/payment/message/health cache صفر |
| [x] | `P08-PWA-CODE-007` | AI | P0/MEDIUM | offline fallback و network error UX | checkout/offline write وعده داده نشود |
| [x] | `P08-PWA-CODE-008` | BOTH | P0/HIGH | logout/private cache purge و session expiry | logout سپس offline داده خصوصی نشان ندهد |
| [x] | `P08-PWA-CODE-009` | BOTH | P0/HIGH | update lifecycle، prompt، skip-waiting policy و rollback | old/new contract mismatch loop صفر |
| [x] | `P08-PWA-SEC-010` | BOTH | P0/HIGH | CSP/HSTS/Referrer/Permissions Policy و origin binding | header scan؛ inline/eval policy روشن |
| [x] | `P08-PWA-CODE-011` | BOTH | P1/MEDIUM | Web Push/VAPID tenant-owned با consent | deny/revoke/deep link؛ payload حساس صفر |
| [x] | `P08-PWA-CODE-012` | AI | P1/MEDIUM | deep link/history/back/refresh/share target در scope | route داخلی refresh 404 نشود |
| [x] | `P08-OBSERVABILITY-CODE-013` | BOTH | P0/MEDIUM | event taxonomy مصوب و error/performance telemetry opt-in | staging event validation؛ PII redaction |
| [x] | `P08-PWA-PERF-014` | BOTH | P1/MEDIUM | performance budget برای startup/assets/API | شبکه کند و دستگاه ضعیف؛ regression threshold |
| [x] | `P08-QA-AUTO-015` | AI | P0/MEDIUM | [بازآزمایی مسیریابی برنامه](evidence/P08-QA-AUTO-015F/summary.md) در زیرکارت‌های `015A` تا `015F` صف | WordPress در سه حالت میزبان و Spring در سطح fixture قرارداد. [شواهد گیت و زنجیرهٔ زیرکارت‌ها](evidence/P08-PWA-GATE-019/summary.md) |
| [x] | `P08-QA-MANUAL-016` | HUMAN | P0/HIGH | Chrome Android، Edge/Chrome/Firefox و Safari iOS behavior | install/remove/update/offline/logout evidence |
| [x] | `P08-QA-MANUAL-017` | HUMAN | P1/MEDIUM | keyboard/screen reader/RTL/zoom 200% | golden pages و defect list |
| [x] | `P08-PWA-OPS-018` | BOTH | P0/HIGH | staging/production deploy، cache bust و rollback runbook | نسخه قبلی قابل بازگشت؛ smoke post-deploy |
| [x] | `P08-PWA-GATE-019` | HUMAN | P0/HIGH | Gate مستقل Web/PWA با محدوده backend تأییدشده | install/update/security/performance/accessibility سبز؛ خروجی مستقل قابل میزبانی؛ وضعیت هر backend در release matrix شفاف باشد. |

### Gate فاز ۸

این فهرست برای بازآزمایی یا پذیرش محیط و بیلد مربوط است. دامنه و نتیجهٔ ثبت‌شدهٔ گیت در تصمیم پایین آمده است.

- [x] نصب و اجرای RC وردپرس در محدودهٔ ماتریس ثبت‌شده بررسی شد.
- [ ] service worker update و rollback تست شده‌اند.
- [ ] هیچ داده حساس cache نمی‌شود.
- [ ] logout cache خصوصی را پاک می‌کند.
- [ ] `?api=` و origin دلخواه production وجود ندارد.
- [ ] offline fallback checkout را موفق کاذب نشان نمی‌دهد.
- [ ] telemetry با consent و redaction کار می‌کند.
- [ ] regression WordPress همچنان سبز است.
- Gate decision: `PASS` — تأیید مالک در ۲۰ دسامبر ۲۰۲۶ برای RC سه حالت WordPress. Spring عملیاتی به P15 و صفحه‌خوان واقعی و هدر reverse proxy به P10-022 و P10-024 منتقل شده‌اند. بیلد تازه در P10-023 بسته شده است. [شواهد گیت](evidence/P08-PWA-GATE-019/summary.md) · [شواهد بیلد](evidence/P10-PWA-BUILD-023/summary.md)

---

<a id="criteria-09"></a>

## ۱۶. فاز ۹ — Regression کامل، Observability و Closed Beta مرحله‌ای

### هدف

WordPress/Theme/PWA RC در محیط‌های واقعی ولی کنترل‌شده سنجیده شود. Beta ابزار پیدا‌کردن blocker است، نه جایگزین QA داخلی.

### Cohortها

```text
Internal Alpha
→ 3–5 Design Partners
→ 8–12 Expanded Closed Beta
→ اولین 20 مشتری پرداخت‌کننده به‌عنوان Limited GA cohort
```

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P09-QA-DOC-001` | BOTH | P0/MEDIUM | ماتریس رگرسیون محصول، SKU، میزبان و backend | هر قابلیت ادعاشده یک مسیر UI→API→data و حالت deny داشته باشد؛ Gateهای platform و provider به artifact/version مشخص متصل باشند. |
| [ ] | `P09-QA-AUTO-002` | AI | P0/HIGH | regression automation shop/auth/payment/toggle/import/PWA | CI report و trend؛ flaky test owner |
| [x] | `P09-QA-MANUAL-003` | HUMAN | P0/HIGH | clean install/upgrade/rollback روی WP/PHP/Woo matrix | minimum/current/mid + HPOS/Blocks |
| [x] | `P09-QA-MANUAL-004` | HUMAN | P0/HIGH | Functional suite کامل shop-only،شامل بازآزمایی smoke بنیاد P02 | ۱۰۰٪ critical؛ expected/actual/evidence؛ auth/home/product/cart/payment-return روی RC |
| [x] | `P09-QA-MANUAL-005` | HUMAN | P0/HIGH | UI/Visual/RTL/LTR/accessibility/browser suite | baseline approval؛ Sev0/1 صفر |
| [x] | `P09-QA-MANUAL-006` | HUMAN | P0/HIGH | resilience: offline/timeout/retry/duplicate/process death | write تکراری/data loss صفر |
| [x] | `P09-SECURITY-SEC-007` | BOTH | P0/HIGH | security review/pentest محدود surface public | auth/IDOR/XSS/CSRF/SSRF/payment/cache |
| [x] | `P09-OBSERVABILITY-CODE-008` | BOTH | P0/MEDIUM | dashboard activation/import/PWA/checkout/error/support | denominator و event definitions روشن |
| [x] | `P09-OBSERVABILITY-SEC-009` | BOTH | P0/HIGH | consent/data minimization و audit analytics payload | secret/payment/health/user text صفر |
| [x] | `P09-BUSINESS-BIZ-010` | HUMAN | P0/MEDIUM | design partner agreement، scope، feedback و data terms | ۳–۵ partner؛ health data ممنوع |
| [x] | `P09-BUSINESS-OPS-011` | HUMAN | P0/MEDIUM | onboarding تقویم‌دار، support channel و SLA pilot | هر هفته حداکثر ظرفیت مشخص |
| [x] | `P09-BUSINESS-BIZ-012` | BOTH | P0/MEDIUM | feedback taxonomy و triage Product/Bug/Compatibility/Docs | ticket به task قابل ردیابی تبدیل شود |
| [x] | `P09-QA-MANUAL-013` | HUMAN | P0/HIGH | UAT cohort ۳–۵ نفره با داده sanitised | sign-off هر partner؛ payment mismatch صفر |
| [x] | `P09-OBSERVABILITY-BIZ-014` | HUMAN | P1/MEDIUM | دو چرخه review هفتگی KPI/support/UX | decision log و backlog reprioritised |
| [x] | `P09-QA-MANUAL-015` | HUMAN | P0/HIGH | expanded beta فقط پس از Gate cohort اول | ۸–۱۲ مشتری؛ top blockerها رفع |
| [x] | `P09-BUSINESS-BIZ-016` | HUMAN | P1/MEDIUM | unit economics با support hours/refund واقعی بازبینی | contribution margin اولیه |
| [x] | `P09-QA-OPS-017` | BOTH | P0/HIGH | release drill، rollback، restore و incident simulation | owner/time/evidence؛ support bundle redacted |
| [x] | `P09-QA-GATE-018` | HUMAN | P0/HIGH | Gate رگرسیون نسخه با استقلال محصولات و بدهی QA | هیچ DONE تاریخی جای Evidence جدید را نگیرد؛ فقط ترکیب‌های تست‌شده مجاز به P10 باشند؛ P0 و شرط باز بدون تصمیم معتبر PASS نشوند. |

### معیار رفتن از ۳–۵ به ۸–۱۲

- [ ] حداقل دو هفته بدون Sev0/Sev1 تکرارشونده.
- [ ] هر نوع مشتری golden path را اجرا کرده است.
- [ ] backlog پشتیبانی داخل SLA است.
- [ ] payment mismatch صفر است.
- [ ] importer/upgrade/rollback روی سایت sanitised موفق است.
- [ ] top frictionهای بحرانی رفع شده‌اند.
- [ ] instrumentation و dashboard داده معتبر دارند.

### Gate فاز ۹

این فهرست برای بازآزمایی یا پذیرش محیط و بیلد مربوط است. دامنه و نتیجهٔ ثبت‌شدهٔ گیت در تصمیم پایین آمده است.

- [ ] Blocker/Critical باز صفر است.
- [ ] ۱۰۰٪ critical و حداقل ۹۵٪ major پاس‌اند.
- [ ] security review blocker ندارد.
- [ ] rollback/restore/incident drill انجام شده است.
- [ ] design partner UAT ثبت شده است.
- [ ] support capacity و economics قابل دفاع است.
- [ ] Theme/Plugin/PWA RC artifact freeze شده‌اند.
- Gate decision: `PASS` — تأیید مالک در ۲۰ دسامبر ۲۰۲۶ برای ترکیب‌های ارزیابی‌شده. cohort بیرونی طبق تصمیم مالک تعلیق شد. از سه پیگیری PWA در P10 بیلد تازه انجام شده و صفحه‌خوان و هدر CSP بازند. [شواهد](evidence/P09-QA-GATE-018/summary.md)

---

<a id="criteria-10"></a>

## ۱۷. فاز ۱۰ — انتشار محدود WordPress/PWA، Marketplace و Partner Pilot

### هدف

اولین SKUهای قابل پشتیبانی بدون انتظار برای Android/Spring/iOS/Desktop به بازار برسند.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [ ] | `P10-BUSINESS-BIZ-001` | HUMAN | P0/MEDIUM | marketplace اول با scoring قرارداد انتخاب شود | سهم/انحصار/تسویه/refund/support/audience |
| [ ] | `P10-BUSINESS-BIZ-002` | HUMAN | P0/MEDIUM | تعریف SKU مستقل Theme، Plugin و کلاینت با قابلیت قابل خرید | برای هر SKU محتوای ZIP/artifact، feature، تعداد سایت، target، مجوز، upgrade و پیش‌نیاز Woo/runner روشن باشد. |
| [ ] | `P10-BUSINESS-BIZ-003` | HUMAN | P0/MEDIUM | قیمت‌گذاری قابلیت، اپ‌ساز و هزینه تحویل هر SKU | margin و break-even برای base، تک‌قابلیت و bundle؛ خرید Builder مجوز خودکار دامنه یا همه platformها نسازد. |
| [x] | `P10-WPTHEME-DOC-004` | AI | P0/LOW | readme/changelog/license/attribution/screenshot | version و behavior یکسان |
| [x] | `P10-WPPLUGIN-DOC-005` | AI | P0/LOW | install/onboarding/provider/import/upgrade/troubleshooting docs | clean-room tester طبق doc موفق |
| [x] | `P10-BUSINESS-DOC-006` | BOTH | P0/MEDIUM | ماتریس عمومی قابلیت، مجوز و سازگاری هر محصول | قابلیت موجود/خریداری‌شده/فعال و target آماده build یا صرفاً آزمایشی تفکیک شوند؛ محصولی که Gate ندارد آماده فروش نامیده نشود. |
| [ ] | `P10-BUSINESS-DOC-007` | HUMAN | P1/MEDIUM | ویدئوی نصب، PWA و payment setup با داده demo | secret/domain واقعی دیده نشود |
| [ ] | `P10-BUSINESS-OPS-008` | BOTH | P0/MEDIUM | demo site و downloadable artifact بدون PII/secret | restore/reset و uptime owner |
| [ ] | `P10-CI-OPS-009` | BOTH | P0/HIGH | ساخت RC متناسب SKU با هویت و provenance مستقل | دو build همسان reproducible؛ artifact پایه کد قابلیت خارج از SKU نداشته باشد؛ update همان product/site را هدف بگیرد. |
| [ ] | `P10-BUSINESS-OPS-010` | HUMAN | P0/MEDIUM | support runbook، macro، escalation، SLA و refund triage | support drill با ticketهای نمونه |
| [ ] | `P10-BUSINESS-BIZ-011` | HUMAN/EXTERNAL | P0/HIGH | submission marketplace اول | preview قبل publish؛ قرارداد archive |
| [ ] | `P10-PROGRAM-OPS-012` | BOTH | P0/HIGH | انتشار محدود فقط ترکیب‌های محصول و SKU تأییدشده | release manifest شامل محصول، feature، backend، target و محدودیت باشد؛ آمادگی P04 fake Builder به‌عنوان build واقعی فروخته نشود. |
| [ ] | `P10-BUSINESS-BIZ-013` | HUMAN | P0/MEDIUM | limited launch ظرفیت‌محور | quota مشتری/هفته و stop switch |
| [ ] | `P10-OBSERVABILITY-BIZ-014` | HUMAN | P0/MEDIUM | چهار هفته review فروش/activation/refund/ticket/margin | گزارش channel-specific |
| [ ] | `P10-BUSINESS-EXPERIMENT-015` | HUMAN | P1/MEDIUM | یک pricing/landing experiment کنترل‌شده | یک متغیر، KPI و stop condition |
| [ ] | `P10-BUSINESS-BIZ-016` | HUMAN | P1/MEDIUM | shortlist ۳–۵ partner و یک compatibility pilot | RACI/contract draft/test kit |
| [ ] | `P10-BUSINESS-BIZ-017` | HUMAN/EXTERNAL | P1/MEDIUM | marketplace دوم فقط بعد از شرط‌های ورود | دو صف support capacity |
| [ ] | `P10-BUSINESS-GATE-018` | HUMAN | P0/HIGH | Gate فروش مستقل خانواده‌های محصول با feature boundary | صفحه فروش با inventory و مجوز واقعی artifact برابر؛ استقلال هر SKU تست‌شده؛ محصول آماده منتظر target نامرتبط نماند. |
| [ ] | `P10-PROGRAM-OPS-019` | BOTH | P0/HIGH | فقط پس از Pass شدن Task 018، نسخه مستقل `1.0.0` componentهای تأییدشده منتشر شود | stable tag/artifact/checksum/changelog/rollback و post-release smoke |
| [ ] | `P10-RELEASE-SEC-020` | BOTH | P0/HIGH | اعتبارسنجی سطح بیرونی Spring قبل از انتشار عمومی | [کارت پذیرش](tasks/P10-RELEASE-SEC-020.md) |
| [ ] | `P10-RELEASE-SEC-021` | BOTH | P0/HIGH | اعتبارسنجی HTTPS/TLS کلاینت | [کارت پذیرش](tasks/P10-RELEASE-SEC-021.md) |
| [x] | `P10-PWA-A11Y-022` | BOTH | P1/HIGH | تست فوکوس و صفحه‌خوان واقعی در PWA | [کارت QA](tasks/P10-PWA-A11Y-022.md) |
| [x] | `P10-PWA-BUILD-023` | AI | P2/MEDIUM | ساخت تازهٔ RC وب و smoke Playwright | [شواهد](evidence/P10-PWA-BUILD-023/summary.md) |
| [ ] | `P10-PWA-SEC-024` | BOTH | P2/MEDIUM | بررسی هدر CSP روی reverse proxy واقعی | [کارت QA](tasks/P10-PWA-SEC-024.md) |

> مستندات پوسته (`004`) تکمیل شده‌اند. [بازیابی محلی دمو](evidence/P10-BUSINESS-OPS-008/summary.md) موفق بود و بازنشانی زمان‌بندی‌شدهٔ محیط دمو باز است. تأیید قیمت (`003`) و ویدئو (`007`) همچنان بازند. شواهد تاریخی `012` و `019` برای تأیید عرضه به مشتری کافی نیستند. [مدرک تطبیق](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md)

### شرط ورود به Marketplace دوم

- [ ] حداقل چهار هفته ثبات.
- [ ] حدود ۲۰ activation پرداخت‌شده قابل سنجش یا شواهد معادل.
- [ ] blocker/critical صفر.
- [ ] refund و support hours داخل فرض قیمت.
- [ ] contribution margin مثبت.
- [ ] median first response داخل SLA.
- [ ] ظرفیت واقعی دو کانال وجود دارد.

### Gate فاز ۱۰

- [ ] تمامی مستندات پوشه `docs/business/` بازبینی و از حالت R&D به Operational تبدیل شده‌اند.
- [ ] Theme/Plugin/PWA هرکدام artifact/version مستقل دارند.
- [ ] listing با قابلیت واقعی هم‌خوان است.
- [ ] benchmark و قوانین جاری کانال طبق `CB-MARKET-BIZ-002/003` و `CB-CHANNEL-BIZ-009/010` evidence دارند.
- [ ] docs/demo/video/support آماده‌اند.
- [ ] limited launch با `0.9.x-rc.n` و rollback operational است.
- [ ] چهار هفته observation ثبت شده است.
- [ ] partner pilot فقط پس از `CB-PARTNER-BIZ-011` تا `CB-PARTNER-QA-016` و بدون اشتراک داده مشتری شروع شده است.
- [ ] نتیجه این Gate قبل از اجرای `P10-PROGRAM-OPS-019` ثبت می‌شود.
- Gate decision: `NOT_EVALUATED` — کارت `P10-BUSINESS-GATE-018` در `AWAITING_MANUAL_QA` و `P10-PROGRAM-OPS-019` در `BLOCKED` است. پس از تأیید گیت فروش و کنترل‌های امنیتی قابل‌اعمال، tag، آرتیفکت‌ها، checksum/SBOM و smoke همان نسخه باید قابل تطبیق باشند. [شواهد تطبیق](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md)

---

<a id="criteria-11"></a>

## ۱۸. فاز ۱۱ — Android مستقل با دو پروفایل و تحویل مدیریت‌شده

### هدف

Android برای WordPress با هویت و signing مشتری، پرداخت امن و تحویل تکرارپذیر عرضه شود. ابتدا service/operator-assisted، نه self-service عمومی.

### پیش‌شرط تکمیلی

- [x] Taskهای مؤخر Foundation یعنی `P02-CORE-CODE-004/005`،
  `P02-ARCH-CODE-013/014/015` در حد لازم برای release Android Done شده‌اند؛ این
  Taskها انتشار WordPress/PWA را مسدود نکرده‌اند، اما Gate Android را مسدود می‌کنند.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | `P11-ANDROID-DISC-001` | HUMAN | P0/HIGH | package/signing/store inventory فاز صفر نهایی شود | هیچ ID منتشرشده reset نشود |
| [x] | [`P11-ANDROID-CODE-002`](evidence/P11-ANDROID-CODE-002/summary.md) | AI | P0/HIGH | Android مستقل با دو BackendProfile و config تولیدشده | دو برند × دو profile بدون fork؛ tenant cache/token جدا؛ Spring fixture و backend production در گزارش تفکیک شوند. |
| [x] | [`P11-ANDROID-CODE-003`](evidence/P11-ANDROID-CODE-003/summary.md) | BOTH | P0/HIGH | name/icon/splash/color/applicationId/version از BuildIdentity | resource validation؛ collision صفر |
| [ ] | `P11-ANDROID-SEC-004` | BOTH | P0/HIGH | keystore/upload key policy، vault و access audit | key در repo/log/WordPress صفر |
| [x] | `P11-ANDROID-CODE-005` | AI | P0/MEDIUM | release build type، R8/shrink، baseline profile و mapping retention | signed AAB/APK install؛ crash symbol available |
| [ ] | `P11-ANDROID-CODE-006` | BOTH | P0/HIGH | verified App Links و opaque payment result | cold/warm/killed؛ server polling |
| [x] | [`P11-ANDROID-SEC-007`](evidence/P11-ANDROID-SEC-007/summary.md) | BOTH | P0/HIGH | secure token storage، backup policy و tenant switch purge | token migration/expiry/logout tests |
| [x] | [`P11-ANDROID-CODE-008`](evidence/P11-ANDROID-CODE-008/summary.md) | BOTH | P0/HIGH | hosted checkout integration با provider capability | direct card/merchant key/WebView صفر |
| [x] | [`P11-ANDROID-CODE-009`](evidence/P11-ANDROID-CODE-009/summary.md) | BOTH | P0/HIGH | Product/Play policy routing و mixed basket | physical/live/digital test matrix |
| [x] | [`P11-ANDROID-CODE-009B`](evidence/P11-ANDROID-CODE-009B/summary.md) | AI | P0/HIGH | نوع سطر سبد ووکامرس | HTTP و ماتریس کالا |
| [x] | [`P11-OBSERVABILITY-CODE-010`](evidence/P11-OBSERVABILITY-CODE-010/summary.md) | BOTH | P1/MEDIUM | crash/performance/product telemetry adapter؛ Firebase Analytics/Crashlytics/Performance فقط در صورت انتخاب | provider اختیاری؛ consent/Data Safety/redaction و event validation |
| [x] | [`P11-ANDROID-CODE-011A`](evidence/P11-ANDROID-CODE-011A/summary.md) | AI | P0/HIGH | درخواست حذف یا خروجی در وب | احراز هویت و تأیید ایمیل |
| [x] | [`P11-ANDROID-CODE-011`](evidence/P11-ANDROID-CODE-011/summary.md) | BOTH | P0/HIGH | account deletion داخل app و web URL | delete/export/retention workflow |
| [ ] | `P11-ANDROID-DOC-012` | HUMAN | P0/HIGH | Data Safety، privacy، support و store declarations | behavior واقعی با فرم‌ها برابر |
| [ ] | `P11-ANDROID-OPS-013` | BOTH | P0/HIGH | runbook ساخت مستقل Android و هویت artifact مشتری | artifact با applicationId/version/tenant/backend/SKU/template/checksum و signing reference؛ secret داخل WordPress، سورس یا log صفر. |
| [x] | [`P11-QA-AUTO-014`](evidence/P11-QA-AUTO-014/summary.md) | AI | P0/MEDIUM | unit/UI/deep-link/payment/process-death regression | release build test، نه فقط debug |
| [ ] | `P11-QA-MANUAL-015` | HUMAN | P0/HIGH | API 24، میانی، 36؛ small/normal/tablet/low-memory | install/upgrade/rotation/background/network |
| [ ] | `P11-QA-MANUAL-016` | HUMAN | P0/HIGH | RTL/font 200%/TalkBack/light/dark | golden flows evidence |
| [ ] | `P11-ANDROID-OPS-017` | HUMAN | P0/HIGH | آزمون داخلی Android با دو برند و hostهای مستقل | signing/update/app links/payment و feature-off pass؛ اعتبار آزمایش backend از نسخه و محیط آن قابل تشخیص باشد. |
| [ ] | `P11-ANDROID-BIZ-018` | HUMAN | P0/MEDIUM | beta ۳–۵ مشتری با حساب/هویت خودشان | support/build cost و UAT |
| [ ] | `P11-ANDROID-OPS-019` | HUMAN/EXTERNAL | P0/HIGH | closed/staged rollout در store هدف | policy همان store؛ rollback/stop |
| [ ] | `P11-OBSERVABILITY-BIZ-020` | HUMAN | P1/MEDIUM | crash-free/build success/checkout/support review | sample size همراه metric |
| [ ] | `P11-ANDROID-GATE-021` | HUMAN | P0/HIGH | Gate تجاری Android مستقل برای backend و SKU مشخص | نصب/ارتقا/پرداخت/امنیت/دسترسی‌پذیری سبز؛ WordPress به هر سه host mode وصل؛ دامنه فروش و وضعیت Spring صریح. |

### Gate فاز ۱۱

- [ ] ۱۹ build از ۲۰ build اخیر موفق و failureها طبقه‌بندی شده‌اند.
- [ ] حداقل دو customer identity بدون source fork ساخته شده‌اند.
- [ ] ۳–۵ مشتری beta UAT موفق دارند.
- [ ] signing/customer ownership و recovery مستند است.
- [ ] App Link/payment verification کامل است.
- [ ] crash تکرارشونده golden path صفر است.
- [ ] update و rollback template تست شده است.
- [ ] Data Safety/Privacy با telemetry واقعی هم‌خوان است.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-12"></a>

## ۱۹. فاز ۱۲ — اپ‌ساز قابل خرید از هر دو میزبان؛ خروجی واقعی Android و Web/PWA

### پیش‌شرط سخت

App Builder قبل از این موارد شروع نمی‌شود:

- [ ] API contract و Manifest schema پایدارند.
- [ ] Android release template Gate فاز ۱۱ را پاس کرده است.
- [ ] حداقل دو build مشتری متفاوت دستی end-to-end تحویل شده است.
- [ ] ۱۹/۲۰ build تکراری اخیر موفق‌اند.
- [ ] signing/secret/artifact policy تأیید شده است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | [`P12-BUILDER-ADR-001`](evidence/P12-BUILDER-ADR-001/summary.md) | BOTH | P0/HIGH | قرارداد Builder دو میزبان و ورودی مستقل پروژه | trust boundary و API نسخه‌دار؛ Gradle/Xcode/signing key در WordPress صفر؛ سرویس ساخت با backend داده Spring یک مفهوم فرض نشود. |
| [ ] | `P12-BUILDER-DATA-002` | BOTH | P0/HIGH | مدل پروژه، BuildJob و entitlement با منشأ محصول | site/project binding و provenance؛ idempotency/audit؛ نصب هم‌زمان یا ارسال JSON feature مجوز تازه ایجاد نکند. |
| [ ] | `P12-BUILDER-CODE-003` | BOTH | P0/HIGH | pairing مستقل هر WordPress host و احراز پروژه | SSRF/tenant binding/replay/expiry tests؛ نبود Bridge مانع Theme و نبود Carmilla Theme مانع Plugin نشود. |
| [ ] | `P12-BUILDER-CODE-004` | AI | P0/MEDIUM | wizard ساخت با target و قابلیت‌های واقعاً خریداری‌شده | preview BuildSpec و هزینه/اعتبار؛ وضعیت آزمایشی یا آماده ساخت صادقانه؛ iOS/Desktop تا runner و Gate مربوط آماده تحویل نشان داده نشوند. |
| [x] | [`P12-BUILDER-CODE-005`](evidence/P12-BUILDER-CODE-005/summary.md) | BOTH | P0/HIGH | queue/job state/retry/cancel/timeout | duplicate build idempotent؛ stuck recovery |
| [ ] | `P12-BUILDER-OPS-006` | BOTH | P0/HIGH | runner ایزوله با قرارداد target و toolchain ثابت | job A به secret/artifact B دسترسی ندارد؛ pinned toolchain و timeout؛ worker capability با target درخواست‌شده تطبیق داده شود. |
| [x] | [`P12-BUILDER-SEC-007`](evidence/P12-BUILDER-SEC-007/summary.md) | BOTH | P0/HIGH | vault/HSM policy برای signing و credential | plaintext DB/log صفر؛ rotation/access audit |
| [ ] | `P12-BUILDER-CODE-008` | AI | P0/HIGH | تولید config و منابع مشتری از BuildSpec بدون fork | BuildSpec یکسان artifact/config یکسان؛ درخواست feature خارج از بسته رد؛ برند backend را تغییر ندهد. |
| [ ] | `P12-BUILDER-CODE-020` | BOTH | P0/HIGH | runner واقعی Web و PWA از BuildSpec | ZIP وب واقعی با checksum؛ سرو روی origin تازه و زیرمسیر؛ نصب/update PWA؛ feature ceiling و tenant config خروجی صحیح. |
| [ ] | `P12-BUILDER-CODE-021` | BOTH | P0/HIGH | runner واقعی Android از template انتشار | خروجی امضاشده نصب/ارتقا؛ applicationId/نسخه/brand/ceiling درست؛ secret در WP/log/artifact نیست؛ failed build موفق گزارش نشود. |
| [x] | [`P12-BUILDER-OPS-009`](evidence/P12-BUILDER-OPS-009/summary.md) | BOTH | P0/HIGH | artifact storage، checksum، SBOM، expiry و malware policy | tamper/expired/unauthorized download رد |
| [x] | [`P12-BUILDER-CODE-010`](evidence/P12-BUILDER-CODE-010/summary.md) | AI | P0/MEDIUM | redacted live logs و standardized error categories | source/secret/PII در log صفر |
| [x] | [`P12-BUILDER-CODE-011`](evidence/P12-BUILDER-CODE-011/summary.md) | BOTH | P0/HIGH | secure customer delivery portal/one-time link | customer binding/expiry/audit |
| [ ] | `P12-BUILDER-CODE-012` | BOTH | P0/HIGH | ماتریس سازگاری template، kernel، backend و target | ناسازگاری قبل از enqueue fail شود؛ ماتریس Theme-only/Plugin-only/both و SPRING جدا؛ client release ceiling رعایت شود. |
| [x] | [`P12-BUILDER-OPS-013`](evidence/P12-BUILDER-OPS-013/summary.md) | BOTH | P0/HIGH | template update/canary/rollback و rebuild policy | previous template reproducible |
| [ ] | `P12-BUILDER-BIZ-014` | HUMAN | P1/MEDIUM | حقوق استفاده، اعتبار build و تمدید هر محصول | پایان اعتبار ساخت اپ تحویل‌شده یا داده سایت را خودکار حذف نکند؛ upgrade/transfer/refund و اثر هر حالت قابل پیش‌بینی باشد. |
| [x] | [`P12-BUILDER-OPS-015`](evidence/P12-BUILDER-OPS-015/summary.md) | BOTH | P0/HIGH | metrics/alert/cost/queue SLO و incident runbook | synthetic failed job alert |
| [ ] | `P12-QA-AUTO-016` | AI | P0/HIGH | آزمون قرارداد و build واقعی Android/Web/PWA | fake success جای APK/AAB یا distribution واقعی ننشیند؛ درخواست از هر دو host مستقل همان قرارداد را پاس کند؛ log redacted. |
| [ ] | `P12-QA-MANUAL-022` | HUMAN | P0/HIGH | تحویل واقعی اپ‌ساز از هر دو محصول مستقل | کجا: پنل App Builder هر میزبان و دستگاه Android/مرورگر. چگونه: خرید مجاز→branding→build→download→install، سپس هدف غیرمجاز/retry. موفقیت: artifact صحیح سایت و برند، منع هدف نخریده، یک job؛ شواهد و تأیید انسانی. |
| [ ] | `P12-STOREFRONT-DESIGN-023` | BOTH | P0/HIGH | پذیرش artifact واقعی برای برابری طراحی فروشگاه | پیاده‌سازی P04 را در Theme/PWA/Android build‌شده با golden screenshot و داده مشترک Woo/REST می‌پذیرد؛ contract جدید در P12 ساخته نمی‌شود. |
| [ ] | `P12-FEATURE-LIFECYCLE-024` | BOTH | P0/HIGH | پذیرش build واقعی چرخه feature مستقل | matrix artifact/SKU و toggle مدیر را روی پیاده‌سازی P04 می‌سنجد؛ registry یا host dependency تازه در P12 ساخته نمی‌شود. |
| [ ] | `P12-CLIENT-HOST-ADAPTER-025` | BOTH | P0/HIGH | پذیرش client build واقعی برای میزبان‌های WordPress یا Spring | PWA/Android ساخته‌شده را روی Theme-only/Plugin-only/co-install می‌سنجد؛ Spring فقط بعد P15؛ adapter پایه در P03/P04 است. |
| [ ] | `P12-SECURITY-SEC-017` | BOTH | P0/HIGH | independent threat review/pentest | RCE/supply-chain/tenant escape/secrets |
| [ ] | `P12-BUILDER-BIZ-018` | HUMAN | P0/MEDIUM | operator-assisted alpha قبل از self-service | ۳–۵ project؛ support/cost evidence |
| [ ] | `P12-BUILDER-GATE-019` | HUMAN | P0/HIGH | Gate Builder اولیه با خروجی واقعی Android/Web/PWA | isolation/reliability/delivery/economics و artifact واقعی قابل استفاده؛ target آماده‌نشده unavailable؛ fake runner دلیل PASS نیست. |

### Gate فاز ۱۲

- [ ] customer build بدون دسترسی shell یا secret به WordPress انجام می‌شود.
- [ ] runner ephemeral و tenant-isolated است.
- [ ] artifact checksum/SBOM/expiry/audit دارد.
- [ ] signing secret plaintext نیست.
- [ ] retry/cancel/recovery و rollback تست شده‌اند.
- [ ] operator-assisted alpha موفق است.
- [ ] self-service فقط بعد از security gate فعال می‌شود.
- [ ] storefront Theme و کلاینت Kotlin طبق design contract مشترک و golden stateهای فروشگاه پاس شده‌اند.
- [ ] هر capability فقط با ceiling build، entitlement و toggle مدیر همان Theme یا Plugin فعال است؛ host دیگر prerequisite نیست.
- [ ] PWA/Android به Theme-only،Plugin-only و co-install متصل‌اند؛ Spring فقط پس از P15 با contract واقعی PASS می‌شود.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-13"></a>

## ۲۰. فاز ۱۳ — بسته آموزشی/LMS

### هدف

قابلیت آموزش به‌صورت یک Add-on مستقل و پیش‌فرض خاموش ساخته شود؛ فعال‌کردن آن فقط با
وضعیت مؤثر `academy.core` طبق بسته، خرید و انتخاب مدیر ممکن باشد و هیچ مسیر، API، منو، Seed یا permission آموزشی در
محصولی که این قابلیت را ندارد ظاهر نشود.

### پیش‌شرط ورود

- [ ] Feature Manifest، entitlement و dependency ruleهای فاز ۳ پایدارند.
- [ ] WordPress Core و قرارداد API فاز ۴ پایدارند.
- [ ] پرداخت، notification و Import/Export به Gate رسیده‌اند.
- [ ] مالک محصول درباره دامنه نسخه اول LMS تصمیم مکتوب گرفته است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | [`P13-LMS-DISC-001`](evidence/P13-LMS-DISC-001/summary.md) | HUMAN | P0/HIGH | Scope نسخه اول: course/lesson/quiz/certificate؛ ثبت non-goalها | Product brief و سناریوهای پولی/رایگان تأیید شود |
| [x] | [`P13-LMS-ADR-002`](evidence/P13-LMS-ADR-002/summary.md) | BOTH | P0/HIGH | مالکیت canonical آموزش و مجوز بسته مستقل | نقشه entity/API/role/SKU و frontend هر میزبان؛ قرارداد backend Spring هم‌معنا؛ UI-only بودن Theme یا اجبار Plugin در قرارداد نباشد. |
| [x] | `P13-LMS-DATA-003` | AI | P0/HIGH | schema/migration برای Course،Section،Lesson،Enrollment،Progress | install/upgrade/rollback روی DB واقعی تست شود |
| [x] | `P13-LMS-DATA-004` | AI | P0/HIGH | schema/migration برای Quiz،Question،Attempt،Certificate | versioning سؤال و attempt قابل بازتولید باشد |
| [x] | [`P13-LMS-SEC-005`](evidence/P13-LMS-SEC-005/summary.md) | BOTH | P0/HIGH | نقش‌ها و capabilities مدرس/دانشجو/مدیر | deny-by-default و ماتریس RBAC/IDOR پاس شود |
| [x] | `P13-LMS-CODE-006` | AI | P0/HIGH | فهرست و جزئیات دوره در دو محصول و کلاینت مستقل | Theme-only و Plugin-only بدون اپ نیز دوره را نمایش دهند؛ feature غایب/غیرمجاز/خاموش از لینک مستقیم و API باز نشود. |
| [x] | `P13-LMS-CODE-007` | BOTH | P0/HIGH | enrollment و entitlement رایگان/پولی/دستی | refund/expiry/revoke دسترسی را واقعاً قطع کند |
| [x] | `P13-LMS-SEC-008` | BOTH | P0/HIGH | محافظت محتوای خصوصی و URL امضاشده کوتاه‌عمر | URL منقضی/کاربر دیگر/دوره دیگر رد شود |
| [x] | `P13-LMS-CODE-009` | AI | P0/HIGH | پخش/نمایش lesson با resume و completion policy | refresh، دو دستگاه و network interruption تست شود |
| [x] | [`P13-LMS-PERF-CODE-029`](evidence/P13-LMS-PERF-CODE-029/summary.md) | AI | P2/MEDIUM | صفحه‌بندی اختیاری پرسش درس در افزونه | ۳۰ هزار دیدگاه، بدون حذف یا تکرار، ۱۰۰ مورد زیر ۲۰ میلی‌ثانیه SQL محلی |
| [ ] | `P13-LMS-CODE-028` | BOTH | P0/HIGH | پخش واقعی درس در Web/PWA | پخش/توقف/seek/resume واقعی مرورگر؛ lesson غیرمجاز/منقضی باز نشود؛ raw private media در cache عمومی نباشد. |
| [x] | [`P13-LMS-DATA-010`](evidence/P13-LMS-DATA-010/summary.md) | BOTH | P0/HIGH | conflict policy برای progress چنددستگاهی | duplicate/out-of-order update داده را عقب نبرد |
| [x] | [`P13-LMS-CODE-011`](evidence/P13-LMS-CODE-011/summary.md) | AI | P0/HIGH | quiz engine: time،attempt limit،shuffle،score | boundary و deterministic scoring تست شود |
| [x] | [`P13-LMS-SEC-012`](evidence/P13-LMS-SEC-012/summary.md) | BOTH | P0/HIGH | پاسخ صحیح و score server-authoritative | پاسخ/کلید در payload عمومی یا source client نباشد |
| [x] | [`P13-LMS-CODE-013`](evidence/P13-LMS-CODE-013/summary.md) | AI | P1/MEDIUM | assignment/project و upload در صورت تأیید Scope | MIME/size/permission/virus policy تست شود |
| [x] | [`P13-LMS-CODE-014`](evidence/P13-LMS-CODE-014/summary.md) | BOTH | P1/MEDIUM | صدور certificate و صفحه verify عمومی حداقلی | شناسه غیرقابل حدس؛ revoke و privacy تست شود |
| [x] | [`P13-LMS-CODE-015`](evidence/P13-LMS-CODE-015/summary.md) | AI | P0/MEDIUM | مدیریت آموزش در هر دو میزبان و UI مستقل افزونه | نقش مدیر/مدرس مجاز CRUD کند؛ دو host یک داده و وضعیت ببینند؛ upgrade یا خاموشی قابلیت داده آموزشی را حذف نکند. |
| [x] | [`P13-LMS-CODE-016`](evidence/P13-LMS-CODE-016/summary.md) | BOTH | P1/MEDIUM | notification رویدادهای ثبت‌نام/موعد/تکمیل | opt-out،retry و عدم افشای محتوای خصوصی |
| [x] | [`P13-LMS-DATA-017`](evidence/P13-LMS-DATA-017/summary.md) | AI | P0/MEDIUM | Seed Pack آموزشی فاز ۷ با schema نهایی همگام شود | dry-run/upsert/resume/rollback دو بار پاس شود |
| [x] | [`P13-LMS-CODE-018`](evidence/P13-LMS-CODE-018/summary.md) | BOTH | P1/MEDIUM | policy آفلاین برای metadata و محتوای محافظت‌شده | content پولی بدون مجوز دائمی cache نشود |
| [x] | [`P13-OBSERVABILITY-CODE-019`](evidence/P13-OBSERVABILITY-CODE-019/summary.md) | BOTH | P1/MEDIUM | eventهای view/enroll/start/complete/quiz/certificate | consent،redaction و funnel validation |
| [ ] | `P13-LMS-LEGAL-020` | HUMAN/EXTERNAL | P0/HIGH | copyright،شرایط مدرس،refund و certificate disclaimer | متن حقوقی/محصولی مکتوب و versioned باشد |
| [ ] | `P13-QA-AUTO-021` | AI | P0/HIGH | suite آموزش با SKU و parity میزبان‌ها | مجوز دامنه و ثبت‌نام دانشجو مستقل enforce؛ route/write/job خاموش رد؛ score فقط سرور و stateها در backendها هم‌معنا باشند. |
| [x] | [`P13-QA-AUTO-021A`](evidence/P13-QA-AUTO-021A/summary.md) | AI | P0/HIGH | پیشرفت در Spring | حفظ تکمیل و موقعیت و کنترل ثبت‌نام |
| [x] | `P13-QA-MANUAL-022` | HUMAN | P0/HIGH | UAT دانشجو و مدرس در دو ZIP و کلاینت‌های آماده | بدون نصب محصول دیگر و بدون اجبار اپ، مسیر سایت کامل باشد؛ backend/target بدون Gate به‌عنوان آماده فروش ثبت نشود؛ screenshots و defect ID. |
| [ ] | `P13-QA-MANUAL-023` | HUMAN | P1/MEDIUM | RTL،keyboard،screen reader،فونت ۲۰۰٪ و ویدئو | WCAG checklist محصولی تکمیل شود |
| [ ] | `P13-LMS-BIZ-024` | HUMAN | P1/MEDIUM | قیمت و حقوق بسته آموزش برای هر خانواده محصول | سه سناریوی margin با تعداد کاربر/فضا/پشتیبانی؛ included/excluded و prerequisiteها و کنترل روشن/خاموش مشتری شفاف. |
| [ ] | `P13-LMS-BIZ-025` | HUMAN | P0/MEDIUM | pilot با ۲–۳ آموزشگاه/مدرس واقعی | completion،ticket،refund و willingness-to-pay ثبت شود |
| [x] | [`P13-LMS-DOC-026`](evidence/P13-LMS-DOC-026/summary.md) | BOTH | P0/MEDIUM | راهنمای مدیر/مدرس/دانشجو و troubleshooting | کاربر آزمایشی با راهنما golden flow را تمام کند |
| [ ] | `P13-LMS-GATE-027` | HUMAN | P0/HIGH | Gate عرضه Add-on آموزشی | کیفیت،امنیت،حقوق،اقتصاد و pilot همگی pass |

### تست دستی حداقلی LMS

- [ ] دوره رایگان و پولی با هر دو نقش مدیر و دانشجو ساخته/خریداری شود.
- [ ] کاربر بدون enrollment نتواند lesson خصوصی،فایل یا پاسخ quiz را ببیند.
- [ ] خرید موفق،ناموفق،لغوشده،callback تکراری و refund آزمایش شود.
- [ ] progress بعد از refresh،logout/login و دستگاه دوم صحیح بماند.
- [ ] محدودیت زمان و attempt quiz در مرز دقیق زمان تست شود.
- [ ] certificate فقط بعد از تکمیل شروط صادر و پس از revoke نامعتبر شود.
- [ ] خاموش‌کردن `lms` مسیرها،منوها،APIهای write و Seed مربوط را غیرفعال کند.
- [ ] ارتقا از نسخه بدون LMS به نسخه دارای LMS و برعکس با حفظ داده تست شود.

### Gate فاز ۱۳

- [ ] Add-on با `lms=false` هیچ سطح حمله یا UI فعال باقی نمی‌گذارد.
- [ ] entitlement،progress،quiz و certificate server-authoritative هستند.
- [ ] محتوای پولی و فایل خصوصی از URL عمومی قابل دریافت نیست.
- [ ] سناریوهای خودکار و UAT سه نقش evidence دارند.
- [ ] شرایط حقوقی و مدل قیمت تأیید شده‌اند.
- [ ] حداقل دو pilot تکمیل و blocker/critical صفر شده است.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-14"></a>

## ۲۱. فاز ۱۴ — بسته کلینیک/مشاوره و تست‌های روان‌شناختی

### هدف و محدودیت انتشار

این فاز داده حساس و ریسک حقوقی/بالینی دارد. قابلیت با
`features.consultation = false` و `features.psychTests = false` پیش‌فرض خاموش است.
نسخه عمومی Marketplace نباید بدون تأیید حقوقی، حریم خصوصی و مسئول بالینی این قابلیت
را تبلیغ یا فعال کند. آماده‌نبودن این فاز، انتشار هسته فروشگاهی را مسدود نمی‌کند.

### پیش‌شرط سخت ورود

- [ ] Product brief دقیقاً مشخص کرده است محصول «مدیریت نوبت/محتوا» است یا «خدمت سلامت».
- [ ] وکیل/مشاور حریم خصوصی حوزه‌های عرضه و مسئول بالینی go/no-go مکتوب داده‌اند.
- [ ] Data classification،retention،incident response و access model تأیید شده‌اند.
- [ ] مالک/مجوز هر پرسش‌نامه و الگوریتم امتیازدهی مشخص است.
- [ ] Seed عمومی فقط synthetic و فاقد داده سلامت واقعی است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [ ] | `P14-CLINIC-DISC-001` | HUMAN/EXTERNAL | P0/HIGH | دامنه،کشور/بازار،non-goal و ادعاهای ممنوع | legal/clinical sign-off versioned |
| [x] | `P14-CLINIC-ADR-002` | BOTH | P0/HIGH | قرارداد قابلیت‌های جداگانه نوبت، مشاوره و داده خصوصی | خرید clinic.booking خرید psych یا پرونده بالینی را لازم نکند؛ شناسه legacy حفظ و migration alias صریح؛ سیاست public/private در هر دو host برابر. |
| [ ] | `P14-CLINIC-PRIVACY-003` | HUMAN/EXTERNAL | P0/HIGH | DPIA/ارزیابی حریم خصوصی و consent matrix | purpose،lawful basis،withdrawal و evidence تعریف شود |
| [x] | [`P14-CLINIC-SEC-004`](evidence/P14-CLINIC-SEC-004/summary.md) | BOTH | P0/HIGH | نقش/رابطه مراجع،مشاور،پذیرش،ناظر و مدیر | RBAC + relationship-based access + deny-by-default |
| [x] | `P14-CLINIC-DATA-005` | AI | P0/HIGH | مدل نوبت‌دهی مشترک با حفظ هویت و تفکیک SKU | clean/upgrade و جابه‌جایی میزبان شناسه را حفظ کند؛ booking-only بدون جداول/endpointهای غیرمجاز دیگر قابل استفاده باشد. |
| [x] | [`P14-CLINIC-CODE-033A`](evidence/P14-CLINIC-CODE-033A/summary.md) | BOTH | P0/HIGH | جداسازی مجوزهای کلینیک در وردپرس | فروش مستقل معرفی، جلسه و پرونده با نام‌های قدیمی سازگار باشد. رزرو صرف به مسیرهای خصوصی و آزمون دسترسی ندهد. شاخص‌های بسته و مجوز و تنظیمات در هر دو ZIP بررسی شوند. |
| [x] | [`P14-CLINIC-CODE-033B`](evidence/P14-CLINIC-CODE-033B/summary.md) | BOTH | P0/HIGH | تفکیک مجوز کلینیک در کلاینت | کلاینت سقف ساخت و مجوز دریافتی را رعایت کند. رزرو به تنهایی یادداشت، پرونده، جلسه و پیام فعال نکند. حالت‌های مجاز و غیرفعال و نام قدیمی در تست پوشش داده شوند. |
| [x] | [`P14-CLINIC-CODE-033C`](evidence/P14-CLINIC-CODE-033C/summary.md) | BOTH | P0/HIGH | بسته‌بندی SKU کلینیک | بررسی سقف ZIP هر دو محصول و رد وابستگی ناقص |
| [ ] | `P14-CLINIC-CODE-033` | BOTH | P0/HIGH | تفکیک قابلیت نوبت‌دهی از خدمات و اطلاعات مشاوره | SKU booking-only رزرو دارد و هیچ psych/note/file خصوصی فعال نیست؛ consultation ترکیب وابستگی معتبر؛ Theme/Plugin/client و API همسو. |
| [x] | [`P14-CLINIC-CODE-006`](evidence/P14-CLINIC-CODE-006/summary.md) | BOTH | P0/HIGH | نمایش و مدیریت مشاور در Theme و Plugin مستقل | مدارک خصوصی از profile عمومی جدا؛ status تأیید audit شود؛ صفحه و API هر دو host همان entitlement و permission را enforce کنند. |
| [x] | [`P14-CLINIC-CODE-007`](evidence/P14-CLINIC-CODE-007/summary.md) | BOTH | P0/HIGH | رزرو اتمیک با hold و expiry در هر دو محصول مستقل | ۱۰۰ درخواست هم‌زمان double booking نسازند؛ co-install یک اثر؛ feature خاموش یا مجوز غایب عملیات جدید را رد کند. |
| [x] | [`P14-CLINIC-CODE-008A`](evidence/P14-CLINIC-CODE-008A/summary.md) | BOTH | P0/HIGH | چرخهٔ وضعیت نوبت | تأیید و اتمام و غیبت تنها از وضعیت و نقش مجاز با یک اثر. لغو نوبت نهایی ممنوع. تکرار لغو قبلی بدون اثر دوم. |
| [x] | [`P14-CLINIC-CODE-008B`](evidence/P14-CLINIC-CODE-008B/summary.md) | BOTH | P0/HIGH | تغییر اتمیک زمان نوبت | مالک بتواند زمان آینده همان مشاور را با حفظ شناسه تغییر دهد. تغییر تکراری، تعارض، زمان نگه‌داشته و دسترسی دیگری رد شوند. شکست قفل پیشین را حفظ کند. |
| [x] | [`P14-CLINIC-CODE-008`](evidence/P14-CLINIC-CODE-008/summary.md) | BOTH | P0/HIGH | reschedule/cancel/no-show/refund policy | transitionهای غیرمجاز و callback تکراری رد شوند |
| [x] | [`P14-CLINIC-CODE-009`](evidence/P14-CLINIC-CODE-009/summary.md) | BOTH | P0/HIGH | پرداخت و entitlement جلسه | پرداخت موفق بدون slot و slot بدون payment resolve شود |
| [x] | [`P14-CLINIC-CODE-010A`](evidence/P14-CLINIC-CODE-010A/summary.md) | BOTH | P0/HIGH | صدور لینک موقت جلسه | قرارداد ارائه‌دهنده، محدودیت زمان و نقش دو طرف، منع ضبط و نشانی ثابت، آزمون واقعی REST با ارائه‌دهنده محلی در سه میزبان. |
| [x] | [`P14-CLINIC-CODE-010B`](evidence/P14-CLINIC-CODE-010B/summary.md) | BOTH | P0/HIGH | ورود از رابط دو میزبان و کلاینت | ورود از فهرست نوبت تنها با مجوز، بررسی تازه هنگام استفاده، عدم نمایش شماره خام و آزمون رابط و کامپایل. |
| [ ] | `P14-CLINIC-CODE-010` | BOTH | P0/HIGH | جلسه مشاوره به‌عنوان قابلیت جدا با provider abstraction | recording پیش‌فرض خاموش؛ فقط صاحب نوبت و مشاور مجاز؛ booking-only به UI یا API جلسه غیرخریداری‌شده دسترسی نگیرد. |
| [x] | [`P14-CLINIC-SEC-011A`](evidence/P14-CLINIC-SEC-011A/summary.md) | BOTH | P0/HIGH | پیام متنی خصوصی جلسه | دو جهت فقط در نوبت معتبر، منع دسترسی ثالث و دیدگاه عمومی، آزمون REST هر سه میزبان |
| [x] | [`P14-CLINIC-SEC-011B`](evidence/P14-CLINIC-SEC-011B/summary.md) | BOTH | P0/HIGH | پیوست خصوصی جلسه | تطبیق نوع و حجم، اسکن اجباری، منع دسترسی ثالث، انقضا و آزمون سه میزبان |
| [ ] | `P14-CLINIC-SEC-011` | BOTH | P0/HIGH | پیام/فایل امن در صورت تأیید Scope | authorization،MIME،size،malware و expiry |
| [x] | [`P14-CLINIC-DATA-012`](evidence/P14-CLINIC-DATA-012/summary.md) | BOTH | P0/HIGH | جداسازی note بالینی از note قابل مشاهده مراجع | export/API/log هرگز note داخلی را leak نکند |
| [x] | [`P14-PSYCH-DATA-013`](evidence/P14-PSYCH-DATA-013/summary.md) | BOTH | P0/HIGH | registry پرسش‌نامه: owner/license/version/norm/locale | هر attempt به نسخه immutable متصل باشد |
| [x] | [`P14-PSYCH-CODE-014A`](evidence/P14-PSYCH-CODE-014A/summary.md) | BOTH | P0/HIGH | ادامه و محاسبهٔ پاسخ روی سرور | ثبت موقت و ادامه، اعتبارسنجی پاسخ و امتیاز نمونه و منع افشای کلید با REST هر سه میزبان |
| [x] | [`P14-PSYCH-CODE-014B`](evidence/P14-PSYCH-CODE-014B/summary.md) | BOTH | P0/HIGH | فرم آزمون دو میزبان | انتخاب گزینه صفر، ذخیره و ادامه در مرورگر، ارسال نهایی و خروجی متنی در هر سه میزبان |
| [x] | [`P14-PSYCH-CODE-014C`](evidence/P14-PSYCH-CODE-014C/summary.md) | BOTH | P0/HIGH | ذخیره و بازیابی پاسخ در KMP | پشتیبانی از پیش‌نویس سرور، منع درخواست در حالت خاموش، پوشش لاگ، تست JVM و کامپایل JS و JVM |
| [x] | [`P14-PSYCH-CODE-014`](evidence/P14-PSYCH-CODE-014/summary.md) | BOTH | P0/HIGH | اجرای تست،resume،submit و scoring server-side | answer key/score formula از client مخفی؛ golden cases |
| [ ] | `P14-PSYCH-CODE-015` | HUMAN/EXTERNAL | P0/HIGH | قالب نتیجه،دامنه تفسیر و disclaimer بالینی | مسئول بالینی هر متن و threshold را تأیید کند |
| [x] | [`P14-PSYCH-CODE-016`](evidence/P14-PSYCH-CODE-016/summary.md) | BOTH | P0/HIGH | visibility policy نتیجه برای مراجع/مشاور | result حساس قبل از review ناخواسته نمایش داده نشود |
| [x] | [`P14-CLINIC-CODE-017A`](evidence/P14-CLINIC-CODE-017A/summary.md) | BOTH | P1/HIGH | خروجی و حذف داده‌های خصوصی کلینیک | ثبت در فیلترهای وردپرس و آزمون تفکیک دو مالک، حذف تکراری و داده قدیمی در سه میزبان |
| [x] | [`P14-CLINIC-CODE-017B`](evidence/P14-CLINIC-CODE-017B/summary.md) | BOTH | P1/HIGH | رضایت اشتراک یادداشت و مجوز تکلیف | آزمون HTTP حریم پیش‌فرض، رضایت صریح، درمانگر مرتبط و نامرتبط، مالک و لغو دسترسی |
| [x] | [`P14-CLINIC-CODE-017C`](evidence/P14-CLINIC-CODE-017C/summary.md) | BOTH | P1/HIGH | انتقال رضایت صریح اشتراک یادداشت از KMP | آزمون JSON برای ثبت خصوصی و اشتراک انتخابی و ساخت JVM و JS |
| [x] | [`P14-CLINIC-CODE-017`](evidence/P14-CLINIC-CODE-017/summary.md) | BOTH | P1/HIGH | journal/mood/homework فقط در صورت Scope | consent،private-by-default،export/delete تست شود |
| [ ] | `P14-CLINIC-SAFETY-018` | HUMAN/EXTERNAL | P0/HIGH | crisis/emergency flow و محدودیت خدمت | متن/مسیر ارجاع محلی و عدم اتکای صرف به اپ |
| [x] | [`P14-MESSAGE-SEC-019`](evidence/P14-MESSAGE-SEC-019/summary.md) | BOTH | P0/HIGH | پیامک/email/push کمینه و بدون جزئیات حساس | lock-screen/log/provider payload بازبینی شود |
| [x] | [`P14-CLINIC-SEC-020A`](evidence/P14-CLINIC-SEC-020A/summary.md) | BOTH | P0/HIGH | الزام HTTPS برای REST خصوصی کلینیک و روان‌سنجی | رد HTTP و پذیرش HTTPS معتبر در هر سه میزبان و کنترل عدم تغییر مسیر عمومی |
| [x] | [`P14-CLINIC-SEC-020B`](evidence/P14-CLINIC-SEC-020B/summary.md) | BOTH | P0/HIGH | ذخیره امن پیام و پیوست خصوصی جلسه | آزمون چرخه خواندن و نوشتن، نبود متن واضح، کلید غایب و حفظ داده قدیمی |
| [x] | [`P14-CLINIC-SEC-020C1`](evidence/P14-CLINIC-SEC-020C1/summary.md) | BOTH | P0/HIGH | یادداشت رزرو | ثبت واقعی، نبود متن در متا، مالک، خروجی و نبود کلید |
| [x] | [`P14-CLINIC-SEC-020C2A`](evidence/P14-CLINIC-SEC-020C2A/summary.md) | BOTH | P0/HIGH | داده‌های روزانه | خلق، دفترچه، تکلیف، کنترل مالک و خروجی مجاز |
| [x] | [`P14-CLINIC-SEC-020C2B`](evidence/P14-CLINIC-SEC-020C2B/summary.md) | BOTH | P0/HIGH | مدیریت پرونده | برچسب و درخواست تغییر، نمایه و دسترسی مدیر |
| [x] | [`P14-CLINIC-SEC-020C2`](evidence/P14-CLINIC-SEC-020C2/summary.md) | BOTH | P0/HIGH | پرونده شخصی | خلق، دفترچه، تکلیف، برچسب و درخواست تغییر، کنترل مالک و خروجی |
| [x] | [`P14-CLINIC-SEC-020C3`](evidence/P14-CLINIC-SEC-020C3/summary.md) | BOTH | P0/HIGH | نتایج آزمون | ثبت و تفسیر، جداسازی کاربر، همزمانی و خروجی مجاز |
| [x] | [`P14-CLINIC-SEC-020C`](evidence/P14-CLINIC-SEC-020C/summary.md) | BOTH | P0/HIGH | حفاظت داده‌های بالینی ذخیره شده در وردپرس | آزمون نتایج، یادداشت و تکلیف و خلق و نوبت، جداسازی مالک و خروجی مجاز |
| [x] | [`P14-CLINIC-SEC-020D`](evidence/P14-CLINIC-SEC-020D/summary.md) | BOTH | P0/HIGH | گردش کلید و ثبت رویدادهای دسترسی | بازیابی با کلید قبلی، نوشتن با کلید جدید، رد دسترسی و گزارش بدون محتوای سلامت |
| [x] | [`P14-CLINIC-SEC-020E`](evidence/P14-CLINIC-SEC-020E/summary.md) | BOTH | P0/HIGH | آزمون پشتیبان، بازگردانی و خروجی کلینیک | بازیابی از پشتیبان آزمایشی، جدایی کلید، اثبات نبود محتوای باز در لاگ و کنترل خروجی |
| [ ] | `P14-CLINIC-SEC-020` | BOTH | P0/HIGH | encryption at rest/in transit،key rotation و audit | backup/export/log نیز پوشش داده شود |
| [ ] | `P14-CLINIC-PRIVACY-021` | BOTH | P0/HIGH | export/correction/delete/retention/legal-hold workflow | درخواست آزمایشی end-to-end و audit evidence |
| [ ] | `P14-CLINIC-OPS-022` | BOTH | P0/HIGH | incident playbook برای افشا/دسترسی اشتباه | tabletop drill با زمان و owner ثبت شود |
| [x] | [`P14-CLINIC-DATA-023`](evidence/P14-CLINIC-DATA-023/summary.md) | AI | P0/HIGH | Seed کلینیک/تست کاملاً synthetic و برچسب‌دار | scanner/بازبینی انسانی نبود PII/PHI واقعی را تأیید کند |
| [x] | [`P14-QA-AUTO-024`](evidence/P14-QA-AUTO-024/summary.md) | AI | P0/HIGH | concurrency/state/property tests رزرو و امتیازدهی | race/replay/rounding/timezone پوشش داده شود |
| [x] | [`P14-QA-AUTO-025`](evidence/P14-QA-AUTO-025/summary.md) | AI | P0/HIGH | ماتریس مجوز نقش، رابطه، SKU و میزبان خدمات | cross-client/cross-practitioner و feature bypass صفر؛ خاموشی قابلیت داده را حذف نکند و API خصوصی از public profile نشت نکند. |
| [ ] | `P14-QA-MANUAL-026` | HUMAN | P0/HIGH | UAT نوبت و مشاوره در دو بسته مستقل | booking-only بدون psych کار کند؛ لینک مستقیم فیچر غایب بسته باشد؛ انتقال به host مجاز دیگر داده را حفظ کند؛ PHI واقعی در Evidence صفر. |
| [ ] | `P14-SECURITY-SEC-027` | EXTERNAL | P0/HIGH | privacy/security assessment مستقل | تمام critical/high بسته یا risk-accepted مکتوب |
| [ ] | `P14-CLINIC-REVIEW-028` | EXTERNAL | P0/HIGH | review بالینی پرسش‌نامه و خروجی‌ها | version/signature مسئول بالینی |
| [ ] | `P14-CLINIC-BIZ-029` | HUMAN | P0/HIGH | عرضه ابتدا enterprise/restricted pilot | DPA/قرارداد/SLA/support boundary |
| [ ] | `P14-CLINIC-BIZ-030` | HUMAN | P0/MEDIUM | pilot با ۲–۳ مرکز واجد شرایط | safety/privacy/booking/support KPI |
| [ ] | `P14-CLINIC-DOC-031` | BOTH | P0/HIGH | راهنمای نقش‌ها،حریم خصوصی،بحران و recovery | tabletop + user walkthrough |
| [ ] | `P14-CLINIC-GATE-032` | HUMAN/EXTERNAL | P0/HIGH | Gate عرضه محدود Clinic/Psych | legal،clinical،security،privacy و pilot همگی pass |

### تست دستی بحرانی Clinic/Psych

- [ ] دو کاربر همزمان برای آخرین slot اقدام کنند و فقط یکی رزرو قطعی بگیرد.
- [ ] timeout پرداخت،callback تکراری و refund بعد از لغو رزرو reconcile شود.
- [ ] مراجع A نتواند appointment،پیام،فایل،نتیجه یا note مراجع B را کشف کند.
- [ ] پذیرش فقط داده عملیاتی مجاز را ببیند، نه یادداشت بالینی.
- [ ] اعلان lock-screen نام تست،نتیجه،مشاور یا موضوع حساس را نمایش ندهد.
- [ ] consent رد/پس‌گرفته‌شده فوراً پردازش اختیاری را متوقف کند.
- [ ] test version قدیمی قابل audit بماند و scoring آن با نسخه جدید تغییر نکند.
- [ ] export و delete یک کاربر آزمایشی در DB،فایل،cache،queue و backup policy ردیابی شود.
- [ ] `consultation=false` و `psychTests=false` تمام route/API/job/Seed مربوط را ببندد.
- [ ] crisis copy و مسیر کمک توسط مسئول انسانی مرور شود؛ AI حق تأیید آن را ندارد.

### Gate فاز ۱۴

- [ ] legal/clinical/privacy/security sign-off همگی نسخه و مالک دارند.
- [ ] داده واقعی سلامت در Seed،log،analytics و محیط demo وجود ندارد.
- [ ] double-booking و دسترسی بین کاربران در تست رخ نمی‌دهد.
- [ ] scoring پرسش‌نامه با golden dataset مسئول بالینی منطبق است.
- [ ] incident drill و فرایند export/delete evidence دارند.
- [ ] pilot محدود موفق است و عرضه عمومی به‌طور جداگانه تصمیم‌گیری شده است.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-15"></a>

## ۲۲. فاز ۱۵ — Backend مستقل Spring Boot

### هدف

پروفایل `SPRING` به‌عنوان محصول Backend مستقل، امن و قابل عملیات عرضه شود. این فاز
عمداً بعد از WordPress/PWA/Android قرار دارد؛ وجود کد فعلی Spring به‌تنهایی دلیل
سرمایه‌گذاری یا انتشار عمومی نیست.

### گیت اقتصادی قبل از شروع

- [ ] حداقل آستانه تقاضا در فاز صفر تعریف شده و اکنون برآورده شده است؛ پیشنهاد:
  حداقل سه تعهد خرید/قرارداد معتبر یا یک مشتری سازمانی با پوشش هزینه توسعه.
- [ ] تفاوت ارزش پیشنهادی Spring با WordPress روشن و قیمت‌پذیر است.
- [ ] هزینه hosting،backup،on-call،security و migration در قیمت لحاظ شده است.
- [ ] مسئول عملیات و SLA مشخص است.
- [ ] در صورت رد این Gate، فاز با وضعیت `DEFERRED_BY_BUSINESS` متوقف می‌شود.

### محدوده مخزن

مخزن Backend در زمان تهیه این سند در
`D:\Android\AndroidStudioProjects\ShopServer\Shop` قرار دارد. قبل از هر کار، مسیر و
ریشه Git دوباره تأیید شود و تغییرات آن با commit/PR مستقل از KMP انجام شود.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [ ] | `P15-SPRING-BIZ-001` | HUMAN | P0/HIGH | مدل استقرار و اقتصاد backend مستقل Spring | تعهد و contribution margin مستند؛ مدل self-host/managed و support روشن؛ نبود WordPress یا خرید ZIP مانع پروژه Spring نباشد. |
| [x] | `P15-SPRING-DISC-002` | BOTH | P0/HIGH | baseline کد،dependency،endpoint،schema و gap inventory | گزارش reproducible با commit SHA |
| [ ] | `P15-SPRING-ADR-003` | BOTH | P0/HIGH | ADR modular monolith،tenant model و bounded contextها | Auth/Catalog/Order/Payment/LMS/Clinic مرز روشن |
| [ ] | `P15-SPRING-API-004` | BOTH | P0/HIGH | قرارداد مشترک API Spring و WordPress با parity واقعی | endpoint/schema/auth/error/paging/idempotency و capability version یکسان؛ stub یا endpoint غایب به‌عنوان parity تولیدی پذیرفته نشود. |
| [ ] | `P15-SPRING-CODE-005` | AI | P0/HIGH | Manifest سرور مستقل با schema و entitlement مشترک | schema/compatibility و version negotiation؛ feature فراتر از بسته/مجوز رد؛ هیچ WordPress pairing برای دریافت داده لازم نباشد. |
| [x] | [`P15-SPRING-DATA-006A`](evidence/P15-SPRING-DATA-006A/summary.md) | AI | P0/HIGH | اجرای Flyway روی PostgreSQL تازه | V1 و V2 با validate و بدون ساخت Hibernate |
| [ ] | `P15-SPRING-DATA-006` | BOTH | P0/HIGH | PostgreSQL production profile و Flyway-only migration | fresh/upgrade/rollback-plan روی snapshot |
| [ ] | `P15-SPRING-DATA-007` | BOTH | P0/HIGH | constraints/index/transaction boundary و timezone policy | query plan،race و integrity tests |
| [ ] | `P15-SPRING-SEC-008` | BOTH | P0/HIGH | JWT access/refresh rotation،revocation و session/device policy | theft/reuse/expiry/logout-all tests |
| [ ] | `P15-SPRING-SEC-009` | BOTH | P0/HIGH | RBAC + ownership/relationship checks | cross-user/tenant IDOR suite پاس شود |
| [ ] | `P15-SPRING-SEC-010` | BOTH | P0/HIGH | validation،rate limit،CORS،CSRF policy و replay defense | negative/security integration tests |
| [ ] | `P15-SPRING-CODE-011` | BOTH | P0/HIGH | order/payment/wallet state machine اتمیک | duplicate callback و concurrent debit بدون دوباره‌کاری |
| [ ] | `P15-SPRING-CODE-012` | BOTH | P0/HIGH | PaymentProviderهای تأییدشده فاز ۵ | reconciliation/refund/settlement parity |
| [ ] | `P15-SPRING-CODE-013` | BOTH | P0/HIGH | NotificationProvider و credential per tenant | secret masking/rotation/SSRF/queue tests |
| [ ] | `P15-SPRING-SEC-014` | BOTH | P0/HIGH | object storage خصوصی و signed URL | tenant/user isolation و expiry |
| [ ] | `P15-SPRING-CODE-015` | BOTH | P0/HIGH | enforcement قابلیت و مجوز در service، job و API سرور | feature خاموش/غیرمجاز در service/job/API رد؛ parity با WordPress بدون کپی booleanهای غیرمعتبر؛ داده قبلی با خاموشی پاک نشود. |
| [ ] | `P15-SPRING-OPS-016` | BOTH | P0/HIGH | externalized config،secret manager و rotation | secret در repo/image/log/env dump صفر |
| [ ] | `P15-SPRING-OPS-017` | BOTH | P0/HIGH | health/readiness،structured log،trace و metric | trace از client تا DB/provider قابل دنبال‌کردن |
| [ ] | `P15-SPRING-OPS-018` | BOTH | P0/HIGH | alert/SLO/runbook و capacity dashboard | synthetic failure هشدار و owner ایجاد کند |
| [ ] | `P15-SPRING-OPS-019` | BOTH | P0/HIGH | backup رمز‌شده،PITR و retention | restore drill زمان‌دار با RPO/RTO evidence |
| [ ] | `P15-SPRING-OPS-020` | BOTH | P0/HIGH | container non-root،pinned base،SBOM و image scan | critical CVE و mutable tag صفر |
| [ ] | `P15-SPRING-OPS-021` | BOTH | P0/HIGH | staging/prod IaC یا runbook deterministic | محیط تازه فقط با راهنما ساخته شود |
| [ ] | `P15-QA-AUTO-022` | AI | P0/HIGH | suite سرور مستقل با Testcontainers و قرارداد provider | test و bootJar موفق؛ report مربوط به سرور باشد؛ WordPress نصب‌نشده مانع تست Spring نباشد؛ feature/tenant/ownership negatives سبز. |
| [ ] | `P15-QA-AUTO-023` | AI | P0/HIGH | load، soak، race و failure-injection سرور مستقل | دوباره‌کاری مالی/رزرو و نشت tenant صفر؛ recovery/SLO مستند؛ test/bootJar baseline مربوط ShopServer/Shop باشد. |
| [ ] | `P15-SECURITY-SEC-024` | EXTERNAL | P0/HIGH | pentest و dependency/container review مستقل | critical/high بسته یا پذیرش ریسک امضاشده |
| [ ] | `P15-QA-MANUAL-025` | HUMAN | P0/HIGH | پذیرش backend واقعی Spring با کلاینت مستقل | ورود، محتوا/فروشگاه و featureهای declared، toggle، پرداخت sandbox و logout با artifact واقعی؛ fixture جای backend حقیقی را نگیرد. |
| [ ] | `P15-SPRING-OPS-026` | HUMAN | P0/HIGH | deploy/rollback/restore/rotation/incident drill | evidence،مدت و اشکال‌های drill ثبت شود |
| [ ] | `P15-SPRING-BIZ-027` | HUMAN | P0/MEDIUM | pilot پولی با ۱–۳ مشتری | uptime/support/hosting cost و renewal intent |
| [ ] | `P15-SPRING-DOC-028` | BOTH | P0/MEDIUM | install،upgrade،API،ops و customer handoff docs | اپراتور دوم بدون کمک deploy/restore کند |
| [ ] | `P15-SPRING-GATE-029` | HUMAN | P0/HIGH | Gate Backend Production | security،restore،SLO،pilot و economics pass |
| [ ] | `P15-BUILDER-CODE-030` | BOTH | P0/HIGH | پروژه ساخت مستقل کلاینت با backend Spring | بدون نصب WP/Theme/Plugin، خروجی Android/Web درست به Spring staging وصل شود؛ مجوز سایت WP به پروژه دیگر منتقل نشود؛ UI/metadata معتبر. |

### پوشش واقعی دو پروفایل

P15 علاوه بر سرور، شاهد واقعی Android/Web/PWA متصل به Spring را تکمیل می‌کند. اگر آن خروجی‌ها قبلاً فقط برای WordPress Gate گرفته‌اند، ثبت پذیرش Spring باید به همان ماتریس تحویل اضافه شود. iOS/Desktop در Gate خودشان همین شاهد را می‌دهند. هیچ عنوان عمومی «دو backend آماده» با fixture تأیید نمی‌شود.

### Gate فاز ۱۵

- [ ] client با تعویض فقط Backend Profile به Spring متصل می‌شود.
- [ ] API/Manifest compatibility suite سبز است.
- [ ] PostgreSQL migration و restore drill روی داده نماینده پاس شده است.
- [ ] JWT/RBAC/IDOR/payment atomicity evidence دارند.
- [ ] monitoring،alert،on-call،backup و rollback عملیاتی‌اند.
- [ ] pilot پولی و حاشیه مشارکت قابل قبول وجود دارد.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-16"></a>

## ۲۳. فاز ۱۶ — iOS

### هدف

خروجی iOS فقط بعد از اثبات تقاضا، با حساب و هویت حقوقی درست، پرداخت سازگار با نوع
محصول و فرایند TestFlight/App Store قابل تکرار عرضه شود.

### گیت ورود

اصل خروجی iOS/Desktop طبق درخواست مالک جزو برنامه است؛ ارزیابی تجاری تعیین بودجه/دامنه پشتیبانی و زمان عرضه است و مجوز حذف هدف نیست. شروع مهندسی به پایان پلتفرم نامرتبط وابسته نیست.

- [ ] حداقل یک مشتری پولی یا شواهد تقاضای تعریف‌شده برای iOS وجود دارد.
- [ ] مالکیت Apple Developer account،Bundle ID،certificate و داده مشتری روشن است.
- [ ] دسترسی پایدار به macOS/Xcode و runner مورد اعتماد وجود دارد.
- [ ] آخرین قوانین رسمی Store برای پرداخت،privacy و account deletion در روز شروع
  بررسی و لینک evidence در Task Card ذخیره شده است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [ ] | `P16-IOS-BIZ-001` | HUMAN | P0/HIGH | بودجه، حساب و دامنه تحویل iOS مستقل | مالک حساب/کلید، تیم اجرا، هزینه سال اول و دامنه پشتیبانی روشن؛ blocker منابع ثبت شود و جایگزین ادعای آماده‌بودن نشود. |
| [x] | `P16-IOS-DISC-002` | BOTH | P0/HIGH | audit target فعلی،interop،dependency و build blockers | baseline با commit/Xcode/SDK ثبت شود |
| [ ] | `P16-IOS-ADR-003` | BOTH | P0/HIGH | ADR lifecycle/navigation/native integration | مرز shared/native و non-goal روشن |
| [ ] | `P16-IOS-CODE-004` | AI | P0/HIGH | iOS مستقل با BuildSpec و دو BackendProfile | دو tenant بدون source fork؛ fixture و اتصال واقعی جدا؛ feature ceiling و secure origin رعایت شود؛ امضای target در pipeline خودش. |
| [ ] | `P16-IOS-OPS-005` | BOTH | P0/HIGH | Bundle ID،team،provisioning و signing ownership | archive/sign/install و recovery runbook |
| [ ] | `P16-IOS-SEC-006` | BOTH | P0/HIGH | Keychain token storage،backup/accessibility policy | logout/expiry/reinstall/device backup tests |
| [ ] | `P16-IOS-CODE-007` | BOTH | P0/HIGH | Universal Links و callback opaque | cold/warm/killed + server verify |
| [ ] | `P16-IOS-LEGAL-008` | HUMAN/EXTERNAL | P0/HIGH | طبقه‌بندی محصول و مسیر پرداخت طبق قواعد جاری Store | review رسمی و decision record برای هر SKU |
| [ ] | `P16-IOS-CODE-009` | BOTH | P0/HIGH | payment router/StoreKit یا hosted flow مطابق تصمیم | sandbox،restore،refund و mixed basket |
| [ ] | `P16-IOS-CODE-010` | BOTH | P0/HIGH | permission purpose strings و privacy manifest | SDK/data collection inventory منطبق |
| [ ] | `P16-IOS-CODE-011` | BOTH | P0/HIGH | account deletion/export و web support URL | end-to-end evidence |
| [ ] | `P16-IOS-CODE-012` | BOTH | P1/MEDIUM | social login policy؛ Sign in with Apple در صورت الزام | login/link/unlink/delete tests |
| [ ] | `P16-IOS-CODE-013` | AI | P0/MEDIUM | lifecycle،background،network و memory handling | process termination و offline recovery |
| [ ] | `P16-OBSERVABILITY-CODE-014` | BOTH | P1/MEDIUM | crash/performance/product telemetry adapter | consent،redaction و privacy labels |
| [ ] | `P16-QA-AUTO-015` | AI | P0/HIGH | تست shared و iOS integration با artifact release | backend واقعی Gate-passed و fixture جدا؛ feature-off/deep-link/session tests؛ build صرفاً simulator جای IPA/تحویل مورد قرارداد را نگیرد. |
| [ ] | `P16-QA-MANUAL-016` | HUMAN | P0/HIGH | iPhone کوچک/بزرگ،iPad در صورت Scope،دو نسخه iOS | install/upgrade/rotation/background/low network |
| [ ] | `P16-QA-MANUAL-017` | HUMAN | P0/HIGH | RTL،Dynamic Type،VoiceOver،dark mode و keyboard | golden flow evidence |
| [ ] | `P16-IOS-OPS-018` | BOTH | P0/HIGH | pipeline archive و تحویل مستقل iOS قابل مصرف Builder | checksum/version/symbol retention و نصب/تحویل واقعی؛ secret در WordPress صفر؛ منبع درخواست Theme یا Plugin اجباری به دیگری نباشد. |
| [ ] | `P16-IOS-DOC-019` | HUMAN | P0/HIGH | privacy labels،screenshots،metadata،review notes | رفتار واقعی با submission برابر |
| [ ] | `P16-IOS-BIZ-020` | HUMAN | P0/MEDIUM | TestFlight با ۳–۵ کاربر/مشتری نماینده | crash/support/payment/UAT |
| [ ] | `P16-IOS-OPS-021` | HUMAN/EXTERNAL | P0/HIGH | review و staged release با stop/rollback plan | review issue و release evidence |
| [ ] | `P16-IOS-GATE-022` | HUMAN | P0/HIGH | Gate خروجی مستقل iOS و Builder target مربوط | Gate artifact مستقل؛ نتیجه per backend و بدون ادعای mock؛ adapter Builder پس از این Gate؛ تکمیل هر دو backend و همه مسیرها در P18. |
| [ ] | `P16-BUILDER-CODE-024` | BOTH | P0/HIGH | اتصال runner iOS به اپ‌ساز دو میزبان و portal مستقل | archive/IPA معتبر با bundle/team/sku صحیح؛ خطای provisioning روشن؛ download مجاز؛ smoke روی دستگاه/مسیر TestFlight آزمایشی با تأیید لازم؛ no signing key در WP. |

### Gate فاز ۱۶

- [ ] account/certificate/Bundle ID متعلق به طرف درست و recovery مستند است.
- [ ] payment path هر نوع محصول با بررسی رسمی روز انتشار سازگار است.
- [ ] Universal Link،token storage و account deletion تست شده‌اند.
- [ ] TestFlight روی دستگاه واقعی و accessibility pass شده است.
- [ ] crash symbol،rollback/stop و پشتیبانی نسخه وجود دارد.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-17"></a>

## ۲۴. فاز ۱۷ — Desktop

### هدف

Desktop فقط برای use case اثبات‌شده—برای مثال پنل اپراتور یا دسترسی مشتری سازمانی—
بسته‌بندی، امضا و توزیع شود. «قابل اجرا بودن Compose Desktop» معادل «محصول قابل
فروش» نیست.

### گیت ورود

اصل خروجی iOS/Desktop طبق درخواست مالک جزو برنامه است؛ ارزیابی تجاری تعیین بودجه/دامنه پشتیبانی و زمان عرضه است و مجوز حذف هدف نیست. شروع مهندسی به پایان پلتفرم نامرتبط وابسته نیست.

- [ ] persona و workflowای که PWA پاسخ‌گوی آن نیست مکتوب شده است.
- [ ] حداقل یک تعهد خرید یا صرفه‌جویی عملیاتی قابل اندازه‌گیری وجود دارد.
- [ ] Windows/macOS/Linuxهای پشتیبانی‌شده و مدت پشتیبانی تعریف شده‌اند.
- [ ] هزینه code signing/notarization/update/support پذیرفته شده است.

### Tasks

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [x] | [`P17-DESKTOP-BIZ-001`](evidence/P17-DESKTOP-BIZ-001/summary.md) | HUMAN | P0/HIGH | بودجه و دامنه سیستم‌عامل‌های Desktop مستقل | دامنه OS و زمان‌بندی تحویل و EOL روشن؛ هدف Desktop با No-Go کلی حذف نشود؛ محدودیت منابع شفاف و ownerدار باشد. |
| [ ] | `P17-DESKTOP-DISC-002` | BOTH | P0/HIGH | target فعلی،dependency/native API و blocker inventory | baseline برای هر OS منتخب |
| [x] | `P17-DESKTOP-ADR-003` | BOTH | P0/HIGH | ADR OS matrix،distribution و update channel | scope و EOL روشن |
| [ ] | `P17-DESKTOP-CODE-004` | AI | P0/HIGH | Desktop مستقل با BuildSpec و دو BackendProfile | دو tenant بدون source fork؛ origin معتبر و ceiling؛ token/cache بین پروژه‌ها جدا و پاک‌سازی هنگام تغییر کنترل‌شده backend. |
| [ ] | `P17-DESKTOP-SEC-005` | BOTH | P0/HIGH | OS keychain/credential vault و session policy | token در file/log/plain preferences صفر |
| [ ] | `P17-DESKTOP-CODE-006` | BOTH | P0/HIGH | deep link/single-instance/payment callback | malicious URI و cold/warm tests |
| [ ] | `P17-DESKTOP-CODE-007` | BOTH | P0/HIGH | external browser payment و server verification | embedded credential/card capture صفر |
| [ ] | `P17-DESKTOP-CODE-008` | BOTH | P1/MEDIUM | file picker/download/cache با sandbox/path policy | traversal،permission و cleanup tests |
| [ ] | `P17-DESKTOP-CODE-021` | BOTH | P0/HIGH | پخش واقعی محتوای آموزشی در Desktop | پخش/توقف/resume واقعی؛ teardown بدون نشت player؛ media خصوصی خارج cache مجاز ذخیره نشود؛ unsupported OS پیام روشن. |
| [ ] | `P17-DESKTOP-OPS-009` | BOTH | P0/HIGH | بسته‌های مستقل Desktop و artifact contract برای Builder | clean install/upgrade/uninstall روی هر OS اعلام‌شده؛ checksum و identity ثابت؛ تولید artifact به runtime حضور WordPress وابسته نباشد. |
| [ ] | `P17-DESKTOP-OPS-010` | BOTH | P0/HIGH | code signing و notarization در صورت نیاز | signature verification و key recovery |
| [ ] | `P17-DESKTOP-OPS-011` | BOTH | P0/HIGH | signed auto-update،channel و rollback | tampered/downgrade/failed update رد یا recover |
| [ ] | `P17-OBSERVABILITY-CODE-012` | BOTH | P1/MEDIUM | crash log/symbol و telemetry consent | path/token/PII redaction |
| [ ] | `P17-QA-AUTO-013` | AI | P0/HIGH | آزمون بسته release Desktop و backendهای واقعی | feature-off، deep-link، update و session tests سبز؛ نتیجه fixture از server واقعی جدا؛ dev run جای نصب package پذیرفته نشود. |
| [ ] | `P17-QA-MANUAL-014` | HUMAN | P0/HIGH | install/upgrade/deep-link/offline/payment/update | evidence برای هر OS/version |
| [ ] | `P17-QA-MANUAL-015` | HUMAN | P1/MEDIUM | RTL،keyboard-only،screen reader،DPIهای مختلف | accessibility checklist |
| [ ] | `P17-DESKTOP-OPS-016` | HUMAN | P0/HIGH | download portal/checksum/release notes/support matrix | artifact authenticity قابل بررسی |
| [ ] | `P17-DESKTOP-BIZ-017` | HUMAN | P0/MEDIUM | pilot قراردادی ۱–۳ مشتری | workflow gain،support و update success |
| [ ] | `P17-DESKTOP-DOC-018` | BOTH | P0/MEDIUM | install/update/rollback/EOL/troubleshooting | اپراتور دوم recovery را انجام دهد |
| [ ] | `P17-DESKTOP-GATE-019` | HUMAN | P0/HIGH | Gate Desktop مستقل و هدف ساخت هر دو میزبان | Gate artifact مستقل؛ نتیجه per backend و بدون ادعای mock؛ adapter Builder پس از این Gate؛ تکمیل هر دو backend و همه مسیرها در P18. |
| [ ] | `P17-BUILDER-CODE-020` | BOTH | P0/HIGH | اتصال runnerهای Desktop به اپ‌ساز | هر OS ادعاشده installer واقعی نصب/upgrade شود؛ tenant/brand/ceiling و امضا درست؛ job سیستم‌عامل دیگر اشتباه تحویل نشود. |

### Gate فاز ۱۷

- [ ] Desktop یک مشکل اثبات‌شده را بهتر از PWA حل می‌کند.
- [ ] packageهای منتشرشده امضا و قابل تأییدند.
- [ ] auto-update خراب یا دستکاری‌شده قابل rollback/رد است.
- [ ] OS matrix و EOL عمومی و قابل پشتیبانی‌اند.
- [ ] pilot قراردادی نتیجه مثبت و هزینه پشتیبانی قابل قبول دارد.
- Gate decision: `NOT_EVALUATED`

---

<a id="criteria-18"></a>

## ۲۴.۱. فاز ۱۸ — پذیرش نهایی سه خانواده محصول

خروجی نهایی: دو ZIP مستقل با مانیفست انتخاب کد/بیلدر و کلاینت‌های مستقل با دو backend واقعی. Gateهای موقت component مجوز ادعای تکمیل این هدف نیستند.

| انجام | Task ID | مجری | اولویت/ریسک | کار و خروجی | اعتبارسنجی |
|---|---|---|---|---|---|
| [ ] | `P18-QA-AUTO-001` | AI | P0/HIGH | اجرای ماتریس نهایی بسته و کلاینت با آزمون‌های موجود | برای ۱۶ ترکیب builder در هر دو ZIP،inventory درست؛ برای هر چهار target حداقل یک ساخت واقعی از هر میزبان؛ boot/contract کلاینت با هر دو backend و WP سه mode؛ هیچ mock به‌عنوان artifact واقعی ثبت نشود. |
| [ ] | `P18-QA-MANUAL-002` | HUMAN | P0/HIGH | پذیرش نهایی پوسته مستقل و چهار بیلدر انتخابی | کجا: پنل/سایت پوسته و خروجی‌های نصب‌شده. چگونه: فروشگاه/رزرو/مشاوره مجاز را طی کن؛ falseها را در ZIP و UI بررسی؛ از پنل پوسته Android/iOS/Desktop/PWA بساز و دریافت کن. موفقیت: استقلال کامل،output واقعی و صحیح،toggle مجاز،عدم نصب افزونه همراه. |
| [ ] | `P18-QA-MANUAL-003` | HUMAN | P0/HIGH | پذیرش نهایی افزونه مستقل و چهار بیلدر انتخابی | کجا: صفحات عمومی و پنل افزونه. چگونه: مسیر خرید/نوبت/مشاوره مجاز و toggle؛ دریافت چهار خروجی واقعی؛ module false و درخواست غیرمجاز را بررسی. موفقیت: قالب میزبان سالم،نیاز به Carmilla Theme صفر،بسته و خروجی مطابق خرید. |
| [ ] | `P18-QA-MANUAL-004` | HUMAN | P0/HIGH | پذیرش چهار کلاینت با Spring و سه حالت WordPress | کجا: هر کلاینت و backend staging. چگونه: login/list/detail/write مجاز و feature خاموش؛ تعویض تنظیم اتصال طبق policy و restart؛ builder را در سایت خاموش کن. موفقیت: داده درست سایت،no cross-tenant/cache leak،API بدون نیاز به builder کار کند؛ tester/build/result هر حالت. |
| [ ] | `P18-PRODUCT-GATE-005` | HUMAN | P0/HIGH | پذیرش کامل سه خانواده محصول طبق درخواست مالک | تمام سطرهای مرتبط ماتریس با artifact واقعی و QA انسانی PASS؛ هیچ فیچر خواسته‌شده با mock/placeholder جایگزین نشده؛ موارد خارج SKU صریح؛ تأیید مالک ثبت شود. پیش از آن هدف کلی تکمیل‌شده اعلام نشود. |

## ۲۵. Technical Roadmap دائمی

این بخش جایگزین Feature backlog نیست؛ مرجع فنی زنده‌ای است که هر Task به آن لینک
می‌دهد. شناسه‌های `CT-*` کنترل دائمی‌اند. برای هر تغییر واقعی، یک Task فازی با
شناسه استاندارد ساخته شود؛ خود کنترل دائمی فقط وقتی `[x]` می‌شود که artifact اولیه
وجود داشته باشد و owner/cadence آن هم مشخص باشد.

### Architecture و Contract

| انجام | Control ID | Artifact پیشنهادی | شرط اولیه تکمیل | رویداد به‌روزرسانی |
|---|---|---|---|---|
| [ ] | `CT-ARCH-DOC-001` | `docs/architecture/ARCHITECTURE_HANDBOOK_FA.md` | docs/architecture/ARCHITECTURE_HANDBOOK_FA.md شامل سه محصول، Shared Core دو ZIP، providerهای داده و سرویس ساخت مستقل باشد؛ وضعیت فعلی از هدف تفکیک شود. | تغییر module/boundary/backend |
| [ ] | `CT-ARCH-DOC-002` | `docs/architecture/ADR_INDEX.md` + template | docs/architecture/ADR_INDEX.md و template، وضعیت ADR-005 تاریخی و ADR-006 هدف فعلی و قراردادهای تفصیلی بعدی را با authority ثبت کنند. | هر تصمیم برگشت‌ناپذیر/پرهزینه |
| [ ] | `CT-ARCH-DOC-003` | `docs/architecture/MODULE_MAP.md` | docs/architecture/MODULE_MAP.md owner/API/dependency هر module و حضور آن در Theme ZIP، Plugin ZIP و کلاینت را نشان دهد؛ Shared Core یک source داشته باشد. | افزودن/ادغام/حذف module |
| [ ] | `CT-MANIFEST-DOC-004` | `docs/contracts/FEATURE_MANIFEST.md` | docs/contracts/FEATURE_MANIFEST.md schema/default/dependency/compatibility را با packaged/entitled/enabled/effective و compiled ceiling مستند کند. | هر feature/schemaVersion |
| [ ] | `CT-API-DOC-005` | `docs/contracts/API_CONTRACT.md` | docs/contracts/API_CONTRACT.md auth/error/paging/idempotency و نسخه API یکسان Theme-only/Plugin-only/both و provider Spring را با نمونه redacted نگه دارد. | endpoint یا رفتار contract |
| [ ] | `CT-DATA-DOC-006` | `docs/contracts/DATA_OWNERSHIP.md` | docs/contracts/DATA_OWNERSHIP.md owner/read/write/delete/export هر entity و kernel فعال را ثبت کند؛ داده سایت از تنظیمات نمایشی Theme تفکیک شود. | افزوده‌شدن entity/provider |
| [ ] | `CT-ARCH-DOC-007` | `docs/architecture/DEPENDENCY_POLICY.md` | docs/architecture/DEPENDENCY_POLICY.md اجبار Theme→Plugin و Plugin→Theme و client→WordPress UI را منع کند؛ WooCommerce و runner پیش‌نیازهای اعلام‌شده باشند. | dependency/module refactor |

### Security و Privacy

| انجام | Control ID | Artifact پیشنهادی | شرط اولیه تکمیل | رویداد به‌روزرسانی |
|---|---|---|---|---|
| [ ] | `CT-SECURITY-DOC-008` | `docs/security/SECURITY_BASELINE.md` | auth/TLS/secrets/input/logging defaults | تغییر surface یا provider |
| [ ] | `CT-SECURITY-DOC-009` | `docs/security/THREAT_MODEL.md` | asset/actor/trust boundary/abuse/mitigation | feature پرریسک یا incident |
| [ ] | `CT-PRIVACY-DOC-010` | `docs/privacy/DATA_MAP.md` | field→purpose→storage→recipient→retention | event/SDK/data field جدید |
| [ ] | `CT-PRIVACY-DOC-011` | `docs/privacy/RIGHTS_AND_RETENTION.md` | export/delete/correct/consent/retention | تغییر قانون/بازار/نوع داده |
| [ ] | `CT-SECURITY-DOC-012` | `docs/security/INCIDENT_RESPONSE.md` | severity،owner،containment،notification،postmortem | drill/incident/owner change |
| [ ] | `CT-SECURITY-DOC-013` | `docs/security/SECRET_REGISTER.md` | فقط metadata/owner/rotation؛ بدون value | secret/provider/owner جدید |

### Code، Testing و Performance

| انجام | Control ID | Artifact پیشنهادی | شرط اولیه تکمیل | رویداد به‌روزرسانی |
|---|---|---|---|---|
| [ ] | `CT-CORE-DOC-014` | `docs/engineering/CODE_STYLE.md` | Kotlin/PHP/SQL/JS،error و review rules | ابزار/زبان/قاعده جدید |
| [ ] | `CT-QA-DOC-015` | `docs/qa/TEST_STRATEGY_FA.md` | pyramid،matrix،severity،fixture،evidence | platform/feature/risk جدید |
| [ ] | `CT-QA-DOC-016` | `docs/qa/TRACEABILITY.md` | requirement→test→defect→release | هر Task/RC |
| [ ] | `CT-QA-DOC-017` | `docs/qa/MANUAL_SUITES/` | caseهای versioned و reusable | defect escaping/UX change |
| [ ] | `CT-PERF-DOC-018` | `docs/performance/BUDGETS.md` | size/startup/API/Core Web Vitals/DB budget | RC یا regression |
| [ ] | `CT-ACCESS-DOC-019` | `docs/qa/ACCESSIBILITY_RTL.md` | keyboard/screen-reader/contrast/font/RTL | component یا brand جدید |

### Delivery، Operations و Support

| انجام | Control ID | Artifact پیشنهادی | شرط اولیه تکمیل | رویداد به‌روزرسانی |
|---|---|---|---|---|
| [ ] | `CT-CI-DOC-020` | `docs/delivery/CI_CD.md` | docs/delivery/CI_CD.md triggers/gates/artifact/provenance را برای SKU هر ZIP و platformهای مستقل و runner مناسب ثبت کند. | workflow/toolchain change |
| [ ] | `CT-RELEASE-DOC-021` | `docs/delivery/RELEASE_POLICY.md` | docs/delivery/RELEASE_POLICY.md streams/channels/version/approval/rollback و upgrade بسته/مجوز را به تفکیک محصول، feature، backend و target تعریف کند. | channel یا SKU جدید |
| [ ] | `CT-MIGRATION-DOC-022` | `docs/delivery/MIGRATION_POLICY.md` | forward/rollback/backup/dry-run/compatibility | schema/format migration |
| [ ] | `CT-OPS-DOC-023` | `docs/operations/OBSERVABILITY.md` | log/metric/trace/event/SLO/alert/owner | service/provider/incident |
| [ ] | `CT-OPS-DOC-024` | `docs/operations/BACKUP_RESTORE.md` | scope/RPO/RTO/encryption/restore drill | storage/plan تغییر |
| [ ] | `CT-SUPPORT-DOC-025` | `docs/support/COMPATIBILITY_MATRIX.md` | docs/support/COMPATIBILITY_MATRIX.md نسخه WP/Woo/PHP/theme/kernel/API/OS/browser و SKU tested را به artifact evidence وصل کند. | هر release |
| [ ] | `CT-SUPPORT-DOC-026` | `docs/support/SUPPORT_AND_EOL.md` | docs/support/SUPPORT_AND_EOL.md channel/SLA/severity/lifetime/upgrade را برای Theme/Plugin/client و build service مستقل تعیین کند. | pricing/version policy |
| [ ] | `CT-SUPPLY-DOC-027` | `docs/security/SUPPLY_CHAIN.md` | lock/pin/SBOM/license/scan/provenance | dependency/build pipeline |
| [ ] | `CT-BUILDER-DOC-028` | `docs/delivery/CUSTOMER_BUILD_IDENTITY.md` | docs/delivery/CUSTOMER_BUILD_IDENTITY.md template/overlay/tenant/backend/SKU/target/signing/artifact fingerprint و منشأ Theme/Plugin/portal را پوشش دهد. | هر customer build |

### Definition of Done برای Technical Docs

- [ ] سند وضعیت واقعی را توصیف می‌کند، نه معماری آرمانی پیاده‌نشده.
- [ ] owner،تاریخ مرور بعدی و trigger به‌روزرسانی دارد.
- [ ] حداقل یک مثال واقعی و یک anti-example دارد.
- [ ] secret،PII،PHI یا credential واقعی ندارد.
- [ ] Taskهای کد به section دقیق آن لینک می‌دهند.
- [ ] reviewer دوم صحت آن را با کد/تنظیم موجود تطبیق داده است.

---

## ۲۶. سیستم جامع QA و تست دستی

### ۲۶.۱ لایه‌های تست و زمان اجرا

| زمان | مجموعه تست | مسئول | شرط عبور |
|---|---|---|---|
| قبل از هر Task | baseline محدود به scope | AI/HUMAN | وضعیت قبلی ثبت و failureهای موجود جدا شوند |
| در هر commit/PR | lint + unit + static + contract مرتبط | AI/CI | failure جدید صفر |
| پایان هر Feature | integration + manual happy/error/accessibility | BOTH | AC و negative caseها pass |
| هر nightly | smoke چندپلتفرمی و dependency/security scan | CI | Sev0/Sev1 جدید صفر |
| Gate هر فاز | regression حوزه + migration/rollback | BOTH | checklist فاز و evidence کامل |
| هر RC | full regression + performance + security + install/upgrade | BOTH/EXTERNAL | blocker/critical صفر |
| بعد از deploy | production smoke غیرمخرب + telemetry check | HUMAN | golden path و alarm سالم |
| observation window | crash/ticket/refund/funnel/feedback review | HUMAN | تصمیم Keep/Iterate/Rollback |

### ۲۶.۲ Device و Environment Matrix پایه

اعداد نسخه در Task `P00-QA-OPS-010` با وضعیت واقعی بازار و حداقل پشتیبانی محصول
تکمیل شوند؛ این جدول category است و نباید نسخه‌ها حدس زده شوند.

- [ ] Android: حداقل API،نسخه میانی،نسخه هدف؛ گوشی کوچک/معمولی/تبلت؛ low-memory.
- [ ] PWA: Chrome/Edge/Firefox/Safari پشتیبانی‌شده؛ mobile/desktop؛ نصب‌شده/مرورگر.
- [ ] WordPress: حداقل/میانی/آخرین پشتیبانی‌شده WP،WooCommerce و PHP؛ HPOS on/off.
- [ ] Theme: مرورگر/عرض/RTL/LTR؛ child theme؛ افزونه‌های پرکاربرد سازگار.
- [ ] Network: online،slow،offline،timeout،DNS/TLS error،قطع هنگام callback.
- [ ] Account: Guest،Customer،Admin،Shop Manager و هر نقش feature-specific.
- [ ] Data: empty،minimal،representative،large،unicode/RTL،مرز عدد/زمان.
- [ ] Install path: fresh،upgrade از دو نسخه پشتیبانی‌شده،deactivate/reactivate،uninstall.
- [ ] Accessibility: keyboard-only،screen reader،font 200%،contrast،reduced motion.

### ۲۶.۳ Suites اجباری محصول

#### Functional

- [ ] onboarding و اتصال به Backend
- [ ] ثبت‌نام/login/OTP/refresh/logout/delete
- [ ] catalog/search/filter/pagination/detail
- [ ] cart/coupon/address/shipping/tax/order
- [ ] payment success/fail/cancel/timeout/retry/refund
- [ ] article/page/media/menu
- [ ] profile،notification و privacy choices
- [ ] Feature Toggle روشن/خاموش و dependencyهای نامعتبر
- [ ] import/export/upgrade/rollback

#### UI/UX

- [ ] هر صفحه: loading/empty/content/partial/error/offline
- [ ] navigation back/deep-link/process death/refresh
- [ ] RTL،متن طولانی،عدد فارسی/لاتین،timezone/currency
- [ ] light/dark و تمام brand tokenهای مجاز
- [ ] screen size و orientationهای Scope
- [ ] لمس/keyboard/focus/validation/error placement
- [ ] visual regression برای golden screens
- [ ] هیچ placeholder/debug/demo label در release

#### Security/Privacy

- [ ] نقش اشتباه،مالک اشتباه و tenant اشتباه
- [ ] token منقضی/دستکاری‌شده/revoked و replay
- [ ] direct object/file URL و endpoint discovery
- [ ] input حجیم/نامعتبر/HTML/SQL/path/URL
- [ ] log/analytics/cache/clipboard/notification leakage
- [ ] export/delete/consent/retention
- [ ] secret/config exposure در artifact و source map

#### Resilience/Performance

- [ ] retry/backoff/idempotency و duplicate request
- [ ] قطع network/app/process در نقاط حساس
- [ ] provider unavailable/slow/malformed
- [ ] concurrent purchase/booking/progress/import
- [ ] dataset بزرگ و query/pagination boundary
- [ ] startup،page load،API p95،memory و artifact size budget

### ۲۶.۴ قواعد Defect

| Severity | تعریف | سیاست |
|---|---|---|
| Sev0 / Blocker | از دست‌رفتن پول/داده،افشای گسترده،عدم نصب/ورود کل محصول | توقف انتشار؛ owner فوری؛ incident path |
| Sev1 / Critical | bypass امنیت،checkout اصلی خراب،crash تکرارشونده golden flow | RC/GA ممنوع |
| Sev2 / Major | Feature مهم ناقص با workaround دشوار | قبل از GA یا risk acceptance مکتوب |
| Sev3 / Minor | اختلال محدود/ظاهر با workaround | backlog با target release |
| Sev4 / Trivial | polish بدون اثر وظیفه | فقط با اولویت محصول |

برای هر defect:

- [ ] ID،نسخه/build،محیط،داده synthetic و precondition ثبت شود.
- [ ] steps،expected،actual و تکرارپذیری ثبت شود.
- [ ] screenshot/video/log redacted و request/correlation ID پیوست شود.
- [ ] severity و owner توسط انسان تأیید شود.
- [ ] regression test قبل از بستن اضافه شود.
- [ ] نسخه اصلاح و نسخه بازآزمایی ثبت شود.

### ۲۶.۵ قانون تیک تست دستی

AI می‌تواند test case،fixture و automation آماده کند، اما checkbox دستی فقط وقتی
`[x]` می‌شود که رکورد زیر کامل باشد:

```text
Tester:
Date/time/timezone:
Build fingerprint:
Environment/device/browser:
Test data pack:
Result: PASS | FAIL | BLOCKED
Evidence:
Defect IDs:
Notes:
```

---

## ۲۷. Business Roadmap و برنامه درآمد

شناسه‌های `CB-*` کنترل تجاری دائمی‌اند. اجرای هر تحقیق، کمپین، مذاکره یا آزمایش باید
Task Card تاریخ‌دار خودش را داشته باشد؛ نتیجه قدیمی بازار به‌عنوان واقعیت جاری
استفاده نشود.

### ۲۷.۱ نردبان درآمد پیشنهادی

| مرحله | پیشنهاد قابل فروش | مدل درآمد فرضی برای آزمون | پیش‌شرط فروش |
|---|---|---|---|
| A | Theme فروشگاهی مستقل | لایسنس مطابق قوانین کانال + پشتیبانی محدود | Theme RC،demo،docs،support |
| B | Connector + PWA Pack | محصول پایه + تمدید/پشتیبانی در صورت مجازبودن کانال | Core/PWA Gate و onboarding قابل تکرار |
| C | Migration/Setup Service | هزینه راه‌اندازی یک‌باره | Import dry-run/rollback و قرارداد داده |
| D | Managed Android Delivery | setup + نگهداری/نسخه‌دهی | Android Gate،signing متعلق به مشتری |
| E | LMS Add-on | افزونه/بسته جدا + هزینه storage/support | LMS Gate و pilot |
| F | App Builder | اشتراک/credit ساخت + support tier | Builder private beta و unit economics |
| G | Clinic/Psych | قرارداد محدود سازمانی،نه ادعای عمومی | تمام Gateهای حقوقی/بالینی/امنیتی |
| H | Spring Managed Backend | setup/hosting/SLA سازمانی | تقاضای پولی،Ops و restore Gate |

قیمت‌ها تا تکمیل benchmark و قوانین کتبی کانال **فرضیه** هستند. هیچ پلتفرم کم‌اولویت
نباید برای نمایش «کامل بودن محصول» با زیان پشتیبانی عرضه شود.

### ۲۷.۲ محاسبه اجباری اقتصاد هر SKU

```text
Net Revenue =
Gross Sales
- Marketplace/Channel Share
- Refunds
- Payment Fees
- Taxes/Withholding
- Discounts

Contribution Margin =
Net Revenue
- Support Hours × Internal Hourly Cost
- Build/Storage/Notification/Monitoring Variable Cost
- Customer-specific Delivery Cost
```

- [ ] هزینه زمان توسعه در تصمیم payback جدا ثبت شود.
- [ ] setup و customization رایگان داخل قیمت محصول عمومی پنهان نشود.
- [ ] support نامحدود بدون سقف یا SLA فروخته نشود.
- [ ] marketplace دوم فقط وقتی contribution margin کانال اول مثبت است اضافه شود.
- [ ] تصمیم‌ها علاوه بر نرخ فروش، refund،activation،ticket و retention را ببینند.

### ۲۷.۳ چک‌لیست Market و Benchmark

| انجام | Control ID | مجری | فعالیت و خروجی | معیار اعتبار |
|---|---|---|---|---|
| [ ] | `CB-MARKET-BIZ-001` | HUMAN | تعریف ICP برای فروشگاه کوچک،فروشگاه درحال رشد،آموزشگاه و مرکز مشاوره | pain/budget/buyer/trigger/channel مکتوب |
| [ ] | `CB-MARKET-BIZ-002` | BOTH | benchmark تاریخ‌دار افزونه‌های اپ‌ساز WordPress داخلی و خارجی | حداقل ۱۰ رقیب؛ source/date/screenshot؛ بدون کپی کد/دارایی |
| [ ] | `CB-MARKET-BIZ-003` | BOTH | مقایسه feature،قیمت،نوع build،publish،update،support،privacy و review رقبا | داده نامعلوم `UNKNOWN`؛ ادعا بدون منبع صفر |
| [ ] | `CB-MARKET-BIZ-004` | BOTH | benchmark جداگانه حداقل ۵ اپ/پروژه فروشگاهی | journey،retention hook،checkout،ضعف و فرصت |
| [ ] | `CB-MARKET-BIZ-005` | BOTH | benchmark جداگانه حداقل ۵ LMS | enroll،progress،quiz،certificate،pricing و support |
| [ ] | `CB-MARKET-BIZ-006` | BOTH | benchmark جداگانه حداقل ۵ محصول رزرو/مشاوره | booking،privacy،safety،payment؛ فقط ویژگی عمومی |
| [ ] | `CB-MARKET-BIZ-007` | HUMAN | ۱۰–۱۵ مصاحبه مسئله قبل از تثبیت package/pricing | transcript خلاصه و بدون داده حساس؛ الگوی درد تکرارشونده |
| [ ] | `CB-MARKET-BIZ-008` | HUMAN | scoring انتخاب بازار: demand،margin،competition،risk،support | وزن‌ها قبل از امتیازدهی freeze شوند |
| [ ] | `CB-CHANNEL-BIZ-009` | HUMAN/EXTERNAL | دریافت قوانین جاری ژاکت و راست‌چین از منبع رسمی | تاریخ،نسخه،سهم،تسویه،refund،support،exclusivity |
| [ ] | `CB-CHANNEL-BIZ-010` | HUMAN | انتخاب Marketplace اول با scorecard | تصمیم و فرضیات ثبت؛ Marketplace دوم deferred |

### ۲۷.۴ همکاری با پوسته‌های پرفروش

| انجام | Control ID | مجری | فعالیت و خروجی | معیار اعتبار |
|---|---|---|---|---|
| [ ] | `CB-PARTNER-BIZ-011` | HUMAN | shortlist پوسته‌ها براساس فروش قابل‌اثبات،همپوشانی مشتری و کیفیت پشتیبانی | ۱۰ کاندید با منبع و تاریخ |
| [ ] | `CB-PARTNER-QA-012` | BOTH | Compatibility Kit: نسخه‌های WP/Woo/PHP،fixtures و golden flow | نتیجه مستقل برای هر Theme/version |
| [ ] | `CB-PARTNER-BIZ-013` | HUMAN | پیشنهاد همکاری: co-marketing،bundle،referral یا white-label | revenue share،support boundary و data responsibility |
| [ ] | `CB-PARTNER-SEC-014` | BOTH | قرارداد و جریان داده/دسترسی partner | کمینه دسترسی؛ secret و داده مشتری مشترک نشود |
| [ ] | `CB-PARTNER-BIZ-015` | HUMAN | pilot فقط با یک partner قبل از توسعه گسترده | lead→activation→ticket→revenue سنجیده شود |
| [ ] | `CB-PARTNER-QA-016` | BOTH | ادعای سازگاری فقط برای نسخه تست‌شده منتشر شود | badge/matrix تاریخ‌دار و expiry review |
| [ ] | `CB-PARTNER-BIZ-017` | HUMAN | توسعه به ۳–۵ partner فقط پس از pilot مثبت | support capacity و margin مثبت |

### ۲۷.۵ نسخه اختصاصی و کپی داده سایت خود مشتری

هدف این جریان، ساخت artifact تکرارپذیر برای مشتری مشخص است؛ نه fork دائمی source و
نه کپی بدون مجوز. فقط داده‌ای که خود مشتری مالک/مجاز به انتقال آن است وارد Scope
می‌شود.

| انجام | Control ID | مجری | فعالیت و خروجی | معیار اعتبار |
|---|---|---|---|---|
| [ ] | `CB-CUSTOMER-BIZ-018` | HUMAN | سفارش‌نامه شامل domain،مالک داده،Scope،مقصد،retention و مسئول تأیید | رضایت/مجوز کتبی قبل از دسترسی |
| [ ] | `CB-CUSTOMER-SEC-019` | BOTH | روش دسترسی کمینه و زمان‌دار | credential در ticket/chat/repo ذخیره نشود؛ revoke evidence |
| [ ] | `CB-CUSTOMER-DATA-020` | BOTH | export استاندارد سایت مشتری با manifest/checksum | source/domain/schema/time و countها ثبت |
| [ ] | `CB-CUSTOMER-DATA-021` | BOTH | preflight + dry-run + mapping + conflict report | قبل از write تأیید انسانی |
| [ ] | `CB-CUSTOMER-DATA-022` | BOTH | انتقال فقط entityهای مجاز با resume/rollback | reconciliation count و exception list |
| [ ] | `CB-CUSTOMER-PRIVACY-023` | HUMAN | حذف فایل موقت/دسترسی طبق retention قرارداد | deletion log بدون محتوای داده |
| [ ] | `CB-CUSTOMER-CODE-024` | AI | هویت مشتری فقط در overlay/config/resources | هیچ branch/source fork مشتری |
| [ ] | `CB-CUSTOMER-OPS-025` | BOTH | Build/Release fingerprint برای هر تحویل | tenant/template/plugin/manifest/data snapshot/checksum |
| [ ] | `CB-CUSTOMER-QA-026` | HUMAN | UAT روی سایت و artifact همان مشتری | sign-off سناریو و discrepancyها |
| [ ] | `CB-CUSTOMER-BIZ-027` | HUMAN | هزینه migration/customization/support جدا از SKU عمومی | margin سفارش مثبت و Scope creep کنترل شود |

### ۲۷.۶ Marketing،Sales و Customer Success

| انجام | Control ID | مجری | فعالیت و خروجی | معیار اعتبار |
|---|---|---|---|---|
| [ ] | `CB-PRICING-BIZ-028` | HUMAN | قیمت‌گذاری از خانواده Theme/Plugin/client، قابلیت‌های انتخابی و targetهای Builder تشکیل شود؛ تعداد بسته ثابت و فرضی به کاربر تحمیل نشود. | هر بسته ICP و margin مشخص دارد |
| [ ] | `CB-BRAND-BIZ-029` | HUMAN | naming،positioning،proof و ادعاهای قابل اثبات | ادعای آینده/تأییدنشده صفر |
| [ ] | `CB-DEMO-BIZ-030` | BOTH | demo shop-only سریع،resettable و synthetic | بدون داده مشتری/secret؛ CTA قابل اندازه‌گیری |
| [ ] | `CB-CONTENT-BIZ-031` | HUMAN | تقویم landing،مستند،ویدئو،FAQ،comparison و case study | owner/date/KPI و update trigger |
| [ ] | `CB-SEO-BIZ-032` | HUMAN | keyword/problem cluster و صفحات فنی/راهنما | intent→page→CTA→conversion |
| [ ] | `CB-SALES-BIZ-033` | HUMAN | pipeline lead→qualified→demo→trial→paid→renewed | تعریف stage و lost reason یکسان |
| [ ] | `CB-SUPPORT-BIZ-034` | HUMAN | channel،ساعات،SLA،severity،escalation و out-of-scope | ظرفیت هفتگی و cost/ticket |
| [ ] | `CB-SUCCESS-BIZ-035` | HUMAN | onboarding checklist و activation milestone | time-to-value و completion rate |
| [ ] | `CB-SUCCESS-BIZ-036` | HUMAN | review روز ۷/۳۰/۹۰ برای مشتری پولی | adoption،risk،feedback،renewal intent |
| [ ] | `CB-ROADMAP-BIZ-037` | HUMAN | review ماهانه roadmap با revenue/support/usage/security | Keep/Iterate/Stop برای هر bet |
| [ ] | `CB-FINANCE-BIZ-038` | HUMAN | P&L و unit economics ماهانه به تفکیک SKU/channel | gross و contribution اشتباه گرفته نشوند |

### ۲۷.۷ KPIهای حداقلی

| مرحله | KPIهای تصمیم |
|---|---|
| جذب | qualified leads،demo booking،cost/lead،partner referrals |
| تبدیل | trial/demo→paid،زمان تصمیم،lost reason،discount |
| فعال‌سازی | install success،time-to-first-value،import success |
| کیفیت | crash-free،build success،payment success،rollback،Sev0/1 |
| پشتیبانی | tickets/activation،first response،resolution time،cost/customer |
| درآمد | gross،net،refund،ARPA،contribution margin،payback |
| نگهداشت | update adoption،renewal،retention،churn reason |
| Feature | LMS completion،booking completion،PWA install—not vanity page views |

هر گزارش باید کنار KPI،بازه زمانی،تعریف denominator،حجم نمونه و کیفیت داده را نشان
دهد. تا sample کوچک است، نتیجه «نشانه» است نه قطعیت آماری.

### ۲۷.۸ Gate تجاری عمومی

- [ ] ICP و مسئله با مصاحبه تأیید شده است.
- [ ] offering،Scope و non-goal قابل فهم‌اند.
- [ ] قیمت با channel share/refund/support هنوز margin مثبت دارد.
- [ ] delivery و onboarding قابل تکرارند.
- [ ] support capacity قبل از کانال یا partner بعدی وجود دارد.
- [ ] telemetry و feedback قانونی،کمینه و قابل اقدام‌اند.
- [ ] اگر KPI ناموفق است، `ITERATE/STOP` به‌اندازه `BUILD MORE` گزینه واقعی است.

### ۲۷.۹ اتصال Controlهای تجاری به Gateهای فنی

این Controlها اختیاری و تزئینی نیستند:

| Gate/اقدام | Controlهای اجباری |
|---|---|
| Gate فاز صفر | `CB-MARKET-BIZ-001`، `CB-MARKET-BIZ-007/008` و شروع `CB-CHANNEL-BIZ-009` |
| submission و Gate فاز ۱۰ | `CB-MARKET-BIZ-002/003`، `CB-CHANNEL-BIZ-009/010`، `CB-PRICING-BIZ-028` و `CB-SUPPORT-BIZ-034` |
| هر ادعای compatibility/partner | `CB-PARTNER-BIZ-011` تا `CB-PARTNER-QA-016` برای همان Theme/version |
| Gate B مهاجرت مشتری | `CB-CUSTOMER-BIZ-018` تا `CB-CUSTOMER-BIZ-027` برای همان engagement |
| تحویل Android/Builder مشتری | حداقل `CB-CUSTOMER-BIZ-018/019` و `CB-CUSTOMER-CODE-024` تا `CB-CUSTOMER-QA-026` |
| توسعه به marketplace/partner دوم | `CB-FINANCE-BIZ-038` + شروط پایداری و ظرفیت فاز ۱۰ |

Controlی که evidence آن منقضی یا متعلق به مشتری/نسخه دیگری است، Gate جدید را پاس
نمی‌کند.

---

## ۲۸. الگوهای اجرایی قابل کپی

### ۲۸.۱ قانون شکستن Task جدول به کار اتمیک

هر ردیف جدول اگر بیش از Size `M` شد، قبل از تحویل به AI به child Task تقسیم شود:

```text
<TASK-ID>.A  Characterization/Test
<TASK-ID>.B  Domain/Backend implementation
<TASK-ID>.C  Client/UI implementation
<TASK-ID>.D  Migration/Compatibility
<TASK-ID>.E  Automated verification
<TASK-ID>.F  Manual QA handoff
<TASK-ID>.G  Documentation/Evidence
```

این حروف ترتیب اجباری نیستند؛ dependency هر child باید صریح باشد. Parent تا
`DONE`شدن تمام childهای لازم تیک نمی‌خورد.

### ۲۸.۲ قالب Manual Test Case

```markdown
# MTC-<AREA>-<NUMBER> — <عنوان>

- Related requirement/task:
- Risk/priority:
- Tester authority: HUMAN
- Preconditions:
- Build fingerprint:
- Environment/device/browser:
- Data pack/account role:

## Steps
1.
2.
3.

## Expected result per step
1.
2.
3.

## Cleanup/reset

## Execution record
- Tester:
- Date/time/timezone:
- Result: PASS | FAIL | BLOCKED
- Evidence:
- Defect IDs:
- Notes:
```

### ۲۸.۳ قالب Business Experiment

```markdown
# EXP-<NUMBER> — <عنوان>

- Owner:
- Segment:
- Hypothesis:
- One variable being changed:
- Baseline:
- Primary KPI:
- Guardrail KPI:
- Sample/window:
- Cost/budget ceiling:
- Start condition:
- Stop condition:
- Success threshold fixed before launch:
- Data/privacy review:

## Result
- Actual sample/window:
- Evidence:
- Outcome: KEEP | ITERATE | STOP | INCONCLUSIVE
- Decision and next task:
```

### ۲۸.۴ قالب Phase Gate

```markdown
# GATE-P<PHASE>-<DATE>

- Candidate versions/artifact fingerprints:
- Gate owner:
- Reviewers:
- Scope:
- Deferred items:

## Evidence
- Functional:
- Automated tests:
- Manual QA:
- Security/privacy:
- Migration/rollback:
- Performance/reliability:
- Documentation/support:
- Business/customer:
- Open defects by severity:

## Decision
- PASS | CONDITIONAL_PASS | FAIL
- Conditions/risk acceptances:
- Rollback/stop trigger:
- Next review date:
- Sign-off:
```

`CONDITIONAL_PASS` برای Sev0/Sev1، پرداخت تأییدنشده،مهاجرت بدون backup،secret
ناامن یا داده سلامت بدون sign-off مجاز نیست.

### ۲۸.۵ قالب Release Candidate

```markdown
# RC-<STREAM>-<VERSION>

- Source commit/tag:
- Dependency lock/SBOM:
- Build environment/toolchain:
- Artifact paths/checksums:
- Manifest/API/Seed format versions:
- Supported compatibility matrix:
- Migration from:
- Automated report:
- Manual report:
- Known issues:
- Security/privacy review:
- Store/marketplace metadata:
- Rollout cohort:
- Kill switch:
- Rollback artifact/procedure:
- Observation window and owner:
```

### ۲۸.۶ ساختار Evidence

```text
docs/evidence/<TASK-ID>/
  summary.md
  commands.md
  automated/
  manual/
  screenshots/
  security/
  review.md
```

- [ ] `commands.md` شامل command،cwd،زمان،exit code و خلاصه خروجی است.
- [ ] فایل حجیم test report در artifact CI نگه‌داری و از summary لینک شود.
- [ ] screenshot حاوی token/email/phone/order واقعی redacted شود.
- [ ] Evidence قابل بازتولید و به commit/build fingerprint متصل باشد.
- [ ] secret،keystore،DB dump یا داده مشتری در `docs/evidence` ممنوع است.

### ۲۸.۷ قالب گزارش تکمیل AI

```text
Task ID:
Final status:
Outcome:
Files changed:
Scope deviations: NONE | ...
Commands run + exit codes:
Automated tests:
Manual QA: NOT_REQUIRED | AWAITING_MANUAL_QA
Acceptance criteria:
Security/privacy/migration notes:
Evidence paths:
Remaining blockers/risks:
Rollback:
Suggested next READY task:
```

---

## ۲۹. صف شروع تاریخی پیش از بازبرنامه‌ریزی

این صف پاسخ عملی به «فردا از کجا شروع کنم؟» است. فقط اولین Task `READY` می‌شود؛
پس از ثبت Evidence و تأیید completion authority، Task بعدی آماده می‌شود. برای
سرعت، کارهای `HUMAN` مستقل می‌توانند هم‌زمان با inventory خواندنی AI انجام شوند،
اما دو Task کدنویسی پرریسک هم‌زمان روی یک surface اجرا نشوند.

### Checkpoint A — شناخت و حفاظت از وضعیت موجود

| ترتیب | Task ID | اقدام بعدی | شرط عبور |
|---:|---|---|---|
| ۱ | `P00-PROGRAM-DISC-001` | state دو repo،branch/commit،dirty files،remote و دستورهای مفقود را ثبت کن | فقط فایل baseline تغییر کند؛ هیچ cleanup/reset |
| ۲ | `P00-PROGRAM-DISC-002` | applicationId/bundleId/store/signing/domain/artifact قبلی را با مالک انسانی inventory کن | تمام نامعلوم‌ها `UNKNOWN`،نه حدس |
| ۳ | `P00-PROGRAM-ADR-003` | نسخه اول را به Shop + WordPress Theme/Plugin + PWA محدود کن | Product owner Scope را تأیید کند |
| ۴ | `P00-ARCH-ADR-004` | ADR دو Backend Profile،Manifest،Theme/Core و overlay را تصویب کن | Tech/Product sign-off |

### Checkpoint B — نقشه واقعی Feature،API،داده و تست

| ترتیب | Task ID | اقدام بعدی | شرط عبور |
|---:|---|---|---|
| ۵ | `P00-MANIFEST-DISC-005` | feature/route/API/DI consumer inventory | path/line evidence و owner |
| ۶ | `P00-CORE-DISC-006` | API contract snapshot و mismatch report | نمونه redacted و endpoint map |
| ۷ | `P00-SECURITY-DISC-013` | طبقه‌بندی داده،secret metadata و threat surface | بدون secret value |
| ۸ | `P00-QA-DISC-007` | Test Strategy،severity و smoke shop-only | reviewer انسانی |
| ۹ | `P00-QA-DATA-008` | fixture و accountهای synthetic | resettable و فاقد داده واقعی |
| ۱۰ | `P00-QA-OPS-010` | environment/device/browser matrix | نسخه‌های پشتیبانی‌شده تصمیم‌گیری شوند |

### Checkpoint C — Baseline تکرارپذیر و اولین اصلاح کم‌خطر

| ترتیب | Task ID | اقدام بعدی | شرط عبور |
|---:|---|---|---|
| ۱۱ | `P00-QA-OPS-009` | build/testهای موجود را بدون اصلاح کد اجرا و نتیجه ثبت کن | command/cwd/exit code/commit |
| ۱۲ | `P00-PROGRAM-OPS-012` | policy Evidence،backup و restore روی synthetic | restore آزمایشی |
| ۱۳ | `P00-QA-MANUAL-018` | exploratory baseline فعلی را بدون fix اجرا کن | tester/build/matrix/evidence و defect IDs |
| ۱۴ | `P00-PROGRAM-CODE-011` | mismatch نسخه Theme را با یک منبع حقیقت رفع کن | test/ZIP/smoke؛ رفتار محصول ثابت |
| ۱۵ | `P00-OBSERVABILITY-ADR-014` | event dictionary و تفکیک log/audit/analytics | privacy review |

### Checkpoint D — فرضیه بازار هم‌زمان با آماده‌سازی فنی

| ترتیب | Task ID | اقدام بعدی | شرط عبور |
|---:|---|---|---|
| ۱۶ | `P00-BUSINESS-BIZ-015` | SKU/pricing/support/unit economics نسخه صفر | فرمول‌ها و فرضیات قابل تغییر |
| ۱۷ | `P00-BUSINESS-BIZ-016` | ۱۰ lead و ۳–۵ design partner کاندید | segment و رضایت تماس |
| ۱۸ | `P00-BUSINESS-BIZ-017` | شرایط جاری کتبی ژاکت/راست‌چین | source/date؛ بدون انتخاب شتاب‌زده |
| ۱۹ | `P00-PROGRAM-GATE-019` | جلسه Gate فاز صفر | همه P0 فاز صفر Done |

### Checkpoint E — صف امنیت قبل از refactor گسترده

پس از Gate فاز صفر، این Taskها **یکی‌یکی** و با تست regression اجرا شوند:

| ترتیب | Task ID | موضوع |
|---:|---|---|
| ۲۰ | [x] `P01-SECURITY-DISC-001` | تبدیل یافته‌های P0 به ticket خصوصی اتمیک |
| ۲۱ | [x] `P01-SECURITY-OPS-002` | محدودکردن Spring فعلی در صورت public بودن |
| ۲۲ | [x] `P01-SECURITY-CODE-003` | redaction و حذف log حساس |
| ۲۳ | [x] `P01-SECURITY-CODE-004` | TLS/cleartext/trust policy |
| ۲۴ | [x] `P01-SECURITY-CODE-005` | token storage و host binding |
| ۲۵ | [x] `P01-SECURITY-CODE-006` | بستن API origin override |
| ۲۶ | [x] `P01-PAYMENT-CODE-007` | بی‌اعتمادکردن نتیجه deep link |
| ۲۷ | [x] `P01-PAYMENT-CODE-008` | پاک‌کردن cart فقط پس از verify |
| ۲۸ | [x] `P01-PAYMENT-CODE-009` | یکسان‌سازی callback و تست lifecycle |
| ۲۹ | [x] `P01-WPPLUGIN-SEC-010` | JWT hardening |
| ۳۰ | [x] `P01-WPPLUGIN-SEC-011` | OTP hardening |
| ۳۱ | [x] `P01-WPPLUGIN-SEC-012` | CORS tenant allowlist |
| ۳۲ | [x] `P01-WPPLUGIN-SEC-013` | role/capability matrix |
| ۳۳ | [x] `P01-WPPLUGIN-SEC-014` | IDOR/ownership |
| ۳۴ | [x] `P01-WPPLUGIN-CODE-015` | Wallet قطعی Scope fail-closed؛ legacy حذف محکم |
| ۳۵ | [x] `P01-WPPLUGIN-CODE-016` | Booking خارج Scope fail-closed؛ legacy فعال اتمیک |
| ۳۶ | [x] `P01-PAYMENT-SEC-017` | amount/reference/replay |
| ۳۷ | [x] `P01-WPPLUGIN-SEC-018` | بستن کامل surfaceهای LMS/Clinic/Psych تا فاز مربوط |
| ۳۸ | [x] `P01-SECURITY-CODE-019` | حذف secret/defaultهای artifact |
| ۳۹ | [x] `P01-QA-AUTO-020` | مجموعه regression امنیت |
| ۴۰ | [x] `P01-QA-MANUAL-021` | اجرای انسانی سناریوهای حمله/خطا |
| ۴۱ | [x] `P01-SECURITY-SEC-022` | review مستقل diff و threat model |
| ۴۲ | [x] `P01-SECURITY-GATE-023` | Gate امنیت؛ P0 باز صفر |

بعد از شماره ۴۲، ترتیب ادامه دقیقاً Gateهای فازهای ۲ تا ۱۷ این سند است. Task فاز
بعد فقط وقتی `READY` می‌شود که Gate dependency آن `PASS` باشد؛ فعالیت‌های تحقیق
بازار مجازند موازی بمانند.

### اولین Task آماده تحویل به AI

```text
Task ID: P00-PROGRAM-DISC-001
Mode: Read-only discovery + documentation
Allowed write scope:
D:\Android\AndroidStudioProjects\kmp-shop\docs\baseline\repository-state.md

Required repositories:
D:\Android\AndroidStudioProjects\kmp-shop
D:\Android\AndroidStudioProjects\ShopServer\Shop

Required output:
- timestamp/timezone
- resolved Git roots
- branch،HEAD،remote metadata
- git status با تفکیک user-owned changes
- top-level module/package inventory
- existing release artifacts/workflows
- instruction files found/missing،از جمله RTK.md
- unknowns و human questions

Forbidden:
- تغییر source/config
- clean/reset/checkout/stash
- build/dependency download
- نمایش secret
- تیک‌زدن Taskهای دیگر

Verification:
- git status قبل و بعد از Task از نظر source یکسان باشد
- تمام pathها و commitها قابل بازبینی باشند
- فایل خروجی secret/PII نداشته باشد

Final status:
- DONE فقط پس از review انسانی repository-state.md
- در غیر این صورت IN_REVIEW یا BLOCKED
```

---

## ۳۰. ریتم کار روزانه، هفتگی و Release

### هر روز توسعه

- [ ] حداکثر یک Task کدنویسی پرریسک `IN_PROGRESS` برای هر surface.
- [ ] شروع روز: `git status`،Task Card و baseline.
- [ ] پایان Task: test/evidence/rollback و handoff تست دستی.
- [ ] پایان روز: blocker،تصمیم و next `READY` ثبت شود.
- [ ] تغییر بدون Task ID به release branch وارد نشود.

### هر هفته

- [ ] triage defect/security/dependency.
- [ ] مرور Taskهای `BLOCKED` و حذف blocker یا تصمیم `DEFERRED`.
- [ ] demo خروجی قابل استفاده،نه صرفاً diff.
- [ ] مرور metricهای کیفیت و business با denominator.
- [ ] به‌روزرسانی risk register و ADR در صورت تغییر.
- [ ] مرور capacity پشتیبانی و design partner feedback.
- [ ] backup/restore یا incident drill طبق cadence.

### قبل از هر RC

- [ ] scope freeze و changelog.
- [ ] dependency/secret/license/SBOM scan.
- [ ] fresh install و upgrade از نسخه‌های پشتیبانی‌شده.
- [ ] full regression + accessibility + performance.
- [ ] privacy/security/marketplace declarations با رفتار واقعی تطبیق داده شود.
- [ ] artifact،checksum،provenance و rollback آماده باشد.
- [ ] support،FAQ،known issues و escalation آماده باشد.
- [ ] rollout cohort،observation window و stop trigger مشخص باشد.

### بعد از هر انتشار

- [ ] production smoke غیرمخرب.
- [ ] crash/error/payment/build/import alertها بررسی شوند.
- [ ] ticket/refund/activation و feedback مرور شوند.
- [ ] regression escaping به test suite افزوده شود.
- [ ] تصمیم `KEEP / ITERATE / ROLLBACK / REMOVE` ثبت شود.
- [ ] فقط سپس Feature یا فاز بعدی آغاز شود.

---

## ۳۱. معیار پایان کل برنامه

«پایان» به‌معنای انتشار هم‌زمان همه پلتفرم‌ها نیست. برنامه وقتی موفق است که:

- [ ] Theme/Connector/PWA به‌صورت مستقل قابل نصب،ارتقا،rollback و پشتیبانی باشند.
- [ ] Android و Builder فقط در صورت تقاضا و Gateهای خودشان عرضه شده باشند.
- [ ] Featureهای Shop/LMS/Clinic/Psych مستقل،server-enforced و default-safe باشند.
- [ ] Spring/iOS/Desktop یا Gate تولید را پاس کرده‌اند یا با دلیل تجاری
  `DEFERRED_BY_BUSINESS` شده‌اند.
- [ ] هر SKU نسخه،artifact،compatibility،support و اقتصاد مستقل دارد.
- [ ] هیچ Sev0/Sev1 باز،secret شناخته‌شده،مهاجرت بدون backup یا payment بدون verify
  در surface منتشرشده وجود ندارد.
- [ ] تصمیم‌های roadmap بر شواهد کاربر،کیفیت و contribution margin متکی‌اند.
- [ ] مشتری برای update یا دریافت داده خودش به fork،فرد خاص یا دسترسی دائمی شما
  وابسته نیست.

این فایل یک سند زنده است. هر تغییر ترتیب فاز،Gate،Scope یا Risk Acceptance باید با
تاریخ،مالک و دلیل ثبت شود؛ تیک‌ها جایگزین Evidence نیستند.

<a id="manual"></a>

## راهنمای جامع بررسی و تست دستی Carmilla — فازهای ۰۰ تا ۱۰

> تاریخ تهیه: ۱۴۰۵/۰۶/۱۷ — ۲۰۲۶/۰۹/۰۸
> دامنه: مخزن `kmp-shop`، محصولات WordPress، کلاینت KMP، Web/PWA و کنترل‌های تجاری تا پایان فاز ۱۰
> وضعیت سند: سناریوهای آزمون و مشاهدات تاریخ‌دار
> منابع: `docs/tasks.md`، کارت‌های هر Task، `docs/tasks.md#acceptance`، `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`، سورس فعلی پروژه و یادداشت «موارد بررسی شاپ»

---

## ۱. این سند را چگونه استفاده کنم؟

- `[x]` یعنی وجود کد، سند یا نتیجه محدود توسط ممیزی فعلی مشاهده شده است؛ لزوماً به معنی آماده انتشار بودن کل فاز نیست.
- `[ ]` یعنی باید شما اجرا، مشاهده یا تأیید کنید.
- `⛔` یعنی قبل از اجرای تست دستی یک نقص فنی یا کمبود Evidence باید برطرف شود.
- `⚠️` یعنی نتیجه فعلی محدود، مشروط یا دارای تناقض سندی است.
- هر تست را فقط وقتی تیک بزنید که نتیجه مورد انتظار را دیده و Evidence آن را ذخیره کرده باشید.
- اگر نتیجه شکست خورد، checkbox را خالی بگذارید و شناسه نقص، توضیح و مسیر Evidence را ثبت کنید.
- هیچ داده، شماره موبایل، کلید API، رمز، اطلاعات بیمار یا مشتری واقعی را در Evidence قرار ندهید.
- نتیجهٔ گیت را با نسخه، دامنه و مرجع تأیید در شواهد آن بخوانید. تأیید انسانی برای تصمیم مالک و سناریوهای وابسته به کاربر یا محیط خارجی لازم است. فهرست سناریوها برای بازآزمایی هر بیلد قابل استفاده است.

### آخرین نتیجهٔ قابل بازتولید

[بازآزمایی](evidence/AUDIT-00-10-DIST/summary.md) و [ماتریس سازگاری](PRODUCT_COMPATIBILITY_FA.md) دامنهٔ بررسی را مشخص می‌کنند. تأییدهای تاریخ‌دار مربوط به همان نسخه‌اند. برای نسخهٔ جدید در محیط واقعی، نتیجهٔ هر مورد زیر را با شناسهٔ ساخت ثبت کنید.

### مشخصات اجرای فعلی

- نام تستر: `........................................`
- تاریخ شروع: `........................................`
- Commit/Build fingerprint: `........................................`
- نام محیط: `Local / Staging / RC / ................................`
- URL وردپرس تستی: `........................................`
- نسخه WordPress/PHP/WooCommerce: `........................................`
- دستگاه‌ها و مرورگرها: `........................................`
- مسیر پوشه Evidence این نوبت: `........................................`

### قالب ثبت نتیجه هر نقص

- شناسه نقص: `BUG-........`
- فاز و شماره تست: `P.. / T..`
- شدت: `Sev0 / Sev1 / Sev2 / Sev3`
- نتیجه واقعی: `........................................`
- نتیجه مورد انتظار: `........................................`
- مراحل بازتولید: `........................................`
- Screenshot/Video/Log پاک‌سازی‌شده: `........................................`
- وضعیت: `Open / Fixed / Retested / Accepted Risk`

---

## ۲. داشبورد وضعیت فعلی

| فاز | وضعیت ثبت‌شده در صف | نتیجه ممیزی فعلی | تصمیم فعلی |
|---|---|---|---|
| P00 | ۱۹ Task اصلی و تمام ۶۴ زیرتسک (مجموعاً ۸۳ تسک)، همگی `DONE` | اسناد پایه، شواهد و تأیید کامل؛ P00-T01 تا P00-T09 همگی پاس شدند | تکمیل قطعی و رسمی فاز ۰۰؛ Gate در `docs/evidence/P00-PROGRAM-GATE-019/summary.md` برابر `PASS` است |
| P01 | ۳۸ `DONE` در سطح routing/baseline | تمام ۳۸ تسک صف فاز ۰۱ بسته شدند و انتقال کنترل‌ها به فازهای مالک در `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` مستند شد | در P01 کار اجرایی باقی نمانده و صف `DONE` است؛ شواهد اجرایی امنیت/پرداخت به تناسب پیشرفت فازهای مقصد ارزیابی می‌شوند |
| P02 | ۱۵۰ `DONE` و ۰ `TODO` | هر ۸ کارت باز ممیزی ۲۷ دسامبر با اصلاح `architectureCheck` و قفل `eol=lf` در `.gitattributes` بسته شدند و PR #45 (`6247868e`) ۳۶/۳۶ سبز شد. | گیت جاری و تاریخی `PASS`؛ ۴ استثنای معماری در `P09-QA-GATE-018` ردیابی می‌شوند. [شواهد گیت](evidence/P02-CORE-GATE-018/summary-20261227.md) |
| P03 | ۴۰ کارت `DONE` و ۰ کارت `TODO` | هر ۹ کارت باز ممیزی ۲۶ دسامبر با PR #46 (`b7e3b13f` — ۳۶/۳۶ سبز)، تأیید مالک `018` و QA زندهٔ ۳ حالت WordPress (`30/30 PASS`) بسته شدند. | گیت جاری `PASS`؛ [شواهد گیت](evidence/P03-MANIFEST-GATE-022/summary-20261227.md) |
| P04 | ۸۵ `DONE` و ۲ `BLOCKED` | Theme، Plugin و co-install با ZIP و checksum مستقل تأیید شدند | `PASS` در دامنهٔ پایه. [شواهد](evidence/P04-WORDPRESS-GATE-037/summary.md) |
| P05 | ۲۳ `DONE` و ۴ `BLOCKED` | Core و زرین‌پال در سه حالت میزبان تأیید شدند | گیت Core `PASS`؛ دیجی‌پی، اسنپ‌پی و SEP تعلیق‌شده و غیرفعال. [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| P06 | ۱۶ `DONE` | چک‌های Docker و فرم زندهٔ WordPress پاس شدند | `PASS` برای پیام‌رسانی مشترک با provider شبیه‌سازی‌شده در sandbox. [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md) |
| P07 | ۳۰ `DONE` | Seed/Import و مهاجرت با دادهٔ مصنوعی ارزیابی شدند | هر دو گیت `PASS` در دامنهٔ فنی. [Gate A](evidence/P07-SEED-GATE-026/summary.md) · [Gate B](evidence/P07-MIGRATION-GATE-027/summary.md) |
| P08 | ۲۵ `DONE` · [Push](evidence/P08-PWA-CODE-011/summary.md) | تأیید تاریخی RC وردپرس | `PASS` در دامنهٔ WordPress؛ Spring عملیاتی در P15 و پیگیری CSP در P10. [شواهد](evidence/P08-PWA-GATE-019/summary.md) |
| P09 | ۲۲ `DONE` و ۱ `BLOCKED` · [ممیزی مجدد](evidence/AUDIT-P09/summary.md) | رگرسیون ترکیب‌های تست‌شده با تصمیم مالک بسته شد | `PASS`؛ پیگیری‌های منتقل‌شده در P10 و P15. [شواهد](evidence/P09-QA-GATE-018/summary.md) |
| P10 | ۵ `DONE`، ۱۳ `AWAITING_MANUAL_QA` و ۶ `BLOCKED` · [بازبینی انتشار](evidence/AUDIT-P10/summary.md) | دمو و ساخت RC نیازمند تأیید مجدد هستند | گیت تجاری در انتظار تأیید است؛ انتشار `1.0.0` تأیید نشده است. [شواهد تطبیق](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md) |

### توقف‌گاه‌های بحرانی قبل از شروع QA نهایی

- [x] خطای نحوی `wordpress/carmilla-theme/functions.php` در خطوط bootstrap برطرف و با `php -l` تأیید شده است. Evidence: `docs/evidence/QA-CRITICAL-GATES-20261012/P04-theme-php-lint.md`
- [x] فایل‌های Migration فاز ۰۷ بازسازی و تمام فایل‌ها با `php -l` و smoke test واقعی تأیید شده‌اند. Evidence: `docs/evidence/QA-CRITICAL-GATES-20261012/P07-migration-recovery.md`؛ QA انسانی روی دادهٔ واقعی همچنان الزامی است.
- [x] ZIPهای Theme و Bridge دوباره ساخته شده‌اند و Shared Core داخل هر دو ZIP وجود دارد. Evidence: `docs/evidence/QA-CRITICAL-GATES-20261012/P04-zip-shared-core.md`
- [x] تناقض وضعیت بین `docs/tasks.md`، خود کارت‌ها و Master Checklist رفع شده است. Evidence: `docs/evidence/QA-CRITICAL-GATES-20261012/status-reconciliation.md`
- [x] پیام‌رسانی P06 در محدودهٔ گیت با تنظیمات، سطح دسترسی، secret، queue و provider mapping تأیید شد. [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md)
- [x] گیت RC وردپرس و گیت رگرسیون با شواهد ثبت شدند. [P08](evidence/P08-PWA-GATE-019/summary.md) · [P09](evidence/P09-QA-GATE-018/summary.md)
- [ ] هدر CSP روی reverse proxy محیط‌های staging و production بررسی شود.
- [ ] گیت تجاری P10 تأیید شود و برای انتشار پایدار tag، آرتیفکت، checksum، SBOM و smoke همان نسخه ثبت شوند.

ادعای انتشار پایدار به شواهد فوق و محدودهٔ SKUهای تأییدشده وابسته است.


---

## ۳. آماده‌سازی محیط و Evidence

### ۳.۱ ابزارهای لازم

- [ ] Java/JDK سازگار نصب است و `java -version` بدون خطا اجرا می‌شود.
- [ ] Android SDK و یک Emulator با API 24 و یک Emulator/دستگاه جدیدتر آماده است.
- [ ] Node.js و npm نصب‌اند.
- [ ] مرورگرهای Playwright نصب شده‌اند: `npx playwright install`.
- [ ] Docker Desktop روشن است و `docker info` موفق است.
- [ ] Git Bash یا WSL برای اجرای اسکریپت‌های ZIP موجود است.
- [ ] یک محیط WordPress تمیز و یک محیط Staging مجزا دارید.
- [ ] برای پرداخت، پیامک و ایمیل فقط sandbox/test credential دارید.

### ۳.۲ داده‌های تست

- [ ] حساب‌های مصنوعی Guest، Customer، Shop Manager و Administrator ساخته شده‌اند.
- [ ] یک محصول ساده، یک محصول متغیر، یک محصول دیجیتال و یک محصول ناموجود ساخته شده است.
- [ ] یک کد تخفیف مصنوعی و چند آدرس ساختگی آماده است.
- [ ] داده‌های clinic/psych کاملاً مصنوعی‌اند و به شخص واقعی تعلق ندارند.
- [ ] قبل از تست Migration و Upgrade از DB و `wp-content` نسخه پشتیبان گرفته شده است.

### ۳.۳ ثبت baseline مخزن

```powershell
git status --short
git log -1 --oneline
git tag --list
```

- [ ] خروجی سه فرمان بالا در Evidence ذخیره شده است.
- [ ] تغییرات موجود کاربر شناسایی شده و هیچ‌کدام پاک یا overwrite نشده‌اند.
- [ ] Commit و timestamp همه artifactهای مورد تست ثبت شده است.

---

## ۴. مرحله Build و کنترل خودکار مشترک

### ۴.۱ کامپایل KMP

```powershell
.\gradlew.bat :composeApp:compileKotlinJs :composeApp:compileKotlinJvm
```

- [x] این فرمان در ممیزی ۲۰۲۶/۰۹/۰۸ با `BUILD SUCCESSFUL` اجرا شد.
- [ ] فرمان را روی Commit مورد تحویل خودتان دوباره اجرا و log کامل را ذخیره کنید.

### ۴.۲ ساخت Android Debug برای smoke test

```powershell
.\gradlew.bat :androidApp:assembleDebug
```

- [ ] build با exit code صفر تمام می‌شود.
- [ ] APK خروجی پیدا و نام، اندازه و SHA256 آن ثبت می‌شود.
- [ ] APK روی دستگاه API 24 و دستگاه جدید نصب و اجرا می‌شود.

### ۴.۳ ساخت نسخه Web/PWA

```powershell
.\gradlew.bat :composeApp:jsBrowserDistribution
```

- [ ] خروجی production وب ساخته می‌شود.
- [ ] مسیر واقعی خروجی با runbook تطبیق داده می‌شود.
- [ ] فایل‌های `index.html`، JS bundle، manifest، Service Worker، icon و app-config موجودند.

### ۴.۴ lint همه فایل‌های PHP با Docker

```powershell
docker run --rm -v "${PWD}:/app" -w /app php:8.1-cli sh -lc "find wordpress -name '*.php' -print0 | xargs -0 -n1 php -l"
```

- [ ] تمام فایل‌های PHP عبارت `No syntax errors detected` دارند.
- [ ] هر خطای syntax قبل از ساخت ZIP اصلاح شده است.
- [ ] مشخصاً Theme bootstrap و پوشه `includes/Migration` بدون خطا هستند.

### ۴.۵ ساخت ZIPهای WordPress

```powershell
bash wordpress/build-theme-zip.sh
bash wordpress/build-bridge-zip.sh
```

- [ ] هر دو فرمان exit code صفر دارند.
- [ ] `wordpress/carmilla-theme.zip` و `wordpress/carmilla-bridge.zip` تازه تولید شده‌اند.
- [ ] داخل هر دو ZIP فایل `packages/carmilla-core/Carmilla_Kernel.php` وجود دارد.
- [ ] فایل توسعه، log، secret، test data واقعی و `.git` داخل ZIP نیست.
- [ ] SHA256 هر دو ZIP ثبت شده است.

### ۴.۶ محیط Docker وردپرس

```powershell
docker compose -f tools/test-env/docker-compose.yml down -v
docker compose -f tools/test-env/docker-compose.yml up -d
```

- [ ] WordPress و MariaDB بدون crash بالا می‌آیند.
- [ ] log کانتینرها خطای Fatal PHP یا loop مهاجرت ندارد.
- [ ] قبل از هر matrix مهم، محیط با volume تمیز دوباره ساخته می‌شود.

### ۴.۷ Playwright PWA

```powershell
npx playwright install
npm run test:e2e:fake
```

- [x] تولید فایل PWA در ممیزی فعلی موفق شد.
- [ ] هر ۲۸ تست واقعاً اجرا شوند و صرفاً به علت نبود browser skip/fail نشوند.
- [ ] assertionهای placeholder مانند `expect(true)` با آزمون رفتار واقعی جایگزین شده باشند.
- [ ] نتیجه fixture به‌عنوان نتیجه production ثبت نشود.

---

# ۵. چک‌لیست فاز به فاز

<a id="manual-00"></a>

## فاز ۰۰ — Baseline، Scope، QA و Business Foundation

### آنچه موجود یا انجام‌شده است

- [x] ۱۹ Task اصلی تاریخی فاز صفر و تمام ۶۴ کارت جبرانی و زیرتسک (مجموعاً ۸۳ تسک) در صف همگی `DONE` و با شواهد کامل بسته شده‌اند.
- [x] Test Strategy، Test Data، Reference Environments و exploratory checklist وجود دارند.
- [x] در Master Checklist، Gate تاریخی فاز صفر `PASS` ثبت شده است؛ این ثبت به‌تنهایی تأیید بازبینی جاری نیست.
- [x] ثبت قبلی تستر برای `P00-QA-MANUAL-018` وجود دارد.

### وضعیت فعلی و موارد باقی‌مانده — ۲۷ اکتبر ۲۰۲۶

تطبیق جاری [صف](tasks.md) و کارت‌های `docs/tasks/P00-*.md` نشان می‌دهد همهٔ ردیف‌های فاز ۰۰ در وضعیت `DONE` هستند و ردیف `READY`، `TODO`، `BLOCKED` یا `AWAITING_MANUAL_QA` در این فاز باقی نمانده است. شمارش‌ها شامل والد و زیرکارت هستند و درصد پیشرفت محسوب نمی‌شوند.

زنجیرهٔ ورود PWA/WordPress با شواهد بازبینی‌شده و QA محلیِ disposable در `P00-PWA-AUTH-QA-023` تکمیل شده است. این نتیجه فقط برای محیط و build ثبت‌شده معتبر است؛ هر تغییر در مسیر احراز هویت، host، cookie policy یا artifact باید بازآزمایی P00-T05 را فعال کند.

در بازبینی نهایی، credential آزمایشی قدیمی از کارت‌ها و Evidence حذف شد و حساب fixture حذف گردید. Evidence نباید credential، token، OTP، cookie یا دادهٔ مشتری را نگه دارد.

### بازبینی دستی لازم

- [x] `P00-T01` دامنه نسخه مورد تست را بنویسید: SKU، میزبان WordPress، Backend، target و قابلیت‌های داخل build.
  - تأیید مالک محصول در `2026-10-14`: چرخهٔ P00 تا P10 فقط `shop-only` است؛
    میزبان WordPress شامل Theme Carmilla و Carmilla Bridge، backend برابر
    `WORDPRESS`، و target وب/PWA است. قابلیت‌های commerce، cart، checkout و
    پرداخت sandbox درون چرخه‌اند. Spring، Android، iOS، Desktop، App Builder،
    Academy، Clinic، Consultation و Psych خارج از چرخهٔ حاضر و متعلق به
    برنامه‌های پس از P10 هستند.
- [x] `P00-T02` inventory شناسه‌ها را با سورس فعلی تطبیق دهید: applicationId، package، domain، signing owner و artifactهای قبلی. (بازبینی ۱۴۰۵/۰۷/۲۲؛ Evidence: `docs/evidence/P00-QA-MANUAL-018/inventory-20261014.md`)
- [x] `P00-T03` تأیید کنید فقط دو Backend Profile رسمی `WORDPRESS` و `SPRING` وجود دارد. (بازبینی ۱۴۰۵/۰۷/۲۲؛ Evidence: `docs/evidence/P00-QA-MANUAL-018/backend-profiles-20261014.md`)
- [x] `P00-T04` محیط‌های F0 تا F4 را مرور و برای این نوبت محیط‌های قابل اجرا را مشخص کنید. (بازبینی ۱۴۰۵/۰۷/۲۲؛ Evidence: `docs/evidence/P00-QA-MANUAL-018/reference-environments-20261014.md`)
- [x] `P00-T05` روی Web/PWA در دامنه تأییدشده فعلی، مسیر محصول، سبد، ورود/ثبت‌نام و نشست را روی build مشخص بازبینی کنید و نتیجه انسانی و screenshot/video را ثبت کنید. (تأیید تست دستی توسط مالک محصول در ۱۴۰۵/۰۸/۰۶ با بررسی ۵ سناریوی لاگین، کوکی‌های HttpOnly، نشست موقت، همگام‌سازی خروج چندتبی و سبد خرید؛ Evidence: `docs/evidence/P00-PWA-AUTH-QA-023/evidence-map.md`)
- [x] `P00-T06` اگر macOS/iOS در دسترس نیست، iOS را صریحاً `BLOCKED/DEFERRED` ثبت کنید؛ آن را PASS نزنید. (بازبینی ۱۴۰۵/۰۷/۲۲؛ Evidence: `docs/evidence/P00-QA-MANUAL-018/ios-status-20261014.md`)
- [x] `P00-T07` قرارداد نسخه‌های قابل پشتیبانی WordPress/PHP/WooCommerce تعیین و روی ماتریس مناسب واقعاً تست شود. (تصویب مالک محصول در ۱۴۰۵/۰۸/۰۶: پشتیبانی رسمی PHP 7.4 تا 8.2، WordPress 6.3+ و WooCommerce 8.3+ تثبیت شد؛ شواهد تست در `docs/evidence/P00-QA-COMPAT-027/verification.md`)
- [x] `P00-T08` توافق‌های بازار، پشتیبانی، refund و design partner تاریخ‌دار و هنوز معتبرند. (تأیید انسانی مالک در ۱۴۰۵/۰۷/۲۸؛ Evidence: `docs/evidence/P00-QA-MANUAL-018/business-validity-20261014.md`)
- [x] `P00-T09` اسکن ثبت‌شده فایل‌های tracked در ۱۴۰۵/۰۷/۲۲ PASS بود؛ این نتیجه همه فایل‌های محلی یا runtime log را پوشش نمی‌دهد. بازبینی runtime log در P01-T09 باقی است. (Evidence: `docs/evidence/P00-QA-MANUAL-018/secret-scan-20261014.md`)

برای همه تست‌ها دو وردپرس نگهداری‌شده و داده‌هایشان را حفظ کنید؛ برای ساخت محیط پاک، آن‌ها یا volumeهایشان را بازنشانی نکنید و از محیط مجزای قابل‌دورریختن با هدف مشخص استفاده کنید.

### معیار عبور فاز صفر

- [x] Scope نسخه، مالک هر artifact و محیط QA بدون ابهام ثبت شده است.
- [x] baseline روی Commit فعلی قابل تکرار است.
- [x] هر blocker شناسه، owner و مقصد backlog دارد.
- [x] Gate توسط مالک محصول با تاریخ و build fingerprint تأیید شده است. (تأیید نهایی Gate در ۱۴۰۵/۰۸/۰۶؛ Evidence: `docs/evidence/P00-PROGRAM-GATE-019/summary.md`)

---

<a id="manual-01"></a>

## فاز ۰۱ — Stop-Ship Security و صحت تراکنش

### آنچه موجود یا انجام‌شده است

- [x] کد redaction و debug logging محدود در KMP وجود دارد.
- [x] JWT HMAC، ownership checks و تعدادی feature fail-closed در WordPress دیده می‌شود.
- [x] صف فاز ۰۱ در سطح baseline/routing کامل است: ۳۸ کارت `DONE` هستند.
- [x] وضعیت انتقال دامنه ثبت شده است؛ Keychain iOS، vault Desktop، callback/verify پرداخت، hardening کامل WordPress/Spring، QA و انتشار در کارت مقصد پیگیری می‌شوند.

### وضعیت فعلی فاز ۰۱ — ۱۴ نوامبر ۲۰۲۶

تطبیق جاری [صف](tasks.md)، کارت‌های `docs/tasks/P01-*.md` (۳۸ کارت) و مستند انتقال دامنه در `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` نشان می‌دهد کلیهٔ ردیف‌های فاز ۰۱ در وضعیت `DONE` هستند و هیچ تسک اجرایی باز در صف این فاز وجود ندارد. بر اساس تصمیم رسمی مالک محصول (۲۰۲۶-۱۰-۲۸)، سناریوهای آزمون دستی امنیت (`P01-T01` تا `P01-T13`) و گیت‌های عملیاتی به فازهای مالک قابلیت‌ها (پرداخت در P05، وردپرس در P04، وب در P08/P10، اندروید در P11، کلینیک/روان‌شناسی در P13/P14 و اسپرینگ در P15) منتقل شده‌اند و تا زمان تکمیل پیاده‌سازی و آزمون در آن فازها در وضعیت ردیابی باقی می‌مانند.

### تناقض و توقف‌گاه

- [x] در [بازآزمایی Bridge](evidence/P01-WPPLUGIN-SEC-018A/summary.md) با فیلتر صریح خاموش، مسیرهای مدیریتی Clinic/Psych و LMS از فهرست REST حذف شدند و درخواست‌های مستقیم آزمایش‌شده رد شدند.
- [ ] پوشش مجوز هر قابلیت، رسانه و job در P13/P14 همچنان باز است.
- [ ] ⛔ Gate امنیت عملیاتی P01 ارزیابی نشده است؛ Gateها به P04/P05/P08/P10/P11/P13/P14/P15/P16/P17 منتقل شده‌اند.
- [ ] ⚠️ `P01-PAYMENT-CODE-007` تا `009` در P01 بستهٔ routing هستند، اما قرارداد callback/verify باید در P05 و adapterهای platform تکمیل و آزمون شود.
- [ ] ⚠️ تیک تسک‌های Master وضعیت صف و انتقال دامنه را نشان می‌دهد؛ شرایط عملیاتی Gate در Master همچنان بدون تأیید باقی‌اند.

### تست دستی امنیت

> سناریوهای زیر دیگر Manual QA فاز ۰۱ نیستند. برای اجرای واقعی، آن‌ها را در کارت مالک با build/environment معتبر ثبت کنید: پرداخت در P05، WordPress در P04، Web/PWA در P08/P10، Android در P11، iOS در P16، Desktop در P17 و Spring در P15. این فهرست صرفاً ماتریس ردیابی است.

> بازگشت نتیجه: کارت‌های مقصد پس از اجرای همهٔ بخش‌های مرتبط، ثبت Evidence و تأیید انسانی لازم باید چک‌باکس متناظر این فهرست و شرایط مرتبط Gate در Master را به‌روز کنند؛ تکمیل بخشی از platformها به‌تنهایی مجوز تیک سناریوی سراسری نیست. نقشهٔ مسئولیت در `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` ثبت است.

- [ ] `P01-T01` با دو Customer مصنوعی وارد شوید؛ با token کاربر A سفارش، آدرس، فایل یا رکورد کاربر B را بخوانید/ویرایش/حذف کنید. همه درخواست‌ها باید `403/404` شوند.
- [ ] `P01-T02` OTP اشتباه را تا سقف attempts بزنید؛ پس از سقف باید قفل شود.
- [ ] `P01-T03` OTP منقضی، مصرف‌شده و متعلق به purpose دیگر باید رد شود.
- [ ] `P01-T04` ارسال مجدد OTP قبل از cooldown باید رد یا rate-limit شود.
- [ ] `P01-T05` token منقضی، دستکاری‌شده، با issuer/audience اشتباه و revoked باید رد شود.
- [ ] `P01-T06` با حساب Customer و Shop Manager به صفحات و endpointهای تنظیمات کلان، سلامت، secret و نقش‌ها درخواست دهید؛ دسترسی باید رد شود.
- [ ] `P01-T07` یک origin غیرمجاز برای CORS ارسال کنید؛ پاسخ production نباید `Access-Control-Allow-Origin: *` یا origin مهاجم را برگرداند.
- [ ] `P01-T08` API host را به host غیرمجاز تغییر دهید؛ Bearer token نباید برای آن host ارسال شود.
- [ ] `P01-T09` logهای Android، Browser، WordPress و proxy را بررسی کنید؛ token، Authorization، password، OTP کامل، موبایل کامل و payload حساس نباید دیده شود.
- [ ] `P01-T10` deep link پرداخت جعلی با `status=success` باز کنید؛ کلاینت باید status را از سرور verify کند و صرفاً query را نپذیرد.
- [ ] `P01-T11` پرداخت ناموفق/لغوشده نباید cart را پاک یا order را paid کند.
- [ ] `P01-T12` Wallet، Booking، LMS و Clinic خارج از SKU را از UI، deep link و API مستقیم امتحان کنید؛ باید fail-closed باشند.
- [ ] `P01-T13` اگر Spring در دامنه تحویل نیست، exposure آن را بسته/allowlist کنید؛ اگر در دامنه است، همین matrix امنیت روی Spring هم اجرا شود.

### معیار عبور فاز ۰۱

- [x] تمام کارت‌های P01 به Evidence اجرایی یا کارت مالکِ دارای مسیر پذیرش منتقل شده‌اند.
- [ ] هیچ P0/Sev0/Sev1 امنیتی باز نیست — این شرط فقط در Gateهای مالک/انتشار قابل تأیید است.
- [ ] Evidence شامل request ID پاک‌سازی‌شده، tester، تاریخ، محیط و build است — فقط در کارت مالک معتبر است.
- [x] صف P01 و کارت‌های آن `DONE` routing هستند؛ تیک تسک‌های Master با صف هماهنگ است و شرایط Gate بدون PASS باقی‌اند.

---

<a id="manual-02"></a>

## فاز ۰۲ — Engineering Foundation و Quality Harness

### آنچه موجود یا انجام‌شده است

- [x] `build-logic`، conventionها، ماژول `androidApp` و تست‌های پایه در مخزن وجود دارند.
- [x] کامپایل KMP برای JS/JVM در ممیزی فعلی موفق است.
- [x] بازگشایی تاریخی چهار کارت در ممیزی‌های نوامبر و دسامبر ثبت شده است. شواهد بعدی از نصب و ارتقای Android، اجرای انتشار در CI، اسموک رابط کاربری و بازیابی وردپرس پشتیبانی می‌کنند.
- [x] تصمیم تاریخی مالک برای ورود مشروط به فاز بعد CONDITIONAL_PASS بوده است؛ این تصمیم معادل PASS فعلی گیت فاز ۰۲ نیست و کنترل‌های deferred فاز ۹ مستقل باقی مانده‌اند.

### وضعیت فاز ۰۲ — بازبینی ۲۷ دسامبر ۲۰۲۶

شواهد قبلی، اصلاحات `architectureCheck` و `.gitattributes` و اجرای PR #45 (`6247868e` — ۳۶/۳۶ سبز) بررسی و تأیید شدند. [شواهد گیت](evidence/P02-CORE-GATE-018/summary-20261227.md)
1. P02-QA-CODE-006: تست‌های واقعی دامین و قرارداد شبکه در KMP اضافه و پاس شدند (docs/evidence/P02-QA-CODE-006/).
2. P02-QA-CODE-007: ماتریس و smoke تست‌های وردپرس در integration اجرا و پایدار شدند (docs/evidence/P02-QA-CODE-007/ و زیرتسک‌های A تا C).
3. P02-QA-CODE-008: پروفایل تست سرور Spring با Testcontainers و بدون دیتابیس محلی پاس شد (docs/evidence/P02-QA-CODE-008/).
4. P02-CI-CODE-009: گردش‌کار PR Gate برای lint/test/package تست و مسدودسازی آن اثبات شد (docs/evidence/P02-CI-CODE-009/ و A/B).
5. P02-CI-CODE-010: پس از بازگشایی برای شکست checkout ویندوز، قفل LF و کنترل معماری اصلاح شدند و کارت با ۳۶/۳۶ کنترل PR #45 دوباره `DONE` شد. [شواهد بازتأیید](evidence/P02-CI-CODE-010/summary-20261227.md)
6. P02-CI-CODE-011: ۳۰ lockfile برای ماژول‌های تحت پوشش، متادیتای راستی‌آزمایی و اسکن اسرار موجودند. اجرای مثبت و آزمون‌های منفی ثبت شده‌اند.
7. P02-ARCH-CODE-013: ماژول سبک `androidApp` و APKهای debug ساخته شدند؛ نصب، ارتقای درجا و حفظ داده در شبیه‌ساز اندروید تأیید شد؛ تسک `DONE` است (docs/evidence/P02-ARCH-CODE-013/).
8. P02-ARCH-CODE-014: تفکیک گراف ناوبری به فیچرها انجام و کامپایل آن تأیید شد (docs/evidence/P02-ARCH-CODE-014/).
9. P02-CORE-CODE-015B: وابستگی‌های معکوس Profile و Admin رفع و `architectureCheck` سبز شد (docs/evidence/P02-CORE-CODE-015B/).
10. P02-CI-OPS-016: اجرای واقعی انتشار روی یک ref آزمایشی پنج آرتیفکت، پنج checksum معتبر، SBOM و retention ۹۰روزه ثبت کرد. [شواهد](evidence/P02-CI-OPS-016/summary.md)
11. P02-QA-MANUAL-017: ورود، خانه، جزئیات محصول، سبد و سه حالت بازگشت پرداخت روی دو build در شبیه‌ساز اجرا شدند. [شواهد](evidence/P02-QA-MANUAL-017/summary.md)
12. P02-SEC-CODE-010C2B3A1 و A3: آزمون‌های زنده HTTP REST در محیط داکر با وب‌سرور آپاچی برای نوبت‌ها (۹/۹ پاس) و لغو نوبت (۶/۶ پاس) با رفتار fail-closed در ۱۴ نوامبر ۲۰۲۶ اجرا و ثبت شدند (docs/evidence/P02-SEC-CODE-010C2B3A1/ و docs/evidence/P02-SEC-CODE-010C2B3A3/).

### تست دستی و عملیاتی

- [x] P02-T01 build از checkout تمیز و بدون cache قبلی اجرا و موفق شود. (۲۱ دسامبر ۲۰۲۶ روی `95fd1443`: در clone تازه `D:\Temp\p02-clean-95fd1443\repo` با `caches/` کاملاً خالی (`CACHES_EXISTS=False`) و `--no-build-cache --no-daemon` ساخته شد: **`exit 0`**، `BUILD SUCCESSFUL in 23m 22s`، `290 actionable tasks: 275 executed, 15 up-to-date`؛ توزیع رسمی `gradle-8.14.3-all` از قبل در `wrapper/dists` قرار گرفت تا از کندی `release-assets.githubusercontent.com` (~`110 KB/s`) عبور شود — [summary.md](evidence/P02-MANUAL-GUIDE-CLOSURE-20261221/summary.md).)
- [x] P02-T02 تمام unit testهای مرتبط KMP، Android و WordPress harness اجرا و report ذخیره شود. (۲۶ دسامبر ۲۰۲۶: پس از اصلاح نوع بازگشتی در `WordPressCanonicalContractTest`، هر سه تست آن پاس شدند. آزمون‌های JVM **۱۵۲/۱۵۲**، اندروید **۶۰/۶۰**، مرورگر **۱۶/۱۶** و WordPress hermetic **۴۲/۴۲** پاس شدند. Gradle فایل‌های Skiko را در اجرای عادی و از خروجی بدون فایل‌های قبلی به‌صورت خودکار آماده کرد. [شواهد اجرای خودکار](evidence/P02-T02-SKIKO-20261226/summary.md).)
  - بازآزمایی ۲۷ دسامبر روی سورس جاری: JVM متمرکز ۱۱۸/۱۱۸، Android هدف CarmilaDebug پنج از پنج، مرورگر ۱۶/۱۶ و smoke هرمِتیک WordPress در سه نسخهٔ PHP مجموعاً ۴۲/۴۲. [شواهد ممیزی](evidence/P02-STATUS-AUDIT-20261227/summary.md)
- [x] P02-T03 محیط integration وردپرس با PHP/WP/Woo matrix بالا بیاید؛ صرف compile جای integration test را نگیرد. (محیط integration داکر وردپرس/آپاچی و دیتابیس با موفقیت اجرا و تمام پروب‌های HTTP پاس شدند؛ Evidence: docs/evidence/P02-SEC-CODE-010C2B5D/, docs/evidence/P02-SEC-CODE-010C2B3A1/, docs/evidence/P02-SEC-CODE-010C2B3A3/)
- [x] P02-T04 پروفایل تست Spring بدون DB توسعه‌دهنده اجرا شود. اجرای ۲۷ دسامبر با Testcontainers و PostgreSQL 15.19 دو از دو پاس شد. خطای JDBC یک job زمان‌بندی‌شده در زمان shutdown در شواهد ثبت شد. [شواهد ممیزی](evidence/P02-STATUS-AUDIT-20261227/summary.md)
- [x] P02-T05 کنترل‌های اجباری PR برای lint، test، integration، package و secret scan اجرا شوند. چرخهٔ شکست کنترل اجباری و بازیابی روی PR شمارهٔ ۳۷ ثبت شده است. در بازبینی ۲۷ دسامبر، GitHub برای PR شمارهٔ ۴۴ ماتریس WordPress را ۲۷/۲۷، پنج کنترل کیفیت و هر دو کنترل امنیتی را موفق گزارش کرد. از ۱۰۸ یافتهٔ جدول انتقال، ۲۱ مورد اصلاح و ۸۷ مورد با چهار تصمیم مصوب به سیاست استثناها اضافه شدند. [شواهد ممیزی](evidence/P02-STATUS-AUDIT-20261227/summary.md)
- [x] P02-T06 dependency verification/locking روی checkout جدید قابل تکرار باشد. (۲۱ دسامبر ۲۰۲۶ روی `95fd1443`: در clone تازه با `caches/` خالی، تمام **۳۰ lockfile** و `verification-metadata.xml` بدون `--write-locks` و بدون غیرفعال‌کردن verification با **`exit 0`** تأیید شدند و هیچ lockfile تغییر نکرد؛ هر دو آزمون منفی دست‌کاری checksum و lockfile در clone مجزا نیز با `exit 1` و خطای صریح پاس شدند — [summary.md](evidence/P02-MANUAL-GUIDE-CLOSURE-20261221/summary.md).)
- [x] P02-T07 پنج مسیر اصلی را از UI روی دو build اجرا و نتیجه را مقایسه کنید. (۲۱ دسامبر ۲۰۲۶ روی شبیه‌ساز ایزوله `emulator-5558`: نسخهٔ معتبر پیش از Foundation کامیت **`9ab5ff85`** — SHA-256 `51956667f23aa69302eaa44b75f5606133a46ab186bb22ff15654324b760e58d` — و نسخهٔ بعد از Foundation کامیت **`ae512a38`** — SHA-256 `fafaa94d9becbca968d7cc8b33f398ca5292dcbf3f5902a828ff3d0e813d11a2`. چهار مسیر ورود، خانه بیرون از Safe Mode، جزئیات محصول و سبد خرید (افزودن و تغییر تعداد ۱←۲ با تطبیق UI و سرور) در هر دو نسخه اجرا و معادل تأیید شدند؛ مقایسهٔ بازگشت پرداخت نشان داد نسخهٔ قدیمی بدون `GET /api/orders/*` برای هر سه حالت موفق، لغوشده و نامعتبر `DELETE /api/cart` می‌زد، در حالی که نسخهٔ جدید پس از لغو (`token=901`) یا شناسهٔ نامعتبر (`INVALID_BAD`) سبد (`qty=2, total=400000`) را حفظ می‌کند. نامزد `936674eb` به‌دلیل کرش بوت (`createSettings() needs Context`) کنار گذاشته شد و مرجع نهایی مقایسه نیست — [summary.md](evidence/P02-QA-MANUAL-017/summary.md).)
- [x] P02-T08 عقب‌گرد و Forward-fix را روی DB و آرتیفکت قبلی در محیط مجزا اجرا کنید. (۲۱ دسامبر ۲۰۲۶: نصب و فعال‌سازی کامل بستهٔ واقعی قدیمی `Carmilla Bridge` کامیت `f71a2aa2` با `wp plugin install`/`wp plugin activate` (`exit 0`, active `1.0.0`, `schema_runner_ver=1.0.2`) روی کپی تازهٔ `snapshot_post_upgrade_1.0.3.sql` در محیط دورریختنی WordPress 6.4.3 / PHP 8.1.27 / MariaDB 10.6.28؛ REST `client-manifest` (`HTTP 200`)، صفحات مدیریت `cb-feature-manifest` و `carmilla-settings` (`HTTP 200`) و `wp carmilla export-overlay` وابسته به `wp_carmilla_seed_objects` (`exit 0`) همگی موفق بودند؛ `carmilla_schema_version` در `1.0.3` ماند و همهٔ رکوردهای قبل و بعد با همان شناسه و مقدار حفظ شدند — `docs/evidence/P02-CORE-GATE-018/summary.md` و `docs/evidence/P02-CORE-GATE-018/old_plugin_activation_report.json`.)
- [x] P02-T09 exceptionهای معماری با مالک، فاز هدف و موعد ثبت شوند. هر چهار مورد در گزارش Foundation به `P09-QA-GATE-018` ارجاع داده شده‌اند. [فهرست استثناها](evidence/P02-CORE-GATE-018/report.md#permitted-architecture-exceptions-governance-p02-t09)

### معیار عبور فاز ۰۲

- [ ] همه کنترل‌های deferred ذکرشده در کارت P02 Gate داخل Evidence فاز ۰۹ دوباره تأیید شده‌اند. (طبق مصوبه مالک محصول، این بررسی‌ها در P09-QA-GATE-018 اعتبارسنجی می‌شوند)
- [x] build در CI قابل تکرار است و برای buildهای ثبت‌شده شاهد دارد.
- [x] مسیر عادی build و PR وابستگی غیرمجاز بین فیچرها را رد می‌کند. `P02-CORE-CODE-015A` در ۲۷ دسامبر ۲۰۲۶ با اتصال `architectureCheck` به `check`/`lint`/`test`/`assembleDebug` و `pr-gate.yml` و ثبت آزمون منفی/مثبت روی `:androidApp:assembleDebug` بسته شد. [شواهد](evidence/P02-CORE-CODE-015A/summary.md)
- [x] آزمون baseline Plugin Check روی checkout عادی Windows پاس می‌شود. در ۲۷ دسامبر ۲۰۲۶ با قفل `eol=lf` در `.gitattributes`، هر ۴ کارت پیگیری با ۱۹/۱۹ پاس بسته شدند و اجرای واقعی PR #45 (`6247868e`) با ۳۶/۳۶ کنترل سبز (`Lint & Code Quality` #82، `PR Gate` #194 و `Security Scan` #194) تأیید شد. [شواهد](evidence/P02-CI-CODE-010/summary-20261227.md)
---

<a id="manual-03"></a>

## فاز ۰۳ — BuildSpec، دو Backend Profile و Feature Manifest

### آنچه موجود یا انجام‌شده است

- مدل BuildSpec، resolver، سقف قابلیت، وضعیت واکنشی و گاردهای مسیر و شبکه در مخزن وجود دارند. مجموعهٔ `ManifestIntegrationWiringTest` در اجرای جاری ۵/۵ پاس شد.
- شواهد بعدی فاز ۰۴ قرارداد WordPress و ETag را در سه حالت میزبان روی نصب واقعی پوشش می‌دهند. [شواهد قرارداد](evidence/P04-WORDPRESS-CODE-051/summary.md)

### نتیجهٔ بازتأیید — ۲۷ دسامبر ۲۰۲۶

- کارت‌های باز ممیزی ۲۶ دسامبر بسته شدند. اعتبارسنجی Manifest، رد replay، گارد مسیر، دو Backend Profile و نگاشت Android ثبت شده‌اند.
- شواهد `P03-QA-MANUAL-027` شامل HTTP زندهٔ سه میزبان (۳۰/۳۰)، تست هرمتیک PHP (۲۲/۲۲) و آزمون wiring کلاینت (۵/۵) است. شش بستهٔ پیشین با تأیید مالک فقط internal/debug بودند.
- گیت `PASS` با محدودهٔ ثبت‌شده است. رفتار ETag و فعال‌سازی الزامی امضای WordPress در محدودیت‌های شواهد آمده‌اند. QA بک‌اند واقعی Spring در P15 است. [شواهد](evidence/P03-MANIFEST-GATE-022/summary-20261227.md)

### تست دستی Manifest و Feature Guard

- [ ] `P03-T01` یک build مشخص WORDPRESS و یک fixture/build مشخص SPRING بسازید؛ هیچ Backend سوم یا fallback مبهم وجود نداشته باشد.
- [ ] `P03-T02` BuildSpec را دوبار با ورودی یکسان بسازید؛ خروجی و hash باید deterministic باشد.
- [ ] `P03-T03` در wp-admin یک قابلیت مجاز را خاموش کنید؛ بدون rebuild، منو و صفحه آن در کلاینت حذف یا غیرفعال شود.
- [ ] `P03-T04` deep link همان قابلیت خاموش را باز کنید؛ کاربر باید به صفحه امن/عدم دسترسی برود.
- [ ] `P03-T05` API مستقیم قابلیت خاموش را بزنید؛ backend باید `403/404` بدهد و فقط UI پنهان نشده باشد.
- [ ] `P03-T06` قابلیت dependencyدار را بدون پیش‌نیاز فعال کنید؛ validation باید فعال‌سازی ناسازگار را رد کند.
- [ ] `P03-T07` manifest خراب، امضای نامعتبر، نسخه آینده یا capability ناشناخته ارسال کنید؛ سیستم باید fail-closed شود.
- [ ] `P03-T08` شبکه manifest را قطع کنید؛ فقط last-known-good مجاز و تاریخ‌دار استفاده شود و bypass رخ ندهد.
- [ ] `P03-T09` app را Force Stop/Restart کنید؛ وضعیت مؤثر قابلیت‌ها باید صحیح باقی بماند.
- [ ] `P03-T10` tenant/origin را تغییر دهید؛ token، cache و manifest tenant قبلی نباید قابل استفاده باشد.
- [ ] `P03-T11` حالت‌های Theme-only، Plugin-only و co-install همان Feature Manifest را تولید و enforce کنند.
- [ ] `P03-T12` legacy flavor/package/token migration بدون logout ناخواسته یا برخورد namespace اجرا شود.
- [ ] `P03-T13` BuildSpec را با `BackendProfile=WORDPRESS` و هر یک از modeهای `Theme-only`،`Plugin-only` و `co-install` بررسی کنید؛ mode وردپرس باید از backend جدا باشد و query،branding یا remote manifest نباید origin/mode trusted را تغییر دهد.
- [ ] `P03-T14` برای هر سه mode وردپرس، مسیر canonical manifest و endpointهای پایه را با fixture یکسان بررسی کنید؛ قرارداد پاسخ و جداسازی tenant/cache/token باید یکی باشد، نه صرفاً نام منوها.

### معیار عبور فاز ۰۳

- [ ] UI، route، deep link، use-case، network و backend همگی از یک وضعیت مؤثر پیروی می‌کنند.
- [ ] هیچ مسیر مستقیم برای دورزدن feature-off وجود ندارد.
- [x] QA027 و Gate022 با ثبت بیلد، محیط و نتیجه بسته شدند. [شواهد](evidence/P03-MANIFEST-GATE-022/summary-20261227.md)

---

<a id="manual-04"></a>

## فاز ۰۴ — Theme و Plugin مستقل و Co-install

### آنچه موجود یا انجام‌شده است

- [x] Shared Core در سورس و اسکریپت‌های ساخت دو ZIP وجود دارد.
- [x] Theme، Bridge، REST controllerها، Woo adapter، capability UI و اسناد اولیه وجود دارند.
- [x] [بازآزمایی ۳۲ جفت ZIP](evidence/P04-CI-CODE-043/summary.md) موفق بود. از ۱۲ کارت Elementor، ۱۰ مورد تکمیل شده‌اند. [آزمون ویجت‌ها](evidence/AUDIT-P04-WIDGETS/summary.md)، [ماتریس سه میزبان](evidence/AUDIT-P04-ZIP/summary.md) و [آزمون Pro 3.7.2 و محدودیت‌ها](evidence/P04-ELEMENTOR-QA-012/summary.md). گیت [Plugin Check](evidence/AUDIT-P04-POLICY/summary.md) فعلاً رد شده است.

### نتیجهٔ پذیرش

- [x] اصلاح syntax پوسته و ساخت دو ZIP حاوی Shared Core ثبت شده‌اند. [شواهد lint](evidence/QA-CRITICAL-GATES-20261012/P04-theme-php-lint.md) · [شواهد ZIP](evidence/QA-CRITICAL-GATES-20261012/P04-zip-shared-core.md)
- [x] گیت مستقل Theme، Plugin و co-install در ۱۴ دسامبر `PASS` ثبت شده‌اند. [شواهد](evidence/P04-WORDPRESS-GATE-037/summary.md)

### Matrix نصب اجباری

- [ ] `P04-T01` فقط `carmilla-theme.zip` را روی WordPress تمیز نصب و فعال کنید؛ Fatal Error یا نیاز اجباری به Bridge نباشد.
- [ ] `P04-T02` فقط `carmilla-bridge.zip` را با Twenty Twenty-Four نصب کنید؛ API و UI عمومی/مدیریتی لازم بدون Carmilla Theme کار کند.
- [ ] `P04-T03` Bridge را با Storefront تست کنید.
- [ ] `P04-T04` Bridge را با حداقل یک قالب ثالث منتخب بازار تست کنید.
- [ ] `P04-T05` ابتدا Theme و سپس Bridge را نصب کنید؛ فقط یک Shared Kernel boot شود.
- [ ] `P04-T06` ابتدا Bridge و سپس Theme را نصب کنید؛ نتیجه با ترتیب قبل یکسان باشد.
- [ ] `P04-T07` هر دو ترتیب upgrade را اجرا کنید؛ duplicate class/table/hook یا data loss رخ ندهد.
- [ ] `P04-T08` یکی از دو میزبان را غیرفعال کنید؛ میزبان باقی‌مانده و داده مشترک سالم بماند.

### قابلیت‌ها، SKU و دسترسی

- [ ] `P04-T09` صفحه Carmilla Capabilities باز و وضعیت purchased/enabled/prerequisite/release-ready را متمایز نشان دهد.
- [ ] `P04-T10` WooCommerce را خاموش کنید؛ قابلیت فروشگاه با پیام قابل فهم fail-closed شود و سایت نشکند.
- [ ] `P04-T11` قابلیت خریداری‌نشده را از UI، REST مستقیم و App Builder درخواست کنید؛ همه باید رد شوند.
- [ ] `P04-T12` قابلیت خریداری‌شده ولی خاموش را تست کنید؛ داده حفظ شود ولی عملیات و UI غیرفعال باشند.
- [ ] `P04-T13` Customer/Author نباید منوی مدیریت، secret، entitlement یا App Builder را ببیند.
- [ ] `P04-T14` درخواست یک سایت/tenant دیگر با license یا idempotency key این سایت رد شود.

### فروشگاه و سازگاری WooCommerce

- [ ] `P04-T15` محصولات ساده، متغیر، دیجیتال، تخفیف‌خورده و ناموجود در Theme-only نمایش صحیح دارند.
- [ ] `P04-T16` همان محصولات در Plugin-only با قالب ثالث نمایش و API صحیح دارند.
- [ ] `P04-T17` Cart، Checkout و Order با HPOS روشن کار می‌کنند.
- [ ] `P04-T18` Cart/Checkout Blocks روشن شوند و checkout بدون ناسازگاری کار کند.
- [ ] `P04-T19` یک سفارش ساخته، مشاهده، لغو و دوباره سفارش داده شود؛ ownership رعایت شود.
- [x] `P04-T20` privacy export/erase روی داده مصنوعی اجرا و retention policy بررسی شود.

### UI، RTL و Accessibility

- [ ] `P04-T21` صفحات Home، Blog، Product، Cart، Checkout، Account و خطا در RTL و LTR بررسی شوند.
- [ ] `P04-T22` Dark Mode، موبایل، تبلت و دسکتاپ بدون بریدگی یا scroll افقی ناخواسته باشند.
- [ ] `P04-T23` keyboard navigation، focus، label فرم و zoom 200٪ قابل استفاده باشد.
- [x] `P04-T24` Elementor Canvas/Full Width، در صورت ادعای پشتیبانی، با layout واقعی تست شود.
- [ ] `P04-T25` Empty/Error/Offline state پیام قابل فهم و بدون دکمه ماژول حذف‌شده داشته باشد.
- [ ] `P04-T29` Theme-only: catalog،product و cart را با دادهٔ synthetic واحد باز کنید؛ token،چیدمان،RTL،mobile/desktop و loading/empty/error باید مطابق قرارداد طراحی فروشگاه باشند، بدون embed کردن Kotlin در WordPress.
- [ ] `P04-T30` برای یک feature مجاز، ابتدا artifact با feature غیرفعال و سپس artifact با feature فعال بسازید؛ در اولی مدیر نباید بتواند آن را روشن کند و در دومی toggle مدیر همان host باید UI/route/API/job را هم‌زمان فعال/غیرفعال کند.
- [ ] `P04-T31` Plugin-only را روی قالب ثالث اجرا کنید و همان feature/data را بدون Carmilla Theme تست کنید؛ سپس co-install را بررسی کنید که manifest/API/write واحد بماند و hook یا job تکراری ایجاد نشود.

### App Builder در مرز P04

- [x] `P04-T26` دو درخواست build با idempotency key یکسان فقط یک job/write بسازند.
- [x] `P04-T27` target خریداری‌نشده رد شود.
- [x] `P04-T28` خروجی fake runner صریحاً Experimental/Mock باشد و artifact قابل فروش معرفی نشود.

### معیار عبور فاز ۰۴

- [ ] هر سه حالت Theme-only، Plugin-only و co-install با ZIP و checksum مشخص تست شده‌اند.
- [ ] استقلال محصولات و نبود duplicate/data loss اثبات شده است.
- [x] مالک گیت‌های Theme، Plugin و co-install را جداگانه تأیید کرد. [شواهد](evidence/P04-WORDPRESS-GATE-037/summary.md)

### تفکیک دو لایهٔ برنامه‌ریزی برای کارهای بعد از فاز ۱۰

این سه موضوع از همین فازها پیاده‌سازی می‌شوند، نه در فاز ۱۲:

- `P03-ARCH-ADR-026`: قرارداد انتخاب backend و mode وردپرس؛ backend فقط `WORDPRESS` یا `SPRING` است و mode وردپرس فقط `Theme-only`،`Plugin-only` یا `co-install`.
- `P04-STOREFRONT-CODE-049`: هم‌راستایی طراحی فروشگاه Theme با زبان طراحی Kotlin.
- `P04-FEATURE-CODE-050`: دو لایهٔ feature؛ سقف تغییرناپذیر در artifact و toggle مدیر همان محصول پس از نصب.
- `P04-WORDPRESS-CODE-051`: API/manifest canonical برای اتصال PWA/Android به هر سه mode وردپرس.

فاز ۱۲ فقط این خروجی‌ها را در artifact واقعی PWA/Android می‌سازد و با تست انسانی می‌پذیرد (`P12-STOREFRONT-DESIGN-023`،`P12-FEATURE-LIFECYCLE-024` و `P12-CLIENT-HOST-ADAPTER-025`). Spring در همان پذیرش فقط پس از Gate فاز ۱۵ معتبر است؛ iOS/Desktop نیز Gateهای فاز ۱۶/۱۷ خود را دارند.

---

<a id="manual-05"></a>

## فاز ۰۵ — Payment Platform، ZarinPal، BNPL و PSP مستقیم

### آنچه موجود یا انجام‌شده است

- [x] مسیر request/verify زرین‌پال در Bridge وجود دارد.
- [x] ownership سفارش، تطبیق Authority و کنترل amount در این مسیر دیده می‌شود.
- [x] گیت Core/زرین‌پال در سه حالت Theme، Plugin و co-install پاس شده و ۲۳ کارت `DONE` هستند. [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md)

### موارد باز providerها

- [ ] `P05-PAYMENT-MANUAL-015` برای زمان deliver، تسویه و مهلت refund هر SKU منتظر قرارداد رسمی دیجی‌پی است. [مدرک مانع](evidence/P05-PAYMENT-MANUAL-015/summary.md)
- [ ] گیت‌های مستقل `025` تا `027` برای دیجی‌پی، اسنپ‌پی و SEP بازند. این providerها تا قبولی گیت خود غیرفعال‌اند.

### تنظیمات و امنیت پرداخت

- [ ] `P05-T01` Merchant ID و Deep Link فقط با sandbox تنظیم شوند و در UI/log/REST/export افشا نشوند.
- [ ] `P05-T02` Customer نتواند order متعلق به کاربر دیگر را برای پرداخت درخواست کند.
- [ ] `P05-T03` amount، currency، order ID، Authority/reference و provider با داده ذخیره‌شده تطبیق داده شوند.
- [ ] `P05-T04` تغییر مبلغ سفارش بین request و verify باید پرداخت را fail کند.
- [ ] `P05-T05` callback تکراری و verify مجدد نباید دوبار fulfillment، ledger یا stock update ایجاد کند.
- [ ] `P05-T06` callback با Authority اشتباه، order اشتباه یا status جعلی رد شود.

### جریان End-to-End زرین‌پال

- [ ] `P05-T07` در Theme-only یک سفارش مصنوعی بسازید و پرداخت موفق sandbox را کامل کنید.
- [ ] `P05-T08` در Plugin-only با قالب ثالث همین پرداخت را کامل کنید.
- [ ] `P05-T09` در co-install همین پرداخت را کامل کنید و فقط یک callback/fulfillment ثبت شود.
- [ ] `P05-T10` پس از پرداخت موفق، سفارش `Processing/Completed` و cart فقط بعد از verify سرور خالی شود.
- [ ] `P05-T11` پرداخت لغوشده/ناموفق، سفارش را paid نکند و cart را حفظ کند.
- [ ] `P05-T12` بستن WebView، قطع اینترنت و بازگشت دیرهنگام را تست کنید؛ status از سرور بازیابی شود.
- [ ] `P05-T13` deep link موفق/ناموفق روی Android و PWA صفحه درست نشان دهد ولی حقیقت نهایی را از API بگیرد.
- [ ] `P05-T14` reconciliation مبلغ سفارش با گزارش sandbox اختلاف صفر داشته باشد.
- [ ] `P05-T15` refund کامل و جزئی اجرا و وضعیت سفارش/ledger/گزارش تطبیق داده شود.
- [ ] `P05-T16` rollback نسخه پرداخت روی snapshot تمرین و بدون از دست‌رفتن سفارش انجام شود.

### Gate مستقل providerها

- [ ] `P05-T17` DigiPay فقط پس از contract، sandbox، callback، delivery، refund، settlement و kill switch PASS شود؛ در غیر این صورت `DEFERRED` بماند.
- [ ] `P05-T18` SnappPay فقط پس از merchant docs، sandbox و همان matrix PASS شود؛ در غیر این صورت `DEFERRED` بماند.
- [ ] `P05-T19` PSP مستقیم فقط برای terminal قراردادشده و با verify/refund/settlement واقعی PASS شود.
- [ ] `P05-T20` provider تأییدنشده از UI و صفحه فروش حذف یا با برچسب «پشتیبانی‌نشده» مشخص شود.

### معیار عبور فاز ۰۵

- [x] Gate Core/ZarinPal با مبلغ، verify، replay، reconciliation، refund و rollback سبز است. [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md)
- [ ] نتیجه هر provider جدا ثبت شده و هیچ Gate با provider دیگر جایگزین نشده است.

---

<a id="manual-06"></a>

## فاز ۰۶ — SMS، Email، OTP و Secret Management

### آنچه موجود است

- [x] schema تنظیمات، آداپتر HTTP پیامک، Mail adapter، Template Engine، Queue و صفحه Test در سورس وجود دارند.
- [x] دفاع اولیه HTTPS، `wp_safe_remote_request` و جلوگیری از redirect در آداپتر پیامک دیده می‌شود.
- [x] همهٔ ۱۶ کارت `DONE` هستند و گیت در ۲۰ دسامبر `PASS` شده است.

### شواهد و محدودهٔ پذیرش

- [x] تنظیمات، سطح دسترسی، مدیریت secret، آداپترها، OTP و retry/dedupe در سه حالت میزبان در ماتریس گیت پوشش داده شدند. ۱۵/۱۵ چک Docker و ۶/۶ سناریوی فرم زنده پاس شدند. [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md)
- ارسال بیرونی واقعی در sandbox رهگیری شد. هر سایت برای ارسال عملیاتی provider و credential خودش را طبق راهنما تنظیم می‌کند. [راهنمای عملیات](operations/messaging.md)

### تست دستی پیام‌رسانی

- [ ] `P06-T01` با Administrator صفحه `Carmilla → Integrations` را در Theme-only باز کنید.
- [ ] `P06-T02` همان صفحه را در Plugin-only با قالب ثالث باز کنید.
- [ ] `P06-T03` در co-install تنها یک تنظیم مشترک و یک منو دیده شود.
- [ ] `P06-T04` با Customer/Author صفحه و endpoint تنظیمات را باز کنید؛ دسترسی باید رد شود.
- [ ] `P06-T05` API key مصنوعی را ذخیره کنید؛ در DB plaintext نباشد و در UI دوباره نمایش داده نشود.
- [ ] `P06-T06` key را rotate کنید؛ تنظیمات قبلی طبق policy مهاجرت یا fail-closed شوند.
- [ ] `P06-T07` URLهای `http://localhost`، `127.0.0.1`، IP خصوصی، redirect و hostname تغییرکننده DNS را تست کنید؛ همگی رد شوند.
- [ ] `P06-T08` SMS و Email تستی به sandbox ارسال و provider message ID ذخیره شود.
- [ ] `P06-T09` provider خطای 400، 401، 429 و 500 بدهد؛ retry policy مطابق قرارداد باشد.
- [ ] `P06-T10` event یکسان را چندبار ثبت کنید؛ فقط یک پیام نهایی ارسال شود.
- [ ] `P06-T11` Scheduled Actions را بررسی کنید؛ recipient/message/secret کامل نباید قابل مشاهده باشد.
- [ ] `P06-T12` OTP درخواست کنید؛ قالب، زبان، RTL و expiry صحیح باشند.
- [ ] `P06-T13` template شامل HTML نامجاز، PHP/eval و placeholder ناشناخته ارسال کنید؛ sanitize یا reject شود.
- [ ] `P06-T14` debug.log، REST response، export و support bundle را جستجو کنید؛ secret و PII کامل وجود نداشته باشد.
- [ ] `P06-T15` OTP فوری و پیام غیرفوری queue شده هر دو در سه host mode رفتار صحیح داشته باشند.

### معیار عبور فاز ۰۶

- [ ] هر دو ZIP بدون محصول Carmilla دیگر قابلیت تنظیم و ارسال دارند.
- [ ] امنیت secret، SSRF، log و queue با Evidence واقعی پاس شده است.
- [ ] هزینه و محدودیت provider برای هر SKU مستند شده است.

---

<a id="manual-07"></a>

## فاز ۰۷ — Seed/Import و Customer Migration

### آنچه موجود است

- [x] seed packها، Importer، schema و فایل‌های طراحی Migration در مخزن وجود دارند.
- [x] راهنمای Seed/Migration و پوشه‌های Evidence ایجاد شده‌اند.
- [x] هر ۳۰ کارت `DONE` است. گیت A برای Seed/Import پایه و گیت B برای مهاجرت جداگانه `PASS` ثبت شده‌اند.

### شواهد و محدودهٔ پذیرش

- [x] بازیابی فایل‌ها و PHP lint ثبت شده‌اند. [شواهد بازیابی](evidence/QA-CRITICAL-GATES-20261012/P07-migration-recovery.md)
- [x] تکرار Seed، resume، rollback، کنترل قابلیت و سناریوهای فنی export/migration در محیط بازنمای Docker بررسی شدند. [Gate A](evidence/P07-SEED-GATE-026/summary.md) · [Gate B](evidence/P07-MIGRATION-GATE-027/summary.md)
- قرارداد، رضایت و UAT هر مشتری در پروندهٔ همان مهاجرت ثبت می‌شود. سنجش مهاجرت سازمانی بزرگ و گیت بسته‌های add-on مستقل باقی‌اند.

### تست Seed/Import Core

- [ ] `P07-T01` روی WordPress تمیز، dry-run بسته base را اجرا و شمارش را ثبت کنید.
- [ ] `P07-T02` import base را اجرا؛ نوشته‌ها، صفحات و رسانه‌ها صحیح ساخته شوند.
- [ ] `P07-T03` dry-run و import بسته shop را اجرا؛ محصولات ساده/متغیر/دیجیتال/ناموجود/Sale ایجاد شوند.
- [ ] `P07-T04` import را دوباره اجرا؛ هیچ duplicate ایجاد نشود و همه آیتم‌های بدون تغییر skip شوند.
- [ ] `P07-T05` import را حدود ۳۰٪ قطع و resume کنید؛ داده ناقص یا duplicate نماند.
- [ ] `P07-T06` دو import هم‌زمان شروع کنید؛ lock باید یکی را متوقف کند.
- [ ] `P07-T07` WooCommerce را خاموش و shop seed را اجرا کنید؛ بسته باید skip/fail-safe شود و سایت نشکند.
- [ ] `P07-T08` یک محتوای seedشده را دستی ویرایش و rollback کنید؛ ویرایش کاربر حفظ و داده تغییرنکرده طبق policy حذف شود.
- [ ] `P07-T09` media با domain، MIME، size و hash نامعتبر باید رد شود.
- [ ] `P07-T10` seedهای Academy/Clinic/Psych را فقط در صورت فعال‌بودن feature مربوط تست کنید.
- [ ] `P07-T11` seedهای Clinic/Psych هیچ PII/PHI واقعی نداشته باشند.

### تست Export و Migration

> دستورات زیر فقط پس از رفع syntax و روی backup/staging اجرا شوند.

```bash
wp carmilla export-legacy --encryption_key="<32-byte-test-key>" --customer_uuid="test-site"
wp carmilla import-legacy --encryption_key="<32-byte-test-key>" --site_uuid="test-site" --consent=yes
wp carmilla export-overlay
```

- [ ] `P07-T12` export بدون consent موردنیاز یا با policy ناقص رد شود.
- [ ] `P07-T13` خروجی شامل order، payment، user credential، داده بیمار یا metaهای denylist نباشد.
- [ ] `P07-T14` خروجی رمزنگاری‌شده plaintext قابل خواندن نداشته باشد.
- [ ] `P07-T15` key اشتباه، customer UUID اشتباه، payload دستکاری‌شده و expiry گذشته همگی fail-closed شوند.
- [ ] `P07-T16` import صحیح دو pass را کامل و mapping والد/فرزند را حفظ کند.
- [ ] `P07-T17` اجرای دوم delta، همه رکوردهای بدون تغییر را skip کند.
- [ ] `P07-T18` domainهای قدیمی در content/media به domain جدید بازنویسی شوند و URL خارجی مجاز دست‌نخورده بماند.
- [ ] `P07-T19` overlay فقط تغییرات مشتری و محتوای جدید را داشته باشد.
- [ ] `P07-T20` backup restore واقعی اجرا و زمان/نتیجه ثبت شود.

### معیار عبور فاز ۰۷

- [x] Gate A در دامنهٔ Seed/Import base+shop با repeat/resume/rollback پاس شد. [شواهد](evidence/P07-SEED-GATE-026/summary.md)
- [x] Gate B برای سناریوهای فنی Migration با consent/encryption/delta در محیط Docker پاس شد. UAT هر مشتری در همان engagement ثبت می‌شود. [شواهد](evidence/P07-MIGRATION-GATE-027/summary.md)
- [ ] Gate A و Gate B با هم یا با Gate add-onهای آینده اشتباه نشده‌اند.

---

<a id="manual-08"></a>

## فاز ۰۸ — Web/PWA مستقل

### آنچه موجود است

- [x] manifestها، app-configها، Service Worker، offline page، push API اولیه و runbook وجود دارند.
- [x] `generatePwaFiles` در ممیزی فعلی موفق شد.
- [x] 015B تا [015F](evidence/P08-QA-AUTO-015F/summary.md) محلی پاس شدند. [تست کش و بازگشت](evidence/AUDIT-P08-UPDATE/summary.md) و [زیرمسیر وردپرس](evidence/AUDIT-P08-WP-MANIFEST/summary.md) جدا ثبت شدند.
- [x] [ارسال واقعی Push](evidence/P08-PWA-CODE-011/summary.md) از میزبان HTTPS آزمایشی با هر دو پروفایل تأیید شد. مالک گیت RC سه حالت WordPress را در ۲۰ دسامبر تأیید کرد. [شواهد](evidence/P08-PWA-GATE-019/summary.md)

### پیگیری‌های باز

- [x] بیلد تازه و smoke Playwright در `P10-PWA-BUILD-023` ثبت شدند. [شواهد](evidence/P10-PWA-BUILD-023/summary.md)
- [x] [آزمون Orca](evidence/P10-PWA-A11Y-022/summary.md) روی ناوبری صفحهٔ اصلی در دو عرض انجام شد.
- [ ] هدر HTTP CSP در `P10-PWA-SEC-024` روی هر دو دامنه تأیید شود. [پراکسی محلی](evidence/AUDIT-P10-PROXY/summary.md) آزمون را گذراند.
- [ ] Spring عملیاتی در P15 پذیرفته شود. نتایج fixture قرارداد دامنهٔ جدا دارند.

### راه‌اندازی تست PWA

```powershell
.\gradlew.bat :composeApp:jsBrowserDistribution
npx serve composeApp/build/dist/js/productionExecutable -p 8080
```

- [x] `P08-T01` مسیر واقعی distribution را بررسی و server را از همان مسیر اجرا کنید.
- [x] `P08-T02` در DevTools → Application، manifest بدون خطا، iconها صحیح و SW `Activated` باشد.
- [ ] `P08-T03` نصب standalone روی Chrome Android موفق باشد.
- [ ] `P08-T04` نصب/Add to Home Screen روی Safari iOS طبق محدودیت پلتفرم موفق باشد.

### Cache، Offline و Tenant Isolation

- [x] `P08-T05` فقط shell و داده عمومی مجاز در Cache Storage وجود داشته باشد.
- [x] `P08-T06` auth، order، payment، profile، address، favorite، support، clinic و psych در cache نباشند.
- [x] `P08-T07` در Offline، صفحه عمومی cacheشده یا offline state قابل فهم نشان داده شود؛ صفحه سفید نباشد.
- [x] `P08-T08` عملیات write در Offline با 503/پیام درست fail شود و بعداً duplicate نشود.
- [ ] `P08-T09` Tenant A و B روی یک browser profile cache/token/manifest مشترک نداشته باشند.
- [ ] `P08-T10` logout و token expiry داده tenant جاری را پاک کنند و داده tenant دیگر را خراب نکنند.

### Update، Deep Link و Backend

- [x] `P08-T11` نسخه جدید SW منتشر کنید؛ prompt/update flow کار کند و mismatch loop ایجاد نشود.
- [x] `P08-T12` rollback به نسخه قبلی تمرین و cache version صحیح بازیابی شود.
- [ ] `P08-T13` deep link مانند `/products/123` را مستقیم و با refresh باز کنید؛ 404 نگیرید.
- [x] `P08-T14` deep link محافظت‌شده برای مهمان باید به login/deny امن برود.
- [x] `P08-T15` profile WORDPRESS به URL واقعی همان tenant وصل شود.
- [ ] `P08-T16` profile SPRING فقط اگر Gate سرور مربوط پاس است به محیط واقعی وصل شود؛ fixture production محسوب نشود.
- [x] `P08-T17` deployment در root و subdirectory جداگانه تست شود.

### Security، Push، Performance و Accessibility

- [ ] `P08-T18` headerهای CSP، Referrer-Policy، HSTS و Permissions-Policy را در Network response بررسی کنید.
- [ ] `P08-T19` origin غیرمجاز نتواند API/token را مصرف کند.
- [x] `P08-T20` (میزبان آزمایشی Chrome) push permission فقط پس از اقدام روشن کاربر درخواست شود.
- [x] `P08-T21` (میزبان آزمایشی Chrome) subscription در backend ثبت، notification دریافت و revoke واقعی انجام شود.
- [x] `P08-T22` (میزبان آزمایشی Chrome) payload نوتیفیکیشن PII/PHI یا secret نداشته باشد.
- [ ] `P08-T23` FCP/LCP روی شبکه و دستگاه ضعیف زیر بودجه ۳ ثانیه یا طبق budget مصوب باشد.
- [ ] `P08-T24` Chrome Android، Firefox، Edge و Safari iOS تست شوند.
- [ ] `P08-T25` RTL/LTR، keyboard، Screen Reader و zoom 200٪ بدون مانع بحرانی کار کنند.

### معیار عبور فاز ۰۸

- [ ] install/update/offline/security/performance/accessibility برای artifact و backend مشخص سبز است.
- [x] Manual 016 و 017 و گیت 019 با تأیید دامنهٔ RC وردپرس بسته شدند. آزمون Orca در P10-022 ثبت شد. [شواهد](evidence/P08-PWA-GATE-019/summary.md)

---

<a id="manual-09"></a>

## فاز ۰۹ — Regression، Security، Observability و Beta

### آنچه موجود است

- [x] Regression Traceability Matrix و کارت‌های suite ایجاد شده‌اند.
- [x] کامپایل JS/JVM موفق است.
- [x] ساختار اولیه Telemetry opt-in و redaction وجود دارد.
- [ ] ۲۲ کارت بسته‌اند. گزارش دو اجرای واقعی CI برای 002 باقی است. مالک گیت رگرسیون محدودهٔ تست‌شده را در ۲۰ دسامبر تأیید کرد. [شواهد](evidence/P09-QA-GATE-018/summary.md)

### محدودهٔ گیت و پیگیری‌ها

- تصمیم مالک برای اجرای انفرادی، cohort بیرونی را تعلیق کرد. پیگیری هدر CSP در P10 باز است؛ بیلد تازه بسته شده است. قرارداد دیجی‌پی در P05 و Spring عملیاتی در P15 پیگیری می‌شوند.

### Regression نصب، ارتقا و بازگشت

- [ ] `P09-T01` ZIPهای RC روی WordPress تمیز نصب و فعال شوند.
- [ ] `P09-T02` داده محصول/سفارش بسازید و upgrade به RC جدید را انجام دهید؛ داده حفظ شود.
- [ ] `P09-T03` rollback/forward-fix روی snapshot اجرا شود؛ schema ناسازگار یا data loss رخ ندهد.
- [ ] `P09-T04` PHP 7.4/8.1/8.2 و نسخه‌های WordPress/WooCommerce پشتیبانی‌شده طبق matrix تست شوند.
- [ ] `P09-T05` HPOS و Checkout Blocks روشن و خاموش تست شوند.

### Regression کامل فروشگاه

- [ ] `P09-T06` ثبت‌نام، login با password و OTP و logout کامل شود.
- [ ] `P09-T07` catalog، search/filter، product detail و variantها صحیح باشند.
- [ ] `P09-T08` add/change/remove cart و coupon صحیح محاسبه شوند.
- [ ] `P09-T09` checkout مهمان/کاربر طبق قرارداد، آدرس و shipping صحیح باشد.
- [ ] `P09-T10` پرداخت موفق، ناموفق، لغوشده، timeout و callback تکراری تست شوند.
- [ ] `P09-T11` در پرداخت لغوشده یا ناموفق cart حفظ شود.
- [ ] `P09-T12` سفارش در WordPress و gateway reconciliation اختلاف مبلغ نداشته باشد.

### UI، Offline و Resilience

- [ ] `P09-T13` Android موبایل/تبلت و Web عرض ۳۲۰ تا ۱۹۲۰ پیکسل بررسی شوند.
- [ ] `P09-T14` فارسی RTL و انگلیسی LTR در Chrome/Firefox/Edge/Safari بررسی شوند.
- [ ] `P09-T15` keyboard focus، Screen Reader و zoom 200٪ تست شوند.
- [ ] `P09-T16` اینترنت هنگام cart/checkout قطع شود؛ crash یا سفارش ناقص/تکراری ایجاد نشود.
- [ ] `P09-T17` دکمه ثبت سفارش/پرداخت سریع چندبار زده شود؛ فقط یک سفارش/تراکنش ایجاد شود.
- [ ] `P09-T18` Android در میانه checkout Force Stop و دوباره باز شود؛ state امن بازیابی شود.

### Runtime Toggle

- [ ] `P09-T19` قابلیت در wp-admin خاموش شود؛ بدون rebuild از UI حذف شود.
- [ ] `P09-T20` deep link و API مستقیم قابلیت خاموش رد شوند.
- [ ] `P09-T21` قابلیت دوباره روشن شود؛ بدون reinstall و با state صحیح بازگردد.

### Security و Observability

- [ ] `P09-T22` pentest auth،IDOR،CORS،SSRF،payment replay،upload و secret exposure اجرا شود.
- [ ] `P09-T23` بعد از fix هر finding، retest مستقل ثبت شود.
- [ ] `P09-T24` بدون consent هیچ telemetry ارسال نشود.
- [ ] `P09-T25` پس از consent، eventهای واقعی install/login/cart/checkout/payment/error/performance در dashboard دیده شوند.
- [ ] `P09-T26` opt-out ارسال را متوقف و policy حذف/retention را اعمال کند.
- [ ] `P09-T27` payload telemetry فاقد token، موبایل، آدرس، متن درمانی و سایر PII/PHI باشد.

### Closed Beta و عملیات

- [ ] `P09-T28` ابتدا cohort سه تا پنج مشتری/فروشگاه با قرارداد و رضایت معتبر اجرا شود.
- [ ] `P09-T29` defectها، تیکت‌ها، activation، پرداخت و refund cohort ثبت شوند.
- [ ] `P09-T30` پس از رفع top blockerها cohort هشت تا دوازده مشتری اجرا شود.
- [ ] `P09-T31` release drill، incident drill، DB restore و support escalation تمرین شود.
- [ ] `P09-T32` هیچ داده واقعی بیمار یا credential در support bundle/log وجود نداشته باشد.
- [ ] `P09-T33` تمام Criticalها و حداقل ۹۵٪ Majorها PASS باشند و Sev0/Sev1 باز صفر باشد.

### معیار عبور فاز ۰۹

- [ ] نتیجه برای هر SKU/host/backend/artifact جدا ثبت شده است.
- [ ] DONEهای تاریخی جای Evidence جدید را نگرفته‌اند.
- [x] مالک گیت 018 را برای محدودهٔ تست‌شده تأیید کرد و پیگیری‌ها را در کارت‌های مقصد ثبت کرد. [شواهد](evidence/P09-QA-GATE-018/summary.md)

---

<a id="manual-10"></a>

## فاز ۱۰ — آمادگی تجاری، Marketplace و انتشار پایدار

### آنچه موجود است

- [x] پیش‌نویس اسناد Theme/Plugin، ماتریس SKU، قیمت‌گذاری، SLA و برنامه بازار در repository وجود دارد.
- [x] Bridge نسخه `1.0.0` اعلام می‌کند.
- [x] Theme فعلاً نسخه `0.8.0` اعلام می‌کند.
- مرجع شمارش جاری [صف کارها](tasks.md) است.

### توقف‌گاه‌های انتشار

- [ ] `P10-BUSINESS-GATE-018` منتظر تصمیم مالک است. عرضهٔ پایدار به PASS این گیت و کنترل‌های امنیتی قابل‌اعمال وابسته است.
- [ ] برای `P10-PROGRAM-OPS-012`، تأیید submission کانال اول و release manifest و مدرک تحویل RC به کانال ثبت شوند.
- [ ] برای `P10-PROGRAM-OPS-019`، tag معتبر، آرتیفکت‌های نسخهٔ نهایی، SHA-256، SBOM، rollback و smoke به همان build متصل شوند. نسخه‌های ثبت‌شده در هدر سورس به‌تنهایی مدرک انتشار نیستند.
- در بازبینی ۳۰ دسامبر tag منطبق محلی یا در `origin` پیدا نشد. خلاصهٔ قدیمی release حفظ شده و هر دو کارت عرضه در `BLOCKED` قرار دارند. [جزئیات بررسی](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md)

### بازبینی تجاری و SKU

- [ ] `P10-T01` ماتریس انتخاب Marketplace با قوانین و درصدهای فعلی ژاکت/راست‌چین دوباره بررسی و تاریخ‌دار شود.
- [ ] `P10-T02` هر SKU دقیقاً فهرست قابلیت، target، host، license، dependency و محدودیت پشتیبانی داشته باشد.
- [ ] `P10-T03` inventory داخل هر ZIP با صفحه فروش همان SKU تطبیق کامل داشته باشد.
- [ ] `P10-T04` هیچ قابلیت بدون Gate در صفحه فروش «Production Ready» نامیده نشود.
- [ ] `P10-T05` قیمت، هزینه متغیر، سهم Marketplace، مالیات، refund، support و break-even با داده واقعی بازبینی شوند.
- [ ] `P10-T06` شرایط کتبی partner/marketplace و مجوز استفاده از نام آن‌ها در Evidence موجود باشد.

### مستندات، ویدیو و Clean-room install

- [ ] `P10-T07` README Theme و Plugin را روی یک ماشین/وردپرس جدید قدم‌به‌قدم اجرا کنید.
- [ ] `P10-T08` کاربر آزمایشی بدون کمک توسعه‌دهنده بتواند نصب، تنظیم و اولین خرید را کامل کند.
- [ ] `P10-T09` ویدیو با داده مصنوعی ضبط شود و هیچ domain، key، موبایل یا اطلاعات واقعی نشان ندهد.
- [ ] `P10-T10` راهنمای upgrade، rollback، backup، troubleshooting و uninstall کامل و صحیح باشد.
- [ ] `P10-T11` Plugin/Theme Check و policyهای Marketplace منتخب روی ZIP نهایی اجرا شوند.

### Demo و Support

- [ ] `P10-T12` URL دمو واقعاً در دسترس، HTTPS و از production/customer data جدا باشد.
- [ ] `P10-T13` reset ساعتی دمو را با ایجاد داده مصنوعی و انتظار یک چرخه کامل اثبات کنید.
- [ ] `P10-T14` ZIP تحویل فاقد source map حساس، credential، log، test artifact و فایل توسعه باشد.
- [x] `P10-T15` یک تیکت Sev0، یک Sev1 و یک refund را طبق runbook شبیه‌سازی کنید. [تمرین محلی](evidence/P10-BUSINESS-OPS-010/summary.md)
- [ ] `P10-T16` زمان پاسخ SLA، escalation owner و ساعت پوشش واقعاً قابل انجام باشند.
- [ ] `P10-T17` kill switch فروش/build را فعال و غیرفعال کنید؛ درخواست جدید متوقف و داده قبلی حفظ شود.

### Marketplace، Pilot و آزمایش قیمت

- [ ] `P10-T18` draft واقعی Marketplace با تصاویر، متن، changelog، license و ZIP صحیح ساخته شود.
- [ ] `P10-T19` preview صفحه فروش با inventory artifact تطبیق و توسط مالک محصول تأیید شود.
- [ ] `P10-T20` limited launch با سقف فروش مصوب اجرا شود.
- [ ] `P10-T21` KPIهای چهار هفته شامل activation، refund، ticket، failure و سود خالص ثبت شوند.
- [ ] `P10-T22` آزمایش A/B قیمت با sample، مدت، معیار توقف و عدم آسیب به خریدار اجرا شود.
- [ ] `P10-T23` compatibility kit با partnerهای دارای رضایت اجرا و نتیجه واقعی ثبت شود.
- [ ] `P10-T24` ورود به Marketplace دوم فقط پس از تحقق شروط پایداری و ظرفیت انجام شود.

### انتشار نسخه پایدار

- [ ] `P10-T25` همه Gateهای prerequisite برای artifact مورد انتشار PASS هستند.
- [ ] `P10-T26` Gate 018 با نام reviewer، تاریخ، نسخه و نتیجه ثبت شده است.
- [ ] `P10-T27` release workflow، Theme/Plugin/PWA و در صورت دامنه Android release را می‌سازد؛ debug artifact منتشر نمی‌شود.
- [ ] `P10-T28` نام و نسخه داخل artifactها با release manifest برابر است.
- [ ] `P10-T29` SHA256 هر artifact و SBOM تولید و دوباره verify شده است.
- [ ] `P10-T30` tag امضاشده/محافظت‌شده `v1.0.0` به commit صحیح اشاره می‌کند.
- [ ] `P10-T31` artifactها در release registry ذخیره و retention مناسب دارند.
- [ ] `P10-T32` post-release smoke روی clean install انجام شده است.
- [ ] `P10-T33` rollback به آخرین RC سالم تمرین و مستند شده است.
- [ ] `P10-T34` تنها پس از تمام موارد بالا `P10-PROGRAM-OPS-019` به DONE معتبر تبدیل شده است.

### معیار عبور فاز ۱۰

- [ ] صفحه فروش، مجوز و inventory هر artifact دقیقاً برابرند.
- [ ] استقلال Theme و Plugin برای همان SKU تست شده است.
- [ ] artifact واقعی، checksum، SBOM، tag و smoke report وجود دارند.
- [ ] هیچ ادعای منتشرنشده درباره Spring، Android Builder، iOS، Desktop، BNPL یا add-onها وجود ندارد.

---

## ۶. توالی بازآزمایی و انتشار

این فهرست برای بازآزمایی بیلد جدید است. وضعیت جاری فازها در داشبورد آمده و اجرای کارت‌ها از [صف](tasks.md) پیروی می‌کند. برای انتشار فعلی، کارهای باز P10 و گیت فروش را از S15 تا S17 دنبال کنید.

- [ ] `S01` از وضعیت فعلی DB، فایل‌ها و repository backup بگیرید.
- [ ] `S02` خطاهای syntax Theme و Migration را اصلاح و PHP lint را سبز کنید.
- [ ] `S03` نقص‌های P06 در settings/capability/secret/queue را اصلاح کنید.
- [ ] `S04` ZIPهای Theme و Bridge را دوباره بسازید و محتوای Shared Core را کنترل کنید.
- [ ] `S05` Buildهای KMP، Android و PWA را روی commit ثابت بگیرید.
- [ ] `S06` P00 تا P03 را به‌عنوان baseline/security/manifest regression بازآزمایی کنید.
- [ ] `S07` matrix کامل P04 را برای Theme-only، Plugin-only و co-install اجرا کنید.
- [ ] `S08` P05 Core/ZarinPal را اجرا و providerهای فاقد قرارداد را DEFERRED کنید.
- [ ] `S09` P06 messaging را در هر سه host mode اجرا کنید.
- [ ] `S10` P07 Seed Gate A را اجرا؛ Migration Gate B را جدا تست کنید.
- [ ] `S11` PWA را روی HTTPS واقعی و browser/device matrix تست کنید.
- [ ] `S12` P09 regression/security/observability و cohort را کامل کنید.
- [x] `S13` تناقض وضعیت queue/card/master را فقط بر اساس Evidence واقعی اصلاح کنید. Evidence: `docs/evidence/QA-CRITICAL-GATES-20261012/status-reconciliation.md`
- [ ] `S14` Gateهای فازها را به ترتیب dependency و با تأیید انسانی ثبت کنید.
- [ ] `S15` فعالیت‌های تجاری P10 و clean-room install را انجام دهید.
- [ ] `S16` Gate 018 را تصویب کنید.
- [ ] `S17` release واقعی، tag، checksum، SBOM و post-release smoke را انجام دهید.

---

## ۷. نتایج ثبت‌شدهٔ گیت‌ها

| فاز | Artifact/Build | تاریخ رأی یا انتقال | نتیجه | شواهد |
|---|---|---|---|---|
| P00 | محدودهٔ baseline Shop | 2026-10-27 | `PASS` | [شواهد](evidence/P00-PROGRAM-GATE-019/summary.md) |
| P01 | انتقال به فازهای مالک | 2026-10-28 | `NOT_EVALUATED` | [شواهد](evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md) |
| P02 | PR #45 | 2026-12-27 | `PASS` | [شواهد](evidence/P02-CORE-GATE-018/summary-20261227.md) |
| P03 | PR #46 | 2026-12-27 | `PASS` | [شواهد](evidence/P03-MANIFEST-GATE-022/summary-20261227.md) |
| P04 Theme | 9516e425 | 2026-12-14 | `PASS` | [شواهد](evidence/P04-WPTHEME-GATE-036/summary.md) |
| P04 Plugin | 9516e425 | 2026-12-14 | `PASS` | [شواهد](evidence/P04-WPPLUGIN-GATE-024/summary.md) |
| P04 Co-install | 9516e425 | 2026-12-14 | `PASS` | [شواهد](evidence/P04-WORDPRESS-GATE-037/summary.md) |
| P05 Core/ZarinPal | f24b4044 | 2026-12-20 | `PASS` | [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| P05 DigiPay | — | — | `DEFERRED` | [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| P05 SnappPay | — | — | `DEFERRED` | [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| P05 Direct PSP | — | — | `DEFERRED` | [شواهد](evidence/P05-PAYMENT-GATE-024/summary.md) |
| P06 | 11028242 | 2026-12-20 | `PASS` | [شواهد](evidence/P06-MESSAGE-GATE-016/summary.md) |
| P07 Seed Gate A | 2e5bc457 | 2026-12-20 | `PASS` | [شواهد](evidence/P07-SEED-GATE-026/summary.md) |
| P07 Migration Gate B | 2769815c | 2026-12-20 | `PASS` | [شواهد](evidence/P07-MIGRATION-GATE-027/summary.md) |
| P08 WordPress PWA | 5a1e54aa | 2026-12-20 | `PASS` | [شواهد](evidence/P08-PWA-GATE-019/summary.md) |
| P08 Spring PWA | fixture قرارداد | — | `DEFERRED تا P15` | [شواهد](evidence/P08-PWA-GATE-019/summary.md) |
| P09 | 4a8c949b | 2026-12-20 | `PASS` | [شواهد](evidence/P09-QA-GATE-018/summary.md) |
| P10 | عرضهٔ پایدار | — | `NOT_EVALUATED` | [شواهد](evidence/P10-PROGRAM-OPS-019/status-reconciliation-20261230.md) |

---

## ۸. Definition of Done نهایی تا پایان فاز ۱۰

- [ ] همه تست‌های اجباری این سند یا PASS شده‌اند یا با Risk Acceptance رسمی و تاریخ‌دار DEFERRED شده‌اند.
- [ ] هیچ Sev0/Sev1 باز نیست.
- [ ] هیچ Task دستی بدون tester/date/build/result برابر DONE نیست.
- [ ] queue، card، Master و Evidence با هم تناقض ندارند.
- [ ] artifactهای تست‌شده دقیقاً همان artifactهای قابل تحویل‌اند.
- [ ] Theme-only، Plugin-only و co-install برای SKUهای مورد فروش پاس شده‌اند.
- [ ] پرداخت، پیام‌رسانی، Seed/Migration و PWA fail-closed و قابل rollback هستند.
- [ ] هیچ secret، PII یا PHI در source، ZIP، log، analytics و Evidence وجود ندارد.
- [ ] مستندات نصب و پشتیبانی با clean-room test تأیید شده‌اند.
- [ ] Gate تجاری P10 قبل از release پایدار ثبت شده است.
- [ ] tag، ZIP، checksum، SBOM و post-release smoke واقعی و قابل بازتولید هستند.

### تأیید مالک محصول

- نام و امضا: `........................................`
- تاریخ: `........................................`
- Commit/Tag تأییدشده: `........................................`
- نتیجه نهایی: `[ ] PASS   [ ] FAIL   [ ] CONDITIONAL   [ ] DEFERRED`
- توضیحات و Risk Acceptanceها: `........................................`

<a id="followup"></a>

## راهنمای پیگیری مالک و تیم در ۲۰۲۷/۰۱/۰۱

این نمایه عکس لحظه‌ای از ۱۷۵ کارت فازها و یک ممیزی مستقل است. وضعیت جاری و وابستگی‌ها را در [صف](#queue) بخوانید. هر شناسه به کارت و معیارهای آن می‌رسد. تحویل ورودی مالک فقط مسیر اجرا را باز می‌کند. برای بستن کارت، نسخه، محیط، گام‌ها، نتیجهٔ واقعی و شواهد پالایش‌شده را ثبت و معیارهای همان کارت را بررسی کنید. کلید، هویت مشتری، دادهٔ سلامت و قرارداد خام در مخزن یا چت قرار نگیرد.

| مسئول پیگیری | اقدام و مدرک لازم | کارت‌های مرتبط |
|---|---|---|
| تیم وردپرس | خطاها و هشدارهای Plugin Check را برای بستهٔ نهایی به تفکیک قاعده رفع یا با تصمیم معتبر تطبیق دهید. گزارش جدید و تفاوت با خط پایه لازم است. | [AUDIT-P04-POLICY](tasks/AUDIT-P04-POLICY.md) |
| مالک و تیم | جفت مجاز Free و Pro با ویجت Menu روی آزمایشگاه نصب شود. سربرگ تودرتو را در قالب، افزونه و ترکیب هر دو ذخیره و بازگشایی کنید. لمس، RTL، صفحه‌کلید، بازگشت فوکوس و حالت بدون Pro را ضبط کنید. | [P04-ELEMENTOR-CODE-006](tasks/P04-ELEMENTOR-CODE-006.md)، [P04-ELEMENTOR-QA-012](tasks/P04-ELEMENTOR-QA-012.md) |
| پذیرنده | زمان دقیق deliver برای دیجیتال، فیزیکی و نوبت، تسویه، کسورات و مرجوعی قبل و بعد از تحویل را کتبی از دیجی‌پی بگیرید. پاسخ پالایش‌شده را به تفکیک SKU ثبت کنید. | [P05-PAYMENT-MANUAL-015](tasks/P05-PAYMENT-MANUAL-015.md) |
| پذیرنده و تیم | پنل آزمایشی هر درگاه و callback مجاز فراهم شود. برای دیجی‌پی، اسنپ‌پی و PSP منتخب جداگانه موفق، لغو، تکرار، اختلاف مبلغ، استرداد، تطبیق پنل و قطع درگاه را اجرا کنید. تحویل تکراری یا بدون تأیید پذیرفته نیست. | [P05-PAYMENT-GATE-025](tasks/P05-PAYMENT-GATE-025.md)، [P05-PAYMENT-GATE-026](tasks/P05-PAYMENT-GATE-026.md)، [P05-PAYMENT-GATE-027](tasks/P05-PAYMENT-GATE-027.md) |
| مدیر مخزن و تیم | دسترسی CI و staging برقرار شود. روی یک شاخه دو اجرای کامل مرورگر و وردپرس را با گزارش، روند ناپایداری و کنترل ادغام ثبت کنید. | [P09-QA-AUTO-002](tasks/P09-QA-AUTO-002.md) |
| مالک فروش | قرارداد ژاکت، سهم و تسویه، محصول‌های مستقل، قابلیت هر بسته، قیمت، هزینهٔ تحویل، بازپرداخت و زمان پاسخ را تصویب کنید. | [P10-BUSINESS-BIZ-001](tasks/P10-BUSINESS-BIZ-001.md)، [P10-BUSINESS-BIZ-002](tasks/P10-BUSINESS-BIZ-002.md)، [P10-BUSINESS-BIZ-003](tasks/P10-BUSINESS-BIZ-003.md)، [P10-BUSINESS-OPS-010](tasks/P10-BUSINESS-OPS-010.md) |
| تیم انتشار | ویدئوهای نصب، PWA و پرداخت را روی دموی عمومی با داده ساختگی بازبینی کنید. بستهٔ کاندید هر محصول را با منشأ و هش مستقل تحویل دهید. | [P10-BUSINESS-DOC-007](tasks/P10-BUSINESS-DOC-007.md)، [P10-BUSINESS-OPS-008](tasks/P10-BUSINESS-OPS-008.md)، [P10-CI-OPS-009](tasks/P10-CI-OPS-009.md) |
| مدیر زیرساخت | میزبان مجاز آزمایشی، دامنه، گواهی و پراکسی واقعی را آماده کنید. نتیجهٔ بررسی سطح عمومی Spring، اتصال امن کلاینت و CSP را ثبت کنید. | [P10-RELEASE-SEC-020](tasks/P10-RELEASE-SEC-020.md)، [P10-RELEASE-SEC-021](tasks/P10-RELEASE-SEC-021.md)، [P10-PWA-SEC-024](tasks/P10-PWA-SEC-024.md) |
| مالک و انتشار | پس از پذیرش هر محصول، نسخه و ترکیب‌های مجاز را طبق ترتیب صف مشخص کنید. رسید ارسال ژاکت، سقف فروش، برنامه توقف و سابقه انتشار محدود لازم است. | [P10-BUSINESS-BIZ-011](tasks/P10-BUSINESS-BIZ-011.md)، [P10-PROGRAM-OPS-012](tasks/P10-PROGRAM-OPS-012.md)، [P10-BUSINESS-BIZ-013](tasks/P10-BUSINESS-BIZ-013.md)، [P10-BUSINESS-GATE-018](tasks/P10-BUSINESS-GATE-018.md)، [P10-PROGRAM-OPS-019](tasks/P10-PROGRAM-OPS-019.md) |
| فروش | چهار هفته فروش، فعال‌سازی، بازگشت وجه، تیکت و حاشیه را بسنجید. یک آزمایش کنترل‌شده، فهرست ۳ تا ۵ شریک و یک پایلوت ثبت کنید. بازار دوم مشروط به معیار ورود است. | [P10-OBSERVABILITY-BIZ-014](tasks/P10-OBSERVABILITY-BIZ-014.md)، [P10-BUSINESS-EXPERIMENT-015](tasks/P10-BUSINESS-EXPERIMENT-015.md)، [P10-BUSINESS-BIZ-016](tasks/P10-BUSINESS-BIZ-016.md)، [P10-BUSINESS-BIZ-017](tasks/P10-BUSINESS-BIZ-017.md) |
| مدیر انتشار | متولی کلید در خزانه، دامنه App Links و فروشگاه را مشخص کنید. مالکیت لینک، حفظ هویت بسته در ارتقا و فرم داده و حریم خصوصی را بررسی کنید. | [P11-ANDROID-SEC-004](tasks/P11-ANDROID-SEC-004.md)، [P11-ANDROID-CODE-006](tasks/P11-ANDROID-CODE-006.md)، [P11-ANDROID-DOC-012](tasks/P11-ANDROID-DOC-012.md)، [P11-ANDROID-OPS-013](tasks/P11-ANDROID-OPS-013.md) |
| آزمایشگاه | روی API 24، میانی و 36 با اندازه و حافظه متفاوت، دو برند، نصب و ارتقا، پرداخت، بازگشت، قطع شبکه، TalkBack، فونت ۲۰۰٪ و دو تم را مستند کنید. | [P11-QA-MANUAL-015](tasks/P11-QA-MANUAL-015.md)، [P11-QA-MANUAL-016](tasks/P11-QA-MANUAL-016.md)، [P11-ANDROID-OPS-017](tasks/P11-ANDROID-OPS-017.md) |
| مالک و انتشار | ۳ تا ۵ مشتری بتا انتخاب کنید. بعد از پذیرش، گزارش انتشار مرحله‌ای، توقف، خرابی، خرید و هزینه پشتیبانی با حجم نمونه ارائه شود. | [P11-ANDROID-BIZ-018](tasks/P11-ANDROID-BIZ-018.md)، [P11-ANDROID-OPS-019](tasks/P11-ANDROID-OPS-019.md)، [P11-OBSERVABILITY-BIZ-020](tasks/P11-OBSERVABILITY-BIZ-020.md)، [P11-ANDROID-GATE-021](tasks/P11-ANDROID-GATE-021.md) |
| تیم اپ‌ساز | ورودی پروژه، مالکیت، اتصال مستقل هر میزبان، مجوز خرید و تولید منابع را در runner ایزوله با ورود غیرمجاز و مجاز بیازمایید. | [P12-BUILDER-DATA-002](tasks/P12-BUILDER-DATA-002.md)، [P12-BUILDER-CODE-003](tasks/P12-BUILDER-CODE-003.md)، [P12-BUILDER-CODE-004](tasks/P12-BUILDER-CODE-004.md)، [P12-BUILDER-OPS-006](tasks/P12-BUILDER-OPS-006.md)، [P12-BUILDER-CODE-008](tasks/P12-BUILDER-CODE-008.md) |
| تیم تحویل | برای قالب و افزونهٔ مستقل خروجی واقعی Android، Web و PWA بسازید. نسخه، هش، نصب، تحویل و ماتریس سازگاری را ثبت کنید. | [P12-BUILDER-CODE-012](tasks/P12-BUILDER-CODE-012.md)، [P12-QA-AUTO-016](tasks/P12-QA-AUTO-016.md)، [P12-BUILDER-CODE-020](tasks/P12-BUILDER-CODE-020.md)، [P12-BUILDER-CODE-021](tasks/P12-BUILDER-CODE-021.md)، [P12-QA-MANUAL-022](tasks/P12-QA-MANUAL-022.md) |
| آزمون محصول | ظاهر فروشگاه، فعال و غیرفعال شدن قابلیت و اتصال به میزبان انتخاب‌شده را در خروجی نصب‌شده با مرجع مقایسه کنید. | [P12-STOREFRONT-DESIGN-023](tasks/P12-STOREFRONT-DESIGN-023.md)، [P12-FEATURE-LIFECYCLE-024](tasks/P12-FEATURE-LIFECYCLE-024.md)، [P12-CLIENT-HOST-ADAPTER-025](tasks/P12-CLIENT-HOST-ADAPTER-025.md) |
| مالک و ارزیاب مستقل | اعتبار ساخت، تمدید و حقوق استفاده را تعیین کنید. گزارش مستقل امنیت و تحویل آزمایشی با اپراتور و پذیرش مشتری لازم است. | [P12-BUILDER-BIZ-014](tasks/P12-BUILDER-BIZ-014.md)، [P12-SECURITY-SEC-017](tasks/P12-SECURITY-SEC-017.md)، [P12-BUILDER-BIZ-018](tasks/P12-BUILDER-BIZ-018.md)، [P12-BUILDER-GATE-019](tasks/P12-BUILDER-GATE-019.md) |
| مالک آموزش | قرارداد مدرس، حق نشر، قیمت هر بسته، شرایط استرداد و اعتبار حقوقی گواهی را مکتوب کنید. | [P13-LMS-LEGAL-020](tasks/P13-LMS-LEGAL-020.md)، [P13-LMS-BIZ-024](tasks/P13-LMS-BIZ-024.md) |
| تیم آموزش | مهاجرت و بازیابی دوره و آزمون، ثبت‌نام، فهرست، دسترسی خصوصی و انقضای لینک را در دو بسته با داده مجاز مقایسه کنید. | [P13-LMS-DATA-003](tasks/P13-LMS-DATA-003.md)، [P13-LMS-DATA-004](tasks/P13-LMS-DATA-004.md)، [P13-LMS-CODE-006](tasks/P13-LMS-CODE-006.md)، [P13-LMS-CODE-007](tasks/P13-LMS-CODE-007.md)، [P13-LMS-SEC-008](tasks/P13-LMS-SEC-008.md) |
| آزمون آموزش | در دو میزبان و کلاینت‌های آماده با دانشجو و مدرس پخش، ادامه، تکمیل، لغو مجوز و آزمون را اجرا کنید. برابری و درخواست‌های ردشده ثبت شود. | [P13-LMS-CODE-009](tasks/P13-LMS-CODE-009.md)، [P13-QA-AUTO-021](tasks/P13-QA-AUTO-021.md)، [P13-QA-MANUAL-022](tasks/P13-QA-MANUAL-022.md)، [P13-LMS-CODE-028](tasks/P13-LMS-CODE-028.md) |
| آزمایشگر دسترسی | با صفحه‌خوان واقعی و صفحه‌کلید از ورود تا درس بروید. در ۲۰۰٪ متن، فوکوس، نام کنترل، پخش و زیرنویس خوانا باشد. خروج نباید دسترسی خصوصی باقی بگذارد. | [P13-QA-MANUAL-023](tasks/P13-QA-MANUAL-023.md) |
| مالک آموزش | ۲ تا ۳ آموزشگاه یا مدرس واقعی معرفی کنید. گزارش پذیرش، هزینه، مشکلات و تصمیم عرضه پس از رفع ایراد لازم است. | [P13-LMS-BIZ-025](tasks/P13-LMS-BIZ-025.md)، [P13-LMS-GATE-027](tasks/P13-LMS-GATE-027.md) |
| مالک، حقوقی و بالینی | کشور، حدود خدمت، جدایی رزرو از مشاوره، رضایت و ارزیابی اثر حریم خصوصی، اعتبار تفسیر، متن بحران و مسیر ارجاع را برای هر نقش تصویب کنید. | [P14-CLINIC-DISC-001](tasks/P14-CLINIC-DISC-001.md)، [P14-CLINIC-ADR-002](tasks/P14-CLINIC-ADR-002.md)، [P14-CLINIC-PRIVACY-003](tasks/P14-CLINIC-PRIVACY-003.md)، [P14-PSYCH-CODE-015](tasks/P14-PSYCH-CODE-015.md)، [P14-CLINIC-SAFETY-018](tasks/P14-CLINIC-SAFETY-018.md)، [P14-CLINIC-REVIEW-028](tasks/P14-CLINIC-REVIEW-028.md) |
| مرکز و تیم | سرویس جلسه و اسکنر مجاز را در آزمایشگاه معرفی کنید. جداسازی رزرو و پرونده، رد فایل هنگام قطع اسکنر، انقضا، حذف خودکار و لغو نشست را با داده ساختگی نشان دهید. | [P14-CLINIC-DATA-005](tasks/P14-CLINIC-DATA-005.md)، [P14-CLINIC-CODE-010](tasks/P14-CLINIC-CODE-010.md)، [P14-CLINIC-SEC-011](tasks/P14-CLINIC-SEC-011.md)، [P14-CLINIC-CODE-033](tasks/P14-CLINIC-CODE-033.md) |
| متولی داده | سیاست نگهداری و منع حذف قانونی را ثبت کنید. با داده ساختگی چرخش کلید، خروجی، اصلاح، حذف از چرخهٔ پشتیبان و تمرین رخداد را مستند کنید. | [P14-CLINIC-SEC-020](tasks/P14-CLINIC-SEC-020.md)، [P14-CLINIC-PRIVACY-021](tasks/P14-CLINIC-PRIVACY-021.md)، [P14-CLINIC-OPS-022](tasks/P14-CLINIC-OPS-022.md) |
| تیم کلینیک | هزینهٔ جست‌وجوی مالک نوبت، فهرست پیام، شمارش وضعیت و پیام‌های مدیریت را پیش و پس از تغییر با دادهٔ حجیم و کنترل نقش بسنجید. | [P14-CLINIC-PERF-CODE-034B](tasks/P14-CLINIC-PERF-CODE-034B.md)، [P14-CLINIC-PERF-CODE-034D](tasks/P14-CLINIC-PERF-CODE-034D.md) |
| تیم آزمون | رزرو هم‌زمان، امتیازدهی، نقش و رابطه، خطای دسترس‌پذیری و آزادسازی قفل با لغو را روی HTTP و دو بسته بررسی کنید. | [P14-QA-MANUAL-026](tasks/P14-QA-MANUAL-026.md) |
| مرکز و ارزیاب | گزارش مستقل، راهنمای نقش‌ها و بازیابی و مجوز پایلوت محدود لازم است. پس از تأییدها با ۲ تا ۳ مرکز واجد شرایط پذیرش بگیرید. | [P14-SECURITY-SEC-027](tasks/P14-SECURITY-SEC-027.md)، [P14-CLINIC-BIZ-029](tasks/P14-CLINIC-BIZ-029.md)، [P14-CLINIC-BIZ-030](tasks/P14-CLINIC-BIZ-030.md)، [P14-CLINIC-DOC-031](tasks/P14-CLINIC-DOC-031.md)، [P14-CLINIC-GATE-032](tasks/P14-CLINIC-GATE-032.md) |
| مالک و بازبین سرور | هزینه، مسئول استقرار و حدود پشتیبانی را مشخص کنید. موجودی کد و تصمیم تفکیک tenant در ADR-045 را مستقل بازبینی کنید. | [P15-SPRING-BIZ-001](tasks/P15-SPRING-BIZ-001.md)، [P15-SPRING-DISC-002](tasks/P15-SPRING-DISC-002.md)، [P15-SPRING-ADR-003](tasks/P15-SPRING-ADR-003.md) |
| تیم داده | روی کپی مجاز و پالایش‌شده با پشتیبان، ارتقا و بازیابی Flyway را تمرین کنید. سازگاری API، Manifest، قیود و تراکنش‌ها را بسنجید. | [P15-SPRING-API-004](tasks/P15-SPRING-API-004.md)، [P15-SPRING-CODE-005](tasks/P15-SPRING-CODE-005.md)، [P15-SPRING-DATA-006](tasks/P15-SPRING-DATA-006.md)، [P15-SPRING-DATA-007](tasks/P15-SPRING-DATA-007.md) |
| تیم قرارداد API | هویت و manifest، فروشگاه و سپس API آموزش و کلینیک را در همین ترتیب مقایسه کنید. | [P15-SPRING-API-004B](tasks/P15-SPRING-API-004B.md)، [P15-SPRING-API-004C](tasks/P15-SPRING-API-004C.md)، [P15-SPRING-API-004D](tasks/P15-SPRING-API-004D.md) |
| تیم سرور | مجوز و نشست، محدودیت درخواست، اتمی بودن سفارش و پرداخت، اعلان و فایل خصوصی را با نقش‌ها و مشتریان مستقل و آزمون شکست بررسی کنید. | [P15-SPRING-SEC-008](tasks/P15-SPRING-SEC-008.md)، [P15-SPRING-SEC-009](tasks/P15-SPRING-SEC-009.md)، [P15-SPRING-SEC-010](tasks/P15-SPRING-SEC-010.md)، [P15-SPRING-CODE-011](tasks/P15-SPRING-CODE-011.md)، [P15-SPRING-CODE-012](tasks/P15-SPRING-CODE-012.md)، [P15-SPRING-CODE-013](tasks/P15-SPRING-CODE-013.md)، [P15-SPRING-SEC-014](tasks/P15-SPRING-SEC-014.md)، [P15-SPRING-CODE-015](tasks/P15-SPRING-CODE-015.md) |
| زیرساخت | محیط آزمایشی با خزانه، پایش، هشدار، بازیابی نقطه‌ای، تصویر قابل بازتولید و دستور استقرار فراهم و آزمایش شود. | [P15-SPRING-OPS-016](tasks/P15-SPRING-OPS-016.md)، [P15-SPRING-OPS-017](tasks/P15-SPRING-OPS-017.md)، [P15-SPRING-OPS-018](tasks/P15-SPRING-OPS-018.md)، [P15-SPRING-OPS-019](tasks/P15-SPRING-OPS-019.md)، [P15-SPRING-OPS-020](tasks/P15-SPRING-OPS-020.md)، [P15-SPRING-OPS-021](tasks/P15-SPRING-OPS-021.md) |
| تیم و ارزیاب مستقل | گزارش یکپارچگی، بار، خرابی، ارزیابی مستقل، کلاینت واقعی و تمرین بازگشت، بازیابی و تعویض کلید لازم است. | [P15-QA-AUTO-022](tasks/P15-QA-AUTO-022.md)، [P15-QA-AUTO-023](tasks/P15-QA-AUTO-023.md)، [P15-SECURITY-SEC-024](tasks/P15-SECURITY-SEC-024.md)، [P15-QA-MANUAL-025](tasks/P15-QA-MANUAL-025.md)، [P15-SPRING-OPS-026](tasks/P15-SPRING-OPS-026.md) |
| مالک و تیم | پایلوت پولی ۱ تا ۳ مشتری، تحویل مستند، ساخت کلاینت مستقل و پذیرش آمادگی عملیاتی را ثبت کنید. | [P15-SPRING-BIZ-027](tasks/P15-SPRING-BIZ-027.md)، [P15-SPRING-DOC-028](tasks/P15-SPRING-DOC-028.md)، [P15-SPRING-GATE-029](tasks/P15-SPRING-GATE-029.md)، [P15-BUILDER-CODE-030](tasks/P15-BUILDER-CODE-030.md) |
| مالک و بازبین iOS | بودجه، حساب تیم، شناسه، امضا و نوع فروش مشخص شود. نتیجهٔ شبیه‌ساز و مرز lifecycle و کد بومی در ADR-046 مستقل بازبینی شوند. | [P16-IOS-BIZ-001](tasks/P16-IOS-BIZ-001.md)، [P16-IOS-DISC-002](tasks/P16-IOS-DISC-002.md)، [P16-IOS-ADR-003](tasks/P16-IOS-ADR-003.md)، [P16-IOS-OPS-005](tasks/P16-IOS-OPS-005.md)، [P16-IOS-LEGAL-008](tasks/P16-IOS-LEGAL-008.md) |
| تیم iOS | ساخت با هر دو backend، Keychain، لینک، پرداخت، حریم خصوصی، حذف حساب، ورود، چرخه عمر و پایش را روی نسخه امضاشده بررسی کنید. | [P16-IOS-CODE-004](tasks/P16-IOS-CODE-004.md)، [P16-IOS-SEC-006](tasks/P16-IOS-SEC-006.md)، [P16-IOS-CODE-007](tasks/P16-IOS-CODE-007.md)، [P16-IOS-CODE-009](tasks/P16-IOS-CODE-009.md)، [P16-IOS-CODE-010](tasks/P16-IOS-CODE-010.md)، [P16-IOS-CODE-011](tasks/P16-IOS-CODE-011.md)، [P16-IOS-CODE-012](tasks/P16-IOS-CODE-012.md)، [P16-IOS-CODE-013](tasks/P16-IOS-CODE-013.md)، [P16-OBSERVABILITY-CODE-014](tasks/P16-OBSERVABILITY-CODE-014.md)، [P16-IOS-SEC-023](tasks/P16-IOS-SEC-023.md) |
| آزمایشگاه iOS | آرشیو و خروجی اپ‌ساز، نصب روی دو نسخه سیستم، نمایش کوچک و بزرگ، VoiceOver، Dynamic Type، RTL و تصاویر واقعی فروشگاه را تهیه کنید. | [P16-QA-AUTO-015](tasks/P16-QA-AUTO-015.md)، [P16-QA-MANUAL-016](tasks/P16-QA-MANUAL-016.md)، [P16-QA-MANUAL-017](tasks/P16-QA-MANUAL-017.md)، [P16-IOS-OPS-018](tasks/P16-IOS-OPS-018.md)، [P16-IOS-DOC-019](tasks/P16-IOS-DOC-019.md)، [P16-BUILDER-CODE-024](tasks/P16-BUILDER-CODE-024.md) |
| مالک و انتشار | ۳ تا ۵ آزمایشگر TestFlight معرفی کنید. گزارش بازبینی، عرضه مرحله‌ای و امکان توقف لازم است. | [P16-IOS-BIZ-020](tasks/P16-IOS-BIZ-020.md)، [P16-IOS-OPS-021](tasks/P16-IOS-OPS-021.md)، [P16-IOS-GATE-022](tasks/P16-IOS-GATE-022.md) |
| مالک و بازبین دسکتاپ | ADR کانال تحویل و سیاست پشتیبانی را بازبینی و متولی گواهی را تعیین کنید. نتیجهٔ مک و گام‌های لازم برای ویندوز و لینوکس بازبینی شوند. | [P17-DESKTOP-DISC-002](tasks/P17-DESKTOP-DISC-002.md)، [P17-DESKTOP-ADR-003](tasks/P17-DESKTOP-ADR-003.md)، [P17-DESKTOP-OPS-010](tasks/P17-DESKTOP-OPS-010.md) |
| تیم دسکتاپ | بسته بومی دو backend، خزانه، بازگشت پرداخت، فایل و درس، به‌روزرسانی امضاشده، پایش و اتصال اپ‌ساز را در هر سیستم هدف بیازمایید. | [P17-DESKTOP-CODE-004](tasks/P17-DESKTOP-CODE-004.md)، [P17-DESKTOP-SEC-005](tasks/P17-DESKTOP-SEC-005.md)، [P17-DESKTOP-CODE-006](tasks/P17-DESKTOP-CODE-006.md)، [P17-DESKTOP-CODE-007](tasks/P17-DESKTOP-CODE-007.md)، [P17-DESKTOP-CODE-008](tasks/P17-DESKTOP-CODE-008.md)، [P17-DESKTOP-OPS-009](tasks/P17-DESKTOP-OPS-009.md)، [P17-DESKTOP-OPS-011](tasks/P17-DESKTOP-OPS-011.md)، [P17-OBSERVABILITY-CODE-012](tasks/P17-OBSERVABILITY-CODE-012.md)، [P17-BUILDER-CODE-020](tasks/P17-BUILDER-CODE-020.md)، [P17-DESKTOP-CODE-021](tasks/P17-DESKTOP-CODE-021.md) |
| مهندسی دسکتاپ | ماتریس نصب بسته و اتصال به backendهای واقعی را با دو tenant اثبات کنید. | [P17-DESKTOP-CODE-004C](tasks/P17-DESKTOP-CODE-004C.md) |
| آزمایشگاه و مالک | نصب، ارتقا، بازگشت، آفلاین، صفحه‌خوان، DPI، درگاه دانلود و پشتیبانی را بررسی کنید. پایلوت قراردادی ۱ تا ۳ مشتری و پذیرش ثبت شود. | [P17-QA-AUTO-013](tasks/P17-QA-AUTO-013.md)، [P17-QA-MANUAL-014](tasks/P17-QA-MANUAL-014.md)، [P17-QA-MANUAL-015](tasks/P17-QA-MANUAL-015.md)، [P17-DESKTOP-OPS-016](tasks/P17-DESKTOP-OPS-016.md)، [P17-DESKTOP-BIZ-017](tasks/P17-DESKTOP-BIZ-017.md)، [P17-DESKTOP-DOC-018](tasks/P17-DESKTOP-DOC-018.md)، [P17-DESKTOP-GATE-019](tasks/P17-DESKTOP-GATE-019.md) |
| تیم پذیرش و مالک | پس از تکمیل پیش‌نیازها، هر دو بسته را مستقل با چهار بیلدر و هر چهار کلاینت را با Spring و سه حالت وردپرس بیازمایید. نسخه، مدرک هر ترکیب و تصمیم نهایی سه خانواده ثبت شود. | [P18-QA-AUTO-001](tasks/P18-QA-AUTO-001.md)، [P18-QA-MANUAL-002](tasks/P18-QA-MANUAL-002.md)، [P18-QA-MANUAL-003](tasks/P18-QA-MANUAL-003.md)، [P18-QA-MANUAL-004](tasks/P18-QA-MANUAL-004.md)، [P18-PRODUCT-GATE-005](tasks/P18-PRODUCT-GATE-005.md) |
| تیم وردپرس، Spring و کلاینت | با صفحه‌بندی، تاریخچهٔ قدیمی قابل دسترس بماند. هر پیاده‌سازی و نتیجهٔ پذیرش با دادهٔ ساختگی ثبت شود. | [P14-CLINIC-PERF-CODE-034B05](tasks/P14-CLINIC-PERF-CODE-034B05.md) |
| تیم مدیریت کلینیک | مسیر پیام‌های قدیمی مدیر را صفحه‌بندی و در هر دو میزبان و قرارداد کلاینت تأیید کنید. | [P14-CLINIC-PERF-CODE-034D04](tasks/P14-CLINIC-PERF-CODE-034D04.md) |
