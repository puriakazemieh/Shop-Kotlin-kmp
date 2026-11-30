=== Carmilla Bridge ===
Contributors: carmilla
Tags: e-commerce, rest-api, woocommerce, headless, kmp
Requires at least: 6.3
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

REST API bridge connecting WordPress and WooCommerce content to Carmilla native apps and headless clients.

== Description ==

Carmilla Bridge is a headless REST API bridge for WordPress and WooCommerce. It exposes e-commerce, courses, booking, and blog content to Carmilla native Android, iOS, Desktop, and PWA applications.

Key features include:
* Full WooCommerce integration (products, cart, orders, coupons)
* Academy courses, lessons, and quizzes
* Clinic appointments, therapist matching, and mood logs
* JWT-based authentication
* Standalone carmilla-core kernel for independent execution

== Installation ==

1. Upload the `carmilla-bridge` directory to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Define `CB_JWT_SECRET` in `wp-config.php` for secure JWT signing.

== Frequently Asked Questions ==

= Does Carmilla Bridge require Carmilla Theme? =
No. Carmilla Bridge operates independently on any standard WordPress theme.

= Is WooCommerce required? =
WooCommerce is required for e-commerce features, but core blog and content features work without it.

== Copyright ==

Carmilla Bridge, Copyright 2026 Carmilla Team
Distributed under the terms of the GNU GPL version 2 or later.

== Changelog ==

= 1.0.0 =
* Initial commercial release with independent carmilla-core kernel and complete REST API endpoints.
