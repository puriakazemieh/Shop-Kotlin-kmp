# Evidence: P04-QA-MANUAL-022

- **Date:** 2026-12-14T12:00:00+03:30
- **Task:** `P04-QA-MANUAL-022` — بازبینی نمایش قابلیت‌های بسته‌شده، وضعیت‌های خطا، دسترسی کیبورد/زوم، مهلت ۱۴ روزه و کنترل دسترسی
- **Status:** `DONE`
- **Verification Authority:** Agent UI/E2E Browser QA on isolated Docker WordPress across real packaged Theme & Plugin SKU ZIPs (per `AGENTS.md` Rule 6 & `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`).

## Representative Environment & Packaged Artifacts
- **WordPress / DB:** Isolated `wordpress:latest` (WP 7.1.3) + MariaDB 10.6.28 container (`carmilla-qa022-wp` at `http://localhost:8093`), cleanly torn down after QA.
- **Packaged Theme SKU ZIP:** `carmilla-theme-booking-android.zip` (`sku_theme_base,sku_clinic_booking,sku_builder_android`), `zipSha256`: `f3e12676ac80c26db700fcd7ef90b1cb1645948c59151d4d2cc3dd4d11724fb3`.
- **Packaged Plugin SKU ZIP:** `carmilla-bridge-academy-pwa.zip` (`sku_plugin_base,sku_academy,sku_builder_pwa`), `zipSha256`: `8e5b41157bb24adfb6295eb1ac1aee05e3fa3b336f0b3fd4ac0d9cb9e2aa4673` tested on `twentytwentyfour`.

## Real UI/Entitlement Defects Found & Fixed
1. **Stale / Expired Builder Targets Remaining Enabled in Toggle Service** ([FeatureToggleService.php](../../../wordpress/packages/carmilla-core/inc/Entitlement/FeatureToggleService.php)):
   - `FeatureToggleService::get_builders_state()` previously checked `$claims['builders'][$target]` without running `EntitlementResolver::validate_license($claims, true)`. When a license expired beyond the 14-day grace window, builder checkboxes stayed active in `carmilla-settings`. Fixed by enforcing `EntitlementResolver::validate_license($claims, true)` before granting `$entitled` on builder targets.
2. **License Grace Period / Expired Banner, Save Confirmation & Zoom/Focus Accessibility in Admin Settings** ([AdminSettingsPage.php](../../../wordpress/packages/carmilla-core/inc/Settings/AdminSettingsPage.php)):
   - Added visible RTL license lifecycle banners (`active`, `grace_period` showing remaining days in the 14-day window, and `expired`/`revoked`/`invalid` error banner confirming zero data deletion).
   - Added `carmilla_toggles_saved` confirmation banner, responsive `.carmilla-table-scroll` wrappers (`overflow-x: auto`) preventing horizontal overflow at 200% zoom (`640px`), and crisp `:focus-visible` outlines on interactive controls.
3. **Keyboard `:focus-visible` & 200% Zoom Scoped Styles for Public Plugin Surfaces** ([carmilla-public-scoped.css](../../../wordpress/carmilla-bridge/assets/css/carmilla-public-scoped.css)):
   - Added `.carmilla-public-surface` `:focus-visible` outlines (`2px solid #20305c`) and `box-sizing: border-box; max-width: 100%; overflow-wrap: anywhere` rules so public shortcodes inside third-party themes (`Twenty Twenty-Four`) maintain zero horizontal overflow at 200% zoom and clear keyboard focus indicators.

## Playwright Browser UAT Results (7/7 Passed, 0 Failed)
Executed headless Chrome against `http://localhost:8093` ([uat-report.json](uat-report.json)):
1. **`01_admin_login_theme_only_no_bridge_nag`**: Theme-only (`carmilla-bridge` inactive) logs into `wp-admin` cleanly with zero cross-product install nag banners.
2. **`02_theme_settings_packaged_states_keyboard_focus_zoom`**: `clinic.booking` `ACTIVE`, `academy.core` & `psych.tests` `NOT_PACKAGED` (checkboxes disabled), `android` active / `ios`/`pwa`/`desktop` disabled; keyboard `Tab` focus shows `outlineStyle: solid` (`rgba(34, 113, 177, 0.25) 0px 0px 0px 2px`); zero horizontal overflow at `1280px` and 200% zoom (`scrollWidth: 640`, `clientWidth: 640`).
3. **`03_theme_public_removed_modules_hidden_and_error_states`**: Removed `/courses/` route returns `404`; `/therapists/dr-maryam-kazemi-qa022/` renders 2 slots, keyboard `Tab` engages `button.chip.bk-slot` (`outlineStyle: solid`, `outlineWidth: 2px`), zero overflow at `640px` zoom; REST attempt to toggle unpackaged `academy.core` returns `403 FEATURE_NOT_PACKAGED` (`قابلیت 'academy.core' در بسته فعلی موجود نیست و نیازمند نسخه جدید است.`).
4. **`04_switch_to_plugin_only_twentytwentyfour_no_theme_nag_and_scoped_a11y`**: Switched to `carmilla-bridge` + `Twenty Twenty-Four`; zero nag banner asking for `carmilla-theme`; `academy.core` `ACTIVE`, `clinic.booking` `NOT_PACKAGED`, `[carmilla_booking]` renders zero active Carmilla submit buttons, and `/qa022-courses/` renders `.carmilla-public-surface` with `overflow: false` at `640px` zoom.
5. **`05_license_14day_grace_period_keeps_working_with_warning`**: License expired 3 days ago displays `data-license-status="grace_period"` warning banner (`11 روز آینده فعال می‌مانند`) while `/wp-json/carmilla/v1/api/courses` remains accessible (`200 OK`).
6. **`06_license_post_grace_disables_paid_features_zero_data_loss`**: License expired 16 days ago (past 14-day grace) displays `EXPIRED` alert banner, flips `academy.core` to `NOT_ENTITLED`, disables `pwa` builder checkbox, blocks `/wp-json/carmilla/v1/api/courses` (`403`), and preserves both `cb_therapist` (`4`) and `cb_course` (`5`) in MariaDB (`publish`).
7. **`07_subscriber_role_blocked_from_settings_and_builder`**: Logged in as `qa022_subscriber` (`subscriber`); zero Carmilla admin menu links, direct visits to `carmilla-settings`, `carmilla-plugin-builder`, and `carmilla-theme-builder` return `403`, and REST `/carmilla/v1/entitlements/panel` + `/carmilla/v1/api/builder/pair` with valid session nonce return `403` (`FORBIDDEN` / `rest_forbidden`).
- **Console / Page Errors:** `0` unexpected console errors, `0` uncaught JS page errors.

## Regression Suite Verification (After Final Edit)
- `test-entitlement-panel-041.php` -> `Total: 24 | Passed: 24 | Failed: 0` (exit `0`)
- `test-negative-license-zip-048.php` -> `23 passed, 0 failed.` (exit `0`)
- `test-capability-resolver-006.php` -> `68 Passed, 0 Failed` (exit `0`)
- `test-plugin-public-renderer-045.php` -> `Total: 17 | Passed: 17 | Failed: 0` (exit `0`)
- `test-theme-builder-panel-046.php` -> `11 passed, 0 failed.` (exit `0`)
- `test-plugin-builder-panel-047.php` -> `12 passed, 0 failed.` (exit `0`)
- `test-theme-accessibility-017.php` -> `Total: 22 | Passed: 22 | Failed: 0` (exit `0`)
- `verify-all-phase04-real-wp.php` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
- `node tools/wordpress-packaging/test-sku-packager.cjs` -> `14 passed, 0 failed.` (exit `0`)

## Screenshots Inspected
- `docs/evidence/P04-QA-MANUAL-022/screenshots/01-theme-settings-packaged-states-and-zoom.png`
- `docs/evidence/P04-QA-MANUAL-022/screenshots/02-theme-public-booking-zoom-keyboard.png`
- `docs/evidence/P04-QA-MANUAL-022/screenshots/03-plugin-tt4-no-theme-nag-and-public.png`
- `docs/evidence/P04-QA-MANUAL-022/screenshots/04-license-grace-period-14d-warning.png`
- `docs/evidence/P04-QA-MANUAL-022/screenshots/05-license-expired-post-grace-zero-data-loss.png`
- `docs/evidence/P04-QA-MANUAL-022/screenshots/06-subscriber-rbac-denied.png`

## Limitations & Next Gate
- Simulated time-shifted `expires_at` claims were used in `carmilla_license_claims` to verify the 14-day grace window and post-grace deactivation deterministically in Docker.
- Explicit Owner Release Gates `P04-WPTHEME-GATE-036`, `P04-WPPLUGIN-GATE-024`, and `P04-WORDPRESS-GATE-037` remain separate human-authority sign-off gates before entering P05.
