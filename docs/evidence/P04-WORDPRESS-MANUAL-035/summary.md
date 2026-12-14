# Evidence: P04-WORDPRESS-MANUAL-035

- **Date:** 2026-12-14T12:15:00+03:30
- **Task:** `P04-WORDPRESS-MANUAL-035` — UAT نصب هم‌زمان پوسته و افزونه Carmilla (Co-install)
- **Status:** `DONE`
- **Verification Authority:** Agent UI/E2E Browser QA on isolated Docker WordPress Co-Install environment using two differently-packaged SKU ZIPs (`Theme Booking+Android` + `Plugin Academy+PWA`, per `AGENTS.md` Rule 6 & `docs/INDEPENDENT_PRODUCTS_SPEC_FA.md`).

## Representative Environment & Packaged Artifacts
- **WordPress / DB:** Isolated `wordpress:latest` (WP 7.1.3) + MariaDB 10.6.28 container (`carmilla-qa035-wp` at `http://localhost:8090`), cleanly torn down after QA.
- **Artifact 1 — Theme SKU ZIP (`carmilla-theme-booking-android.zip`):**
  - `skus`: `sku_theme_base,sku_clinic_booking,sku_builder_android` (`zipSha256`: `7bbcf9e5509805a7dd3417dffe23cbb5aa94ce78d083d2c717db7adf9c6669cf`)
  - Physical modules: `inc/Clinic` present, `inc/Academy` absent.
- **Artifact 2 — Plugin SKU ZIP (`carmilla-bridge-academy-pwa.zip`):**
  - `skus`: `sku_plugin_base,sku_academy,sku_builder_pwa` (`zipSha256`: `d4281f2109d3104006dc53bb564bfcf9638abf8d96d91c2c091588e76dccce72`)
  - Physical modules: `inc/Academy` present, `inc/Clinic` absent.

## Real Defects Uncovered & Fixed For Differently-Packaged Co-Install
- **Co-Install Optional Module Loading & Multi-Host Packaging Ceiling Merge** ([Carmilla_Kernel.php](../../../wordpress/packages/carmilla-core/Carmilla_Kernel.php), [FeatureLifecycleService.php](../../../wordpress/packages/carmilla-core/inc/Entitlement/FeatureLifecycleService.php)):
  - Because WordPress loads active plugins (`carmilla-bridge`) before the theme, a Plugin SKU ZIP lacking `inc/Clinic` loaded `Carmilla_Kernel` first and never loaded Theme's `inc/Clinic` or honored Theme's `packaging-ceiling.json` (`clinic.booking`, `android`).
  - Updated `Carmilla_Kernel::boot()` to track compatible booted hosts' core directories (`get_host_core_dirs()`) and load missing optional vertical modules (`Academy`, `Clinic`, `Psych`) + ensure `cb_bookings` schema when a compatible second host boots.
  - Updated `FeatureLifecycleService::get_packaging_ceiling()` (when no explicit override path is passed) to read ceilings strictly from currently active, compatible Carmilla hosts and compute their active union in Co-install mode—automatically narrowing back to Plugin-only (`academy + pwa`) if Theme switches away, or Theme-only (`clinic + android`) if Plugin deactivates.

## Playwright Browser & Runtime QA Results (11/11 Passed, 0 Failed)
Executed headless Google Chrome against `http://localhost:8090` (`docs/evidence/P04-WORDPRESS-MANUAL-035/uat-report.json`):
- **Single Boot, Zero Duplicates (`wp-admin` Menus, REST, Cron):** Installed Theme first then activated Plugin -> `bootContexts: {plugin: "1.0.0", theme: "0.8.0"}`, `hostMode: "co-install"`. Verified `1` Carmilla top-level menu, `1` App Builder submenu (`carmilla-theme-builder`), `1` handler per REST route (`/client-manifest`, `/api/courses`, `/api/therapists`, `POST`/`GET /api/builder/jobs`), and `0` duplicate cron hooks.
- **Combined SKU Capability & Builder Enforcement:** `academy.core` + `clinic.booking` both `ACTIVE`; `psych.tests` stays `NOT_PACKAGED` & disabled; `ANDROID` + `PWA` builders enabled, `IOS` + `DESKTOP` disabled.
- **Two Build Requests with Identical `idempotencyKey` -> 1 Job:** Submitted two `POST /wp-json/carmilla/v1/api/builder/jobs` calls with `idempotencyKey: "qa035-shared-idem-key-1"` (`android`) -> same `jobId` (`fcf15434-7548-4fbe-8e70-0a5a75848f8b`), `idempotentReplay: true`, and `jobRowCount: 1` in UI table.
- **Both Verticals Operational & Data Preservation Across Full Host Transitions:**
  1. In Co-install: `/courses/` shows seeded course (`courseId: 4`); booked slot on `/therapists/dr-coinstall-uat/` (`therapistId: 5`, `appointmentId: 10`, remaining slots `2`).
  2. Switch Theme `carmilla-theme` -> `Twenty Twenty-Four` (Plugin-only remains): `hostMode = "plugin"`, `academy.core = true`, `clinic.booking = false`, `pwa = true`, `android = false`; `/qa-coinstall-courses/` renders cleanly; `carmilla-plugin-builder` retains same `siteId`, `PAIRED`, and `jobId`.
  3. Switch back `twentytwentyfour` -> `carmilla-theme` and deactivate `carmilla-bridge` (Theme-only remains): `hostMode = "theme"`, `clinic.booking = true`, `academy.core = false`, `android = true`, `pwa = false`; `/therapists/dr-coinstall-uat/` keeps exact `2` remaining open slots; `carmilla-theme-builder` retains same `siteId`, `PAIRED`, and `jobId`.
  4. Reactivate `carmilla-bridge`: verified exact IDs (`courseId: 4`, `therapistId: 5`, `appointmentId: 10`, `bookingsCount: 1`) preserved 100%.
- **Negative Foreign-Site License Rejection:** Setting `carmilla_license_claims` with `site_url = "https://foreign-unauthorized-site.example"` in Co-install fails closed across both hosts (`clinic.booking = false`, `academy.core = false`, `NOT_ENTITLED` badges, all builder targets disabled).
- **Actionable Version Mismatch Check:** Tested `KernelArbitrator::register_candidate('theme', '2.0.0', ['kernel_version' => '2.0.0'])` in container runtime -> fails closed (`INCOMPATIBLE_KERNEL_MAJOR`) and renders `.carmilla-arbitration-notice` admin warning without fatal or DB downgrade.
- **Console / Page Errors:** `0` console errors, `0` uncaught JS page errors.

## Regression Verification (After Final Edit)
- `test-kernel-arbitration-032.php` -> `10 passed, 0 failed` (exit `0`)
- `test-feature-lifecycle-050.php` -> `12 passed, 0 failed` (exit `0`)
- `test-sku-regression-020.php` -> `10 passed, 0 failed` (exit `0`)
- `verify-all-phase04-real-wp.php` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
- `test-host-adoption-042.php` -> `11 passed, 0 failed` (exit `0`)
- `test-sku-upgrade-044.php` -> `12 passed, 0 failed` (exit `0`)
- `test-negative-license-zip-048.php` -> `23 passed, 0 failed` (exit `0`)
- `test-capability-resolver-006.php` -> `68 Passed, 0 Failed` (exit `0`)
- `test-entitlement-panel-041.php` -> `24 Passed, 0 Failed` (exit `0`)
- `test-sku-packager.cjs` -> `14 passed, 0 failed` (exit `0`)
- `test-theme-builder-panel-046.php` -> `11 passed, 0 failed` (exit `0`)
- `test-plugin-builder-panel-047.php` -> `12 passed, 0 failed` (exit `0`)
- `test-plugin-integration-031.php` -> `49 passed, 0 failed` (exit `0`)
- `test-wp-kotlin-contract-051.php` -> `20 passed, 0 failed` (exit `0`)

## Artifacts & Screenshots
- `docs/evidence/P04-WORDPRESS-MANUAL-035/uat-report.json`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/01-coinstall-settings.png`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/02-coinstall-builder-idempotent-job.png`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/03-coinstall-therapist-booked.png`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/04-tt4-plugin-mode-switch.png`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/05-theme-only-after-plugin-deactivated.png`
- `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/06-foreign-site-license-rejected.png`

## Limitations & Scope Notes
- Explicit Co-Install Release Gate `P04-WORDPRESS-GATE-037` remains separate and requires Product Owner / QA Lead authority.
