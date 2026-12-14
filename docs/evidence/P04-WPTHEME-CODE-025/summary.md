# Evidence Summary: P04-WPTHEME-CODE-025

- **Task ID:** `P04-WPTHEME-CODE-025`
- **Title:** رفع Template Hierarchy برگه و سازگاری Elementor Page Layouts
- **Date:** 2026-12-14 (Full Elementor Free 4.4.3 5-layout + 360px/768px/1440px Chrome QA & fix on top of 2026-11-28 baseline)
- **Base Commit:** `de1d05ae`
- **Status:** `DONE` (Elementor Free v4.4.3 installed in Docker WordPress; all 5 layouts, post/archive/404 regressions, and Bridge OFF/ON matrix verified with 0 errors)

## Root Cause & Fix Summary

1. **Template Hierarchy Trace**:
   - Confirmed `wordpress/carmilla-theme/page.php` exists and executes `the_content()`, preventing fallback to `index.php`.
   - Confirmed `elementor-full-width.php` renders `get_header()` + `the_content()` + `get_footer()` and `elementor-blank.php` omits header/footer while loading `wp_head()`/`wp_footer()`.
2. **Fixed Elementor Full Width (`elementor_header_footer`) Container Width (`wordpress/carmilla-theme/header.php`)**:
   - Real-browser inspection with Elementor Free v4.4.3 caught that `header.php` only removed the `max-width:1240px` `#content` box for `page-templates/elementor-full-width.php` (`Carmilla Full Width`) and not for Elementor's built-in `elementor_header_footer` (`Elementor Full Width`), constraining Elementor Full Width pages to `1240px` instead of edge-to-edge `1440px`.
   - Updated `header.php` line 110 to check `is_page_template( 'page-templates/elementor-full-width.php' ) || is_page_template( 'elementor_header_footer' )`, bringing Elementor Full Width to true edge-to-edge `1440px` width.
3. **Expanded Layout Regression Suite (`wordpress/carmilla-theme/tests/test-page-elementor-layouts-025.php`)**:
   - Added assertions verifying `elementor_header_footer` edge-to-edge `#content` width and live HTTP matrix coverage for `Elementor Canvas` (`elementor_canvas`) and `Elementor Full Width` (`elementor_header_footer`) when Elementor is active, across both Bridge OFF (Theme-Only) and Bridge ON (Co-Install).

## Verification Commands & Results (Run After Final Edit)

- **Environment:** Docker `test-env-wordpress-test-1` (`WordPress 7.1.3`, `WooCommerce`, `Elementor Free v4.4.3`, `MariaDB 10.6.28` at `http://localhost:8080`) + Headless Google Chrome via Playwright (`node` `v24.16.0`)
- **PHP Syntax & WordPress Integration Suites (all exit code 0):**
  - `php -l header.php`: **0 errors**
  - `test-page-elementor-layouts-025.php`: **71 / 71 passed**
  - `test-theme-hierarchy-responsive-016.php`: **42 / 42 passed**
  - `test-theme-accessibility-017.php`: **22 / 22 passed**
  - `test-theme-metadata-assets.php`: **33 / 33 passed**
  - `test-template-pagination-searchform.php`: **13 / 13 passed**
  - `verify-all-phase04-real-wp.php`: **78 / 78 passed**
- **Real-Browser Chrome 5-Layout × Bridge Matrix (`docs/evidence/P04-WPTHEME-CODE-025/elementor-layout-matrix.json` & `screenshots/*.png`):**
  - Tested **36** checks across `Default`, `Elementor Canvas` (`elementor_canvas`), `Elementor Full Width` (`elementor_header_footer`), `Carmilla Full Width`, and `Carmilla Blank` at `360px`, `768px`, and `1440px`, plus `Regular Post`, `Archive`, and `404` at `1440px`, with both **Bridge OFF** and **Bridge ON**:
  - **36 / 36 passed (0 failures)**: zero PHP Fatal errors, zero JS `pageerror`/`console.error`, zero subresource 404s, zero horizontal overflow (`overflowX: false` on all viewports), `headerCount === 0` on Canvas/Blank, `headerCount === 1` on Default/Full Width/Post/Archive/404, `mainWidth === 1440` on both Full Width and Canvas/Blank layouts at 1440px, and identical rendering with Bridge OFF vs ON.
