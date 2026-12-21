/**
 * Real Disposable MariaDB + PHP Migration, Rollback & Forward-Fix Drill
 * Task: P02-CORE-GATE-018
 *
 * Uses a BRAND-NEW ephemeral docker network + mariadb:10.6 (--rm) container
 * and wordpress:6.4-php8.1-apache PHP CLI (with mysqli built-in).
 * NEVER touches any existing/maintained container or database!
 *
 * Scenarios executed against the REAL CB_Web_Session_Migration class:
 *   A. Empty DB -> ensure_v1() => INSTALLED (3 InnoDB tables + version=1 marker)
 *   B. Seed synthetic session rows into families & tokens tables
 *   C. Idempotent re-run on populated DB -> ensure_v1() => CURRENT (all rows preserved)
 *   D. Simulate incompatible future schema (version=2 marker) -> run v1 ensure_v1()
 *      => FAIL-CLOSED exception, synthetic rows 100% preserved (no delete/drop/downgrade)
 *   E. Execute forward-fix recovery in same DB (preserve rows, align marker/schema)
 *      -> ensure_v1() => CURRENT, all synthetic rows intact & readable
 *   F. Verify real artifact SHA-256 checksums against recorded references
 *   G. Clean teardown of disposable container & network
 */

const { execSync } = require('child_process');
const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

const REPO_ROOT = path.resolve(__dirname, '../../..');
const NET = `carmilla-p02-drill-net-${Date.now()}`;
const DB_CTR = `carmilla-p02-drill-db-${Date.now()}`;
const DB_NAME = 'carmilla_drill';
const DB_USER = 'drill_user';
const DB_PASS = 'drill_pass_ephemeral_' + Math.floor(Math.random() * 1e6);
const ROOT_PASS = 'root_pass_ephemeral_' + Math.floor(Math.random() * 1e6);

function sh(cmd) {
  return execSync(cmd, { cwd: REPO_ROOT, encoding: 'utf-8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
}

function assert(cond, msg) {
  if (!cond) throw new Error(`[ASSERTION FAILED] ${msg}`);
  console.log(`[PASS] ${msg}`);
}

function hashFile(relOrAbs) {
  const full = path.isAbsolute(relOrAbs) ? relOrAbs : path.join(REPO_ROOT, relOrAbs);
  const buf = fs.readFileSync(full);
  return { size: buf.length, sha256: crypto.createHash('sha256').update(buf).digest('hex') };
}

function runPhp(phpCode) {
  const b64 = Buffer.from(phpCode, 'utf-8').toString('base64');
  const wpMount = path.join(REPO_ROOT, 'wordpress', 'carmilla-bridge', 'includes').replace(/\\/g, '/');
  return sh(
    `docker run --rm --network ${NET} -v "${wpMount}:/app/includes:ro" wordpress:6.4-php8.1-apache ` +
    `php -r "eval(base64_decode('${b64}'));"`
  );
}

const commonHeader = `
define('ABSPATH', '/app/');
require_once '/app/includes/class-cb-web-session-migration.php';
$db = mysqli_init();
if (!$db->real_connect('${DB_CTR}', '${DB_USER}', '${DB_PASS}', '${DB_NAME}', 3306)) {
    fwrite(STDERR, 'DB connect failed: ' . mysqli_connect_error() . "\\n");
    exit(2);
}
$mig = new CB_Web_Session_Migration($db, 'wp_');
`;

let exitCode = 0;
try {
  console.log('=== P02-CORE-GATE-018: REAL DISPOSABLE DB & ARTIFACT RECOVERY DRILL ===\n');

  // Step 1: Verify real artifact SHA-256 against recorded references
  console.log('--- Step 1: Artifact SHA-256 Verification Against Recorded References ---');
  const refs = [
    {
      label: 'PRE-Foundation (936674eb) APK',
      path: '.artifacts/wt-pre-foundation-936674eb/composeApp/build/outputs/apk/carmila/debug/composeApp-carmila-debug.apk',
      expectedSha: '7fe9d34dd8c69fed48b5944c096125f1ac6d5c394313885cbc3f423d5e3948e3'
    },
    {
      label: 'POST-Foundation (ae512a38) APK',
      path: 'androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk',
      expectedSha: 'fafaa94d9becbca968d7cc8b33f398ca5292dcbf3f5902a828ff3d0e813d11a2'
    },
    {
      label: 'Upgrade test v1 APK (N-1)',
      path: 'androidApp/build/outputs/apk/upgrade_test/androidApp-carmila-v1.apk',
      expectedPrefix: 'bc6a7eacd1d6'
    },
    {
      label: 'Upgrade test v2 APK (N)',
      path: 'androidApp/build/outputs/apk/upgrade_test/androidApp-carmila-v2.apk',
      expectedPrefix: '8c9ad543874c'
    }
  ];
  for (const ref of refs) {
    const { size, sha256 } = hashFile(ref.path);
    const ok = ref.expectedSha ? sha256 === ref.expectedSha : sha256.startsWith(ref.expectedPrefix);
    assert(ok, `${ref.label}: ${size} bytes, sha256=${sha256}`);
  }

  // Step 2: Boot brand-new ephemeral MariaDB 10.6
  console.log('\n--- Step 2: Start Ephemeral MariaDB 10.6 Container ---');
  sh(`docker network create ${NET}`);
  sh(
    `docker run -d --rm --name ${DB_CTR} --network ${NET} ` +
    `-e MARIADB_DATABASE=${DB_NAME} -e MARIADB_USER=${DB_USER} ` +
    `-e MARIADB_PASSWORD=${DB_PASS} -e MARIADB_ROOT_PASSWORD=${ROOT_PASS} ` +
    `mariadb:10.6`
  );
  let ready = false;
  for (let i = 0; i < 30; i++) {
    try {
      const out = sh(`docker exec ${DB_CTR} mariadb -u${DB_USER} -p${DB_PASS} -D${DB_NAME} -NBe "SELECT 1"`);
      if (out === '1') { ready = true; break; }
    } catch (_) {}
    execSync('powershell -Command "Start-Sleep -Seconds 2"');
  }
  assert(ready, `Ephemeral MariaDB container ${DB_CTR} became ready`);

  // Step 3: Scenario A — Empty DB -> ensure_v1() => INSTALLED
  console.log('\n--- Step 3: Initial Migration on Empty DB ---');
  const resA = runPhp(`${commonHeader}
    $before = $db->query('SHOW TABLES')->fetch_all();
    $status = $mig->ensure_v1();
    $after = $db->query('SHOW TABLES')->fetch_all();
    $marker = $db->query('SELECT id, version FROM wp_carmilla_web_schema')->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['before' => count($before), 'status' => $status, 'after' => count($after), 'marker' => $marker]);
  `);
  console.log('  Result A:', resA);
  const parsedA = JSON.parse(resA);
  assert(parsedA.before === 0 && parsedA.status === 'INSTALLED' && parsedA.after === 3,
    'Empty DB migrated cleanly: 0 -> 3 tables (status=INSTALLED)');
  assert(parsedA.marker.length === 1 && Number(parsedA.marker[0].version) === 1,
    'Schema marker initialized to version=1');

  // Step 4: Scenario B — Seed synthetic data rows using real CB_Web_Session_Store::create()
  console.log('\n--- Step 4: Seed Synthetic Session Rows (via CB_Web_Session_Store::create) ---');
  const resB = runPhp(`${commonHeader}
    $site = hash('sha256', 'https://drill.example.test:1');
    $secret = str_repeat('s', 40);
    $store = new CB_Web_Session_Store($db, 'wp_', $site, $secret, static function (int $uid) { return 'synthetic-pw-hash-' . $uid; });
    $created = $store->create(77, 'synthetic-pw-hash-77');
    if (!$created) { fwrite(STDERR, 'store->create failed'); exit(3); }
    $fCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_families')->fetch_row()[0];
    $tCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_tokens')->fetch_row()[0];
    echo json_encode(['family_id' => $created['family_id'], 'families' => $fCount, 'tokens' => $tCount]);
  `);
  console.log('  Result B:', resB);
  const parsedB = JSON.parse(resB);
  assert(parsedB.families === 1 && parsedB.tokens === 1, 'Seeded 1 synthetic family + 1 synthetic token row');

  // Step 5: Scenario C — Idempotent re-run on populated DB -> CURRENT
  console.log('\n--- Step 5: Idempotent Re-Run on Populated DB ---');
  const resC = runPhp(`${commonHeader}
    $status = $mig->ensure_v1();
    $fCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_families')->fetch_row()[0];
    $tCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_tokens')->fetch_row()[0];
    echo json_encode(['status' => $status, 'families' => $fCount, 'tokens' => $tCount]);
  `);
  console.log('  Result C:', resC);
  const parsedC = JSON.parse(resC);
  assert(parsedC.status === 'CURRENT' && parsedC.families === 1 && parsedC.tokens === 1,
    'Re-run returned CURRENT with zero data loss');

  // Step 6: Scenario D — Simulate incompatible future schema (version=2) -> fail-closed
  console.log('\n--- Step 6: Incompatible Upgraded Schema (v2) Rollback Guard Test ---');
  const resD = runPhp(`${commonHeader}
    $db->query('UPDATE wp_carmilla_web_schema SET version = 2 WHERE id = 1');
    $caught = false;
    $msg = '';
    try {
      $mig->ensure_v1();
    } catch (CB_Web_Session_Migration_Exception $e) {
      $caught = true;
      $msg = $e->getMessage();
    }
    $fCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_families')->fetch_row()[0];
    $tCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_tokens')->fetch_row()[0];
    $ver = (int) $db->query('SELECT version FROM wp_carmilla_web_schema WHERE id = 1')->fetch_row()[0];
    echo json_encode(['caught' => $caught, 'message' => $msg, 'families' => $fCount, 'tokens' => $tCount, 'versionAfter' => $ver]);
  `);
  console.log('  Result D:', resD);
  const parsedD = JSON.parse(resD);
  assert(parsedD.caught === true && parsedD.message.includes('preserve data'),
    'v1 migration failed closed on v2 schema with preserve-data message');
  assert(parsedD.versionAfter === 2, 'v1 migration did NOT blindly downgrade schema marker (still version=2)');
  assert(parsedD.families === 1 && parsedD.tokens === 1,
    'All synthetic rows preserved after incompatible rollback attempt');

  // Step 7: Scenario E — Forward-fix recovery in same disposable DB
  console.log('\n--- Step 7: Forward-Fix Recovery Verification in Same DB ---');
  const resE = runPhp(`${commonHeader}
    // Controlled forward-fix: restore compatible schema marker only after verifying rows intact
    $db->query('UPDATE wp_carmilla_web_schema SET version = 1 WHERE id = 1');
    $status = $mig->ensure_v1();
    $row = $db->query('SELECT family_id, user_id, revoked FROM wp_carmilla_web_families LIMIT 1')->fetch_assoc();
    $tCount = (int) $db->query('SELECT COUNT(*) FROM wp_carmilla_web_tokens')->fetch_row()[0];
    echo json_encode(['status' => $status, 'row' => $row, 'tokens' => $tCount]);
  `);
  console.log('  Result E:', resE);
  const parsedE = JSON.parse(resE);
  assert(parsedE.status === 'CURRENT', 'Forward-fix restored migration status to CURRENT');
  assert(parsedE.row && Number(parsedE.row.user_id) === 77 && Number(parsedE.row.revoked) === 0 && parsedE.tokens === 1,
    'Synthetic session data readable and 100% intact after forward-fix recovery');

  console.log('\n=====================================================');
  console.log('✅ REAL DISPOSABLE DB & ARTIFACT RECOVERY DRILL PASSED');
  console.log('=====================================================');
} catch (err) {
  console.error('\n[FAIL]', err.message || err);
  exitCode = 1;
} finally {
  console.log('\n--- Teardown: Removing Ephemeral Container & Network ---');
  try { sh(`docker rm -f ${DB_CTR}`); console.log(`  Removed container ${DB_CTR}`); } catch (_) {}
  try { sh(`docker network rm ${NET}`); console.log(`  Removed network ${NET}`); } catch (_) {}
  process.exit(exitCode);
}
