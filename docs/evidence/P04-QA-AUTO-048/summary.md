# Evidence: P04-QA-AUTO-048

- **Date:** 2026-11-30T14:45:00+03:30
- **Task:** `P04-QA-AUTO-048` — آزمون منفی مجوز، بسته و تغییر میزبان از ZIP
- **Scope:**
  1. Created real WordPress / MariaDB automated test script `wordpress/packages/carmilla-core/tests/test-negative-license-zip-048.php`.
  2. Verified negative license gating: unpurchased features (`NOT_ENTITLED`), tampered/invalid signature claims, wrong-site claims (`SITE_BINDING_MISMATCH`), and admin-disabled features (`DISABLED_BY_ADMIN`).
  3. Verified purchased & enabled features across Standalone Theme, Standalone Plugin (on Twenty Twenty-Four), and Co-install modes.
  4. Verified 14-day offline grace period, renewal, downgrade, and revocation without data loss or site data purge.
  5. Verified builder target isolation (`ios=false` denied while `android=true` permitted; zero-builder data API consumption for existing clients).

## Automated Verification
1. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-negative-license-zip-048.php`
   - Output: `P04-QA-AUTO-048: 23 passed, 0 failed.` (exit `0`).
2. `docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/verify-all-phase04-real-wp.php`
   - Output: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Conclusion
- Negative license gating, packaging isolation, host transitions, and builder target boundaries verified across all real WordPress runtime modes.
- `P04-QA-AUTO-048` completed and marked DONE.
