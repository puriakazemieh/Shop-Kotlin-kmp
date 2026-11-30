# Evidence: P04-WP-I18N-CODE-059A

- **Date:** 2026-11-30T12:09:40+03:30
- **Task:** `P04-WP-I18N-CODE-059A` — Fix Bridge-local i18n findings and PrivacyManager string literals
- **Scope:**
  1. Added `'carmilla-bridge'` text domain and `esc_html__()` in `wordpress/carmilla-bridge/includes/class-cb-integrations-controller.php:18`.
  2. Added `/* translators: %s: comma-separated list of missing parent feature keys */` above the `sprintf( __( ... ), $manifest_error )` call in `wordpress/carmilla-bridge/includes/class-cb-manifest-controller.php:81-84`.
  3. Refactored `PrivacyManager::get_privacy_policy_content()` in `wordpress/packages/carmilla-core/inc/Privacy/PrivacyManager.php:242-256` to use singular translatable literals (`__( '...', 'carmilla' )`) per heading/paragraph/item instead of concatenated HTML inside a single translation call, and updated `test-privacymanager-policy-content.php` to assert no concatenated string is passed to `__()`.
  4. Added `/* translators: %d: appointment post ID */` above `sprintf( __( 'Anonymized Appointment #%d', 'carmilla' ), $post->ID )` in `PrivacyManager.php:478-479`.

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on all modified PHP files -> `No syntax errors detected` (exit `0`).
2. `test-i18n-escaping-018.php` -> `Total: 15 | Passed: 15 | Failed: 0` (exit `0`).
3. `test-privacymanager-policy-content.php` -> `Summary: 14 passed, 0 failed.` (exit `0`).
4. `test-privacy-retention-013.php` -> `Total: 21 | Passed: 21 | Failed: 0` (exit `0`).

## Scope Boundaries / Limitations
- Dual-host text-domain loading and Bridge ZIP packaging alignment (`31 TextDomainMismatch` findings) belong to `P04-WP-I18N-CODE-059B`.
- Next queued task: `P04-WP-I18N-CODE-059B`.
