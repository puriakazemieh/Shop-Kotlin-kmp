<?php
/**
 * Real-WordPress Dual-Host i18n Verification (P04-WP-I18N-CODE-059C).
 *
 * Generates synthetic MO catalogs using WP's MO writer, tests translation
 * loading and translated output across Theme-only, Bridge-only, and Combined
 * WordPress boots (via fresh child PHP processes so WP_Textdomain_Registry sees
 * the catalogs on boot), and removes all temporary catalogs on exit.
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . WPINC . '/pomo/mo.php';

$passed = 0;
$failed = 0;
$check  = static function ( bool $cond, string $label ) use ( &$passed, &$failed ): void {
	if ( $cond ) {
		echo "  [PASS] {$label}\n";
		$passed++;
	} else {
		echo "  [FAIL] {$label}\n";
		$failed++;
	}
};

$theme_core_lang  = WP_CONTENT_DIR . '/themes/carmilla-theme/packages/carmilla-core/languages';
$plugin_lang      = WP_CONTENT_DIR . '/plugins/carmilla-bridge/languages';
$plugin_core_lang = WP_CONTENT_DIR . '/plugins/carmilla-bridge/packages/carmilla-core/languages';

$created_files = array();
$cleanup = static function () use ( &$created_files ): void {
	foreach ( $created_files as $f ) {
		if ( is_file( $f ) ) {
			@unlink( $f );
		}
	}
};
register_shutdown_function( $cleanup );

$write_mo = static function ( string $path, array $entries ) use ( &$created_files ): bool {
	$dir = dirname( $path );
	if ( ! is_dir( $dir ) && ! mkdir( $dir, 0777, true ) ) {
		return false;
	}
	$mo = new MO();
	foreach ( $entries as $orig => $trans ) {
		$mo->add_entry( new Translation_Entry( array(
			'singular'     => $orig,
			'translations' => array( $trans ),
		) ) );
	}
	$ok = $mo->export_to_file( $path );
	if ( $ok ) {
		$created_files[] = $path;
	}
	return $ok;
};

$core_translations = array(
	'Carmilla Platform Privacy Policy Guide' => 'راهنمای حریم خصوصی کارمیلا',
	'User Rights'                            => 'حقوق کاربران',
);
$bridge_translations = array(
	'You do not have sufficient permissions to access this page.' => 'شما دسترسی کافی برای این صفحه ندارید.',
	'Carmilla Feature Manifest'                                  => 'مانیفست قابلیت‌های کارمیلا',
);

$check( $write_mo( $theme_core_lang . '/carmilla-fa_IR.mo', $core_translations ), 'Synthetic core MO written for Theme host' );
$check( $write_mo( $plugin_lang . '/carmilla-bridge-fa_IR.mo', $bridge_translations ), 'Synthetic Bridge MO written for Plugin host' );
$check( $write_mo( $plugin_core_lang . '/carmilla-bridge-fa_IR.mo', $core_translations ), 'Synthetic Bridge-aligned core MO written for Plugin host' );
$check( $write_mo( $plugin_core_lang . '/carmilla-fa_IR.mo', $core_translations ), 'Synthetic source-mode fallback core MO written for Plugin host' );

// 1. Theme-only domain loading simulation (current process)
$fa_locale = static function (): string {
	return 'fa_IR';
};
add_filter( 'locale', $fa_locale );
unload_textdomain( 'carmilla' );
unload_textdomain( 'carmilla-bridge' );
load_textdomain( 'carmilla', $theme_core_lang . '/carmilla-fa_IR.mo', 'fa_IR' );
$policy_theme = \Carmilla\Core\Privacy\PrivacyManager::get_privacy_policy_content();
$check( strpos( $policy_theme, 'راهنمای حریم خصوصی کارمیلا' ) !== false, 'Theme-only: PrivacyManager heading translated via carmilla catalog' );
$check( strpos( $policy_theme, 'حقوق کاربران' ) !== false, 'Theme-only: PrivacyManager User Rights translated via carmilla catalog' );
remove_filter( 'locale', $fa_locale );

// 2. Fresh WP boot subprocess for Bridge-only + Combined (so WP_Textdomain_Registry sees catalogs on init)
$probe_code = <<<'PHP'
<?php
define( 'WP_INSTALLING', false );
require_once '/var/www/html/wp-includes/plugin.php';
add_filter( 'locale', static function () { return 'fa_IR'; } );
require_once '/var/www/html/wp-load.php';
$out = array(
	'bridge_perm'     => __( 'You do not have sufficient permissions to access this page.', 'carmilla-bridge' ),
	'bridge_manifest' => __( 'Carmilla Feature Manifest', 'carmilla-bridge' ),
	'bridge_core'     => __( 'Carmilla Platform Privacy Policy Guide', 'carmilla-bridge' ),
	'source_core'     => \Carmilla\Core\Privacy\PrivacyManager::get_privacy_policy_content(),
);
echo json_encode( $out, JSON_UNESCAPED_UNICODE );
PHP;

$probe_file = sys_get_temp_dir() . '/carmilla_i18n_probe_' . uniqid() . '.php';
file_put_contents( $probe_file, $probe_code );
$created_files[] = $probe_file;
$raw = shell_exec( PHP_BINARY . ' ' . escapeshellarg( $probe_file ) );
$res = json_decode( (string) $raw, true );

$check( is_array( $res ), 'Fresh WP boot probe returned valid JSON' );
$check( ( $res['bridge_perm'] ?? '' ) === 'شما دسترسی کافی برای این صفحه ندارید.', 'Bridge/Combined: Bridge-local permission string translated' );
$check( ( $res['bridge_manifest'] ?? '' ) === 'مانیفست قابلیت‌های کارمیلا', 'Bridge/Combined: Manifest title translated' );
$check( ( $res['bridge_core'] ?? '' ) === 'راهنمای حریم خصوصی کارمیلا', 'Bridge (packaged domain): PrivacyManager heading translated via carmilla-bridge' );
$check( strpos( (string) ( $res['source_core'] ?? '' ), 'راهنمای حریم خصوصی کارمیلا' ) !== false, 'Bridge/Combined (source fallback): PrivacyManager heading translated' );
$check( strpos( (string) ( $res['source_core'] ?? '' ), 'حقوق کاربران' ) !== false, 'Bridge/Combined (source fallback): PrivacyManager User Rights translated' );

echo "P04-WP-I18N-CODE-059C: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
