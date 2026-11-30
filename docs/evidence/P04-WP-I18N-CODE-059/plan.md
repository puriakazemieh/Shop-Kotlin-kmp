# P04-WP-I18N-CODE-059 — Dual-Host i18n Strategy & Decomposition Plan

Date: 2026-11-30  
Status: Decomposed into `P04-WP-I18N-CODE-059A`, `P04-WP-I18N-CODE-059B`, `P04-WP-I18N-CODE-059C`.

## 1. Source Findings Inventory (`docs/evidence/P02-CI-CODE-010C3B3B/ledger.json`)
- **35 total findings**:
  - 1 `MissingArgDomain` in `wordpress/carmilla-bridge/includes/class-cb-integrations-controller.php:18`
  - 1 `MissingTranslatorsComment` in `wordpress/carmilla-bridge/includes/class-cb-manifest-controller.php`
  - 1 `NonSingularStringLiteralText` in `wordpress/packages/carmilla-core/inc/Privacy/PrivacyManager.php:241` (`get_privacy_policy_content()`)
  - 1 `MissingTranslatorsComment` in `wordpress/packages/carmilla-core/inc/Privacy/PrivacyManager.php:478`
  - 31 `TextDomainMismatch` (`Expected 'carmilla-bridge' but got 'carmilla'`) in `wordpress/packages/carmilla-core/inc/Privacy/PrivacyManager.php`

## 2. Dual-Host Translation Strategy
- **Source tree (`packages/carmilla-core/`)**: Uses `'carmilla'` as the canonical shared-core text domain with singular translatable literals and `translators:` comments.
- **Theme-only & Combined installs**: `carmilla-theme/functions.php` loads `'carmilla'` from theme `/languages` and `packages/carmilla-core/languages`.
- **Bridge-only (source/dev)**: `carmilla-bridge.php` loads `'carmilla-bridge'` from plugin `/languages` and `'carmilla'` fallback from `packages/carmilla-core/languages` when not already loaded.
- **Bridge-only (shipped ZIP via `build-bridge-zip.sh` / `assemble-sku-zip.cjs`)**: When staging `packages/carmilla-core` into `carmilla-bridge`, rewrite literal `'carmilla'` text-domain arguments in staged PHP files to `'carmilla-bridge'` and stage core translation catalogs under `carmilla-bridge` so the shipped Bridge ZIP has a single, compliant text domain with zero `TextDomainMismatch` findings.

## 3. Ordered Subtasks
1. `P04-WP-I18N-CODE-059A` (S): Fix Bridge-local i18n findings (`class-cb-integrations-controller.php`, `class-cb-manifest-controller.php`) and `PrivacyManager.php` (`NonSingularStringLiteralText`, `MissingTranslatorsComment`).
2. `P04-WP-I18N-CODE-059B` (M): Implement dual-host text-domain loading in Theme/Bridge and packaging-time domain alignment in `build-bridge-zip.sh` & `assemble-sku-zip.cjs`.
3. `P04-WP-I18N-CODE-059C` (M): Verify translated output with synthetic catalogs across Theme-only, Bridge-only, and Combined Docker WordPress installs + package scan, and close `P04-WP-I18N-CODE-059`.
