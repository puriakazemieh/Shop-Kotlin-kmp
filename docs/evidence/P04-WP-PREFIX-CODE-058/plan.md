# P04-WP-PREFIX-CODE-058 — Prefix Migration Plan & Inventory

Date: 2026-11-30  
Status: Decomposed into `P04-WP-PREFIX-CODE-058A`, `P04-WP-PREFIX-CODE-058B`, `P04-WP-PREFIX-CODE-058C`.

## 1. Source Findings Inventory
- **C3B3A1 (`docs/evidence/P02-CI-CODE-010C3B3A1/ledger.json`)**: 40 findings in `wordpress/carmilla-bridge/includes/helpers.php`:
  - 39 global `cb_*` helper functions (`cb_response`, `cb_error`, `cb_price`, `cb_iso`, `cb_page`, `cb_woo_active`, `cb_effective_price`, `cb_available_qty`, `cb_variant_parts`, `cb_variation_options`, `cb_cart_item_dto`, `cb_cart_lines`, `cb_save_cart_lines`, `cb_cart_next_id`, `cb_coupon_discount`, `cb_cart_response`, `cb_order_status`, `cb_effective_order_status`, `cb_build_quiz_lines`, `cb_build_test_question_lines`, `cb_build_range_lines`, `cb_match_questions`, `cb_app_status_to_wc`, `cb_addresses`, `cb_save_addresses`, `cb_find_address`, `cb_address_dto`, `cb_address_snapshot`, `cb_zp_merchant`, `cb_zp_is_sandbox`, `cb_zp_base`, `cb_zp_startpay`, `cb_zp_amount`, `cb_zp_request`, `cb_zp_verify`, `cb_app_return_url`, `cb_create_tables`, `cb_bookings_table`, `cb_product_summary_dto`).
  - 1 public filter hook: `cb_zarinpal_amount` (`includes/helpers.php:460`).
- **C3B3A2 (`docs/evidence/P02-CI-CODE-010C3B3A2/ledger.json`)**: 15 findings outside `includes/helpers.php`:
  - 14 assigned to `P04-WP-PREFIX-CODE-058`:
    - `tools/user-integrity.php`: `$root`, `cb_user_integrity_command`, `$result`, `$stream`
    - `includes/class-cb-user-integrity-migration.php`: `CB_User_Integrity_Migration`
    - `includes/class-cb-admin-content-controller.php`: `cb_enable_health_lms`
    - `includes/class-cb-auth-controller.php`: `cb_send_otp_override`, `cb_send_otp`
    - `includes/class-cb-plugin.php`: `cb_enable_cors`, `cb_allowed_origins`, `cb_enable_health_lms`
    - `includes/class-cb-cpt.php`: `cb_enable_health_lms`
    - `carmilla-bridge.php`: `$core_path` (lines 20, 22)
  - 1 excluded (`context_justified_wordpress_core_filter`): `the_content` in `includes/class-cb-academy-controller.php:313` (must NOT be renamed).

## 2. Caller & Subscriber Inventory
- **`wordpress/carmilla-theme`**:
  - 0 calls to any of the 39 `cb_*` helper functions.
  - 0 subscribers/callers for the 6 `cb_*` hooks (`cb_zarinpal_amount`, `cb_enable_health_lms`, `cb_send_otp_override`, `cb_send_otp`, `cb_enable_cors`, `cb_allowed_origins`).
  - 0 references to `CB_User_Integrity_Migration` or `cb_user_integrity_command`.
  - Note: `cb_price`, `cb_brand`, `cb_course`, etc. in `carmilla-theme` are post meta keys / CPT slugs / CSS classes / DOM IDs, which are **not** PHP global symbol findings and remain unchanged.
- **`wordpress/carmilla-bridge` (includes, bootstrap, tools, tests, README)**:
  - All 39 helper functions are called internally across `carmilla-bridge.php`, `includes/`, and `tests/`.
  - Hooks are used in `includes/class-cb-plugin.php`, `includes/class-cb-cpt.php`, `includes/class-cb-admin-content-controller.php`, `includes/class-cb-auth-controller.php`, `includes/class-cb-local-qa-otp-sink.php`, `includes/class-cb-standalone-boot.php`, `includes/helpers.php`, and `tests/` (`smoke-security.php`, `qa-admin-slots-mu.php`, `qa-clinic-cancel-mu.php`, `characterize-otp-concurrency-real-wp.php`, `smoke-identity-supported-writer-real-wp.php`, `smoke-otp-provider-errors-real-wp.php`, `test-admin-direct-resolve-053.php`, `test-admin-pagination-054.php`).

## 3. Chosen Prefix & Compatibility Plan
- **Functions & Hooks**: `carmilla_bridge_` (aligns with existing `carmilla_bridge_init`, `carmilla_bridge_load_textdomains`, and `carmilla_bridge_standalone_init`).
- **Classes**: `Carmilla_Bridge_` (`Carmilla_Bridge_User_Integrity_Migration`).
- **File-scope globals**: Isolate `$core_path` in `carmilla-bridge.php` inside a closure/function; isolate `$root`, `$result`, `$stream` in `tools/user-integrity.php` inside a scoped runner function/method.
- **External hook compatibility**: Migrate primary hook names to `carmilla_bridge_*`. In `058B`, verify whether `apply_filters_deprecated` / `do_action_deprecated` or a clean documented cutover is required by WPCS `PrefixAllGlobals` so zero `PrefixAllGlobals` warnings remain on shipped files while preserving documented migration notes in `README.md`.
- **Out of scope**: Post meta keys, user meta keys, option names, CPT slugs, REST route paths, and `the_content`.

## 4. Ordered Subtasks
1. `P04-WP-PREFIX-CODE-058A` (M): Migrate 39 `cb_*` helper functions in `includes/helpers.php` + all internal callers/tests.
2. `P04-WP-PREFIX-CODE-058B` (M): Migrate 6 `cb_*` hooks, `CB_User_Integrity_Migration`, `cb_user_integrity_command`, and file-scope globals (`$core_path`, CLI vars) + callers/tests/README.
3. `P04-WP-PREFIX-CODE-058C` (S): Verify standalone ZIPs, combined activation, real-WP suite, and `PrefixAllGlobals` compliance, then close `P04-WP-PREFIX-CODE-058`.
