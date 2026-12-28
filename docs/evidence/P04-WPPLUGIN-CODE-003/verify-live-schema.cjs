const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const route = '/wp-json/carmilla/v1/client-manifest';
const read = php => JSON.parse(php(`
  global $wpdb;
  $table = $wpdb->prefix . 'carmilla_seed_objects';
  echo wp_json_encode([
    'version' => get_option('carmilla_schema_version'),
    'columns' => $wpdb->get_col("SHOW COLUMNS FROM $table"),
    'indexes' => array_values(array_unique(array_column($wpdb->get_results("SHOW INDEX FROM $table", ARRAY_A), 'Key_name'))),
    'rows' => $wpdb->get_results("SELECT pack_id, feature, wp_entity_id, seed_entity_id FROM $table ORDER BY id", ARRAY_A),
    'checkpoint' => isset(get_option('carmilla_schema_checkpoints', [])['1.0.4_repair_seed_objects']),
  ]);`));

async function request(fixture) {
  const response = await fetch(fixture.origin + route, { signal: AbortSignal.timeout(20000), redirect: 'error' });
  assert.equal(response.status, 200);
  return (await response.json()).hostMode;
}

function activate(php, theme, bridge) {
  php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
    switch_theme('${theme}');
    ${bridge ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);" :
      "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
}

function accepted(schema) {
  assert.equal(schema.version, '1.0.4');
  assert(schema.checkpoint);
  assert(schema.columns.includes('created_at'));
  assert(schema.indexes.includes('wp_entity_id'));
}

async function main() {
  const report = { hosts: [], upgraded: null };
  const baseline = process.argv.includes('--baseline');
  const hosts = [['theme', 'carmilla-theme', false], ['plugin', 'twentytwentyfour', true],
    ['co-install', 'carmilla-theme', true]];
  for (const [mode, theme, bridge] of baseline ? hosts.slice(0, 1) : hosts) {
    await withWordPressFixture(async fixture => {
      report.versions = fixture.versions;
      activate(fixture.php, theme, bridge);
      assert.equal(await request(fixture), mode);
      const clean = read(fixture.php);
      report.hosts.push({ mode, clean });
      if (baseline) return;
      accepted(clean);
      assert.equal(await request(fixture), mode);
      assert.deepEqual(read(fixture.php), clean);

      if (mode !== 'co-install') return;
      fixture.php(`global $wpdb;
        $table = $wpdb->prefix . 'carmilla_seed_objects';
        if (!$wpdb->insert($table, [ 'pack_id' => 'synthetic', 'feature' => 'content.core',
          'wp_entity_type' => 'post', 'wp_entity_id' => 42, 'seed_entity_id' => 'qa-record' ])) exit(20);
        if (false === $wpdb->query("ALTER TABLE $table DROP INDEX wp_entity_id, DROP COLUMN created_at")) exit(21);
        update_option('carmilla_schema_version', '1.0.3');
        $checkpoints = get_option('carmilla_schema_checkpoints', []);
        unset($checkpoints['1.0.4_repair_seed_objects']);
        update_option('carmilla_schema_checkpoints', $checkpoints);
        wp_mkdir_p(WPMU_PLUGIN_DIR);
        file_put_contents(WPMU_PLUGIN_DIR . '/schema-fixture-fault.php', <<<'PHP'
<?php
add_filter('dbdelta_queries', static function (array $queries): array {
    return array_values(array_filter($queries, static function (string $sql): bool {
        return strpos($sql, 'carmilla_seed_objects') === false;
    }));
});
PHP
        );`);
      assert.equal(await request(fixture), mode);
      const failed = read(fixture.php);
      assert.equal(failed.version, '1.0.3');
      assert.equal(failed.checkpoint, false);
      assert(!failed.columns.includes('created_at'));
      assert.equal(failed.rows.length, 1);
      fixture.php("unlink(WPMU_PLUGIN_DIR . '/schema-fixture-fault.php');");
      assert.deepEqual(await Promise.all([request(fixture), request(fixture)]), [mode, mode]);
      const resumed = read(fixture.php);
      accepted(resumed);
      assert.deepEqual(resumed.rows, failed.rows);
      assert.equal(await request(fixture), mode);
      assert.deepEqual(read(fixture.php), resumed);
      report.upgraded = { failed, resumed, overlappingRequests: 2 };
    });
  }
  console.log(JSON.stringify(report, null, 2));
  if (baseline && !report.hosts[0].clean.columns.includes('created_at')) process.exitCode = 1;
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; });
