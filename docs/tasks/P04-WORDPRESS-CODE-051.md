<div dir="rtl" align="right">

> پیگیری چک‌باکس‌های فازهای قبل: پس از تکمیل کنترل‌های مرتبط این کارت و ثبت Evidence و تأیید لازم، طبق نگاشت `docs/evidence/P01-PLATFORM-SCOPE-TRANSFER-20261028/summary.md` نتیجه را به چک‌باکس متناظر راهنمای تست دستی و Gate در Master بازگردانید. چک‌باکس مشترک فقط با تکمیل تمام بخش‌های مربوط به همهٔ مقصدها تیک می‌خورد؛ Evidence جزئی را ثبت کنید.

# P04-WORDPRESS-CODE-051 — قرارداد canonical WordPress برای کلاینت Kotlin

- Status: BLOCKED
- Phase/Area/Type: P04 / WORDPRESS / CODE
- Priority/Risk/Size: P0 / HIGH / M
- Owner: BOTH
- Completion authority: BOTH؛ شبکه نیازمند Manual QA
- Depends on: [P04-WORDPRESS-CODE-051C](P04-WORDPRESS-CODE-051C.md)
- Blocks: P04-CI-CODE-043
- Requirement source: درخواست مالک محصول 2026-10-13؛ قرارداد پایه P03-ARCH-ADR-026.

## هدف قابل اندازه‌گیری

Theme-only،Plugin-only و co-install همان REST/manifest canonical را مستقل به کلاینت Kotlin عرضه کنند. adapter PWA/Android داده catalog/content/cart و feature state را sync کند، write یکتا باشد و origin/token/cache به tenant صحیح ایزوله بمانند.

## Acceptance

- سه mode پاسخ هم‌معنا و versioned دارند؛ co-install state divergent یا write/hook تکراری ندارد.
- client با BuildSpec trusted provider صحیح را انتخاب می‌کند؛ query/branding/manifest origin یا mode را تغییر نمی‌دهد.
- negative coverage برای 401/403،origin نامعتبر،tenant mismatch،manifest mismatch و feature-off وجود دارد.
- Spring در این کارت پیاده‌سازی نمی‌شود؛ پذیرش واقعی آن بعد از Gate P15 است.

## Scope و Verification

- مجاز: `core/**`،`composeApp/**`،`androidApp/**`،`wordpress/carmilla-theme/**`،`wordpress/carmilla-bridge/**`،`wordpress/packages/carmilla-core/**`،تست‌ها و Evidence.
- ممنوع: backend سوم،sync دوطرفه بدون ADR،secret یا داده Production.
- Manual QA: PWA و Android را جداگانه به Theme-only،Plugin-only و co-install با fixture یکسان وصل کنید. موفقیت: داده هم‌معنا،یک write،logout/cache isolation و state feature درست باشد. تا تأیید انسان `AWAITING_MANUAL_QA`.

## Completion record

- بررسی جاری روی ZIP واقعی و WordPress آزمایشی نشان داد Theme-only ورود و خروج نشست مرورگر را ثبت نمی‌کند. در همان تنظیم و schema، مسیرها در Bridge-only و co-install حاضر بودند. ادامهٔ QA سبد PWA در هر سه میزبان به انتقال مسیر نشست به هستهٔ مشترک نیاز دارد. [نتیجه و محدودهٔ پیشنهادی رفع مانع](../evidence/P04-WORDPRESS-CODE-051/authenticated-cart-blocker.md)
- رفع مانع به [هستهٔ مشترک نشست](P04-WORDPRESS-CODE-051A.md)، [ثبت مسیرها در سه میزبان](P04-WORDPRESS-CODE-051B.md) و [QA سبد](P04-WORDPRESS-CODE-051C.md) تقسیم شد. ثبت مسیرهای WordPress و پذیرش client پیش‌نیازهای جدا دارند.
- ۲۸ دسامبر ۲۰۲۶، Codex: پس از بررسی `P04-FEATURE-CODE-050`، کارت `READY` شد. پاسخ عمومی WordPress به ۱۲ flag بولی v1 محدود شد و سیاست مؤثر resolver حفظ شد. آزمون PHP شکست پیش از اصلاح را بازتولید کرد و پس از اصلاح پاس شد.
- پذیرش Manifest: PWA و APK واقعی Android، هر کدام ۶/۶ روی Theme-only، Plugin-only و co-install. تغییر ETag و HTTP `403 FEATURE_DISABLED` ثبت شد. دیپ‌لینک غیرفعال در PWA صفر درخواست محصول فرستاد. Android پس از restart در حالت خاموش منوی فروشگاه را جمع کرد و ترافیک فروشگاهی نداشت. ساخت APK و گزارش ۸۷ آزمون JVM بدون شکست بودند. [شواهد و بازتولید](../evidence/P04-WORDPRESS-CODE-051/manifest-v1-live-20261228.md)
- وضعیت `AWAITING_MANUAL_QA` است. سناریوی سبد احرازشده با یک write و جداسازی نشست/کش پس از logout یا جابه‌جایی tenant، روی هر دو کلاینت و سه میزبان، برای پذیرش کامل باز است.

### سابقهٔ تکمیل

ممیزی ۲۸ دسامبر ۲۰۲۶ به‌دلیل نبود شواهد ماتریس کلاینت‌های متصل، کارت را به `TODO` برگرداند. [شواهد ممیزی](../evidence/P00-P05-STATUS-AUDIT-20261228/summary.md)

- Started at: 2026-11-28T20:10:22+03:30
- Completed at: 2026-11-29T16:02:16+03:30
- Evidence paths: docs/evidence/P04-WORDPRESS-CODE-051/summary.md
- Final status: DONE

</div>
