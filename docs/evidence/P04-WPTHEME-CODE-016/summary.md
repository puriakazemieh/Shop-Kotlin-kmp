# Evidence Summary: P04-WPTHEME-CODE-016

- **Task ID:** `P04-WPTHEME-CODE-016`
- **Title:** template hierarchy، RTL/LTR، light/dark و responsive تثبیت
- **Date:** 2026-12-01 (Visual QA & fixes completed on top of 2026-11-28 code baseline)
- **Base Commit:** `594ea9a8`
- **Status:** `DONE` (Code, PHP/HTTP suites, and headless Chrome visual/DOM verification across `360/390/600/840/1024/1440`, Light & Dark, RTL & LTR completed)

## Findings & Fixes During Visual QA

1. **Resolved RTL/LTR Split-Brain (`wordpress/carmilla-theme/functions.php`, `header.php`, `page-templates/elementor-blank.php`, `rtl.css`)**:
   - Real-browser inspection caught that `carmilla_html_dir()` forced `<html dir="rtl">` on default `en_US` WordPress while `header.php` / `elementor-blank.php` evaluated `is_rtl()` to `dir="ltr"` and `rtl.css` was not loaded unless `is_rtl()` was true.
   - Added canonical `carmilla_is_rtl()` and `carmilla_text_dir()` helpers in `functions.php` so `<html>`, `body`, `.dc-root`, and `elementor-blank.php` always share one authoritative direction (`rtl` by default, switchable to `ltr` via `carmilla_is_rtl`), and loaded `rtl.css` consistently with `html[dir="ltr"] body` / `html[dir="rtl"] body` parity rules.
2. **Removed Orphan Footer List Bullets (`wordpress/carmilla-theme/footer.php`)**:
   - Visual inspection on `404` and Home caught stray bullet dots in the footer "دسترسی سریع" section because `wp_list_pages(['title_li' => ''])` output `<li>` tags inside a `<div>`. Wrapped footer menu/page items in `<ul style="list-style:none;margin:0;padding:0;...">`.
3. **Mobile 360px Header Brand Clamp (`wordpress/carmilla-theme/header.php`)**:
   - Clamped brand title width/size (`clamp(15px,4.2vw,21px)`, `max-width:44vw`) so long site titles do not crush the header search pill at `360px`.

## Verification Commands & Results (Run After Final Edit)

- **Environment:** Docker `test-env-wordpress-test-1` (`WordPress 7.1.3`, `MariaDB 10.6.28`, Apache at `http://localhost:8080`) + Headless Google Chrome via Playwright (`node` `v24.16.0`)
- **PHP Syntax & WordPress Integration Suites (all exit code 0):**
  - `php -l functions.php header.php footer.php page-templates/elementor-blank.php`: **0 errors**
  - `php /var/www/html/wp-content/themes/carmilla-theme/tests/test-theme-hierarchy-responsive-016.php`: **42 / 42 passed**
  - `php /var/www/html/wp-content/themes/carmilla-theme/tests/test-theme-accessibility-017.php`: **17 / 17 passed**
  - `php /var/www/html/wp-content/themes/carmilla-theme/tests/test-page-elementor-layouts-025.php`: **46 / 46 passed**
  - `php /var/www/html/wp-content/themes/carmilla-theme/tests/test-theme-metadata-assets.php`: **33 / 33 passed**
  - `php /var/www/html/wp-content/themes/carmilla-theme/tests/test-template-pagination-searchform.php`: **13 / 13 passed**
  - `php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/verify-all-phase04-real-wp.php`: **78 / 78 passed**
- **Real-Browser Visual & Viewport Matrix (`docs/evidence/P04-WPTHEME-CODE-016/viewport-metrics.json` & `screenshots/*.png`):**
  - Captured and inspected **24** live Chrome screenshots across `360px`, `390px`, `600px`, `840px`, `1024px`, and `1440px` in Light (`rgb(246, 245, 241)` / `rgb(25, 32, 56)`) and Dark (`rgb(19, 21, 29)` / `rgb(236, 237, 242)`), covering Home (`200`), Search (`200`), 404 (`404`), default RTL (`htmlDir=rtl`, `rootDir=rtl`), and LTR override (`htmlDir=ltr`, `rootDir=ltr`).
  - Horizontal overflow: **0 / 24 (`overflowX: false` on every viewport/route/mode)**.
