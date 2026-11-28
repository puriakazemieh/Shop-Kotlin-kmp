# Evidence: P04-STOREFRONT-CODE-049

- **Date:** 2026-11-28T19:55:06+03:30
- **Task:** `P04-STOREFRONT-CODE-049` — قرارداد طراحی فروشگاه در Theme مستقل
- **Scope:** Versioned `StorefrontDesignContract` (`carmilla-core`), Theme-only RTL storefront templates (`catalog-list.php`, `catalog-product.php`, `cart-summary.php`), and behavioral/golden verification (`test-storefront-contract-049.php`) on real WordPress Docker (`test-env-wordpress-test-1`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Storefront/StorefrontDesignContract.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/carmilla-theme/carmilla/catalog-list.php`
- `wordpress/carmilla-theme/carmilla/catalog-product.php`
- `wordpress/carmilla-theme/carmilla/cart-summary.php`
- `wordpress/carmilla-theme/tests/test-storefront-contract-049.php`
- `docs/tasks/P04-STOREFRONT-CODE-049.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-theme-zip.sh /tmp/theme-049.zip` (SHA-256: `f610063583edeb42afb03adbf99a7e5e76ca7da37a31a550e9d74eec0b3690bd`) -> exit `0`
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1`:
   - `StorefrontDesignContract.php`, `Carmilla_Kernel.php`, `catalog-list.php`, `catalog-product.php`, `cart-summary.php` -> `No syntax errors detected` (exit `0`)
4. Real WordPress Theme-only behavioral & golden test (`test-storefront-contract-049.php`, Bridge deactivated):
   - `P04-STOREFRONT-CODE-049: 18 passed, 0 failed.` (exit `0`)
   - Verified:
     - `StorefrontDesignContract::get_contract()` v1 aligns RTL, `Vazirmatn`, spacing, radius, and breakpoints (`600px` / `840px` / `1200px` matching `WindowSize.kt` & `tokens.css`), plus explicit `nativeExceptions`.
     - Synthetic Woo catalog, product detail, and cart render in Theme-only mode without Bridge, with matching price (`carmilla_price`) and stock parity (`IN_STOCK` -> `موجود`, `OUT_OF_STOCK` -> `ناموجود`).
     - All 5 states (`ready`, `loading`, `empty`, `error`, `feature-off`) verified on catalog and cart templates.
5. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) inside `test-env-wordpress-test-1`:
   - `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
6. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Design & contract parity only; no KMP embedding, no Bridge coupling, no real customer data.
- Next queued task: `P04-FEATURE-CODE-050`.
