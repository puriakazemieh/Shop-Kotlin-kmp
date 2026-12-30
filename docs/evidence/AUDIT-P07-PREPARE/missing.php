<?php
// Disposable WordPress only. Use a new options table and a missing seed registry.
if ( PHP_SAPI !== 'cli' || getenv('CARMILLA_DISPOSABLE') !== 'yes' ) { exit(2); }
require '/var/www/html/wp-load.php';
use Carmilla\Core\Migration\SchemaRunner;
$prefix = 'qa_' . bin2hex(random_bytes(5)) . '_';
$original = $wpdb;
$wpdb = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
$wpdb->set_prefix($prefix);
$wpdb->query("CREATE TABLE {$wpdb->options} LIKE {$original->options}");
wp_cache_flush();
try {
    update_option(SchemaRunner::SCHEMA_VERSION_KEY, '1.0.1');
    $result = SchemaRunner::run_migrations(['force_run' => true]);
    $table = $prefix . 'carmilla_seed_objects';
    if (!$result['success'] || $result['from'] !== '1.0.1'
        || !in_array('created_at', $wpdb->get_col("DESCRIBE {$table}"), true)
        || !in_array('wp_entity_id', $wpdb->get_col("SHOW INDEX FROM {$table}", 2), true)) {
        throw new RuntimeException('Missing seed registry was not repaired');
    }
    echo "PASS recreated missing registry after 1.0.1\n";
} finally {
    $wpdb = $original;
    wp_cache_flush();
}
