const assert = require('node:assert/strict');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const baseline = process.argv.includes('--baseline');
const migration = '1.0.5_enforce_seed_identity';

const insertFunction = `
  function insert_seed_fixture($pack, $type, $entity, $id) {
    global $wpdb;
    return $wpdb->insert($wpdb->prefix . 'carmilla_seed_objects', [
      'pack_id' => $pack, 'feature' => 'content.core', 'wp_entity_type' => $type,
      'wp_entity_id' => $id, 'seed_entity_id' => $entity,
    ]);
  }`;

const status = php => JSON.parse(php(`global $wpdb;
  $table = $wpdb->prefix . 'carmilla_seed_objects';
  $keys = $wpdb->get_results($wpdb->prepare('SHOW INDEX FROM %i WHERE Key_name = %s', $table, 'seed_identity'), ARRAY_A);
  echo wp_json_encode([
    'version' => get_option('carmilla_schema_version'),
    'checkpoint' => isset(get_option('carmilla_schema_checkpoints', [])['${migration}']),
    'identity' => array_column($keys, 'Column_name'),
    'unique' => array_map('intval', array_column($keys, 'Non_unique')),
    'rows' => $wpdb->get_col($wpdb->prepare('SELECT wp_entity_id FROM %i ORDER BY id', $table)),
  ]);`));

withWordPressFixture(async ({ php, origin, versions }) => {
  async function request(host) {
    const response = await fetch(origin + '/wp-json/carmilla/v1/client-manifest', { signal: AbortSignal.timeout(20000) });
    assert.equal(response.status, 200);
    assert.equal((await response.json()).hostMode, host);
  }

  php("switch_theme('carmilla-theme');");
  await request('theme');
  const fresh = status(php);
  const writes = JSON.parse(php(`${insertFunction}
    global $wpdb;
    $wpdb->suppress_errors();
    echo wp_json_encode([
      'initial' => insert_seed_fixture('pack-a', 'post', 'seed-a', 1) === 1,
      'sameIdentityRejected' => insert_seed_fixture('pack-a', 'post', 'seed-a', 2) === false,
      'differentPack' => insert_seed_fixture('pack-b', 'post', 'seed-a', 3) === 1,
      'differentType' => insert_seed_fixture('pack-a', 'attachment', 'seed-a', 4) === 1,
      'differentEntity' => insert_seed_fixture('pack-a', 'post', 'seed-b', 5) === 1,
    ]);`));
  const report = { versions, fresh, writes };
  if (baseline) {
    console.log(JSON.stringify(report, null, 2));
    if (!writes.sameIdentityRejected) process.exitCode = 1;
    return;
  }

  assert.equal(fresh.version, '1.0.5');
  assert.equal(fresh.checkpoint, true);
  assert.deepEqual(fresh.identity, ['pack_id', 'wp_entity_type', 'seed_entity_id']);
  assert.deepEqual(fresh.unique, [0, 0, 0]);
  assert(Object.values(writes).every(Boolean));

  php(`${insertFunction} global $wpdb;
    if ($wpdb->query($wpdb->prepare('ALTER TABLE %i DROP INDEX seed_identity', $wpdb->prefix . 'carmilla_seed_objects')) === false) exit(2);
    if (insert_seed_fixture('pack-a', 'post', 'seed-a', 2) !== 1) exit(3);
    update_option('carmilla_schema_version', '1.0.4');
    $steps = get_option('carmilla_schema_checkpoints', []);
    unset($steps['${migration}']);
    update_option('carmilla_schema_checkpoints', $steps);`);
  const before = status(php);
  await request('theme');
  const blocked = status(php);
  assert.deepEqual(blocked, before);
  assert.equal(blocked.version, '1.0.4');
  assert.equal(blocked.checkpoint, false);
  assert.equal(blocked.rows.length, 5);

  // Resolve the conflict by deleting only the deliberately duplicated synthetic row.
  php(`global $wpdb;
    if ($wpdb->delete($wpdb->prefix . 'carmilla_seed_objects', ['wp_entity_id' => 2]) !== 1) exit(4);`);
  await request('theme');
  const recovered = status(php);
  assert.deepEqual(recovered, { ...fresh, rows: before.rows.filter(row => Number(row) !== 2) });

  php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(5);`);
  await request('co-install');
  assert.deepEqual(status(php), recovered);
  php("switch_theme('twentytwentyfour');");
  await request('plugin');
  assert.deepEqual(status(php), recovered);
  console.log(JSON.stringify({ ...report, upgrade: { before, blocked, recovered },
    unchangedAcrossHostSwitches: ['co-install', 'plugin'] }, null, 2));
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
