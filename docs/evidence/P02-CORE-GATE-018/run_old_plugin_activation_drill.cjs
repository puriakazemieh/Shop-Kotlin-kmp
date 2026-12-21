/**
 * Real Disposable WordPress Plugin Install, Activation & Live Product-Path Drill
 * Task: P02-CORE-GATE-018 / P02-T08
 *
 * Restores the recorded post-upgrade snapshot (`snapshot_post_upgrade_1.0.3.sql`),
 * packages the ACTUAL OLD Carmilla Bridge plugin from commit `f71a2aa2` (unmodified),
 * installs & activates it through standard WordPress (`wp plugin install` / `wp plugin activate`),
 * executes REAL plugin product paths (live Apache HTTP REST + authenticated WP Admin page +
 * WP-CLI `carmilla export-overlay` reading `wp_carmilla_seed_objects`), and verifies that
 * schema stays `1.0.3` with EXACT pre- and post-upgrade row IDs and values intact.
 *
 * Uses brand-new disposable Docker network, volumes, and containers.
 * Never touches maintained containers, databases, volumes, or physical devices.
 */

const { execSync } = require('child_process');
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

const REPO_ROOT = path.resolve(__dirname, '../../..');
const SNAP_PATH = path.join(__dirname, 'snapshots', 'snapshot_post_upgrade_1.0.3.sql');
const EXPECTED_SNAP_SHA = '74a97ad10e3f3b43b5f6d3583d3c7876edb8910f1f052dd6e0dde03af1c5b3c6';
const WP_CLI_HOST = path.join(REPO_ROOT, '.artifacts', 'p02-real-wp-qa-20261101', 'wp-cli.phar');
const WORK_DIR = path.join(REPO_ROOT, '.artifacts', 'p02-gate-018-activate');
const REPORT_PATH = path.join(__dirname, 'old_plugin_activation_report.json');

const TS = Date.now();
const NET = `carmilla-p02-act-net-${TS}`;
const DB_VOL = `carmilla-p02-act-dbvol-${TS}`;
const WP_VOL = `carmilla-p02-act-wpvol-${TS}`;
const DB_CTR = `carmilla-p02-act-db-${TS}`;
const WP_CTR = `carmilla-p02-act-wp-${TS}`;
const DB_NAME = 'carmilla_act_drill';
const DB_USER = 'act_user';
const DB_PASS = 'act_ephem_' + crypto.randomBytes(6).toString('hex');
const ROOT_PASS = 'root_ephem_' + crypto.randomBytes(6).toString('hex');
const ADMIN_USER = 'drilladmin';
const ADMIN_PASS = 'ActAdmin_' + crypto.randomBytes(6).toString('hex') + '!';
const ENC_KEY = crypto.randomBytes(16).toString('hex'); // 32 ASCII bytes, ephemeral only, NEVER logged

const OLD_COMMIT = 'f71a2aa2';

fs.rmSync(WORK_DIR, { recursive: true, force: true });
fs.mkdirSync(WORK_DIR, { recursive: true });

function sh(cmd, opts = {}) {
  return execSync(cmd, {
    cwd: REPO_ROOT,
    encoding: 'utf-8',
    stdio: ['ignore', 'pipe', 'pipe'],
    maxBuffer: 20 * 1024 * 1024,
    ...opts
  }).trim();
}

function shAllowFail(cmd, opts = {}) {
  try {
    const out = execSync(cmd, {
      cwd: REPO_ROOT,
      encoding: 'utf-8',
      stdio: ['ignore', 'pipe', 'pipe'],
      maxBuffer: 20 * 1024 * 1024,
      ...opts
    });
    return { exitCode: 0, stdout: out.trim(), stderr: '' };
  } catch (e) {
    return {
      exitCode: typeof e.status === 'number' ? e.status : 1,
      stdout: (e.stdout || '').toString().trim(),
      stderr: (e.stderr || '').toString().trim()
    };
  }
}

function assert(cond, msg) {
  if (!cond) throw new Error(`[ASSERTION FAILED] ${msg}`);
  console.log(`[PASS] ${msg}`);
}

function hashFile(fullPath) {
  const buf = fs.readFileSync(fullPath);
  return { size: buf.length, sha256: crypto.createHash('sha256').update(buf).digest('hex') };
}

function sqlJson(query) {
  // Use PHP inside WP container or mysql tab-separated output
  const raw = sh(`docker exec ${DB_CTR} mariadb -u${DB_USER} -p${DB_PASS} -D${DB_NAME} -B -e "${query.replace(/"/g, '\\"')}"`);
  if (!raw) return [];
  const lines = raw.split(/\r?\n/).filter(Boolean);
  if (lines.length < 2) return [];
  const headers = lines[0].split('\t');
  return lines.slice(1).map(line => {
    const vals = line.split('\t');
    const obj = {};
    headers.forEach((h, i) => { obj[h] = vals[i] === 'NULL' ? null : vals[i]; });
    return obj;
  });
}

function wpCli(args) {
  return shAllowFail(`docker exec ${WP_CTR} php /usr/local/bin/wp-cli.phar --allow-root --path=/var/www/html ${args}`);
}

function buildOldZip() {
  const extractDir = path.join(WORK_DIR, 'old-src');
  const tarPath = path.join(WORK_DIR, 'old.tar');
  const zipPath = path.join(WORK_DIR, `carmilla-bridge-${OLD_COMMIT}.zip`);
  fs.mkdirSync(extractDir, { recursive: true });
  sh(`git archive --format=tar -o "${tarPath}" ${OLD_COMMIT} wordpress/carmilla-bridge wordpress/packages/carmilla-core`);
  sh(`tar -xf "${tarPath}" -C "${extractDir}"`);
  const pluginDir = path.join(extractDir, 'wordpress', 'carmilla-bridge');
  const coreSrc = path.join(extractDir, 'wordpress', 'packages', 'carmilla-core');
  const coreDst = path.join(pluginDir, 'packages', 'carmilla-core');
  fs.mkdirSync(path.dirname(coreDst), { recursive: true });
  fs.cpSync(coreSrc, coreDst, { recursive: true });
  // Build POSIX forward-slash ZIP using PHP ZipArchive inside the disposable wordpress image
  const workMount = WORK_DIR.replace(/\\/g, '/');
  const phpZip = `
    $root = '/work/old-src/wordpress/carmilla-bridge';
    $zip = new ZipArchive();
    if ($zip->open('/work/carmilla-bridge-${OLD_COMMIT}.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { exit(2); }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
      if ($file->isDir()) continue;
      $rel = str_replace('\\\\', '/', substr($file->getPathname(), strlen($root) + 1));
      $zip->addFile($file->getPathname(), 'carmilla-bridge/' . $rel);
    }
    $zip->close();
  `;
  const b64 = Buffer.from(phpZip, 'utf-8').toString('base64');
  sh(`docker run --rm -v "${workMount}:/work" wordpress:6.4.3-php8.1-apache php -r "eval(base64_decode('${b64}'));"`);
  return { zipPath, pluginDir, ...hashFile(zipPath) };
}

function redact(str) {
  return String(str || '')
    .split(DB_PASS).join('[REDACTED_DB_PASS]')
    .split(ROOT_PASS).join('[REDACTED_ROOT_PASS]')
    .split(ADMIN_PASS).join('[REDACTED_ADMIN_PASS]')
    .split(ENC_KEY).join('[REDACTED_ENC_KEY]');
}

let exitCode = 0;
const report = {
  date: new Date().toISOString(),
  task: 'P02-CORE-GATE-018 / P02-T08',
  baseCommit: 'b7a89141',
  oldPluginCommit: OLD_COMMIT,
  environment: {
    network: NET,
    dbVolume: DB_VOL,
    wpVolume: WP_VOL,
    dbImage: 'mariadb:10.6',
    wpImage: 'wordpress:6.4.3-php8.1-apache'
  },
  snapshot: {},
  artifact: {},
  versions: {},
  before: {},
  installAndActivate: {},
  paths: {},
  after: {},
  criteria: {},
  result: 'PENDING'
};

try {
  console.log('=== P02-CORE-GATE-018 / P02-T08: REAL OLD PLUGIN INSTALL, ACTIVATION & PRODUCT-PATH DRILL ===\n');

  // 1. Verify snapshot & WP-CLI
  assert(fs.existsSync(SNAP_PATH), 'Post-upgrade snapshot exists');
  assert(fs.existsSync(WP_CLI_HOST), 'Local wp-cli.phar exists');
  const snapInfo = hashFile(SNAP_PATH);
  report.snapshot = { file: 'docs/evidence/P02-CORE-GATE-018/snapshots/snapshot_post_upgrade_1.0.3.sql', ...snapInfo, expectedSha256: EXPECTED_SNAP_SHA };
  assert(snapInfo.sha256 === EXPECTED_SNAP_SHA, `Snapshot SHA-256 matches recorded reference (${snapInfo.sha256})`);

  // 2. Build OLD Carmilla Bridge ZIP from f71a2aa2 (unmodified)
  console.log('\n--- Step 1: Package OLD Carmilla Bridge (f71a2aa2) ---');
  const oldPkg = buildOldZip();
  report.artifact = {
    commit: OLD_COMMIT,
    origin: `git archive ${OLD_COMMIT} (wordpress/carmilla-bridge + wordpress/packages/carmilla-core)`,
    zipName: path.basename(oldPkg.zipPath),
    size: oldPkg.size,
    sha256: oldPkg.sha256
  };
  console.log(`  OLD ZIP: ${oldPkg.zipPath} (${oldPkg.size} bytes, sha256=${oldPkg.sha256})`);

  // 3. Create disposable network, volumes, MariaDB, WordPress HTTP container
  console.log('\n--- Step 2: Create Disposable Network, Volumes, MariaDB & WordPress ---');
  sh(`docker network create ${NET}`);
  sh(`docker volume create ${DB_VOL}`);
  sh(`docker volume create ${WP_VOL}`);
  sh(
    `docker run -d --name ${DB_CTR} --network ${NET} -v ${DB_VOL}:/var/lib/mysql ` +
    `-e MARIADB_DATABASE=${DB_NAME} -e MARIADB_USER=${DB_USER} ` +
    `-e MARIADB_PASSWORD=${DB_PASS} -e MARIADB_ROOT_PASSWORD=${ROOT_PASS} mariadb:10.6`
  );
  let dbReady = false;
  for (let i = 0; i < 30; i++) {
    const r = shAllowFail(`docker exec ${DB_CTR} mariadb -u${DB_USER} -p${DB_PASS} -D${DB_NAME} -NBe "SELECT 1"`);
    if (r.exitCode === 0 && r.stdout === '1') { dbReady = true; break; }
    execSync('powershell -Command "Start-Sleep -Seconds 2"');
  }
  assert(dbReady, `Disposable MariaDB ready: ${DB_CTR}`);

  // Restore post-upgrade 1.0.3 snapshot into fresh DB
  execSync(`docker exec -i ${DB_CTR} mariadb -uroot -p${ROOT_PASS} ${DB_NAME}`, {
    input: fs.readFileSync(SNAP_PATH),
    stdio: ['pipe', 'pipe', 'pipe'],
    maxBuffer: 20 * 1024 * 1024
  });
  console.log('  Restored snapshot_post_upgrade_1.0.3.sql into fresh DB:', DB_NAME);

  // Start real WordPress 6.4.3 Apache HTTP server with isolated volume + wp-cli.phar + old zip
  const wpCliMount = WP_CLI_HOST.replace(/\\/g, '/');
  const zipMount = oldPkg.zipPath.replace(/\\/g, '/');
  sh(
    `docker run -d --name ${WP_CTR} --network ${NET} -v ${WP_VOL}:/var/www/html ` +
    `-v "${wpCliMount}:/usr/local/bin/wp-cli.phar:ro" ` +
    `-v "${zipMount}:/tmp/carmilla-bridge-old.zip:ro" ` +
    `-e WORDPRESS_DB_HOST=${DB_CTR}:3306 -e WORDPRESS_DB_NAME=${DB_NAME} ` +
    `-e WORDPRESS_DB_USER=${DB_USER} -e WORDPRESS_DB_PASSWORD=${DB_PASS} ` +
    `-e WORDPRESS_TABLE_PREFIX=wp_ wordpress:6.4.3-php8.1-apache`
  );
  // Wait for wp-config.php and Apache ready
  let wpReady = false;
  for (let i = 0; i < 30; i++) {
    const r = shAllowFail(`docker exec ${WP_CTR} sh -c "test -f /var/www/html/wp-config.php && curl -sS -o /dev/null -w '%{http_code}' http://127.0.0.1/"`);
    if (r.exitCode === 0 && /^(200|301|302)$/.test(r.stdout)) { wpReady = true; break; }
    execSync('powershell -Command "Start-Sleep -Seconds 2"');
  }
  assert(wpReady, `Disposable WordPress Apache HTTP ready: ${WP_CTR}`);

  // Update only disposable siteurl/home and reset ephemeral admin password for login test
  wpCli('option update home "http://127.0.0.1"');
  wpCli('option update siteurl "http://127.0.0.1"');
  const adminPwRes = wpCli(`user update ${ADMIN_USER} --user_pass="${ADMIN_PASS}"`);
  assert(adminPwRes.exitCode === 0, 'Updated disposable admin user password for HTTP login test');
  // Enable pretty permalinks via rewrite option (or use ?rest_route= fallback if Apache mod_rewrite needs .htaccess)
  wpCli('rewrite structure "/%postname%/" --hard');

  // Record versions & BEFORE DB state
  const wpVer = wpCli('core version').stdout;
  const phpVer = sh(`docker exec ${WP_CTR} php -r "echo PHP_VERSION;"`);
  const dbVer = sh(`docker exec ${DB_CTR} mariadb -u${DB_USER} -p${DB_PASS} -D${DB_NAME} -NBe "SELECT VERSION()"`);
  report.versions = { wordpress: wpVer, php: phpVer, mariadb: dbVer };

  const beforeSchema = sqlJson("SELECT option_value FROM wp_options WHERE option_name='carmilla_schema_version'")[0]?.option_value;
  const beforeRuns = sqlJson('SELECT * FROM wp_carmilla_seed_runs ORDER BY id');
  const beforeObjs = sqlJson('SELECT * FROM wp_carmilla_seed_objects ORDER BY id');
  const beforeSynth = sqlJson('SELECT * FROM wp_carmilla_synthetic_test ORDER BY id');
  report.before = {
    carmilla_schema_version: beforeSchema,
    wp_carmilla_seed_runs: beforeRuns,
    wp_carmilla_seed_objects: beforeObjs,
    wp_carmilla_synthetic_test: beforeSynth
  };
  console.log('  Versions:', JSON.stringify(report.versions));
  console.log('  BEFORE schema:', beforeSchema, '| runs:', beforeRuns.length, '| objects:', beforeObjs.length, '| synthetic:', beforeSynth.length);
  assert(beforeSchema === '1.0.3', 'BEFORE carmilla_schema_version is 1.0.3');

  // 4. Install & Activate OLD Carmilla Bridge (f71a2aa2) through standard WordPress CLI
  console.log('\n--- Step 3: Install & Activate OLD Carmilla Bridge (f71a2aa2) via wp-cli ---');
  const installRes = wpCli('plugin install /tmp/carmilla-bridge-old.zip');
  const activateRes = installRes.exitCode === 0 ? wpCli('plugin activate carmilla-bridge') : { exitCode: -1, stdout: '', stderr: 'Skipped due to install failure' };
  const listRes = wpCli('plugin list --format=json');
  let plugins = [];
  try { plugins = JSON.parse(listRes.stdout || '[]'); } catch (_) {}
  const cbPlugin = plugins.find(p => p.name === 'carmilla-bridge');

  report.installAndActivate = {
    install: { command: 'wp plugin install /tmp/carmilla-bridge-old.zip', exitCode: installRes.exitCode, stdout: redact(installRes.stdout), stderr: redact(installRes.stderr) },
    activate: { command: 'wp plugin activate carmilla-bridge', exitCode: activateRes.exitCode, stdout: redact(activateRes.stdout), stderr: redact(activateRes.stderr) },
    pluginListEntry: cbPlugin || null
  };
  console.log('  install exit:', installRes.exitCode, '|', installRes.stdout);
  console.log('  activate exit:', activateRes.exitCode, '|', activateRes.stdout);
  console.log('  plugin entry:', JSON.stringify(cbPlugin));

  assert(installRes.exitCode === 0, 'wp plugin install exited 0');
  assert(activateRes.exitCode === 0, 'wp plugin activate exited 0');
  assert(!!cbPlugin && cbPlugin.status === 'active' && cbPlugin.version === '1.0.0', 'carmilla-bridge is active at version 1.0.0');
  report.criteria.installAndActivate = 'PASS';

  // Check loaded plugin runtime classes & SchemaRunner version constant via base64 eval
  const introPhp = `echo json_encode(['loaded_kernel'=>class_exists('Carmilla_Kernel'),'loaded_boot'=>class_exists('CB_Standalone_Boot'),'schema_runner_ver'=>(new ReflectionClass('Carmilla\\\\Core\\\\Migration\\\\SchemaRunner'))->getConstant('CURRENT_SCHEMA_VERSION')]);`;
  const introB64 = Buffer.from(introPhp, 'utf-8').toString('base64');
  const activeCheck = wpCli(`eval "eval(base64_decode('${introB64}'));"`);
  report.installAndActivate.runtimeIntrospection = activeCheck.stdout;
  console.log('  runtime introspection:', activeCheck.stdout);

  // 5. Real Plugin Product Paths
  console.log('\n--- Step 4: Execute REAL Plugin Product Paths ---');

  // Path A: Public REST endpoint GET /wp-json/carmilla/v1/client-manifest
  const restRes = shAllowFail(`docker exec ${WP_CTR} curl -sS -i "http://127.0.0.1/index.php?rest_route=/carmilla/v1/client-manifest"`);
  const restStatusMatch = restRes.stdout.match(/HTTP\/[0-9.]+\s+(\d{3})/);
  const restStatus = restStatusMatch ? Number(restStatusMatch[1]) : 0;
  const restBodyRaw = restRes.stdout.split(/\r?\n\r?\n/).slice(-1)[0] || '';
  let restJson = null;
  try { restJson = JSON.parse(restBodyRaw); } catch (_) {}
  report.paths.pathA_restManifest = {
    route: 'GET /index.php?rest_route=/carmilla/v1/client-manifest',
    role: 'anonymous',
    expected: 'HTTP 200 with schemaVersion=1, backendProfile=WORDPRESS, features map',
    httpStatus: restStatus,
    body: restJson || restBodyRaw.slice(0, 500),
    pass: restStatus === 200 && restJson && restJson.schemaVersion === 1 && restJson.backendProfile === 'WORDPRESS'
  };
  console.log('  Path A REST manifest:', restStatus, restJson ? `schemaVersion=${restJson.schemaVersion}, backendProfile=${restJson.backendProfile}` : restBodyRaw.slice(0, 200));

  // Path B: Authenticated WP Admin page of plugin (`options-general.php?page=cb-feature-manifest` & `admin.php?page=carmilla-settings`)
  const loginRes = shAllowFail(
    `docker exec ${WP_CTR} sh -c "rm -f /tmp/wp.cookies /tmp/adm1.html /tmp/adm2.html && ` +
    `curl -sS -c /tmp/wp.cookies -d 'log=${ADMIN_USER}&pwd=${ADMIN_PASS}&wp-submit=Log+In&redirect_to=http://127.0.0.1/wp-admin/&testcookie=1' ` +
    `-b 'wordpress_test_cookie=WP%20Cookie%20check' -o /dev/null -w '%{http_code}' 'http://127.0.0.1/wp-login.php'"`
  );
  const adm1CodeRes = shAllowFail(
    `docker exec ${WP_CTR} curl -sS -L -b /tmp/wp.cookies -o /tmp/adm1.html -w "%{http_code}" "http://127.0.0.1/wp-admin/options-general.php?page=cb-feature-manifest"`
  );
  const adminManifestCode = Number((adm1CodeRes.stdout || '').trim()) || 0;
  const adminManifestHtml = shAllowFail(`docker exec ${WP_CTR} cat /tmp/adm1.html`).stdout || '';
  const adminManifestHasHeading = adminManifestHtml.includes('Carmilla Feature Manifest');
  const adm2CodeRes = shAllowFail(
    `docker exec ${WP_CTR} curl -sS -L -b /tmp/wp.cookies -o /tmp/adm2.html -w "%{http_code}" "http://127.0.0.1/wp-admin/admin.php?page=carmilla-settings"`
  );
  const adminSettingsCode = Number((adm2CodeRes.stdout || '').trim()) || 0;
  const adminSettingsHtml = shAllowFail(`docker exec ${WP_CTR} cat /tmp/adm2.html`).stdout || '';
  const adminSettingsHasHeading = adminSettingsHtml.includes('تنظیمات و قابلیت‌های Carmilla');

  report.paths.pathB_adminManifest = {
    route: 'GET /wp-admin/options-general.php?page=cb-feature-manifest',
    role: 'administrator (drilladmin)',
    loginHttpStatus: Number(loginRes.stdout) || 0,
    expected: 'HTTP 200 containing "Carmilla Feature Manifest" heading & feature checkboxes',
    httpStatus: adminManifestCode,
    hasHeading: adminManifestHasHeading,
    hasFormAction: adminManifestHtml.includes('cb_save_manifest_settings'),
    pass: adminManifestCode === 200 && adminManifestHasHeading && adminManifestHtml.includes('cb_save_manifest_settings')
  };
  report.paths.pathB2_adminSettings = {
    route: 'GET /wp-admin/admin.php?page=carmilla-settings',
    role: 'administrator (drilladmin)',
    expected: 'HTTP 200 containing "تنظیمات و قابلیت‌های Carmilla" table',
    httpStatus: adminSettingsCode,
    hasHeading: adminSettingsHasHeading,
    pass: adminSettingsCode === 200 && adminSettingsHasHeading
  };
  console.log('  Path B admin cb-feature-manifest:', adminManifestCode, 'heading=', adminManifestHasHeading);
  console.log('  Path B2 admin carmilla-settings:', adminSettingsCode, 'heading=', adminSettingsHasHeading);

  // Path C: Real plugin WP-CLI command reading `wp_carmilla_seed_objects` (`wp carmilla export-overlay`)
  const overlayRes = wpCli(`carmilla export-overlay --output=/tmp/carmilla-overlay-test --customer_uuid=drill-uuid-001 --encryption_key="${ENC_KEY}"`);
  report.paths.pathC_exportOverlay = {
    command: 'wp carmilla export-overlay --output=/tmp/carmilla-overlay-test --customer_uuid=drill-uuid-001 --encryption_key=[REDACTED]',
    role: 'WP-CLI administrator/operator',
    dependsOnTable: 'wp_carmilla_seed_objects (LEFT JOIN s.wp_entity_id, s.created_at)',
    expected: 'exit 0, encrypted overlay file created reading wp_carmilla_seed_objects without SQL error',
    exitCode: overlayRes.exitCode,
    stdout: redact(overlayRes.stdout),
    stderr: redact(overlayRes.stderr),
    pass: overlayRes.exitCode === 0 && overlayRes.stdout.includes('Encrypted')
  };
  console.log('  Path C export-overlay:', overlayRes.exitCode, '|', overlayRes.stdout, overlayRes.stderr);

  // 6. Verify AFTER schema and EXACT row IDs/values
  console.log('\n--- Step 5: Verify AFTER Schema & Exact Row Preservation ---');
  const afterSchema = sqlJson("SELECT option_value FROM wp_options WHERE option_name='carmilla_schema_version'")[0]?.option_value;
  const afterRuns = sqlJson('SELECT * FROM wp_carmilla_seed_runs ORDER BY id');
  const afterObjs = sqlJson('SELECT * FROM wp_carmilla_seed_objects ORDER BY id');
  const afterSynth = sqlJson('SELECT * FROM wp_carmilla_synthetic_test ORDER BY id');
  report.after = {
    carmilla_schema_version: afterSchema,
    wp_carmilla_seed_runs: afterRuns,
    wp_carmilla_seed_objects: afterObjs,
    wp_carmilla_synthetic_test: afterSynth
  };

  const schemaUnchanged = beforeSchema === '1.0.3' && afterSchema === '1.0.3';
  const runsExact = JSON.stringify(beforeRuns) === JSON.stringify(afterRuns);
  const objsExact = JSON.stringify(beforeObjs) === JSON.stringify(afterObjs);
  const synthExact = JSON.stringify(beforeSynth) === JSON.stringify(afterSynth);

  report.criteria.schemaStayed103 = schemaUnchanged ? 'PASS' : 'FAIL';
  report.criteria.seedRunsExactPreserved = runsExact ? 'PASS' : 'FAIL';
  report.criteria.seedObjectsExactPreserved = objsExact ? 'PASS' : 'FAIL';
  report.criteria.syntheticTestExactPreserved = synthExact ? 'PASS' : 'FAIL';
  report.criteria.pathA_restManifest = report.paths.pathA_restManifest.pass ? 'PASS' : 'FAIL';
  report.criteria.pathB_adminManifest = report.paths.pathB_adminManifest.pass ? 'PASS' : 'FAIL';
  report.criteria.pathB2_adminSettings = report.paths.pathB2_adminSettings.pass ? 'PASS' : 'FAIL';
  report.criteria.pathC_exportOverlay = report.paths.pathC_exportOverlay.pass ? 'PASS' : 'FAIL';

  console.log('  AFTER schema:', afterSchema, '| unchanged:', schemaUnchanged);
  console.log('  exact match — runs:', runsExact, '| objects:', objsExact, '| synthetic:', synthExact);

  const allPass =
    report.criteria.installAndActivate === 'PASS' &&
    report.criteria.schemaStayed103 === 'PASS' &&
    report.criteria.seedRunsExactPreserved === 'PASS' &&
    report.criteria.seedObjectsExactPreserved === 'PASS' &&
    report.criteria.syntheticTestExactPreserved === 'PASS' &&
    report.criteria.pathA_restManifest === 'PASS' &&
    report.criteria.pathB_adminManifest === 'PASS' &&
    report.criteria.pathC_exportOverlay === 'PASS';

  report.result = allPass ? 'PASS' : 'FAIL';
  if (!allPass) {
    exitCode = 1;
    console.log('\n[RESULT] FAIL — One or more criteria failed! See old_plugin_activation_report.json');
  } else {
    console.log('\n================================================================');
    console.log('OLD PLUGIN ACTIVATION & LIVE PRODUCT-PATH DRILL PASSED (EXIT 0)');
    console.log('================================================================');
  }
} catch (err) {
  console.error('\n[ERROR]', redact(err.message || err));
  report.result = 'FAIL';
  report.error = redact(err.message || String(err));
  exitCode = 1;
} finally {
  fs.writeFileSync(REPORT_PATH, JSON.stringify(report, null, 2), 'utf-8');
  console.log('\n--- Teardown: Removing ONLY This Drill Disposable Resources ---');
  for (const cmd of [
    `docker rm -f ${WP_CTR}`,
    `docker rm -f ${DB_CTR}`,
    `docker network rm ${NET}`,
    `docker volume rm ${WP_VOL}`,
    `docker volume rm ${DB_VOL}`
  ]) {
    try { sh(cmd); console.log(`  Removed via: ${cmd}`); } catch (_) {}
  }
  process.exit(exitCode);
}
