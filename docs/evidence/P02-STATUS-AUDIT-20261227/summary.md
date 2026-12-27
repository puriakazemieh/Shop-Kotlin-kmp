<div dir="rtl" align="right">

# ممیزی وضعیت فازهای ۰۰ تا ۰۲

۲۷ دسامبر ۲۰۲۶. مبنای سورس KMP و WordPress شاخهٔ `develop` با کامیت `2bc7732f` و مبنای Spring کامیت `f0f3ed0` است. در طول ممیزی کامیت `13b61c8b` دو فایل شواهد Docker کلینیک را به تاریخچه اضافه کرد. سورس بین این دو کامیت یکسان است. صف، کارت‌ها، راهنمای دستی، چک‌لیست مادر و شواهد پذیرش با مسیرهای مرتبط سورس و CI تطبیق داده شدند. شمارش صف شامل کارت والد و فرزند است.

| فاز | وضعیت صف پس از ممیزی | نتیجه |
| --- | --- | --- |
| ۰۰ | ۸۳ `DONE` | گیت تاریخی با تأیید مالک ثبت است. دامنهٔ انتشار اول، محیط‌های مرجع، مرورگر Web/PWA و نسخه‌های سازگاری ثبت شده‌اند. |
| ۰۱ | ۳۸ `DONE` | صف انتقال کنترل‌ها بسته است. گیت امنیت عملیاتی `NOT_EVALUATED` است. |
| ۰۲ | ۱۴۲ `DONE` و ۸ `TODO` | دو نقص جاری در اجرای کنترل معماری و بازتولید Plugin Check روی Windows. گیت جاری `NOT_EVALUATED` است و سابقهٔ `PASS` برای buildهای ثبت‌شده در Master و کارت حفظ شده است. |

## فاز ۰۰

- زنجیرهٔ ورود و نشست PWA هم شواهد مرورگر واقعی دارد و هم تأیید مالک برای build ثبت‌شده. متن «وضعیت فعلی» صف که هنوز مانع حذف کاربر از گزارش ۱۸ اکتبر را جاری می‌دانست، با گواهی ۲۷ اکتبر همگام شد. بخش قدیمی با تاریخ به‌عنوان سابقه مشخص است. [گواهی خروج](../P00-PROGRAM-GATE-019/summary.md) · [شواهد QA ورود](../P00-PWA-AUTH-QA-023/evidence-map.md)
- قرارداد پشتیبانی PHP 7.4 تا 8.2، WordPress 6.3+ و WooCommerce 8.3+ تصمیم تاریخ‌دار مالک است. شواهد اجرا شامل smoke با WordPress 6.3.5 / PHP 7.4.33 / WooCommerce 8.5.2 و checkout مرورگر با WordPress 6.4.3 / PHP 8.1.27 / WooCommerce 8.5.2 است. پوشش این دو شاهد به ترکیب‌های ثبت‌شده محدود است. `P00-T06` ثبت تعویق iOS است و اسکن `P00-T09` محدودهٔ فایل‌های tracked را دارد. تأییدهای کسب‌وکار از سند تاریخی خوانده شدند. [smoke ترکیب قدیمی](../P00-QA-COMPAT-025/verification.md) · [checkout مرورگر](../P00-QA-COMPAT-027/verification.md)

## فاز ۰۱

- انتقال کارت‌ها به فازهای مالک با تصمیم ثبت‌شده پشتیبانی می‌شود. سناریوهای امنیت، پرداخت، خزانهٔ بومی و انتشار در مقصد شواهد جداگانه می‌خواهند. Master همچنان شرایط گیت امنیت عملیاتی را باز نشان می‌دهد. [نقشهٔ انتقال](../P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md)
- در کد فعلی وردپرس بخشی از مسیرهای مدیریت Clinic/Psych شرط ثبت دارند. مسیرهای دیگری در کنترلر قدیمی خارج از guard قابلیت ثبت می‌شوند و `permission_callback` مدیریتی دارند. بررسی سورس وجود کنترل دسترسی و نیاز به QA جداگانهٔ fail-closed قابلیت را نشان می‌دهد. [کنترلر Bridge](../../../wordpress/carmilla-bridge/includes/class-cb-admin-content-controller.php#L85)

## فاز ۰۲ — موارد بازگشایی‌شده

| کارت | معیار باز و شاهد |
| --- | --- |
| `P02-CORE-CODE-015A` | `architectureCheck` با اجرای مستقیم سبز است و چهار وابستگی داخل فهرست مجاز را گزارش می‌کند. `git grep -n -I architectureCheck -- '*.gradle.kts' '.github/workflows/*'` فقط ثبت task را پیدا می‌کند. `gradlew.bat --offline --console=plain lint test assembleDebug :composeApp:packageUberJarForCurrentOS --dry-run` خروج ۰ داشت و این task در گراف مسیر PR نبود. بنابراین شرط شکست build عادی در ردیف Master برآورده نشده است. [کنترل Gradle](../../../architecture-check.gradle.kts) · [گردش‌کار PR](../../../.github/workflows/pr-gate.yml) |
| `P02-CORE-CODE-015` | کارت والد به نتایج 015A و 015B وابسته است. جداسازی dependencyهای Profile و Admin در 015B حفظ شده است و اجرای الزامی کنترل باز است. [شواهد جداسازی](../P02-CORE-CODE-015B/summary.md) |
| `P02-CI-CODE-010` | هر پنج کنترل کیفیت در GitHub سبز هستند. آزمون رسمی baseline روی checkout عادی Windows با خطای هش متوقف شد. معیار بازتولید محلی باز است. [کد قفل مانیفست](../../../tools/code-quality/check_plugin_check_baseline.cjs#L192) |
| `P02-T05-FOLLOWUP-CLINIC`، `P02-T05-FOLLOWUP-MIGRATION-IMPORT`، `P02-T05-FOLLOWUP-WP-COMPAT-I18N` و `P02-T05-FOLLOWUP-SLOW-QUERIES` | قفل مانیفست‌های مصوب ۱۱، ۲۹، ۱۲ و ۳۵ موردی به بایت‌های `LF` وابسته است. هر چهار فایل روی Windows با `CRLF` checkout می‌شوند و هش متفاوت دارند. سوابق اصلاح و پذیرش ۸۷ استثنا معتبرند. [راهنمای سیاست](../../engineering/PHP_WORDPRESS_GUIDE.md#plugin-check) |
| `P02-CORE-GATE-018` | وضعیت پذیرش جاری تا تکمیل دو معیار باز دوباره ارزیابی می‌شود. `PASS` تاریخی، شاهد نصب/ارتقا و بازیابی و تصمیم‌های انتقال به P09 ثبت‌اند. [کارت گیت](../../tasks/P02-CORE-GATE-018.md) · [شواهد بازیابی](../P02-CORE-GATE-018/summary.md) |

آزمون منفی معماری با یک init script موقت Gradle، وابستگی `:feature:profile → :feature:cart` را در حافظهٔ همان اجرا اضافه کرد. اجرای مستقیم `architectureCheck` با خروج ۱ و پیام `Architecture Violations found` همان رابطه را گزارش کرد. فایل‌های Gradle پروژه برای این آزمون ویرایش نشدند. نتیجه نشان می‌دهد منطق تشخیص کار می‌کند و معیار باز به اتصال آن به مسیر عادی اجرا مربوط است.

### بازتولید شکست Plugin Check

روی Windows، `git config --show-origin --get core.autocrlf` مقدار `true` و `git ls-files --eol -- 'docs/evidence/*/approved-findings.json'` برای چهار مانیفست `i/lf w/crlf` گزارش کرد. `node tools/code-quality/test_plugin_check_baseline.cjs` با خروج ۱ و پیام `Clinic-approved 11 manifest hash drift` متوقف شد. در پوشهٔ آزمایشی، همان ورودی‌ها کپی شدند و فقط پایان خط چهار مانیفست به `LF` برگشت. هر چهار هش با مقادیر قفل‌شده تطبیق کرد و ۱۹ سناریوی آزمون پاس شدند. آزمون با ورودی‌های ثبت‌شده در Git که با `git -c core.autocrlf=false archive` به پوشهٔ آزمایشی دیگری استخراج شدند نیز ۱۹/۱۹ پاس شد. مانیفست‌ها، هش‌های مصوب و سیاست CI در workspace اصلی دست‌نخورده‌اند.

در [اجرای PR شمارهٔ ۴۴](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/52101856242) روی `81a071cf`، هر پنج job کیفیت از جمله `WordPress Plugin Check` سبز بودند. در PR شمارهٔ ۳۹، job کلی Plugin Check هنوز شکست داشت و کارت کلینیک نتیجهٔ یافته‌های خاص خودش را جدا ثبت می‌کند. آخرین CI بررسی‌شده به‌صورت مستقیم اجرای موفق همهٔ کنترل‌های کیفیت پس از چهار تصمیم را نشان می‌دهد. از ۱۰۸ مورد جدول تحویل، ۲۱ مورد تغییر سورس دارند و ۸۷ مورد در چهار تصمیم مصوب ثبت شده‌اند. [اسکن PR شمارهٔ ۳۹](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/52089998634) · [جدول تحویل تاریخی](../P02-T05-HANDOFF-108-20261226/handoff-table.md)

### پوشش فنی و شواهد پذیرفته‌شده

- `P02-CORE-DISC-001` نقشهٔ وابستگی ۲۹ ماژول baseline، بررسی چرخه و couplingهای navigation، Profile و Admin را ثبت کرده است. `P02-CORE-CODE-002` نسخه‌های baseline را به Version Catalog برده است. `P02-CORE-ADR-003` و `P02-CORE-CODE-004` تا `005C` تصمیم، پایلوت و rollout conventionها را پوشش می‌دهند. Convention اولیهٔ برنامه در `76e14811` شامل plugin اندروید بود. `P02-ARCH-ADR-012` و `013` خروجی Android را به shell مستقل منتقل کردند. اهداف iOS در این ممیزی روی macOS ساخته نشدند. [نقشهٔ ۲۹ ماژول](../P02-CORE-DISC-001/EVIDENCE.md) · [نسخه‌ها](../P02-CORE-CODE-002/EVIDENCE.md) · [تصمیم shell](../P02-ARCH-ADR-012/ADR-002-Android-App-Shell-AGP9.md)
- `P02-ARCH-CODE-014` تقسیم تدریجی ناوبری به هشت graph و تست characterization فعلی را دارد. `P02-QA-CODE-006` تست دامنه و قرارداد شبکه در `commonTest` را دارد. `P02-QA-CODE-007` تا `009` شواهد integration وردپرس، Testcontainers Spring و PR Gate را دارند. [شواهد ناوبری](../P02-ARCH-CODE-014/summary.md) · [شواهد commonTest](../P02-QA-CODE-006/EVIDENCE.md)

| بند راهنما | آنچه آزموده یا مستند شده است |
| --- | --- |
| `P02-T01` | Version Catalog، تنظیم‌های `build-logic`، conventionهای KMP/Compose و shell مستقل `androidApp` در سورس هستند. clone پاک و ساخت بدون cache پروژه روی `95fd1443` ثبت شده است. کامپایل JVM/JS در بازبینی جاری هم پاس شد. [ساخت پاک](../P02-MANUAL-GUIDE-CLOSURE-20261221/summary.md) |
| `P02-T02` | تست‌های فعلی JVM در ماژول‌های app، navigation، network و capabilities مجموعاً ۱۱۸/۱۱۸، Android هدف `CarmilaDebug` پنج از پنج و مرورگر ماژول‌های data و network مجموعاً ۱۶/۱۶ پاس شدند. ۴۲ smoke هرمِتیک وردپرس در سه نسخهٔ PHP نیز پاس شدند. اجرای گسترده‌تر ۲۶ دسامبر شامل ۱۵۲ JVM و ۶۰ Android است. [شواهد ۲۶ دسامبر](../P02-T02-SKIKO-20261226/summary.md) |
| `P02-T03` | ماتریس واقعی WordPress/PHP/Woo در GitHub روی PR شمارهٔ ۴۴، ۲۷/۲۷ پاس شد. workflow نصب تمیز، فعال‌سازی و smokeهای مرتبط دارد. [اجرای PR Gate](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/52101856288) |
| `P02-T04` | Spring از `@ActiveProfiles("test")`، `@Testcontainers` و PostgreSQL 15 با `@ServiceConnection` استفاده می‌کند. تلاش آفلاین به‌دلیل نبود وابستگی‌های cache متوقف شد. اجرای مجدد `gradlew.bat --console=plain test --tests '*ShopApplicationTests'` با Testcontainers و PostgreSQL 15.19 خروج ۰ داشت و XML آزمون ۲/۲ پاس با صفر خطا ثبت کرد. هم‌زمان با shutdown، خطای JDBC `Connection is closed` از job زمان‌بندی‌شده در لاگ دیده شد. پوشش این اجرا شامل بالا آمدن context و سناریوی تراکنشی نشست است. [شاهد قبلی Spring](../P02-QA-CODE-008/EVIDENCE.md) |
| `P02-T05` | چرخهٔ سبز، قرمز کنترل‌شده و سبز پس از revert در GitHub بازبینی شد. Gitleaks و Dependency Verification در workflow امنیتی جداگانه پاس شدند. تیک معیار کنترل ادغام حفظ شد. [سبز اول](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51003548815) · [قرمز کنترل‌شده](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51006178811) · [سبز پس از revert](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/51038148592) · [اجرای امنیت PR شمارهٔ ۴۴](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/52101856048) |
| `P02-T06` | ۳۰ lockfile و metadata راستی‌آزمایی وجود دارند. شاهد clone پاک و آزمون‌های منفی تغییر قفل و checksum در گزارش قبلی است. `androidApp` تحت verification است و lockfile مستقل ندارد. [شواهد قفل](../P02-CI-CODE-011/summary.md) |
| `P02-T07` | پنج مسیر UI شامل ورود، خانه، جزئیات، سبد و بازگشت پرداخت در دو APK ثبت شده‌اند. در نسخهٔ جدید، حالت لغو و شناسهٔ نامعتبر سبد را حفظ کردند. شاهد ارتقای درجا محدود به APK آزمایشی `carmilaDebug` است. [مقایسهٔ دو build](../P02-QA-MANUAL-017/summary.md) · [شاهد ارتقای Android](../P02-ARCH-CODE-013/summary.md) |
| `P02-T08` | نصب و فعال‌سازی بستهٔ قدیمی روی کپی snapshot واقعی، پاسخ REST/admin و export، حفظ رکوردها و تمرین ارتقا ثبت شده است. انتشار جداگانه نیز پنج آرتیفکت، checksum، SBOM و نگهداری ۹۰روزه دارد. کنترل محلی گردش‌کار انتشار ۶/۶ پاس شد. اجرای انتشار و وجود آرتیفکت آن مستقیماً در GitHub نیز تأیید شد. [بازیابی](../P02-CORE-GATE-018/summary.md) · [فهرست بسته‌ها](../P02-CI-OPS-016/summary.md) · [اجرای انتشار](https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50786211491) |
| `P02-T09` | چهار استثنای معماری مالک و موعد ثبت‌شده دارند و هر چهار در اجرای فعلی مشاهده شدند. شواهد گیت P09 اجرای هر چهار مورد روی RC را به تفکیک نشان نمی‌دهند. شرط انتقالی در راهنمای P02 باز است. [ثبت چهار استثنا](../P02-CORE-GATE-018/report.md) · [گزارش گیت P09](../P09-QA-GATE-018/summary.md) |

### محیط و محدودهٔ اجرای تازه

- Windows، Gradle 8.14.3 و Docker 29.2.1. اجرای متمرکز `architectureCheck`، کامپایل JVM/JS، `jvmTest` برای app/navigation/network/capabilities و `testCarmilaDebugUnitTest` خروج ۰ داشت. فرمان `gradlew.bat --offline --console=plain :core:data:jsBrowserTest --rerun :core:network:jsBrowserTest --rerun` نیز خروج ۰ داشت. هدف مرورگر capabilities سورس تست ندارد و در شمارش نیامده است.
- اجرای محلی ۱۴ smoke هرمِتیک روی هر یک از تصاویر `php:7.4-cli`، `php:8.1-cli` و `php:8.2-cli` با `--pull never --network none`، mount فقط‌خواندنی، خروج ۰. ادعای integration بر نتایج WordPress واقعی GitHub استوار است.
- گزارش UI، بازیابی و انتشار برای آرتیفکت‌های تاریخی خوانده شد. هیچ پرداخت، انتشار یا درخواست Firebase اجرا نشد. تغییرات کاربر در مخزن اصلی و سرور حفظ شدند. GitNexus برای کلاینت وضعیت دو کامیت عقب و جست‌وجوی تهی گزارش کرد، و برای سرور خطای باز کردن پایگاه گراف داشت. نتیجهٔ ممیزی از سورس، گراف taskهای Gradle و خروجی واقعی تست/CI گرفته شد.

</div>
