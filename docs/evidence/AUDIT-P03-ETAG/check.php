<?php
// Only run against a disposable, loopback-only WordPress installation.
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_DISPOSABLE' ) !== 'yes' ) { exit( 2 ); }
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
function read_manifest_etag( $etag = '' ) {
    $headers = [ 'Host' => 'localhost' ];
    if ( $etag !== '' ) { $headers['If-None-Match'] = $etag; }
    $result = wp_remote_get( 'http://127.0.0.1/wp-json/carmilla/v1/client-manifest', [ 'headers' => $headers, 'redirection' => 0 ] );
    return [ wp_remote_retrieve_response_code( $result ), wp_remote_retrieve_header( $result, 'etag' ), json_decode( wp_remote_retrieve_body( $result ), true ) ];
}
$plugin = 'carmilla-bridge/carmilla-bridge.php';
$old_version = get_option( 'cb_manifest_version' );
$old_theme = get_stylesheet();
$was_active = is_plugin_active( $plugin );
try {
    foreach ( [ 'plugin', 'theme', 'co-install' ] as $mode ) {
        switch_theme( 'plugin' === $mode ? 'twentytwentyfour' : 'carmilla-theme' );
        if ( 'theme' === $mode ) { deactivate_plugins( $plugin ); } else { activate_plugin( $plugin ); }
        update_option( 'cb_manifest_version', '2026.12.1' );
        if ( time() % 300 >= 295 ) { sleep( 6 ); }
        [ $status, $tag, $data ] = read_manifest_etag();
        if ( $status !== 200 || ! $tag || $data['hostMode'] !== $mode || strtotime( $data['expiresAt'] ) - strtotime( $data['issuedAt'] ) !== 86400 ) {
            throw new RuntimeException( "Invalid initial manifest for $mode" );
        }
        sleep( 2 );
        [ $same, $same_tag ] = read_manifest_etag( $tag );
        update_option( 'cb_manifest_version', '2026.12.2' );
        [ $changed, $new_tag, $new_data ] = read_manifest_etag( $tag );
        echo "$mode $status $same $changed\n";
        if ( $same !== 304 || $same_tag !== $tag || $changed !== 200 || ! $new_tag || $new_tag === $tag || $new_data['manifestVersion'] !== '2026.12.2' ) {
            throw new RuntimeException( "Unexpected validator for $mode" );
        }
    }
} finally {
    if ( false === $old_version ) { delete_option( 'cb_manifest_version' ); } else { update_option( 'cb_manifest_version', $old_version ); }
    switch_theme( $old_theme );
    if ( $was_active ) { activate_plugin( $plugin ); } else { deactivate_plugins( $plugin ); }
}
