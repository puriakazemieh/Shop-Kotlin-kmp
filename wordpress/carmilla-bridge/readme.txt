=== Carmilla Bridge ===
Contributors: carmilla
Tags: e-commerce, rest-api, woocommerce, headless, kmp
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress content to REST clients. Store features require WooCommerce and a commerce-enabled package.

== Description ==

Carmilla Bridge runs independently of the Carmilla theme. It provides REST access to WordPress content. Store features require WooCommerce and a commerce-enabled package. No client application or app build service is included. See guide-fa.txt for the Persian installation guide.

== Installation ==

1. Back up the site and test on a staging copy first.
2. Upload carmilla-bridge.zip through Plugins, Add New, Upload Plugin and activate it.
3. For token authentication, configure a unique private CB_JWT_SECRET in wp-config.php. Use HTTPS.
4. To disconnect dependent clients, deactivate the plugin.

== Copyright ==

Carmilla Bridge, Copyright 2026 Carmilla Team
Distributed under the terms of the GNU GPL version 2 or later.

== Changelog ==

= 1.0.0 =
* Initial commercial release with independent carmilla-core kernel and REST API endpoints.
