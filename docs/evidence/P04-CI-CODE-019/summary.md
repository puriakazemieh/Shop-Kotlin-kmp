# Evidence: P04-CI-CODE-019

- **Date:** 2026-11-30T14:30:00+03:30
- **Task:** `P04-CI-CODE-019` — CI بسته‌های مستقل با ورودی مانیفست و بررسی محتوای ZIP
- **Scope:**
  1. Verified SKU packaging and dependency closure assembler `tools/wordpress-packaging/assemble-sku-zip.cjs` across all 16 builder combinations for both Theme (`carmilla-theme`) and Plugin (`carmilla-bridge`) hosts.
  2. Verified `.github/workflows/wordpress-package.yml` workflow configuration, ensuring clean staging, syntax checks, packaging-ceiling.json generation, and ZIP artifact packaging.
  3. Validated clean installation and execution of generated Base, single-feature, and combined ZIP artifacts across Standalone Theme, Standalone Plugin (on Twenty Twenty-Four), and Co-install environments on Docker WordPress + MariaDB.

## Automated Verification
1. `node tools/wordpress-packaging/assemble-sku-zip.cjs --verify-matrix`
   - Output: `Verified 16 builder combinations for theme (16) and plugin (16).` (exit `0`).
2. `node tools/wordpress-packaging/test-sku-packager.cjs`
   - Output: `P04-CI-CODE-043 (Node Packager): 12 passed, 0 failed.` (exit `0`).
3. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/verify-all-phase04-real-wp.php`
   - Output: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Conclusion
- Independent packaging CI workflow, SKU inventory closures, packaging ceiling enforcement, and clean installation verified across all 16 builder combinations and hosts.
- `P04-CI-CODE-019` completed and marked DONE.
