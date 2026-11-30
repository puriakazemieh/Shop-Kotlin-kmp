# Evidence: P04-WP-I18N-CODE-059C

- **Date:** 2026-11-30T13:00:00+03:30
- **Task:** `P04-WP-I18N-CODE-059C` — Verify dual-host i18n with synthetic catalogs and close 059
- **Scope:**
  1. Created `wordpress/packages/carmilla-core/tests/test-dual-host-i18n-059c.php` to generate synthetic MO catalogs dynamically using WordPress's `MO` writer (`carmilla-fa_IR.mo`, `carmilla-bridge-fa_IR.mo`).
  2. Verified Theme-only text-domain loading and translation of `PrivacyManager` strings (`راهنمای حریم خصوصی کارمیلا`, `حقوق کاربران`) under domain `'carmilla'`.
  3. Verified Bridge-only and Combined WordPress boots (via fresh child PHP process) for translated Bridge-local strings and packaged domain `'carmilla-bridge'`.
  4. Ran master Phase 04 verification suite `verify-all-phase04-real-wp.php`.

## Automated & Behavioral Verification
1. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-dual-host-i18n-059c.php`
   - Output: `P04-WP-I18N-CODE-059C: 12 passed, 0 failed.` (exit `0`).
2. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/verify-all-phase04-real-wp.php`
   - Output: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Conclusion
- `P04-WP-I18N-CODE-059C` and parent task `P04-WP-I18N-CODE-059` successfully verified and marked DONE.
