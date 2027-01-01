<?php
/** Standalone overlay failure tests with synthetic input and a real temporary directory. */
namespace Carmilla\Bridge\Migration {
    function file_put_contents( $name, $bytes, $flags ) {
        if ( 'short' === $GLOBALS['fault'] ) {
            $bytes = substr( $bytes, 0, 3 );
        }
        return \file_put_contents( $name, $bytes, $flags );
    }
    function rename( $from, $to ) {
        return 'rename' !== $GLOBALS['fault'] && \rename( $from, $to );
    }
}
namespace {
    define( 'ABSPATH', __DIR__ . '/' );
    define( 'DAY_IN_SECONDS', 86400 );
    class WP_CLI {
        public static $errors = [];
        public static $successes = [];
        public static function error( $message ) { self::$errors[] = $message; }
        public static function success( $message ) { self::$successes[] = $message; }
    }
    function wp_mkdir_p( $dir ) { return is_dir( $dir ); }
    function trailingslashit( $dir ) { return rtrim( $dir, '/' ) . '/'; }
    function wp_delete_file( $file ) { unlink( $file ); }
    function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
    $wpdb = new class {
        public $prefix = 'qa_';
        public $posts = 'qa_posts';
        public $postmeta = 'qa_postmeta';
        public $last_error = '';
        public function prepare( $query, ...$args ) { return $query; }
        public function get_results( $query ) {
            $meta = false !== strpos( $query, 'meta_key' );
            $this->last_error = ( $meta ? 'meta' : 'posts' ) === $GLOBALS['fault'] ? 'internal-marker' : '';
            if ( $meta || $this->last_error ) { return []; }
            return [ (object) [
                'ID' => 42, 'post_title' => 'Fixture', 'post_content' => 'Hello',
                'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => 0,
            ] ];
        }
    };
    foreach ( [ 'Migration_Config', 'Migration_Crypto', 'Export_Overlay_Command' ] as $class ) {
        require_once dirname( __DIR__ ) . '/includes/Migration/' . $class . '.php';
    }
    $dir = sys_get_temp_dir() . '/overlay-' . bin2hex( random_bytes( 8 ) );
    mkdir( $dir, 0700 );
    $dest = $dir . '/customer-overlay.enc';
    $args = [ 'output' => $dir, 'customer_uuid' => 'synthetic', 'encryption_key' => random_bytes( 32 ) ];
    try {
        foreach ( [ 'posts', 'meta', 'short', 'rename', 'ok' ] as $fault ) {
            file_put_contents( $dest, 'previous' );
            WP_CLI::$errors = WP_CLI::$successes = [];
            \Carmilla\Bridge\Migration\Export_Overlay_Command::execute( [], $args );
            $bytes = file_get_contents( $dest );
            $ok = 'ok' === $fault
                ? count( WP_CLI::$successes ) === 1 && ! WP_CLI::$errors
                    && 42 === json_decode( \Carmilla\Bridge\Migration\Migration_Crypto::decrypt_payload( $bytes, $args['encryption_key'], 'synthetic' ), true )['id']
                : ! WP_CLI::$successes && count( WP_CLI::$errors ) === 1
                    && false === strpos( WP_CLI::$errors[0], 'internal-marker' ) && 'previous' === $bytes;
            if ( ! $ok || glob( $dir . '/*' ) !== [ $dest ] ) {
                throw new RuntimeException( "Failed overlay case: $fault" );
            }
            echo "PASS $fault\n";
        }
    } finally {
        foreach ( glob( $dir . '/*' ) as $file ) { unlink( $file ); }
        rmdir( $dir );
    }
}
