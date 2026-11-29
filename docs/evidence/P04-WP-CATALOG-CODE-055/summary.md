# Evidence: P04-WP-CATALOG-CODE-055

- **Date:** 2026-11-29T16:55:43+03:30
- **Task:** `P04-WP-CATALOG-CODE-055` — Apply catalog price range correctly
- **Scope:** Replaced ignored `meta_query` arg in `wc_get_products()` with `woocommerce_product_data_store_cpt_get_products_query` filter (`CatalogService::register_price_filter_hook` + `CatalogService::apply_price_range_to_wc_query`) wired into both `CatalogService::list_products` and `CB_Catalog_Controller::products`.

## Changed Files
- `wordpress/packages/carmilla-core/inc/Catalog/CatalogService.php`
- `wordpress/carmilla-bridge/includes/class-cb-catalog-controller.php`
- `wordpress/carmilla-bridge/tests/test-catalog-price-range-055.php`
- `docs/tasks/P04-WP-CATALOG-CODE-055.md`
- `docs/tasks.md`

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on `CatalogService.php` and `class-cb-catalog-controller.php` -> `No syntax errors detected` (exit `0`).
2. Real WooCommerce behavioral & SQL verification (`test-catalog-price-range-055.php`) with 30 synthetic WC products (`10,000..300,000`):
   - `P04-WP-CATALOG-CODE-055: 10 passed, 0 failed.` (exit `0`)
   - Verified:
     - Inclusive `minPrice=100000&maxPrice=200000` returns 11 products (`100k` and `200k` included; `90k` and `210k` excluded).
     - `minPrice=250000` only returns 6 products; `maxPrice=50000` only returns 5 products; out-of-range returns `0` items cleanly.
     - Cross-filter (`inStock=true` + `minPrice` + `maxPrice` + `sort=price,desc` + `size=4`) returns `[190000, 180000, 170000, 160000]` with `totalElements: 8`.
     - Direct `CB_Catalog_Controller::products` parity verified.
     - Generated SQL verified with `CAST(wp_postmeta.meta_value AS DECIMAL(18,2)) BETWEEN '100000' AND '200000'` and `EXPLAIN` succeeded.
3. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
4. `git diff --check` -> exit `0`.

## Scope Boundaries / Limitations
- Next queued task: `P04-WP-CONTENT-PERF-CODE-056`.
