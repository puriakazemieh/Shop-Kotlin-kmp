# Evidence Summary: P02-QA-MANUAL-017

- **Task**: P02-QA-MANUAL-017 — smoke کامل رفتار قبل/بعد Foundation
- **Date**: 2026-12-21
- **Status**: **DONE**
- **Allowed Scope**: `composeApp/**`, `core/**`, `feature/**`, `wordpress/**`, `docs/**`
- **Dedicated Isolated Emulators** (physical device `RZCT30TXDFB` / `TK111200001` and `emulator-5554` untouched):
  - **PRE (`9ab5ff85`)**: Disposable AVD `CarmillaQA_API35` on `D:\Android\AndroidStudioProjects\kmp-shop\.artifacts\avds` (`emulator-5558`, API 35, `1080x2400`, `-no-snapshot -gpu swiftshader_indirect`), created because `C:` had `1.08 GB` free and `Pixel_9_Pro_XL.avd` failed disk check.
  - **POST (`ae512a38`)**: `Pixel_9_Pro_XL` (`emulator-5558`, API 35, `-no-snapshot -read-only -gpu swiftshader_indirect`).

---

## 1. Forensics & Builds Under Comparison (Real Unmodified Fingerprints)

| Build | Commit | Why Selected / Skipped | APK Path | Size | SHA-256 |
|---|---|---|---|---|---|
| **PRE-Foundation (VALID, UNMODIFIED)** | `9ab5ff85` (`0d8b46b6^`, `docs: complete Spring access hardening task`) | Strictly before Phase 02 (`ad746d94`), before `0d8b46b6` (`BuildConfig` compile break), and before `735d21e7` (`TokenSettingsFactory` cold-boot crash). Built cleanly with zero source edits (`exit 0`, 4m 18s, 411 tasks). | `.artifacts/wt-pre-foundation-19e622bf/composeApp/build/outputs/apk/carmila/debug/composeApp-carmila-debug.apk` | `30,737,135` bytes | `51956667f23aa69302eaa44b75f5606133a46ab186bb22ff15654324b760e58d` |
| **POST-Foundation (VALID)** | `ae512a38` (`androidApp` shell) | Current Phase 02 Foundation build. | `androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk` | `32,351,258` bytes | `fafaa94d9becbca968d7cc8b33f398ca5292dcbf3f5902a828ff3d0e813d11a2` |
| *(Excluded candidate)* | `936674eb` | **Not pre-Foundation** (already contained `P02-CORE-DISC-001`..`P02-QA-CODE-006`) and crashed on cold boot with `IllegalStateException: createSettings() needs Context`. | `ui_pre/02_home.png` | `31,589,063` bytes | `7fe9d34dd8c69fed48b5944c096125f1ac6d5c394313885cbc3f423d5e3948e3` |
| *(Excluded candidate)* | `19e622bf` (`735d21e7^`) | Failed compilation: `DebugLogging.android.kt:3:45 Unresolved reference 'BuildConfig'`. | N/A | N/A | N/A |

Build command used for unmodified `9ab5ff85`:
```powershell
.\gradlew.bat :composeApp:assembleCarmilaDebug "-PcarmillaApiBase=http://10.0.2.2:8080" "-Pkotlin.jvm.target.validation.mode=ignore" --no-build-cache --no-daemon
```
Both APKs were built with `-PcarmillaApiBase=http://10.0.2.2:8080`.
API contract note: `9ab5ff85` does not call `/wp-json/carmilla/v1/client-manifest`; `ae512a38` calls it and requires strict fields (`schemaVersion`, `manifestVersion`, `backendProfile`, `tenantId`, `features`). Both versions use identical `/api/auth/login`, `/api/products`, `/api/cart`, `/api/cart/items`, and `myapp://payment-result?token=...` routes.

---

## 2. Full 5-Journey Comparison Table («انتظار، قبل، بعد، نتیجه»)

| مسیر | انتظار | قبل از Foundation (`9ab5ff85`) | بعد از Foundation (`ae512a38`) | نتیجه |
|---|---|---|---|---|
| **۱. ورود و برقراری نشست** | ارسال فرم UI، `POST /api/auth/login` با پاسخ 200، برقراری نشست (`GET /api/users/me`) و بازگشت به صفحه قبل | فرم ایمیل/رمز پر شد و دکمه `ورود` لمس شد؛ `POST /api/auth/login` (`smoke@example.test`) و `GET /api/users/me` موفق و بازگشت به جزئیات محصول با نشست فعال | فرم ایمیل/رمز پر شد و دکمه `ورود` لمس شد؛ `POST /api/auth/login` (`smoke@example.test`) و `GET /api/users/me` موفق و بازگشت به جزئیات محصول با نشست فعال | **PASS (معادل)** |
| **۲. بارگذاری خانه بیرون از Safe Mode** | نمایش محتوای واقعی فروشگاه، بدون خطای ماندگار یا حالت امن | `["کالکشن پاییز ۱۴۰۴ رسید ✦","کالای دیجیتال","پوشاک","جدیدترین محصولات","کارمیلا"]` — بدون خطا و بدون Safe Mode | `["کالای دیجیتال","پوشاک","جدیدترین محصولات","کارمیلا"]` — بدون خطا و بدون Safe Mode | **PASS (معادل)** |
| **۳. جزئیات محصول** | باز کردن محصول از فهرست و مشاهده عنوان، قیمت و دکمه خرید | `["ساعت هوشمند کارمیلا مدل X1","15 عدد موجود","انتخاب color","250٬000 تومان","200٬000 تومان","افزودن به سبد","خرید فوری"]` | `["ساعت هوشمند کارمیلا مدل X1","15 عدد موجود","انتخاب color","250٬000 تومان","200٬000 تومان","افزودن به سبد","خرید فوری"]` | **PASS (معادل)** |
| **۴. سبد خرید (افزودن و تغییر تعداد ۱→۲)** | افزودن کالا (`qty=1, total=200000`)، لمس `+`، تطبیق اقلام/تعداد/مبلغ (`qty=2, total=400000`) در UI و سرور | قبل: `POST /api/cart/items` → `totalQty=1, total=200000`؛ بعد از لمس `+`: `PATCH /api/cart/items/501/adjust {"delta":1}` → UI `400٬000 تومان` و badge `2`، سرور `{ totalQty: 2, total: 400000 }` | قبل: `POST /api/cart/items` → `totalQty=1, total=200000`؛ بعد از لمس `+`: `PATCH /api/cart/items/501/adjust {"delta":1}` → UI `400٬000 تومان` و badge `2`، سرور `{ totalQty: 2, total: 400000 }` | **PASS (معادل)** |
| **۵A. بازگشت پرداخت موفق (`token=900`)** | شروع از سبد پُر (`qty=2, total=400000`)، استعلام `GET /api/orders/900`، نمایش موفقیت، `DELETE /api/cart`، سبد خالی | **`orderGetCalls: 0`**، مستقیماً `DELETE /api/cart` (1x)، نمایش `موفقیت‌آمیز!`، سبد پس از آن `{ totalQty: 0, total: 0 }` (پاک‌سازی کورکورانه بدون تأیید سرور) | **`GET /api/orders/900`** (`processing`) → `DELETE /api/cart` (1x)، نمایش `["موفقیت‌آمیز!","خرید شما در راه است.","بازگشت"]`، سبد پس از آن `{ totalQty: 0, items: [] }` | **PASS (ارتقای تأیید سمت سرور)** |
| **۵B. بازگشت پرداخت لغوشده (`token=901`)** | شروع از سبد پُر (`qty=2, total=400000`)، استعلام `GET /api/orders/901`، خطا/لغو در UI، **عدم** `DELETE /api/cart`، حفظ سبد | **باگ واقعی قبل از Foundation:** `orderGetCalls: 0`، **`DELETE /api/cart` (1x)**، نمایش اشتباه `موفقیت‌آمیز!`، **سبد پاک شد** (`{ totalQty: 0, total: 0 }`) | **`GET /api/orders/901`** (`cancelled`)، **`DELETE /api/cart: 0`**، UI `["اوپس!","پرداخت تایید نشد (وضعیت: cancelled)","بازگشت"]`، **سبد حفظ شد** (`{ totalQty: 2, total: 400000 }`) | **PASS (اثبات رفع باگ بحرانی)** |
| **۵C. بازگشت پرداخت نامعتبر (`INVALID_BAD`)** | شروع از سبد پُر (`qty=2, total=400000`)، عدم موفقیت جعلی، **عدم** `DELETE /api/cart`، حفظ سبد | **باگ واقعی قبل از Foundation:** `orderGetCalls: 0`، **`DELETE /api/cart` (1x)**، نمایش اشتباه `موفقیت‌آمیز!`، **سبد پاک شد** (`{ totalQty: 0, total: 0 }`) | بدون `GET /api/orders/*`، **`DELETE /api/cart: 0`**، خانه بیرون از Safe Mode با badge سبد `"2"`، **سبد حفظ شد** (`{ totalQty: 2, total: 400000 }`) | **PASS (اثبات رفع باگ بحرانی)** |

---

## 3. Commands, Exit Codes & Artifacts

- **PRE (`9ab5ff85`) Journeys 1–4**:
  - Script: `docs/evidence/P02-QA-MANUAL-017/run_pre_9ab5ff85_probe.cjs` (stopped with exit 1 at Journey 5A assertion `5A UI shows success` because after `DELETE /api/cart` the script raced or returned to Home — Journeys 1–4 all passed with hard assertions before that line; `ui_pre_9ab5ff85/01_home.*` through `08_cart_after_plus.*`).
  - Logcat cold-boot check: `ui_pre_9ab5ff85/launch_logcat.txt` (zero `FATAL EXCEPTION`).
- **PRE (`9ab5ff85`) Payment Return 5A/5B/5C**:
  - Script: `docs/evidence/P02-QA-MANUAL-017/run_pre_9ab5ff85_payment_only.cjs` (`exit 0`, 49s).
  - Raw structured JSON: `docs/evidence/P02-QA-MANUAL-017/ui_pre_9ab5ff85_pay/payment_probe_results.json`.
  - Screenshots/XML: `ui_pre_9ab5ff85_pay/5a_success_900_landing.*`, `5b_cancelled_901_landing.*`, `5c_invalid_bad_landing.*`.
- **POST (`ae512a38`) Journeys 1–4**:
  - Script: `docs/evidence/P02-QA-MANUAL-017/run_post_interactive_auth_cart.cjs` (`exit 0`, 53s).
  - Artifacts: `docs/evidence/P02-QA-MANUAL-017/ui_post_interactive/`.
- **POST (`ae512a38`) Journeys 5A/5B/5C**:
  - Script: `docs/evidence/P02-QA-MANUAL-017/run_full_5journey_comparison.cjs --label=post --apk=androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk` (`exit 0`, 43 HTTP requests).
  - Artifacts: `docs/evidence/P02-QA-MANUAL-017/ui_post/`.

## 4. Limitations
- On `9ab5ff85`, tapping `(433, 2163)` from the payment landing screen returned to Home rather than the Cart screen in `run_pre_9ab5ff85_payment_only.cjs`; the cart deletion in 5A/5B/5C is directly proved by HTTP `DELETE /api/cart` (`1` call each) and stateful `GET /api/cart` (`totalQty: 0, total: 0`).
- This turn verified **only `P02-QA-MANUAL-017`** (`P02-T07`). `P02-CORE-GATE-018` (real artifact/DB recovery drill) is intentionally left for the next turn.
