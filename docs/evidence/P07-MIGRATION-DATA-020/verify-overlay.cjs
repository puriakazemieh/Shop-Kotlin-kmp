const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const testFile = 'test-export-overlay-020.php';
const source = readFileSync('wordpress/carmilla-bridge/tests/' + testFile).toString('base64');

withWordPressFixture(async ({ origin, php, versions }) => {
  const cases = [];
  for (const [host, theme] of [['plugin', 'twentytwentyfour'], ['co-install', 'carmilla-theme']]) {
    php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
      switch_theme('${theme}');
      if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(4);`);
    const response = await fetch(origin + '/wp-json/carmilla/v1/client-manifest', { signal: AbortSignal.timeout(20000) });
    assert.equal(response.status, 200);
    assert.equal((await response.json()).hostMode, host);
    const schema = php(`global $wpdb;
      $column = $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i WHERE Field = %s', $wpdb->prefix . 'carmilla_seed_objects', 'created_at'));
      if ($column !== 'created_at') exit(5);
      echo get_option('carmilla_schema_version');`);
    const replay = JSON.parse(php(`global $wpdb;
      $path = tempnam(sys_get_temp_dir(), 'seed-overlay-qa-');
      $seed = 'qa-base-overlay-${host}';
      $manifest = ['pack_id' => $seed, 'version' => '1', 'chunks' => [[
        'id' => $seed, 'pack_id' => $seed, 'feature' => 'core', 'schema' => 'wp_posts',
        'data' => [['seed_id' => $seed, 'title' => 'Synthetic Base v1', 'type' => 'page', 'content' => 'Base v1']],
      ]]];
      file_put_contents($path, wp_json_encode($manifest));
      $initial = (new Carmilla\\Core\\Import\\Carmilla_Importer($path))->process_import();
      $table = $wpdb->prefix . 'carmilla_seed_objects';
      $post_id = (int) $wpdb->get_var($wpdb->prepare('SELECT wp_entity_id FROM %i WHERE pack_id = %s AND seed_entity_id = %s', $table, $seed, $seed));
      if (!$post_id || !wp_update_post(['ID' => $post_id, 'post_content' => 'Synthetic customer edit'])) exit(7);
      $manifest['version'] = '2';
      $manifest['chunks'][0]['data'][0]['content'] = 'Base v2';
      file_put_contents($path, wp_json_encode($manifest));
      $updated = (new Carmilla\\Core\\Import\\Carmilla_Importer($path))->process_import();
      $count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE pack_id = %s AND seed_entity_id = %s', $table, $seed, $seed));
      unlink($path);
      echo wp_json_encode([
        'initialImport' => ($initial['create'] ?? 0) === 1,
        'updatedChunk' => ($updated['update'] ?? 0) === 1 && ($updated['conflict'] ?? -1) === 0,
        'customerEditPreserved' => get_post_field('post_content', $post_id) === 'Synthetic customer edit',
        'registryCount' => $count,
      ]);`));
    assert.deepEqual(replay, { initialImport: true, updatedChunk: true, customerEditPreserved: true, registryCount: 1 });
    const suite = php(`$dir = WP_PLUGIN_DIR . '/carmilla-bridge/tests';
      wp_mkdir_p($dir);
      if (!file_put_contents($dir . '/${testFile}', base64_decode('${source}'))) exit(6);
      require $dir . '/${testFile}';`);
    assert.match(suite, /SUMMARY: 6 passed, 0 failed/);
    cases.push({ host, schema, replay, suite: suite.split(/\r?\n/).filter(Boolean) });
  }
  console.log(JSON.stringify({ versions, cases }, null, 2));
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
