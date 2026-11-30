# Evidence: P04-WP-PREFIX-CODE-058A

- **Date:** 2026-11-30T11:20:20+03:30
- **Task:** `P04-WP-PREFIX-CODE-058A` — Migrate Bridge global helper functions to `carmilla_bridge_`
- **Scope:** Renamed all 39 global `cb_*` helper functions in `wordpress/carmilla-bridge/includes/helpers.php` (per P02 C3B3A1 ledger) to `carmilla_bridge_*`, updated all internal callers across `wordpress/carmilla-bridge/` (35 PHP files, 679 replacements including `array_map( 'carmilla_bridge_address_dto', ... )`), and updated shared core references in `wordpress/packages/carmilla-core/` (`cb_bookings_table` -> `carmilla_bridge_bookings_table`, `cb_find_address` -> `carmilla_bridge_find_address`). Preserved all meta keys (`cb_price`, `cb_addresses`), option names (`cb_match_questions`, `cb_app_return_url`), hook names (`cb_zarinpal_amount`, handled in `058B`), and REST contracts.

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on `wordpress/carmilla-bridge/` (all PHP files) and updated `carmilla-core` files -> `No syntax errors detected` (exit `0`).
2. Helper unit/smoke tests in `test-env-wordpress-test-1`:
   - `smoke-phase2.php` -> `ALL PASSED` (17 checks, exit `0`)
   - `smoke-phase6.php` -> `ALL PASSED` (15 checks, exit `0`)
   - `smoke-phase7.php` -> `ALL PASSED` (5 checks, exit `0`)
3. Real WordPress/MariaDB REST regression (`test-admin-pagination-054.php`) -> `P04-WP-ADMIN-CODE-054: 6 passed, 0 failed.` (exit `0`).
4. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Scope Boundaries / Limitations
- Hooks (`cb_zarinpal_amount`, `cb_enable_health_lms`, `cb_send_otp_override`, `cb_send_otp`, `cb_enable_cors`, `cb_allowed_origins`), `CB_User_Integrity_Migration`, `cb_user_integrity_command`, and file-scope globals remain for `P04-WP-PREFIX-CODE-058B`.
- Next queued task: `P04-WP-PREFIX-CODE-058B`.
