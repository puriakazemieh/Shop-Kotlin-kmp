# Evidence: P04-CI-CODE-043

- **Date:** 2026-11-29T16:14:55+03:30
- **Task:** `P04-CI-CODE-043` — سازنده ZIP بر اساس SKU و فهرست قابلیت‌ها
- **Scope:** SKU-based ZIP assembler (`tools/wordpress-packaging/assemble-sku-zip.cjs`), deterministic reproducible packaging (`wordpress/build-theme-zip.sh`, `wordpress/build-bridge-zip.sh`), CI workflow integration (`.github/workflows/wordpress-package.yml`), Node packager test (`test-sku-packager.cjs`), and real WordPress runtime verification (`test-sku-packager-043.php`).

## Changed Files
- `tools/wordpress-packaging/assemble-sku-zip.cjs`
- `tools/wordpress-packaging/test-sku-packager.cjs`
- `wordpress/build-theme-zip.sh`
- `wordpress/build-bridge-zip.sh`
- `.github/workflows/wordpress-package.yml`
- `wordpress/packages/carmilla-core/tests/test-sku-packager-043.php`
- `docs/tasks/P04-CI-CODE-043.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `node tools/wordpress-packaging/assemble-sku-zip.cjs --verify-matrix` -> exit `0` (`Verified 16 builder combinations for theme (16) and plugin (16).`).
2. `node tools/wordpress-packaging/test-sku-packager.cjs` -> exit `0` (`P04-CI-CODE-043 (Node Packager): 12 passed, 0 failed.`):
   - Verified 16 builder combinations x 2 hosts, unknown SKU / host mismatch fail-closed, reproducible SHA-256 across identical builds, distinct ZIPs for Base vs Single-Feature (`sku_academy`) vs Combined (`sku_academy,sku_psych,sku_builder_android`), physical removal of `inc/Academy/` & `inc/Psych/` when excluded, and preservation of core `BuilderPairingService.php` when 0 builders are packaged.
3. `php .../test-sku-packager-043.php` inside `test-env-wordpress-test-1` -> exit `0` (`P04-CI-CODE-043 (WP Runtime): 5 passed, 0 failed.`):
   - Verified unpackaged paid modules cannot be loaded/enabled (`FEATURE_NOT_IN_ARTIFACT`), single-feature ceiling allows only packaged feature, and Builder pairing APIs stay functional with 0 builders.
4. `php .../verify-all-phase04-real-wp.php` inside `test-env-wordpress-test-1` -> exit `0` (`ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`).
5. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`.
6. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Next queued task: `P04-ENTITLEMENT-CODE-044`.
