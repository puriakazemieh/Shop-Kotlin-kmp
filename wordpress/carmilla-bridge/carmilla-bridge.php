<?php
/**
 * Plugin Name:       Carmilla Bridge
 * Plugin URI:        https://github.com/puriakazemieh/Shop-Kotlin-kmp
 * Description:       افزونه مستقل کارمیلا برای دسترسی به محتوای وردپرس از طریق REST. قابلیت‌های فروشگاهی به بسته فروشگاهی و ووکامرس نیاز دارند.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Carmilla
 * License:           GPL-2.0-or-later
 * Text Domain:       carmilla-bridge
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Load Shared Core if not already loaded by the Theme
if ( ! class_exists( 'Carmilla_Kernel' ) ) {
	( static function () {
		$core_path = plugin_dir_path( __FILE__ ) . 'packages/carmilla-core/Carmilla_Kernel.php';
		if ( ! file_exists( $core_path ) ) {
			$core_path = dirname( plugin_dir_path( __FILE__ ) ) . '/packages/carmilla-core/Carmilla_Kernel.php';
		}
		if ( file_exists( $core_path ) ) {
			require_once $core_path;
		}
	} )();
}

// 2. Load standalone bootloader
require_once plugin_dir_path( __FILE__ ) . 'includes/class-cb-standalone-boot.php';

// 2b. Wire shared kernel lifecycle hooks (activation, deactivation, uninstall)
if ( class_exists( '\Carmilla\Core\Lifecycle\LifecycleManager' ) ) {
    \Carmilla\Core\Lifecycle\LifecycleManager::register_activation_hook_handler( __FILE__ );
    \Carmilla\Core\Lifecycle\LifecycleManager::register_deactivation_hook_handler( __FILE__ );
    \Carmilla\Core\Lifecycle\LifecycleManager::register_uninstall_handler( __FILE__ );
}

// 3. Initialize Plugin-specific functionality
if ( is_file( plugin_dir_path( __FILE__ ) . 'includes/class-cb-builder-panel.php' ) ) {
    require_once plugin_dir_path( __FILE__ ) . 'includes/class-cb-builder-panel.php';
}

add_action('plugins_loaded', 'carmilla_bridge_init');
function carmilla_bridge_init() {
    if ( class_exists( 'Carmilla_Kernel' ) ) {
        \Carmilla_Kernel::boot('plugin', '1.0.0');
    }
    if ( class_exists( 'CB_Builder_Panel' ) ) {
        \CB_Builder_Panel::init();
    }
}

// 4. Load plugin textdomain (and shared core fallback in Plugin-only mode without duplicating in co-install)
add_action('init', 'carmilla_bridge_load_textdomains', 5);
function carmilla_bridge_load_textdomains() {
    load_plugin_textdomain('carmilla-bridge', false, dirname(plugin_basename(__FILE__)) . '/languages');
    if ( ! is_textdomain_loaded('carmilla') ) {
        load_plugin_textdomain('carmilla', false, dirname(plugin_basename(__FILE__)) . '/packages/carmilla-core/languages');
    }
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $plugin_mo = plugin_dir_path(__FILE__) . 'languages/carmilla-bridge-' . $locale . '.mo';
    if ( is_readable($plugin_mo) ) {
        load_textdomain('carmilla-bridge', $plugin_mo, $locale);
    }
    $core_lang_dir = plugin_dir_path(__FILE__) . 'packages/carmilla-core/languages';
    if ( is_dir($core_lang_dir) ) {
        foreach ( array( 'carmilla-bridge-' . $locale . '.mo', 'carmilla-core-' . $locale . '.mo' ) as $mo_file ) {
            $mo_path = $core_lang_dir . '/' . $mo_file;
            if ( is_readable($mo_path) ) {
                load_textdomain('carmilla-bridge', $mo_path, $locale);
            }
        }
    }
}
