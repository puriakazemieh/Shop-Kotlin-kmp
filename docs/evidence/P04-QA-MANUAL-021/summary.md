# Evidence: P04-QA-MANUAL-021

- **Date:** 2026-12-14T10:20:00+03:30
- **Task:** `P04-QA-MANUAL-021` — UAT پوسته تنها برای قابلیت‌ها و پنل بیلدر بسته‌شده
- **Status:** `DONE`
- **Verification Authority:** Agent UI/E2E Browser QA on isolated Docker WordPress + real packaged SKU Theme ZIP (per `AGENTS.md` Rule 6 & `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`).

## Representative Environment & Packaged Artifact
- **WordPress / DB:** Isolated `wordpress:latest` (WP 7.1.3) + MariaDB 10.6.28 container (`carmilla-qa021-wp` at `http://localhost:8088`), cleanly torn down after QA.
- **Installed Plugins:** None (`activePlugins: []`; **zero** `carmilla-bridge`, zero WooCommerce).
- **Packaged Theme SKU ZIP:** Built via `node tools/wordpress-packaging/assemble-sku-zip.cjs --host theme --skus sku_theme_base,sku_clinic_booking,sku_builder_android,sku_builder_pwa --out .artifacts/qa-021/carmilla-theme-booking-android-pwa.zip`:
  - `zipSha256`: `0029bcec2b6c7f4b1f8e4eb66083d62528f53dce5d1dbeb713211413a1b6c90d`
  - `features`: `["clinic.booking", "content.core", "theme.base"]`
  - `builders`: `{"android": true, "ios": false, "pwa": true, "desktop": false}`
  - Verified physical module removal inside ZIP: `inc/Academy/` absent (`0` files), `inc/Psych/` absent (`0` files), `inc/Clinic/` present (`4` files).

## Real Defects Uncovered & Fixed During UAT
1. **Invalid `packaging-ceiling.json` JSON in ZIP build scripts** ([build-theme-zip.sh](../../../wordpress/build-theme-zip.sh), [build-bridge-zip.sh](../../../wordpress/build-bridge-zip.sh)):
   - `${CARMILLA_PACKAGED_BUILDERS:-{}}` expanded in Bash with a trailing extra `}` (`...}}}`), causing `json_decode()` to return `null` inside `FeatureLifecycleService::get_packaging_ceiling()`. Fixed both scripts + added `JSON.parse()` check to `tools/wordpress-packaging/test-sku-packager.cjs`.
2. **Packaged SKU ceiling not enforced on fresh WordPress runtime** ([CapabilityResolver.php](../../../wordpress/packages/carmilla-core/inc/Catalog/CapabilityResolver.php), [FeatureToggleService.php](../../../wordpress/packages/carmilla-core/inc/Entitlement/FeatureToggleService.php)):
   - `CapabilityResolver::resolve_matrix()` and `FeatureToggleService::get_builders_state()` did not read `packaging-ceiling.json` when no DB option override existed, and `save_toggles()` kept unpackaged/unpurchased `admin_enabled=true` phantoms (blocking toggling OFF `clinic.booking` due to phantom `clinic.consultation` parent rule). Fixed both so unpackaged features (`NOT_PACKAGED`) and unpurchased builder targets (`ios`, `desktop`) are strictly unchecked, disabled, and rejected server-side while purchased features toggle cleanly.
3. **Kernel fatal crash on SKU ZIPs omitting `Academy` or `Psych`** ([Carmilla_Kernel.php](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php)):
   - Guarded optional vertical `require_once` calls (`Academy`, `Clinic`, `Psych`) with `file_exists()`.
4. **Standalone Theme therapist archive/detail fatal crashes & stale rewrite cache** ([template-functions.php](../../../wordpress/carmilla-theme/inc/template-functions.php), [FeatureToggleService.php](../../../wordpress/packages/carmilla-core/inc/Entitlement/FeatureToggleService.php)):
   - Restored `carmilla_therapist_credits()`, `carmilla_therapist_accessible()`, `carmilla_available_slots()` (delegating to `TherapistCatalogService`), and `carmilla_match_concerns()`, plus `delete_option('rewrite_rules')` on feature toggle save so disabled CPT routes immediately return HTTP `404`.
5. **WordPress Admin RTL/LTR CSS mismatch** ([functions.php](../../../wordpress/carmilla-theme/functions.php)):
   - Scoped `carmilla_html_dir()` away from `is_admin()` so LTR `wp-admin` screens do not render `html[dir="rtl"]` over LTR stylesheets (which caused `#adminmenuwrap` to overlap the rightmost card).

## Playwright Browser UAT Results (18/18 Passed, 0 Failed)
Executed headless Google Chrome against `http://localhost:8088` (`docs/evidence/P04-QA-MANUAL-021/uat-report.json`):
- **Standalone Theme Verification (No Bridge):** `carmilla-bridge` confirmed absent in `wp-admin/plugins.php`; `/wp-json/carmilla/v1/client-manifest` reports `providerMetadata.mode = "theme"`, `clinic.booking = true`, `academy.core = false`, `psych.tests = false`, `builder.target.android = true`, `builder.target.ios = false`.
- **Capabilities Panel (`?page=carmilla-settings`):** `clinic.booking` & `clinic.therapists` are `ACTIVE` and toggleable; `academy.core` & `psych.tests` show `NOT_PACKAGED` (`disabled`, unchecked, upgrade notice); builders `android`/`pwa` active & enabled, `ios`/`desktop` disabled & unchecked.
- **App Builder Panel (`?page=carmilla-theme-builder`):** Paired with `fake://runner.local` (`Host Mode: theme`, `PAIRED`), submitted `android` mock job (`JOB_SUBMITTED` -> `QUEUED`) and completed (`JOB_MOCK_COMPLETED` -> `SUCCEEDED`). `ios`/`desktop` buttons disabled (`خریداری یا فعال نشده`); DOM-tampered POST for `target=ios` rejected server-side with `BUILDER_TARGET_NOT_ENTITLED`.
- **Synthetic Booking End-to-End UI:** `/therapists/` renders seeded therapist; `/therapists/dr-sara-ahmadi-uat/` displays 3 slots; clicking slot in browser triggers `booking.js` (`POST /wp-json/carmilla/v1/api/clinic/appointments` -> `201`, `appointmentId: 8`, remaining slots `2`) with confirmation notice; `/courses/` and `/psych-tests/` return `404`.
- **Toggle OFF / Retention / Toggle ON:** Unchecking `clinic.therapists` & `clinic.booking` in `carmilla-settings` blocks `/therapists/dr-sara-ahmadi-uat/` (`404`) and `/wp-json/carmilla/v1/api/therapists` (`403 FEATURE_DISABLED`), while retaining `bookings: 1`, `appointments: 1`, `therapists: 1` in MariaDB. Toggling back ON restores the therapist page with exact `2` remaining slots and appointment ID `8` intact in `wp-admin/edit.php?post_type=cb_appointment`.
- **Console / Page Errors:** `0` unexpected console errors, `0` uncaught JS page errors.

## Regression Suite Verification (After Final Edit)
- `node tools/wordpress-packaging/test-sku-packager.cjs` -> `14 passed, 0 failed` (exit `0`)
- `verify-all-phase04-real-wp.php` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
- `test-capability-resolver-006.php` -> `68 Passed, 0 Failed` (exit `0`)
- `test-entitlement-panel-041.php` -> `24 Passed, 0 Failed` (exit `0`)
- `test-feature-lifecycle-050.php` -> `12 passed, 0 failed` (exit `0`)
- `test-negative-license-zip-048.php` -> `23 passed, 0 failed` (exit `0`)
- `test-sku-regression-020.php` -> `10 passed, 0 failed` (exit `0`)
- `test-theme-builder-panel-046.php` -> `11 passed, 0 failed` (exit `0`)
- `test-theme-hierarchy-responsive-016.php` -> `42 Passed, 0 Failed` (exit `0`)
- `test-theme-accessibility-017.php` -> `22 Passed, 0 Failed` (exit `0`)
- `test-page-elementor-layouts-025.php` -> `71 Passed, 0 Failed` (exit `0`)
- `test-storefront-contract-049.php` -> `18 passed, 0 failed` (exit `0`)
- `test-wp-kotlin-contract-051.php` -> `20 passed, 0 failed` (exit `0`)
- `test-appointment-booking-028a.php` -> `20 passed, 0 failed` (exit `0`)
- `test-therapist-catalog-028.php` -> `11 passed, 0 failed` (exit `0`)
- `test-builder-pairing-033.php` -> `17 passed, 0 failed` (exit `0`)
- `test-builder-jobs-033a.php` -> `17 passed, 0 failed` (exit `0`)

## Artifacts & Screenshots
- `docs/evidence/P04-QA-MANUAL-021/uat-report.json`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/01-admin-features-panel.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/02-theme-builder-panel.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/03-therapist-booking-page.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/04-booking-confirmed.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/05-features-toggled-off.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/06-features-restored-booking-intact.png`
- `docs/evidence/P04-QA-MANUAL-021/screenshots/07-admin-appointments-list.png`

## Limitations & Scope Notes
- App Builder execution in Phase 04 remains strictly mocked (`MOCK_RUNNER` with `fake://runner.local`); real signed Android/PWA/iOS/Desktop artifacts remain gated on P12/P15/P16/P17.
- Explicit Owner Release Gate `P04-WPTHEME-GATE-036` remains separate and requires Product Owner / QA Lead authority.
