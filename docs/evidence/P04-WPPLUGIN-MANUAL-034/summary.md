# Evidence: P04-WPPLUGIN-MANUAL-034

- **Date:** 2026-12-14T11:45:00+03:30
- **Task:** `P04-WPPLUGIN-MANUAL-034` — UAT افزونه مستقل با صفحات واقعی روی قالب ثالث
- **Status:** `DONE`
- **Verification Authority:** Agent UI/E2E Browser QA across `Storefront` and `Twenty Twenty-Four` in isolated Docker WordPress on packaged Plugin SKU ZIP (per `AGENTS.md` Rule 6 & `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`).

## Representative Environment & Packaged Artifact
- **WordPress / DB:** Isolated `wordpress:latest` (WP 7.1.3) + MariaDB 10.6.28 container (`carmilla-qa034-wp` at `http://localhost:8089`), cleanly torn down after QA.
- **Themes Tested:** `Storefront` (classic WooCommerce theme) -> runtime switch to `Twenty Twenty-Four` (block theme). **`carmilla-theme` was NOT installed** (`CARMILLA_THEME_INSTALLED=no`).
- **Packaged Plugin SKU ZIP:** Built via `node tools/wordpress-packaging/assemble-sku-zip.cjs --host plugin --skus sku_plugin_base,sku_academy,sku_clinic_booking,sku_builder_android,sku_builder_pwa --out .artifacts/qa-034/carmilla-bridge-academy-booking-android-pwa.zip`:
  - `zipSha256`: `b6a3d4707f2285937a1cc8b71c8b1e448a698186fc6f2c471674320a51e9ebe2`
  - `features`: `["academy.core", "clinic.booking", "content.core", "plugin.base"]`
  - `builders`: `{"android": true, "ios": false, "pwa": true, "desktop": false}`
  - Verified physical module closure: `inc/Academy` present, `inc/Clinic` present, `inc/Psych` physically absent.

## Real Defect Uncovered & Fixed Before UAT
- **Unauthenticated / full-page redirect form in third-party booking shortcode** ([class-cb-public-renderer.php](../../../wordpress/carmilla-bridge/includes/class-cb-public-renderer.php)):
  - `[carmilla_booking]` previously rendered `<form method="post" action=".../api/clinic/appointments">` without a REST `_wpnonce` or progressive JS handler, causing cookie-authenticated WordPress browser submissions to fail REST nonce checks or navigate to raw JSON.
  - Added `<input type="hidden" name="_wpnonce">` (`wp_create_nonce('wp_rest')`), `.carmilla-public-surface__result` live status container, and progressive enhancement `carmilla-public-scoped-js` so submitting inside Storefront / Twenty Twenty-Four submits `POST /wp-json/carmilla/v1/api/clinic/appointments` (`X-WP-Nonce`), updates the UI in-page cleanly, and removes the booked slot.

## Playwright Browser UAT Results (17/17 Passed, 0 Failed)
Executed headless Google Chrome against `http://localhost:8089` (`docs/evidence/P04-WPPLUGIN-MANUAL-034/uat-report.json`):
- **Standalone Plugin Verification:** `Storefront` active; `carmilla-theme` absent from `wp-admin/themes.php`; `/wp-json/carmilla/v1/client-manifest` reports `providerMetadata.mode = "plugin"`, `academy.core = true`, `clinic.booking = true`, `psych.tests = false`, `builder.target.android = true`, `builder.target.ios = false`.
- **Plugin App Builder (`?page=carmilla-plugin-builder`):** `Host Mode: plugin`; paired with `fake://runner.local` (`PAIRED`); tested **succeeded** Android mock build (`SUCCEEDED`), **cancelled** PWA build (`CANCELLED`), and server-side rejection of DOM-tampered unpurchased `ios` target (`BUILDER_TARGET_NOT_ENTITLED`).
- **Storefront Public Pages & End-to-End Booking:** `/qa-courses/` (`[carmilla_courses]`) renders cleanly inside Storefront header/footer with `carmilla-public-scoped.css` and zero horizontal overflow; `/qa-booking/` (`[carmilla_booking]`) submits a synthetic slot in-page (`201`, `appointmentId: 11`, remaining slots `2`), and `/qa-my-appointments/` (`[carmilla_my_appointments]`) displays the booked appointment.
- **Feature Toggle Off & Data Preservation:** Toggling `academy.*` OFF in `carmilla-settings` switches `/qa-courses/` to `[data-carmilla-surface="academy-disabled"]` and blocks `/wp-json/carmilla/v1/api/courses` (`403 FEATURE_DISABLED`) while preserving the course post in DB (`courseCount: 1`).
- **Third-Party Theme Switch Continuity (`Storefront` -> `Twenty Twenty-Four`):** Switching themes via `wp-admin/themes.php` preserves all course/therapist/appointment data, `PAIRED` builder state, build job history (`SUCCEEDED`), `client-manifest` (`plugin`), scoped CSS rendering, and zero horizontal overflow.
- **Console / Page Errors:** `0` unexpected console errors, `0` uncaught JS page errors.

## Regression Verification (After Final Edit)
- `test-plugin-host-standalone-007.php` -> `53 passed, 0 failed` (exit `0`)
- `test-plugin-public-renderer-045.php` -> `17 passed, 0 failed` (exit `0`)
- `test-plugin-integration-031.php` -> `49 passed, 0 failed` (exit `0`)
- `test-plugin-builder-panel-047.php` -> `12 passed, 0 failed` (exit `0`)
- `verify-all-phase04-real-wp.php` -> `78 passed, 0 failed` (exit `0`)

## Artifacts & Screenshots
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/uat-report.json`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/01-storefront-plugin-builder.png`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/02-storefront-courses.png`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/03-storefront-booking-confirmed.png`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/04-storefront-academy-disabled.png`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/05-tt4-courses-after-switch.png`
- `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/06-tt4-my-appointments.png`

## Limitations & Scope Notes
- App Builder execution remains `MOCK_RUNNER`; production native signing/artifacts remain gated on P12/P15/P16/P17.
- Explicit Owner Release Gate `P04-WPPLUGIN-GATE-024` remains separate and requires Product Owner / QA Lead authority.
