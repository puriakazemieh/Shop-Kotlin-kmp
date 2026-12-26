# شواهد بازبینی موردی `P02-T05-G1-REVIEW` — ۲۳ هشدار `G1-PAYMENT-LOCK`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `d9ed1fa8dc6f3f54c2d6e90b5e0c7fc6f252f9ed`
- **فایل سورس:** `wordpress/packages/carmilla-core/inc/Payment/PaymentLockIdempotencyService.php`
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_77f60019d860_` | `ZIP_SHA256`: `08f7028541ae68bda050e5169b2f4112cf76765e3fde0e08252b20a9a4c4c614` (`PACKED=365`)
- **پاک‌سازی:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. نتیجهٔ تست‌های اجراشده

1. **`test-payment-core-002.php`:** **`code: 0`** — **`P05-PAYMENT-CODE-002: 55 passed, 0 failed.`** (تست‌های `Money`، `PaymentStateMachine`، هم‌ارزی ۳ میزبان و idempotency پی‌درپی).
2. **پروب هم‌زمانی دو پردازش مستقل PHP (`g1_driver.php` + `g1_worker.php` روی مسیر واقعی `PaymentLockIdempotencyService`):** **`code: 0`**, **`pass: true`**:
   - **`worker1`** (`elapsed_ms=1541`): `ok=true`, `duplicate=false`, `status="PROCESSED"`
   - **`worker2`** (ورود حین نگهداری قفل، `elapsed_ms=0`): **`ok=false`, `error_code="LOCK_CONTENTION"`, `status=423`**
   - **`replay_after_release`:** `ok=true`, `duplicate=true`
   - **`deliver_callback_invocations`:** **`1`** | **`outbox_rows`:** **`1`** | **`delivered_events`:** **`1`**
   - **`refund1` / `refund2`:** `duplicate=false` سپس `duplicate=true` | **`refund_rows`:** **`1`** | **`final_intent`:** `{"status":"PARTIALLY_REFUNDED","refunded_irr":"50000"}`

---

## ۲. جدول خط‌به‌خط ۲۳ هشدار (`DQ-058` .. `DQ-080`)

| شناسه | خط:ستون | قاعده | عملیات واقعی در سورس | شاهد تست واقعی | نتیجه |
| :--- | :---: | :--- | :--- | :--- | :--- |
| `DQ-058` | `65:13` | `DirectQuery` | `SELECT GET_LOCK(%s, 0)` در `acquire_lease()` | `worker1` + `worker2` (`LOCK_CONTENTION 423`) | **پیشنهاد استثنای ضروری** |
| `DQ-059` | `65:13` | `NoCaching` | همان `SELECT GET_LOCK(%s, 0)` (کش‌کردن قفل غیرممکن است) | `worker1` + `worker2` (`LOCK_CONTENTION 423`) | **پیشنهاد استثنای ضروری** |
| `DQ-060` | `84:13` | `DirectQuery` | `SELECT RELEASE_LOCK(%s)` در `release_lease()` | `replay_after_release` پس از آزادسازی | **پیشنهاد استثنای ضروری** |
| `DQ-061` | `84:13` | `NoCaching` | همان `SELECT RELEASE_LOCK(%s)` | `replay_after_release` پس از آزادسازی | **پیشنهاد استثنای ضروری** |
| `DQ-062` | `189:25` | `DirectQuery` | `SELECT * FROM outbox WHERE effect_key=%s` | `worker1` + `replay_after_release` (`outbox_rows=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-063` | `189:25` | `NoCaching` | همان `SELECT` روی `outbox` (خواندن تازه زیر قفل) | `replay_after_release` (`duplicate=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-064` | `212:17` | `DirectQuery` | `$wpdb->insert(outbox, ...)` | `worker1` (`outbox_rows=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-065` | `230:13` | `DirectQuery` | `$wpdb->update(outbox, ['attempts'=>...])` | `worker1` (`status="PROCESSED"`) | **پیشنهاد استثنای ضروری** |
| `DQ-066` | `230:13` | `NoCaching` | همان `update` روی `outbox` | `worker1` (`outbox_rows=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-067` | `252:13` | `DirectQuery` | `$wpdb->update(outbox, ['status'=>'PROCESSED'])` | `worker1` + `replay_after_release` | **پیشنهاد استثنای ضروری** |
| `DQ-068` | `252:13` | `NoCaching` | همان `update` روی `outbox` | `worker1` + `replay_after_release` | **پیشنهاد استثنای ضروری** |
| `DQ-069` | `264:17` | `DirectQuery` | `$wpdb->update(intents, ['status'=>'DELIVERED'])` | `worker1` (`delivered_events=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-070` | `264:17` | `NoCaching` | همان `update` روی `intents` | `worker1` (`delivered_events=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-071` | `326:25` | `DirectQuery` | `SELECT * FROM refunds WHERE idempotency_key=%s` | `refund1` + `refund2` (`duplicate=true`) | **پیشنهاد استثنای ضروری** |
| `DQ-072` | `326:25` | `NoCaching` | همان `SELECT` روی `refunds` (خواندن تازه زیر قفل) | `refund1` + `refund2` (`refund_rows=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-073` | `367:17` | `DirectQuery` | `$wpdb->insert(refunds, ...)` | `refund1` (`refund_rows=1`) | **پیشنهاد استثنای ضروری** |
| `DQ-074` | `411:13` | `DirectQuery` | `$wpdb->update(refunds, ['status'=>...])` | `refund1` (`status="COMPLETED"`) | **پیشنهاد استثنای ضروری** |
| `DQ-075` | `411:13` | `NoCaching` | همان `update` روی `refunds` | `refund1` (`status="COMPLETED"`) | **پیشنهاد استثنای ضروری** |
| `DQ-076` | `419:13` | `DirectQuery` | `$wpdb->update(intents, ['refunded_irr'=>...])` | `final_intent.refunded_irr="50000"` | **پیشنهاد استثنای ضروری** |
| `DQ-077` | `419:13` | `NoCaching` | همان `update` روی `intents` | `final_intent.status="PARTIALLY_REFUNDED"` | **پیشنهاد استثنای ضروری** |
| `DQ-078` | `459:19` | `DirectQuery` | `SELECT * FROM intents WHERE intent_id=%s` (`find_intent_by_id`) | `worker1` + `refund1` | **پیشنهاد استثنای ضروری** |
| `DQ-079` | `459:19` | `NoCaching` | همان `SELECT` روی `intents` (خواندن تازه زیر قفل) | `refund1` + `refund2` (`refunded_irr=50000`) | **پیشنهاد استثنای ضروری** |
| `DQ-080` | `480:9` | `DirectQuery` | `$wpdb->insert(events, ...)` (`record_event`) | `delivered_events=1` | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی

- **پیشنهاد استثنای ضروری:** **`23` مورد** (`DQ-058` تا `DQ-080`)
- **پیشنهاد اصلاح سورس:** **`0` مورد**
- **شواهد ناکافی:** **`0` مورد**
- **ملاحظهٔ محدودیت:** هم‌زمانی دوپردازشی روی `execute_deliver()` به‌طور مستقیم اجرا شد؛ `execute_refund()` به‌صورت پی‌درپی (`refund1` + `refund2`) آزموده شد و قفل `acquire_lease`/`release_lease` همان مکانیزم مشترک هر دو مسیر است.
- **موارد دست‌نخورده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، تیک `P02-T05`، کارت `P02-T05-G9-REVIEW`، `ruleset` و PR `#37` تغییر نکردند.
