# Evidence: P04-ENTITLEMENT-CODE-044

- **Date:** 2026-11-29T16:24:16+03:30
- **Task:** `P04-ENTITLEMENT-CODE-044` — ارتقای خرید و به‌روزرسانی سازگار هر SKU
- **Scope:** `SkuUpgradeAndUpdaterService` (`carmilla-core`), `Carmilla_Kernel.php` wiring, and real WordPress behavioral verification (`test-sku-upgrade-044.php`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Entitlement/SkuUpgradeAndUpdaterService.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/tests/test-sku-upgrade-044.php`
- `docs/tasks/P04-ENTITLEMENT-CODE-044.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-theme-zip.sh /tmp/theme-044.zip` (SHA-256: `51d8e0c2d9874337fa32c548b97b56f41b1b59fdc20df415d43afaa1a9046c97`) -> exit `0`
3. `bash wordpress/build-bridge-zip.sh /tmp/bridge-044.zip` (SHA-256: `985873b6462948d53632a5d54d1bfcbff6eb15bb8db0c1038020504f9209f9f4`) -> exit `0`
4. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1` -> `No syntax errors detected` (exit `0`).
5. Real WordPress behavioral test (`test-sku-upgrade-044.php`):
   - `P04-ENTITLEMENT-CODE-044: 12 passed, 0 failed.` (exit `0`)
   - Verified:
     - Base -> Booking upgrade preserves `siteId` and existing site data (`dataPurged: false`).
     - Wrong-product package (`WRONG_PRODUCT_PACKAGE`) and foreign-site license (`SITE_BINDING_MISMATCH`) rejected.
     - Maintenance update cannot inject unpurchased modules (`UNENTITLED_MODULE_IN_UPDATE`) or builder targets (`UNENTITLED_BUILDER_IN_UPDATE`).
     - Lifecycle transitions (`grace`, `renew`, `downgrade`, `revoke`) enforce entitlement without purging existing site data (`publish` post intact).
     - Co-install kernel version compatibility passes matching major versions and rejects mismatched major versions (`KERNEL_VERSION_MISMATCH`).
6. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
7. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Uses WordPress `carmilla_license_claims` and `carmilla_sku_upgrade_history` without external SaaS billing calls or destructive data purge.
