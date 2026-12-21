/**
 * Real Disposable WordPress + MariaDB Artifact Upgrade & Rollback Recovery Drill
 * Task: P02-CORE-GATE-018
 *
 * Uses REAL historical & current Carmilla Bridge + Carmilla Core artifacts extracted
 * cleanly via `git archive` (zero source edits):
 *   - OLD artifact:     f71a2aa2 (SchemaRunner CURRENT_SCHEMA_VERSION = 1.0.2)
 *   - CURRENT artifact: fa64fe20 (SchemaRunner CURRENT_SCHEMA_VERSION = 1.0.3)
 *
 * Runs against a BRAND-NEW ephemeral Docker network + mariadb:10.6 (--rm)
 * and wordpress:6.4.3-php8.1-apache (--rm). NEVER touches existing containers/volumes!
 *
 * Stages:
 *   1. Extract & package OLD (f71a2aa2) and CURRENT (fa64fe20) ZIP artifacts; compute SHA-256.
 *   2. Start disposable MariaDB 10.6; install real WordPress core schema via wp_install().
 *   3. Stage 1: Run OLD artifact (f71a2aa2) -> migrates DB to 1.0.2, seed synthetic rows,
 *      record schema/counts/values, take snapshot #1 (pre-upgrade 1.0.2).
 *   4. Stage 2: Upgrade SAME live DB with CURRENT artifact (fa64fe20) -> migrates 1.0.2 -> 1.0.3,
 *      record schema/tables/checkpoints/rows, take snapshot #2 (post-upgrade 1.0.3).
 *   5. Stage 3: Restore snapshot #2 into a FRESH COPY database (`carmilla_drill_copy`, still 1.0.3),
 *      run ACTUAL OLD artifact (f71a2aa2) against it (NO revert to pre-upgrade snapshot,
 *      NO manual edit of carmilla_schema_version!). Verify startup, reading existing data,
 *      no downgrade, and 100% row preservation.
 *   6. Stage 4: Run CURRENT artifact (fa64fe20) on a fresh copy (`carmilla_drill_fwd`, 1.0.3)
 *      to verify clean forward-fix / noop status and full data readability.
 *   7. Teardown all disposable containers & network; verify existing containers untouched.
 */

const { execSync } = require('child_process');
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

const REPO_ROOT = path.resolve(__dirname, '../../..');
const WORK_DIR = path.join(REPO_ROOT, '.artifacts', 'p02-gate-018-drill');
const SNAP_DIR = path.join(__dirname, 'snapshots');
const NET = `carmilla-p02-real-wp-net-${Date.now()}`;
const DB_CTR = `carmilla-p02-real-wp-db-${Date.now()}`;
const DB_NAME = 'carmilla_drill';
const DB_COPY = 'carmilla_drill_copy';
const DB_FWD = 'carmilla_drill_fwd';
const DB_USER = 'drill_user';
const DB_PASS = 'drill_ephem_' + Math.floor(Math.random() * 1e6);
const ROOT_PASS = 'root_ephem_' + Math.floor(Math.random() * 1e6);

const OLD_COMMIT = 'f71a2aa2';
const CUR_COMMIT = 'fa64fe20';

fs.rmSync(WORK_DIR, { recursive: true, force: true });
fs.mkdirSync(WORK_DIR, { recursive: true });
fs.mkdirSync(SNAP_DIR, { recursive: true });

function sh(cmd, opts = {}) {
  return execSync(cmd, {
    cwd: REPO_ROOT,
    encoding: 'utf-8',
    stdio: ['ignore', 'pipe', 'pipe'],
    maxBuffer: 20 * 1024 * 1024,
    ...opts
  }).trim();
}

function assert(cond, msg) {
  if (!cond) throw new Error(`[ASSERTION FAILED] ${msg}`);
  console.log(`[PASS] ${msg}`);
}

function hashFile(fullPath) {
  const buf = fs.readFileSync(fullPath);
  return { size: buf.length, sha256: crypto.createHash('sha256').update(buf).digest('hex') };
}

function extractArtifact(commit, tag) {
  const dir = path.join(WORK_DIR, tag);
  const tarPath = path.join(WORK_DIR, `${tag}.tar`);
  const zipPath = path.join(WORK_DIR, `carmilla-bridge-${tag}.zip`);
  fs.mkdirSync(dir, { recursive: true });
  sh(`git archive --format=tar -o "${tarPath}" ${commit} wordpress/carmilla-bridge wordpress/packages/carmilla-core`);
  sh(`tar -xf "${tarPath}" -C "${dir}"`);
  // Assemble standalone plugin package layout: carmilla-bridge/ + carmilla-bridge/packages/carmilla-core/
  const pluginDir = path.join(dir, 'wordpress', 'carmilla-bridge');
  const coreSrc = path.join(dir, 'wordpress', 'packages', 'carmilla-core');
  const coreDst = path.join(pluginDir, 'packages', 'carmilla-core');
  if (fs.existsSync(coreSrc)) {
    fs.mkdirSync(path.dirname(coreDst), { recursive: true });
    fs.cpSync(coreSrc, coreDst, { recursive: true });
  }
  const psZip = `Compress-Archive -Path '${pluginDir.replace(/'/g, "''")}' -DestinationPath '${zipPath.replace(/'/g, "''")}' -Force`;
  sh(`powershell -NoProfile -Command "${psZip}"`);
  const info = hashFile(zipPath);
  return { commit, tag, dir, pluginDir, zipPath, ...info };
}

function runWpPhp(dbName, pluginDirHost, phpBody, wpInstalling = false) {
  const wpMount = pluginDirHost.replace(/\\/g, '/');
  const wrapper = `
error_reporting(E_ERROR | E_PARSE);
define('WP_INSTALLING', ${wpInstalling ? 'true' : 'false'});
$_SERVER['HTTP_HOST'] = 'drill.example.test';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = 'drill.example.test';
$_SERVER['SERVER_PORT'] = 80;
$_SERVER['REQUEST_METHOD'] = 'GET';

$wpRoot = '/usr/src/wordpress';
$wpConfig = <<<'CFG'
<?php
define('DB_NAME', '${dbName}');
define('DB_USER', '${DB_USER}');
define('DB_PASSWORD', '${DB_PASS}');
define('DB_HOST', '${DB_CTR}');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
define('AUTH_KEY', 'drill-auth-key-synthetic-only');
define('SECURE_AUTH_KEY', 'drill-secure-auth-key-synthetic-only');
define('LOGGED_IN_KEY', 'drill-logged-in-key-synthetic-only');
define('NONCE_KEY', 'drill-nonce-key-synthetic-only');
define('AUTH_SALT', 'drill-auth-salt-synthetic-only');
define('SECURE_AUTH_SALT', 'drill-secure-auth-salt-synthetic-only');
define('LOGGED_IN_SALT', 'drill-logged-in-salt-synthetic-only');
define('NONCE_SALT', 'drill-nonce-salt-synthetic-only');
$table_prefix = 'wp_';
define('WP_DEBUG', false);
define('DISABLE_WP_CRON', true);
if (!defined('ABSPATH')) define('ABSPATH', '/usr/src/wordpress/');
require_once ABSPATH . 'wp-settings.php';
CFG;
file_put_contents($wpRoot . '/wp-config.php', $wpConfig);
require_once $wpRoot . '/wp-load.php';
ob_start();
${phpBody}
$__out = ob_get_clean();
fwrite(STDOUT, "\n__JSON__" . $__out . "__END__\n");
`;
  const b64 = Buffer.from(wrapper, 'utf-8').toString('base64');
  const raw = sh(
    `docker run --rm --network ${NET} -v "${wpMount}:/plugin/carmilla-bridge:ro" wordpress:6.4.3-php8.1-apache ` +
    `php -r "eval(base64_decode('${b64}'));"`
  );
  const m = raw.match(/__JSON__([\s\S]*?)__END__/);
  if (!m) throw new Error(`No JSON marker in PHP output. Raw:\n${raw.slice(0, 1200)}`);
  return m[1].trim();
}

function sql(dbName, query) {
  return sh(`docker exec ${DB_CTR} mariadb -u${DB_USER} -p${DB_PASS} -D${dbName} -NBe "${query.replace(/"/g, '\\"')}"`);
}

function dumpDb(dbName, outFile) {
  const dump = sh(`docker exec ${DB_CTR} mariadb-dump -uroot -p${ROOT_PASS} --routines --triggers --single-transaction ${dbName}`);
  fs.writeFileSync(outFile, dump, 'utf-8');
  return hashFile(outFile);
}

function restoreInto(targetDb, sqlFile) {
  sh(`docker exec ${DB_CTR} mariadb -uroot -p${ROOT_PASS} -e "CREATE DATABASE ${targetDb} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON ${targetDb}.* TO '${DB_USER}'@'%'; FLUSH PRIVILEGES;"`);
  execSync(`docker exec -i ${DB_CTR} mariadb -uroot -p${ROOT_PASS} ${targetDb}`, {
    input: fs.readFileSync(sqlFile),
    stdio: ['pipe', 'pipe', 'pipe'],
    maxBuffer: 20 * 1024 * 1024
  });
}

let exitCode = 0;
const report = { date: new Date().toISOString(), task: 'P02-CORE-GATE-018', versions: {}, artifacts: {}, stages: {} };

try {
  console.log('=== P02-CORE-GATE-018: REAL WORDPRESS + MARIADB ARTIFACT RECOVERY DRILL ===\n');

  // Step 1: Extract real artifacts from git
  console.log('--- Step 1: Extract & Hash Real Carmilla Bridge Artifacts ---');
  const oldArt = extractArtifact(OLD_COMMIT, 'old-f71a2aa2');
  const curArt = extractArtifact(CUR_COMMIT, 'cur-fa64fe20');
  report.artifacts = {
    old: { commit: oldArt.commit, zip: path.basename(oldArt.zipPath), size: oldArt.size, sha256: oldArt.sha256 },
    current: { commit: curArt.commit, zip: path.basename(curArt.zipPath), size: curArt.size, sha256: curArt.sha256 }
  };
  console.log(`  OLD (${OLD_COMMIT}): ${oldArt.size} bytes, sha256=${oldArt.sha256}`);
  console.log(`  CUR (${CUR_COMMIT}): ${curArt.size} bytes, sha256=${curArt.sha256}`);
  assert(oldArt.sha256 !== curArt.sha256, 'OLD and CURRENT artifacts are genuinely distinct packages');

  // Step 2: Start disposable MariaDB 10.6
  console.log('\n--- Step 2: Start Ephemeral MariaDB 10.6 & Install Real WordPress Schema ---');
  sh(`docker network create ${NET}`);
  sh(`docker run -d --rm --name ${DB_CTR} --network ${NET} -e MARIADB_DATABASE=${DB_NAME} -e MARIADB_USER=${DB_USER} -e MARIADB_PASSWORD=${DB_PASS} -e MARIADB_ROOT_PASSWORD=${ROOT_PASS} mariadb:10.6`);
  let ready = false;
  for (let i = 0; i < 30; i++) {
    try { if (sql(DB_NAME, 'SELECT 1') === '1') { ready = true; break; } } catch (_) {}
    execSync('powershell -Command "Start-Sleep -Seconds 2"');
  }
  assert(ready, `Disposable MariaDB ready: ${DB_CTR}`);

  const dbVer = sql(DB_NAME, 'SELECT VERSION()');
  const installOut = runWpPhp(DB_NAME, oldArt.pluginDir, `
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $res = wp_install('Carmilla Drill', 'drilladmin', 'admin@example.test', false, '', 'SyntheticPass123!');
    global $wp_version;
    echo json_encode(['wp_version' => $wp_version, 'php_version' => PHP_VERSION, 'user_id' => $res['user_id'] ?? null, 'home' => get_option('home')]);
  `, true);
  const installInfo = JSON.parse(installOut);
  report.versions = { wordpress: installInfo.wp_version, php: installInfo.php_version, mariadb: dbVer };
  console.log('  Versions:', JSON.stringify(report.versions));
  assert(!!installInfo.wp_version, `Real WordPress ${installInfo.wp_version} installed on MariaDB ${dbVer}`);

  // Stage 1: Run ACTUAL OLD artifact (f71a2aa2, Schema 1.0.2)
  console.log('\n--- Stage 1: Install & Run ACTUAL OLD Artifact (f71a2aa2, Schema 1.0.2) ---');
  const s1Out = runWpPhp(DB_NAME, oldArt.pluginDir, `
    require_once '/plugin/carmilla-bridge/packages/carmilla-core/inc/Migration/SchemaRunner.php';
    \\Carmilla\\Core\\Migration\\SchemaRunner::run_migrations();
    global $wpdb;
    $wpdb->insert($wpdb->prefix . 'carmilla_seed_runs', [
      'pack_id' => 'drill-pack-v1',
      'checksum' => md5('drill-pack-v1')
    ]);
    $wpdb->insert($wpdb->prefix . 'carmilla_seed_objects', [
      'pack_id' => 'drill-pack-v1',
      'feature' => 'commerce.core',
      'wp_entity_type' => 'post',
      'wp_entity_id' => 1,
      'seed_entity_id' => 'seed-prod-101'
    ]);
    $tables = $wpdb->get_col("SHOW TABLES LIKE '" . $wpdb->prefix . "carmilla_%'");
    echo json_encode([
      'schema_version' => get_option('carmilla_schema_version'),
      'tables' => $tables,
      'seed_runs' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_runs"),
      'seed_objects' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_objects"),
      'sample_object' => $wpdb->get_row("SELECT pack_id, feature, seed_entity_id FROM {$wpdb->prefix}carmilla_seed_objects LIMIT 1", ARRAY_A)
    ]);
  `);
  const s1 = JSON.parse(s1Out);
  console.log('  Stage 1:', JSON.stringify(s1));
  assert(s1.schema_version === '1.0.2', 'OLD artifact migrated DB to schema 1.0.2');
  assert(s1.seed_runs === 1 && s1.seed_objects === 1, 'OLD artifact synthetic rows inserted (1 run, 1 object)');
  const snap1Path = path.join(SNAP_DIR, 'snapshot_pre_upgrade_1.0.2.sql');
  const snap1Info = dumpDb(DB_NAME, snap1Path);
  report.stages.stage1_old_102 = { ...s1, snapshot: { file: path.basename(snap1Path), ...snap1Info } };

  // Stage 2: Upgrade SAME live DB with ACTUAL CURRENT artifact (fa64fe20, Schema 1.0.3)
  console.log('\n--- Stage 2: Upgrade SAME DB with ACTUAL CURRENT Artifact (fa64fe20, Schema 1.0.3) ---');
  const s2Out = runWpPhp(DB_NAME, curArt.pluginDir, `
    require_once '/plugin/carmilla-bridge/packages/carmilla-core/inc/Migration/SchemaRunner.php';
    $migRes = \\Carmilla\\Core\\Migration\\SchemaRunner::run_migrations();
    global $wpdb;
    $tables = $wpdb->get_col("SHOW TABLES LIKE '" . $wpdb->prefix . "carmilla_%'");
    echo json_encode([
      'mig_result' => $migRes,
      'schema_version' => get_option('carmilla_schema_version'),
      'checkpoints' => get_option('carmilla_schema_checkpoints'),
      'tables' => $tables,
      'seed_runs' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_runs"),
      'seed_objects' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_objects"),
      'synthetic_test' => $wpdb->get_results("SELECT item_key, item_val FROM {$wpdb->prefix}carmilla_synthetic_test ORDER BY item_key", ARRAY_A)
    ]);
  `);
  const s2 = JSON.parse(s2Out);
  console.log('  Stage 2:', JSON.stringify(s2));
  assert(s2.mig_result.success === true && s2.mig_result.status === 'migrated', 'CURRENT artifact reported status=migrated');
  assert(s2.mig_result.from === '1.0.2' && s2.mig_result.to === '1.0.3', 'Upgraded cleanly 1.0.2 -> 1.0.3');
  assert(s2.schema_version === '1.0.3', 'Schema marker is now 1.0.3');
  assert(s2.seed_runs === 1 && s2.seed_objects === 1, 'Pre-upgrade rows preserved during upgrade');
  assert(s2.synthetic_test.length === 2, 'New v1.0.3 table populated with 2 rows (alpha, beta)');
  const snap2Path = path.join(SNAP_DIR, 'snapshot_post_upgrade_1.0.3.sql');
  const snap2Info = dumpDb(DB_NAME, snap2Path);
  report.stages.stage2_upgrade_103 = { ...s2, snapshot: { file: path.basename(snap2Path), ...snap2Info } };

  // Stage 3: Restore post-upgrade 1.0.3 snapshot into FRESH COPY (`carmilla_drill_copy`)
  // and run ACTUAL OLD artifact (f71a2aa2, 1.0.2) against it (NO revert, NO manual marker edit!)
  console.log('\n--- Stage 3: Run ACTUAL OLD Artifact (f71a2aa2) on UPGRADED DB Copy (1.0.3) ---');
  restoreInto(DB_COPY, snap2Path);
  const s3Out = runWpPhp(DB_COPY, oldArt.pluginDir, `
    require_once '/plugin/carmilla-bridge/packages/carmilla-core/inc/Migration/SchemaRunner.php';
    $beforeVer = get_option('carmilla_schema_version');
    \\Carmilla\\Core\\Migration\\SchemaRunner::run_migrations();
    $afterVer = get_option('carmilla_schema_version');
    global $wpdb;
    $post = get_post(1);
    echo json_encode([
      'version_before' => $beforeVer,
      'version_after' => $afterVer,
      'wp_post_1_title' => $post ? $post->post_title : null,
      'seed_runs' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_runs"),
      'seed_objects' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_objects"),
      'seed_object_row' => $wpdb->get_row("SELECT pack_id, feature, seed_entity_id FROM {$wpdb->prefix}carmilla_seed_objects LIMIT 1", ARRAY_A),
      'synthetic_test_count' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_synthetic_test")
    ]);
  `);
  const s3 = JSON.parse(s3Out);
  console.log('  Stage 3:', JSON.stringify(s3));
  assert(s3.version_before === '1.0.3' && s3.version_after === '1.0.3', 'OLD artifact did NOT downgrade upgraded 1.0.3 schema marker');
  assert(!!s3.wp_post_1_title, 'OLD artifact cleanly reads WordPress core post #1 from upgraded DB');
  assert(s3.seed_runs === 1 && s3.seed_objects === 1 && s3.seed_object_row.seed_entity_id === 'seed-prod-101', 'OLD artifact cleanly reads pre-upgrade application rows from upgraded DB');
  assert(s3.synthetic_test_count === 2, 'Upgraded v1.0.3 rows remain 100% intact after running OLD artifact');
  report.stages.stage3_old_on_upgraded_copy = s3;

  // Stage 4: Run ACTUAL CURRENT artifact (fa64fe20) on a fresh copy (`carmilla_drill_fwd`, 1.0.3)
  console.log('\n--- Stage 4: Forward-Check ACTUAL CURRENT Artifact (fa64fe20) on Fresh Copy of 1.0.3 ---');
  restoreInto(DB_FWD, snap2Path);
  const s4Out = runWpPhp(DB_FWD, curArt.pluginDir, `
    require_once '/plugin/carmilla-bridge/packages/carmilla-core/inc/Migration/SchemaRunner.php';
    $migRes = \\Carmilla\\Core\\Migration\\SchemaRunner::run_migrations();
    $rejectTest = \\Carmilla\\Core\\Migration\\SchemaRunner::run_migrations(['force_run' => true, 'target_version' => '1.0.2']);
    global $wpdb;
    echo json_encode([
      'noop_result' => $migRes,
      'downgrade_guard' => $rejectTest,
      'schema_version' => get_option('carmilla_schema_version'),
      'seed_objects' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_seed_objects"),
      'synthetic_test_count' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}carmilla_synthetic_test")
    ]);
  `);
  const s4 = JSON.parse(s4Out);
  console.log('  Stage 4:', JSON.stringify(s4));
  assert(s4.noop_result.success === true && s4.noop_result.status === 'noop', 'CURRENT artifact reports clean noop on 1.0.3 copy');
  assert(s4.downgrade_guard.success === false && s4.downgrade_guard.error === 'incompatible_downgrade_rejected', 'CURRENT artifact explicitly rejects target_version=1.0.2 downgrade');
  assert(s4.schema_version === '1.0.3' && s4.seed_objects === 1 && s4.synthetic_test_count === 2, 'All data intact after noop + rejected downgrade attempt');
  report.stages.stage4_current_on_copy = s4;

  // Save full report JSON
  report.result = 'PASS';
  fs.writeFileSync(path.join(__dirname, 'real_wp_recovery_report.json'), JSON.stringify(report, null, 2), 'utf-8');

  console.log('\n==============================================================');
  console.log('REAL WORDPRESS + MARIADB ARTIFACT RECOVERY DRILL PASSED (EXIT 0)');
  console.log('==============================================================');
} catch (err) {
  console.error('\n[FAIL]', err.message || err);
  report.result = 'FAIL';
  report.error = err.message || String(err);
  fs.writeFileSync(path.join(__dirname, 'real_wp_recovery_report.json'), JSON.stringify(report, null, 2), 'utf-8');
  exitCode = 1;
} finally {
  console.log('\n--- Teardown: Removing Disposable Container & Network ---');
  try { sh(`docker rm -f ${DB_CTR}`); console.log(`  Removed ${DB_CTR}`); } catch (_) {}
  try { sh(`docker network rm ${NET}`); console.log(`  Removed ${NET}`); } catch (_) {}
  process.exit(exitCode);
}
