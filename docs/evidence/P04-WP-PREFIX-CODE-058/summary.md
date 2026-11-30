# Evidence: P04-WP-PREFIX-CODE-058

- **Date:** 2026-11-30T11:41:30+03:30
- **Task:** `P04-WP-PREFIX-CODE-058` — Migrate short Bridge global prefix
- **Summary:** Completed via ordered subtasks `P04-WP-PREFIX-CODE-058A`, `P04-WP-PREFIX-CODE-058B`, and `P04-WP-PREFIX-CODE-058C`:
  - `058A`: Migrated all 39 global `cb_*` helper functions in `wordpress/carmilla-bridge/includes/helpers.php`, internal callers across 35 Bridge PHP files, and 2 shared `carmilla-core` callers (`TherapistCatalogService.php`, `CartOrderService.php`) to `carmilla_bridge_*`.
  - `058B`: Migrated all 6 public `cb_*` hooks (`cb_zarinpal_amount`, `cb_enable_health_lms`, `cb_send_otp_override`, `cb_send_otp`, `cb_enable_cors`, `cb_allowed_origins`), `CB_User_Integrity_Migration` (`Carmilla_Bridge_User_Integrity_Migration`), `cb_user_integrity_command` (`carmilla_bridge_user_integrity_command`), and file-scope globals (`$core_path`, CLI `$root`/`$result`/`$stream`) while preserving `the_content`.
  - `058C`: Verified all 54 C3B3A1/A2 findings resolved, standalone Theme/Plugin + co-install modes (`verify-all-phase04-real-wp.php` 78/78), `test_plugin_check_baseline.cjs`, and `test-sku-packager.cjs` (12/12).
- **Subtask Evidence:**
  - `docs/evidence/P04-WP-PREFIX-CODE-058/plan.md`
  - `docs/evidence/P04-WP-PREFIX-CODE-058A/summary.md`
  - `docs/evidence/P04-WP-PREFIX-CODE-058B/summary.md`
  - `docs/evidence/P04-WP-PREFIX-CODE-058C/summary.md`
