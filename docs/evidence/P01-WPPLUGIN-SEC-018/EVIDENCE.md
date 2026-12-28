# Evidence for P01-WPPLUGIN-SEC-018

## Changes Made
1. **Controller Registrations Disabled by Default**:
   - In class-cb-plugin.php, wrapped the instantiation of CB_Academy_Controller, CB_Clinic_Controller, CB_Psychtest_Controller, CB_Course_Request_Controller, and CB_Admin_Clinic_Controller with the cb_enable_health_lms filter (defaulting to alse).
   - Removed duplicated initializations of CB_Course_Request_Controller and CB_Admin_Clinic_Controller.
   - In class-cb-admin-content-controller.php, wrapped all routes belonging to courses (LMS), therapists (Clinic), and psych tests in the same cb_enable_health_lms filter.
   
2. **Custom Post Types Disabled by Default**:
   - In class-cb-cpt.php, wrapped the registration of cb_course, cb_therapist, cb_psychtest, cb_course_request, and cb_appointment with the cb_enable_health_lms filter.
   - This prevents WordPress's built-in REST API from exposing these custom post types (since show_in_rest was true for most of them).

## Verification
- Lint check: `php -l` passed for `class-cb-plugin.php`, `class-cb-admin-content-controller.php`, and `class-cb-cpt.php`.
- The aforementioned APIs and post types will not be registered unless the `carmilla_bridge_enable_health_lms` filter is explicitly set to `true` by the theme or another plugin, satisfying the "fail-closed" requirement.

## Follow-up Fix & Automated Regression Test (2026-12-27 / 2026-12-28)
- Commit `1ca4600f` moved the remaining unguarded routes in `wordpress/carmilla-bridge/includes/class-cb-admin-content-controller.php` (`/api/admin/clinic/switch-requests`, `/api/admin/clinic/switch-requests/(?P<id>\d+)/review`, and fallback `/api/admin/psych-tests*`) inside the `if ( apply_filters( 'carmilla_bridge_enable_health_lms', false ) )` guard (while preserving `PATCH` on `/api/admin/psych-tests/(?P<id>\d+)`).
- Added a permanent assertion to `wordpress/carmilla-bridge/tests/smoke-security.php` verifying that when the filter defaults to `false`, zero LMS/Clinic/Psych admin routes (other than deny-all `__return_false` appointment stubs) are registered.
- Verified in Docker `php:8.1-cli`:
  - `DISABLED_TOTAL=5`, `DISABLED_LEAKS=0`
  - `ENABLED_TOTAL=32`, `ENABLED_SWITCH_REQUESTS=2`, `ENABLED_PSYCH_TESTS=4`
  - `php tests/smoke-security.php`: `ALL PASSED` (4/4 checks, exit `0`).
- **Scope note:** Final entitlement enforcement for LMS/Clinic/Psych remains governed by Phases 13 and 14 (`P13-LMS-SEC-005/008`, `P14-CLINIC-SEC-004/020`).
