# Evidence: P04-WP-PREFIX-CODE-058B

- **Date:** 2026-11-30T11:34:20+03:30
- **Task:** `P04-WP-PREFIX-CODE-058B` — Migrate Bridge hooks, user-integrity class/CLI, and file-scope globals
- **Scope:**
  1. Renamed all 6 public `cb_*` hooks (`cb_zarinpal_amount`, `cb_enable_health_lms`, `cb_send_otp_override`, `cb_send_otp`, `cb_enable_cors`, `cb_allowed_origins`) to `carmilla_bridge_*` across `wordpress/carmilla-bridge/` (18 files, 35 replacements including internal subscribers, tests, and `README.md`).
  2. Renamed `CB_User_Integrity_Migration` to `Carmilla_Bridge_User_Integrity_Migration` and `cb_user_integrity_command` to `carmilla_bridge_user_integrity_command` across `includes/class-cb-user-integrity-migration.php`, `tools/user-integrity.php`, and tests.
  3. Isolated file-scope globals (`$core_path` in `carmilla-bridge.php`; `$root`, `$result`, `$stream` in `tools/user-integrity.php`) inside closures.
  4. Preserved `the_content` in `includes/class-cb-academy-controller.php` (`context_justified_wordpress_core_filter`).

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on all PHP files in `wordpress/carmilla-bridge/` -> `PHP_LINT_OK` (exit `0`).
2. `git grep` for old 6 hooks, `CB_User_Integrity_Migration`, `cb_user_integrity_command` across `wordpress/carmilla-bridge` and `wordpress/packages` -> 0 matches.
3. `smoke-security.php` -> `ALL PASSED` (3 checks, exit `0`).
4. `test-admin-direct-resolve-053.php` -> `P04-WP-ADMIN-CODE-053: 12 passed, 0 failed.` (exit `0`).
5. `test-admin-pagination-054.php` -> `P04-WP-ADMIN-CODE-054: 6 passed, 0 failed.` (exit `0`).
6. Runtime hook & class probe in `test-env-wordpress-test-1` (`carmilla_bridge_zarinpal_amount`, `carmilla_bridge_enable_cors`, `Carmilla_Bridge_User_Integrity_Migration`) -> `HOOKS_AND_CLASS_OK` (exit `0`).
7. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Scope Boundaries / Limitations
- Full standalone/combined ZIP + `PrefixAllGlobals` audit and parent closure belong to `P04-WP-PREFIX-CODE-058C`.
- Next queued task: `P04-WP-PREFIX-CODE-058C`.
