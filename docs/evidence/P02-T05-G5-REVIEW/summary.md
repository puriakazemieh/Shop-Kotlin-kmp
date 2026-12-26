# شواهد بازبینی موردی `P02-T05-G5-REVIEW` — ۱۶ هشدار `G5-PAYMENT-SETTLEMENT`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `de116ce443d5f0078ff786056c7732f62f2a9249`
- **فایل سورس:** `wordpress/packages/carmilla-core/inc/Payment/SettlementLedgerService.php`
- **مسیر داخل ZIP:** `packages/carmilla-core/inc/Payment/SettlementLedgerService.php`
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_a7d84b12a888_`
- **بستهٔ ZIP:** `PACKED=164` (`80` فایل `carmilla-bridge` + `84` فایل `carmilla-core`، منطبق بر قواعد `wordpress/build-bridge-zip.sh` بدون `tests/tools/node_modules`) | **`SHA-256`:** `87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`
- **پاک‌سازی:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)
- **کد خروج کلی (`RESULT_CODE`):** **`0`**

---

## ۱. نتیجهٔ تست‌های واقعی اجراشده در Docker

1. **`test-settlement-ledger-013.php`:** **`exitCode=0`** — **`15 passed, 0 failed`** (`ALL P05-PAYMENT-OPS-013 TESTS PASSED`).
   - پوشش مستقیم: ثبت تسویه با تفکیک دقیق `gross=500000` / `fee=5000` / `reserve=25000` / `net=470000` / `date=2026-12-14`، انتقال وضعیت `intent` به `SETTLED`، تکرار بی‌اثر `(intent_id, batch_id)`، رد `fee+reserve > gross`، ورود CSV با `provider_ref` و صف `mismatch`، داشبورد تجمیعی و خروجی CSV، مرز مجوز REST و رندر `wp-admin`.
   - حد پوشش تست اصلی: `test-settlement-ledger-013.php` فقط مسیر `import_csv()` با `provider_ref` را آزمایش می‌کرد و ۳ شاخهٔ دیگر جست‌وجو (`intent_id`، `provider_authority`، `order_id`)، خطای `IDEMPOTENCY_CONFLICT (409)`، شمارش ردیف جدول `events` و هم‌زمانی دوپردازشی `record_settlement()` را مستقیم نمی‌سنجید.
2. **پروب تکمیلی (`g5_probe.php` + `g5_worker.php` روی مسیر واقعی `SettlementLedgerService`):** **`exitCode=0`**, **`pass=true`**:
   - **`import_by_intent_id`:** `importedCount=1, mismatchCount=0`
   - **`import_by_provider_authority`:** `importedCount=1, mismatchCount=0`
   - **`import_by_order_id`:** `importedCount=1, mismatchCount=0`
   - **`idempotency_conflict`:** `WP_Error` با `code="IDEMPOTENCY_CONFLICT"` و `status=409`
   - **`settled_event_rows_for_intent`:** `1` (تأیید نوشتن واقعی در جدول `events`)
   - **هم‌زمانی دو پردازش مستقل PHP (`w1_locked_before_w2_started=true`، `distinct_conn_ids=true`):**
     - `worker1` (`conn_id=12`): نگهداری قفل `with_intent_lock` (`ok=true`)
     - `worker2` (`conn_id=14`): فراخوانی واقعی `record_settlement()` حین نگهداری قفل → **`ok=false`, `error_code="LOCK_CONTENTION"`, `status=423`, `elapsed_ms=0`**
     - `after_release_ok`: **`true`** | `replay_duplicate`: **`true`** | `settlement_rows`: **`1`** | `settled_event_rows`: **`1`**

---

## ۲. جدول خط‌به‌خط ۱۶ هشدار (`DQ-011` .. `DQ-026`)

> تمام ۱۶ ردیف در جدول مرجع `directquery_review_table.json` بدون هیچ اختلاف شمارهٔ خط یا ستون با سورس `HEAD` (`de116ce4`) تطبیق دارند.

| شناسه | خط:ستون | قاعده | عملیات واقعی در سورس | دلیل نیاز / عدم امکان جایگزین استاندارد | شاهد assertion و نتیجه | تصمیم |
| :--- | :---: | :--- | :--- | :--- | :--- | :--- |
| `DQ-011` | `75:27` | `DirectQuery` | `SELECT * FROM %i WHERE intent_id=%s LIMIT 1` (`intents`) داخل `with_intent_lock()` در `record_settlement()` | جدول اختصاصی تراکنشی `carmilla_payment_intents` خارج از `WP_Query` | `suite013` + `concurrency` (`worker2=423`, `after_release_ok=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-012` | `75:27` | `NoCaching` | همان `SELECT` روی `intents` زیر قفل | وضعیت و مبلغ واقعی باید تازه زیر قفل خوانده شود تا از تسویهٔ اشتباه با کش کهنه جلوگیری شود | `concurrency` (`worker2=423`) + `replay_duplicate=true` | **پیشنهاد استثنای ضروری** |
| `DQ-013` | `84:29` | `DirectQuery` | `SELECT * FROM %i WHERE intent_id=%s AND batch_id=%s LIMIT 1` (`settlements`) | کنترل idempotency روی جدول اختصاصی دفتر کل تسویه | `suite013` (`dup1`) + پروب (`IDEMPOTENCY_CONFLICT 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-014` | `84:29` | `NoCaching` | همان `SELECT` کنترل idempotency روی `settlements` | کش‌کردن این خواندن خطر ثبت تسویهٔ تکراری یا نادیده‌گرفتن تعارض `fee/reserve` را دارد | `suite013` (`dup1`) + پروب (`IDEMPOTENCY_CONFLICT 409`) + `settlement_rows=1` | **پیشنهاد استثنای ضروری** |
| `DQ-015` | `127:29` | `DirectQuery` | `$wpdb->insert($tables['settlements'], ...)` زیر قفل | ثبت اتمی ردیف مالی با مقادیر صحیح `gross/fee/reserve/net` در جدول اختصاصی | `suite013` (`500000/5000/25000/470000`) + `settlement_rows=1` | **پیشنهاد استثنای ضروری** |
| `DQ-016` | `150:21` | `DirectQuery` | `$wpdb->update($tables['intents'], ['status'=>'SETTLED', ...])` زیر قفل | تغییر وضعیت ماشین حالت پرداخت در جدول اختصاصی `intents` | `suite013` (`Intent transitions to SETTLED on settlement record`) | **پیشنهاد استثنای ضروری** |
| `DQ-017` | `150:21` | `NoCaching` | همان `$wpdb->update` روی `intents` | عملیات نوشتن تراکنشی روی وضعیت پرداخت نیازمند اعمال مستقیم در DB بدون کش واسطه است | `suite013` (`row1.status === SETTLED`) | **پیشنهاد استثنای ضروری** |
| `DQ-018` | `238:27` | `DirectQuery` | `import_csv()`: جست‌وجوی `intent` با `intent_id` | نگاشت ردیف CSV بانکی به جدول اختصاصی `intents` | پروب `import_by_intent_id` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-019` | `238:27` | `NoCaching` | همان `SELECT` بر اساس `intent_id` در `import_csv()` | برای تطبیق مبلغ `gross_irr` و جلوگیری از drift مالی در ورود CSV باید دادهٔ تازه از DB خوانده شود | پروب `import_by_intent_id` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-020` | `240:27` | `DirectQuery` | `import_csv()`: جست‌وجوی `intent` با `(provider_id, provider_ref)` | نگاشت مرجع درگاه به جدول اختصاصی `intents` | `suite013` Case 2 (`importedCount=1, mismatchCount=1`, صف `mismatch`) | **پیشنهاد استثنای ضروری** |
| `DQ-021` | `240:27` | `NoCaching` | همان `SELECT` بر اساس `provider_ref` در `import_csv()` | خواندن مستقیم و تازه برای تشخیص درست drift مالی در ورود CSV | `suite013` Case 2 (`CSV gross drift queued cleanly`) | **پیشنهاد استثنای ضروری** |
| `DQ-022` | `242:27` | `DirectQuery` | `import_csv()`: جست‌وجوی `intent` با `(provider_id, provider_authority)` | نگاشت `authority` درگاه به جدول اختصاصی `intents` | پروب `import_by_provider_authority` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-023` | `242:27` | `NoCaching` | همان `SELECT` بر اساس `provider_authority` در `import_csv()` | خواندن تازه برای جلوگیری از تطبیق با وضعیت کهنهٔ پرداخت | پروب `import_by_provider_authority` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-024` | `244:27` | `DirectQuery` | `import_csv()`: جست‌وجوی آخرین `intent` با `order_id` (`ORDER BY id DESC LIMIT 1`) | نگاشت شمارهٔ سفارش به آخرین `intent` در جدول اختصاصی | پروب `import_by_order_id` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-025` | `244:27` | `NoCaching` | همان `SELECT` بر اساس `order_id` در `import_csv()` | ممکن است چند `intent` برای یک سفارش ثبت شده باشد؛ آخرین وضعیت باید تازه خوانده شود | پروب `import_by_order_id` (`importedCount=1, mismatchCount=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-026` | `589:9` | `DirectQuery` | `record_event()`: `$wpdb->insert($tables['events'], ...)` | ثبت رویداد تغییرناپذیر ممیزی `SETTLED` در جدول اختصاصی `carmilla_payment_events` | پروب `settled_event_rows_for_intent=1` و `concurrency.settled_event_rows=1` | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی

- **پیشنهاد استثنای ضروری:** **`16` مورد** (`DQ-011` تا `DQ-026`)
- **پیشنهاد اصلاح سورس:** **`0` مورد**
- **شواهد ناکافی:** **`0` مورد**
- **ملاحظهٔ محدودیت:** `test-settlement-ledger-013.php` به‌تنهایی فقط شاخهٔ `provider_ref` در `import_csv()` را پوشش می‌داد؛ این شکاف همراه با کنترل `IDEMPOTENCY_CONFLICT (409)`، ثبت رویداد `events` و هم‌زمانی دوپردازشی `record_settlement()` با پروب تکمیلی در همین اجرا پوشش داده شد. در مقابل، `import_csv()` برای رد ردیف بدون `intent` (`missing_intent`) در این پروب آزموده نشد و خارج از ۱۶ ردیف فعلی است.
- **موارد دست‌نخورده:** کد تولیدی، گیت `tools/code-quality/check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset`، PR `#37` و پوشهٔ ثبت‌نشدهٔ `docs/evidence/P02-T05-DIRECTQUERY-REVIEW-20261226/` تغییر نکردند.
