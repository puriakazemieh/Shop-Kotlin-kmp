# Evidence: P04-WPTHEME-CODE-030

- **Task ID**: `P04-WPTHEME-CODE-030`
- **Status**: `DONE`
- **Date**: `2026-11-28`
- **Repository**: `d:\Android\AndroidStudioProjects\kmp-shop` (`develop`)

## Capability -> Page/Shortcode -> Admin -> API Matrix (Theme-only)

| Feature Key | Theme Shortcodes / Templates | Admin / Toggle | Canonical REST API | Release Gate Note |
|---|---|---|---|---|
| `content.core` | `[carmilla_posts]`, `[carmilla_page]`, `carmilla/content-posts.php` | `FeatureToggleService` | `/carmilla/v1/api/blogs`, `/api/pages` | P04 ready |
| `commerce.core` | `[carmilla_catalog]`, `[carmilla_product]`, `[carmilla_cart]`, `[carmilla_orders]`, `[carmilla_product_reviews]`, `[carmilla_favorites]` | `FeatureToggleService` + WooCommerce check | `/api/products`, `/api/cart`, `/api/orders`, `/api/reviews`, `/api/questions`, `/api/favorites` | WooCommerce prerequisite |
| `academy.core` | `[carmilla_courses]`, `[carmilla_course]`, `[carmilla_my_courses]`, `[carmilla_certificates]` | `FeatureToggleService` + `/api/admin/courses*` | `/api/courses`, `/api/my-courses`, `/api/academy/*` | Full commercial gate in P13 |
| `clinic.booking` | `[carmilla_therapists]`, `[carmilla_therapist]`, `[carmilla_booking]`, `[carmilla_my_appointments]` | `FeatureToggleService` + `/api/admin/therapists*` | `/api/therapists`, `/api/clinic/*` | Full clinical gate in P14 |
| `psych.tests` | `[carmilla_psych_tests]`, `[carmilla_psych_test]`, `[carmilla_my_psych_results]` | `FeatureToggleService` + `/api/admin/psych-tests*` | `/api/psych-tests`, `/api/my-psych-tests*` | Full clinical gate in P14 |
| `content.support` | `[carmilla_support_tickets]`, `[carmilla_support_thread]` | `FeatureToggleService` + `/api/admin/support/tickets*` | `/api/support/tickets*` | P04 ready |

## Changes Implemented

1. **Theme ZIP Build Fix** (`wordpress/build-theme-zip.sh`):
   - Added `rm -rf "$stage/carmilla-theme/packages/carmilla-core"` prior to copying `packages/carmilla-core` so an existing `carmilla-theme/packages/carmilla-core` directory never causes nested `carmilla-core/carmilla-core/` packaging.
2. **Theme-Only Integration & Regression Suite** (`wordpress/packages/carmilla-core/tests/test-theme-integration-030.php`):
   - Deactivates `carmilla-bridge` and verifies Base SKU (`theme.base` only), Combined SKU (`content.core`, `content.support`, `academy.core`, `clinic.booking`, `psych.tests`, with `commerce.*` off), navigation destinations, UI shortcodes, Admin `FeatureToggleService`, and direct REST endpoints (`403 FEATURE_DISABLED` when off, `200` when active).

## Verification & Results

- **`bash wordpress/build-theme-zip.sh /tmp/carmilla-theme-030.zip`**: exit code `0`, SHA-256 `98dd38f138613edaf297d9d5630707ad9f50bcaf8933d0051546ab2e98511d28`.
- **`docker compose -f tools/test-env/docker-compose.yml config -q`**: exit code `0`.
- **`test-theme-integration-030.php` (Real WP 7.1.3 / MariaDB 10.6.28, Bridge deactivated)**: `27 passed, 0 failed.`
- **`verify-all-phase04-real-wp.php`**: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`
- **`git diff --check`**: exit code `0`.

## Limitations

- P04 Theme-only integration does not claim commercial readiness for P13 (LMS) or P14 (Clinical/Psych).
