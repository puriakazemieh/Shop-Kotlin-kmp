<?php
// Run only with a disposable WordPress database. Uses separate tables and options for each scenario.
if ( PHP_SAPI !== 'cli' || getenv('CARMILLA_DISPOSABLE') !== 'yes' ) { exit(2); }
require '/var/www/html/wp-load.php';
use Carmilla\Core\Migration\SchemaRunner;
$prefix = 'qa_' . bin2hex(random_bytes(5)) . '_';
$original = $wpdb;
$wpdb = new wpdb(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
$wpdb->set_prefix($prefix);
$wpdb->query("CREATE TABLE {$wpdb->options} LIKE {$original->options}");
wp_cache_flush();
function verify_seed_step($ok, $label) {
    if (!$ok) { throw new RuntimeException($label); }
    echo "PASS $label\n";
}
$table = $prefix . 'carmilla_seed_objects';
try {
    $old = SchemaRunner::run_migrations(['force_run'=>true,'target_version'=>'1.0.1']);
    verify_seed_step($old['success'], 'install 1.0.1');
    $wpdb->insert($table, ['pack_id'=>'qa','feature'=>'content','wp_entity_type'=>'post','wp_entity_id'=>42,'seed_entity_id'=>'qa42']);
    update_option(SchemaRunner::SCHEMA_VERSION_KEY, '1.0.3');
    SchemaRunner::mark_step_completed('1.0.2_upgrade_seed_indexes');
    $fault = static function ($query) use ($table) {
        if (stripos($query,'MODIFY COLUMN') !== false && strpos($query,$table) !== false) {
            throw new RuntimeException('fixture interrupted DDL');
        }
        return $query;
    };
    add_filter('query', $fault);
    $failure = SchemaRunner::run_migrations(['force_run'=>true]);
    remove_filter('query', $fault);
    verify_seed_step(!$failure['success'] && $failure['status']==='failed', 'interrupted DDL reported');
    $after = SchemaRunner::run_migrations(['force_run'=>true]);
    verify_seed_step($after['success'] && $after['status']==='migrated', 'resumed previously marked 1.0.3');
    verify_seed_step($wpdb->get_var("SELECT created_at FROM $table WHERE seed_entity_id='qa42'") === '1970-01-01 00:00:00', 'legacy row retained conservatively');
    verify_seed_step(in_array('wp_entity_id', $wpdb->get_col("SHOW INDEX FROM $table",2),true), 'entity index present');
    $wpdb->insert($table, ['pack_id'=>'qa','feature'=>'content','wp_entity_type'=>'post','wp_entity_id'=>43,'seed_entity_id'=>'qa43']);
    verify_seed_step($wpdb->get_var("SELECT created_at FROM $table WHERE seed_entity_id='qa43'") > '2000-01-01', 'new row timestamp');
    verify_seed_step(SchemaRunner::run_migrations(['force_run'=>true])['status']==='noop', 'repeat noop');
    $fresh = 'qa_' . bin2hex(random_bytes(5)) . '_';
    $wpdb->set_prefix($fresh);
    $wpdb->query("CREATE TABLE {$wpdb->options} LIKE {$original->options}");
    wp_cache_flush();
    $clean = SchemaRunner::run_migrations(['force_run'=>true]);
    verify_seed_step($clean['success'] && $clean['from']==='0.0.0', 'clean installation');
    verify_seed_step(in_array('created_at',$wpdb->get_col("DESCRIBE {$fresh}carmilla_seed_objects"),true)
        && in_array('wp_entity_id',$wpdb->get_col("SHOW INDEX FROM {$fresh}carmilla_seed_objects",2),true), 'clean timestamp and index');
} finally {
    $wpdb=$original;
    wp_cache_flush();
}
