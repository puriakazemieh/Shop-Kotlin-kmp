# Evidence: P04-QA-AUTO-020

- **Date:** 2026-11-30T15:00:00+03:30
- **Task:** `P04-QA-AUTO-020` — رگرسیون مستقل و هم‌زمان دو میزبان با SKU واقعی
- **Scope:**
  1. Created real WordPress / MariaDB SKU regression test script `wordpress/packages/carmilla-core/tests/test-sku-regression-020.php`.
  2. Executed multi-host regression suite across Standalone Theme, Standalone Plugin (on Twenty Twenty-Four), and Co-install modes on Docker WordPress.
  3. Verified single kernel boot authority, route singular registration (zero duplicate REST endpoints), and site data preservation (zero data purge across host transitions).
  4. Executed Gradle `:composeApp:compileKotlinJvm` for KMP client compilation compatibility.

## Automated Verification
1. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-sku-regression-020.php`
   - Output: `P04-QA-AUTO-020: 10 passed, 0 failed.` (exit `0`).
2. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/verify-all-phase04-real-wp.php`
   - Output: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).
3. `./gradlew.bat :composeApp:compileKotlinJvm`
   - Output: `Build finished successfully.` (exit `0`).

## Conclusion
- Multi-host regression, route singular registration, data persistence across host transitions, and SKU manifest parity verified on real WordPress runtime.
- `P04-QA-AUTO-020` completed and marked DONE.
