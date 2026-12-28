const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const sku = process.argv[3];
assert(['base', 'single', 'combined'].includes(sku));
const packages = process.argv[2];
const hash = file => createHash('sha256').update(readFileSync(join(packages, file))).digest('hex');
const features = ['content.blog', 'commerce.core', 'commerce.physical'];

withWordPressFixture(async ({ origin, php, versions, setFeatures }) => {
  const rows = [];
  for (const [host, theme, active] of [['theme', 'carmilla-theme', false],
    ['plugin', 'twentytwentyfour', true], ['co-install', 'carmilla-theme', true]]) {
    php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
      switch_theme('${theme}');
      ${active ? "if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(5);" :
        "deactivate_plugins('carmilla-bridge/carmilla-bridge.php');"}`);
    setFeatures(true);
    const response = await fetch(origin + '/wp-json/carmilla/v1/client-manifest', { signal: AbortSignal.timeout(20000) });
    assert.equal(response.status, 200);
    const manifest = await response.json();
    assert.equal(manifest.hostMode, host);
    const expected = features.filter(id => manifest.features[id] === true);

    const result = JSON.parse(php(`
      global $wpdb;
      $pack = 'qa-023a-${host}';
      $table = $wpdb->prefix . 'carmilla_seed_objects';
      $path = tempnam(sys_get_temp_dir(), 'qa-023a-');
      $chunks = [];
      foreach (['content.blog', 'commerce.core', 'commerce.physical'] as $index => $feature) {
        $id = $pack . '-' . $index;
        $chunks[] = ['id' => $id, 'pack_id' => $pack, 'feature' => $feature, 'schema' => 'wp_posts',
          'data' => [['seed_id' => $id, 'title' => 'Synthetic seed', 'type' => 'page', 'content' => 'Synthetic seed']]];
      }
      file_put_contents($path, wp_json_encode(['pack_id' => $pack, 'chunks' => $chunks]));
      $read = static function () use ($wpdb, $table, $pack) {
        return $wpdb->get_col($wpdb->prepare('SELECT feature FROM %i WHERE pack_id = %s ORDER BY id', $table, $pack));
      };
      try {
        $importer = new Carmilla\\Core\\Import\\Carmilla_Importer($path);
        $before = $read();
        $dry = $importer->process_import(true);
        $afterDry = $read();
        $first = $importer->process_import();
        $afterFirst = $read();
        $again = $importer->process_import();
        echo wp_json_encode(['before' => $before, 'dry' => $dry, 'afterDry' => $afterDry, 'first' => $first,
          'afterFirst' => $afterFirst, 'again' => $again, 'afterAgain' => $read()]);
      } finally {
        unlink($path);
      }
    `));
    rows.push({ host, expected, result, matches: JSON.stringify(expected) === JSON.stringify(result.afterFirst) });
  }
  console.log(JSON.stringify({ sku, versions, artifactSha256: {
    theme: hash('packed-theme.zip'), bridge: hash('packed-bridge.zip'),
  }, rows }, null, 2));
  if (rows.some(row => !row.matches)) process.exitCode = 1;
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
