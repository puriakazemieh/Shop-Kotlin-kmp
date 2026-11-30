# P04-WP-PREFIX-CODE-058B — Migrate Bridge hooks, user-integrity class/CLI, and file-scope globals

- Status: DONE
- Phase/Area/Type: P04 / WordPress / CODE
- Priority/Risk/Size: P2 / MEDIUM / M
- Owner: AI
- Depends on: P04-WP-PREFIX-CODE-058A
- Blocks: P04-WP-PREFIX-CODE-058C

## Scope and acceptance

Resolve the remaining 14 naming findings from P02 C3B3A2 plus `cb_zarinpal_amount` from C3B3A1:
1. Rename public hooks (`cb_zarinpal_amount`, `cb_enable_health_lms`, `cb_send_otp_override`, `cb_send_otp`, `cb_enable_cors`, `cb_allowed_origins`) to `carmilla_bridge_*` and update all internal subscribers, tests, and `wordpress/carmilla-bridge/README.md` (with WPCS-compliant compatibility handling/documentation).
2. Rename `CB_User_Integrity_Migration` to `Carmilla_Bridge_User_Integrity_Migration` and `cb_user_integrity_command` to `carmilla_bridge_user_integrity_command`, updating `tools/user-integrity.php` and tests.
3. Isolate file-scope globals (`$core_path` in `carmilla-bridge.php`; `$root`, `$result`, `$stream` in `tools/user-integrity.php`) inside functions/closures.
4. Keep `the_content` in `includes/class-cb-academy-controller.php:313` unchanged (`context_justified_wordpress_core_filter`).

Verify with `php -l`, user-integrity/OTP/CORS/LMS tests, and `verify-all-phase04-real-wp.php` in Docker WordPress. Evidence: `docs/evidence/P04-WP-PREFIX-CODE-058B/summary.md`.

## Completion record

- Final status: DONE on 2026-11-30; all 6 public hooks, `Carmilla_Bridge_User_Integrity_Migration`, `carmilla_bridge_user_integrity_command`, and file-scope globals migrated/isolated (`the_content` preserved). Verified via `php -l`, `smoke-security.php`, `test-admin-direct-resolve-053.php`, `test-admin-pagination-054.php`, runtime hook/class probe, and `verify-all-phase04-real-wp.php` (78/78). Evidence: `docs/evidence/P04-WP-PREFIX-CODE-058B/summary.md`.
