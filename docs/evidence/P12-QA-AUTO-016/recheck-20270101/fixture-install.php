<?php
if (PHP_SAPI !== 'cli' || getenv('CARMILLA_009B_DISPOSABLE') !== 'yes') exit(2);
define('WP_INSTALLING',true);
require '/var/www/html/wp-load.php';
require_once ABSPATH.'wp-admin/includes/upgrade.php';
require_once ABSPATH.'wp-admin/includes/plugin.php';
add_filter('pre_wp_mail','__return_true');
wp_install('Synthetic Phase 12','qa_admin','phase12@example.test',false,'',trim(stream_get_contents(STDIN)));
update_option('siteurl',$argv[1]);
update_option('home',$argv[1]);
update_option('permalink_structure','/%postname%/');
$r=activate_plugin('woocommerce/woocommerce.php');
if (is_wp_error($r)) exit(8);
