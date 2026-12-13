# Evidence Summary: P04-WPTHEME-CODE-017

- **Task ID:** `P04-WPTHEME-CODE-017`
- **Title:** accessibility فرم/checkout/menu/account
- **Date:** 2026-12-13 (Full real-browser keyboard, ARIA, WCAG contrast, and 200% zoom QA + fixes on top of 2026-11-28 baseline)
- **Base Commit:** `604476fc`
- **Status:** `DONE` (Automated PHP/HTTP suites and real-browser Chrome accessibility audit across Home/Menu, Product, My Account, Checkout, and Search completed with 0 defects)

## Findings & Fixes During Real-Browser Accessibility QA

1. **Compact `.skip-link:focus` Geometry (`wordpress/carmilla-theme/assets/css/base.css`)**:
   - Real-browser focus testing caught `.skip-link:focus` stretching to `1425px` width across the header. Added `display: inline-block; width: fit-content; max-width: calc(100vw - 24px); margin: 0;` so keyboard focus renders a compact pill at the top-start corner.
2. **Accessible Names on Product & Card Controls (`wordpress/carmilla-theme/inc/dc.php`, `woocommerce/single-product.php`)**:
   - Added descriptive `aria-label` attributes on product-card wishlist (`?cb_wish=`) and quick-add (`?add-to-cart=`) links, single-product quantity input (`name="quantity"`) and wishlist button, plus `aria-hidden="true"` on decorative SVGs.
3. **WCAG AA Contrast in Light & Dark Modes (`wordpress/carmilla-theme/assets/css/tokens.css`, `header.php`, `front-page.php`, `woocommerce/myaccount/form-login.php`)**:
   - Tuned Light `--ink-soft` (`#6B7184` -> `#5B6175`) and `--ok` (`#1F9D6B` -> `#147A52`), and Dark `--accent` (`#5E73AD` -> `#839AD9`), `--accent-2` (`#7689BE` -> `#93A8E0`), and `--on-accent` (`#0F1320` -> `#0B0E18`) so text, links, badges, and buttons meet WCAG AA (`>= 4.5:1`) in both modes.
   - Switched hardcoded `color:#fff` on `var(--accent)` marks/buttons (`header.php` logo & cart badge, `form-login.php` logo & submit, `single-product.php` buy-now) to `var(--on-accent)`, and added dark scrim/contrast-safe hero styling in `front-page.php`.
4. **WooCommerce Checkout Blocks Dark-Mode Readability (`wordpress/carmilla-theme/assets/css/woocommerce.css`)**:
   - Real-browser audit on `/checkout/` in Dark mode caught white `#fff` backgrounds behind `#ECEDF2` labels (`1.17:1` contrast) on WooCommerce Blocks inputs/selects and the order-summary quantity badge. Styled `.wp-block-woocommerce-checkout` and `.wp-block-woocommerce-cart` inputs, selects, containers, labels, and quantity badges with `--surface-2`, `--surface`, `--ink`, `--ink-soft`, `--accent`, and `--on-accent`, plus dark-safe `.show-password-input` and form input colors.

## Verification Commands & Results (Run After Final Edit)

- **Environment:** Docker `test-env-wordpress-test-1` (`WordPress 7.1.3`, `MariaDB 10.6.28`, Apache at `http://localhost:8080`) + Headless Google Chrome via Playwright (`node` `v24.16.0`)
- **PHP Syntax & WordPress Integration Suites (all exit code 0):**
  - `php -l header.php front-page.php inc/dc.php woocommerce/myaccount/form-login.php woocommerce/single-product.php`: **0 errors**
  - `test-theme-accessibility-017.php`: **22 / 22 passed**
  - `test-theme-hierarchy-responsive-016.php`: **42 / 42 passed**
  - `test-page-elementor-layouts-025.php`: **46 / 46 passed**
  - `test-theme-metadata-assets.php`: **33 / 33 passed**
  - `test-template-pagination-searchform.php`: **13 / 13 passed**
  - `verify-all-phase04-real-wp.php`: **78 / 78 passed**
- **Real-Browser Chrome Accessibility Audit (`docs/evidence/P04-WPTHEME-CODE-017/a11y-audit.json` & `screenshots/*.png`):**
  - **Keyboard & Skip Link:** `5 / 5` routes (`home`, `product`, `myaccount`, `checkout`, `search`) focus `.skip-link` on first `Tab`, move focus to `#content` on `Enter`, and show `:focus-visible` outlines (`focusRingMissing: 0`).
  - **Labels & ARIA:** `0` missing input labels and `0` unlabeled buttons/icon links across all 5 routes.
  - **WCAG AA Contrast:** `0` contrast issues across all 5 routes in both Light (`0 / 5`) and Dark (`0 / 5`) modes (tested with default theme tokens and active WooCommerce Checkout, with DB state restored afterward).
  - **200% Zoom Reflow (`640px` CSS viewport for `1280px @ 200%`):** `5 / 5` routes passed with `scrollWidth === 640` (`overflowX: false`).
