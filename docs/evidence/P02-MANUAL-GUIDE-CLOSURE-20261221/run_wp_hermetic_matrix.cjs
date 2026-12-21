const { spawnSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const REPO_ROOT = path.resolve(__dirname, '../../..');
const WP_MOUNT = path.join(REPO_ROOT, 'wordpress', 'carmilla-bridge').replace(/\\/g, '/');
const CORE_MOUNT = path.join(REPO_ROOT, 'wordpress', 'packages', 'carmilla-core').replace(/\\/g, '/');
const OUT_PATH = path.join(__dirname, 'wp_hermetic_report.json');

const SMOKE_FILES = [
  'smoke.php',
  'smoke-legacy-migration.php',
  'smoke-manifest-security.php',
  'smoke-manifest.php',
  'smoke-messaging.php',
  'smoke-p07-seed-migration.php',
  'smoke-phase2.php',
  'smoke-phase3.php',
  'smoke-phase4.php',
  'smoke-phase5.php',
  'smoke-phase6.php',
  'smoke-phase7.php',
  'smoke-security.php',
  'smoke-web-request-policy.php'
];

const IMAGES = ['php:7.4-cli', 'php:8.1-cli', 'php:8.2-cli'];
const report = { date: new Date().toISOString(), suite: 'WordPress Hermetic Smokes (wordpress-integration.yml matrix)', results: {} };
let anyFail = false;

for (const img of IMAGES) {
  console.log(`\n=== Running 14 WordPress hermetic smokes on ${img} ===`);
  const entries = [];
  let passed = 0, failed = 0;
  for (const f of SMOKE_FILES) {
    const res = spawnSync('docker', [
      'run', '--rm',
      '-v', `${WP_MOUNT}:/wp/carmilla-bridge:ro`,
      '-v', `${CORE_MOUNT}:/wp/packages/carmilla-core:ro`,
      '-w', '/wp/carmilla-bridge',
      img,
      'php', `tests/${f}`
    ], { encoding: 'utf-8', maxBuffer: 10 * 1024 * 1024 });
    const ok = res.status === 0;
    if (ok) passed += 1; else { failed += 1; anyFail = true; }
    const out = ((res.stdout || '') + '\n' + (res.stderr || '')).trim();
    console.log(`  [${ok ? 'PASS' : 'FAIL'}] ${f} (exit ${res.status})`);
    if (!ok) console.log('   ', out.slice(0, 400));
    entries.push({ file: f, exitCode: res.status, passed: ok, outputTail: out.slice(-500) });
  }
  report.results[img] = { total: SMOKE_FILES.length, passed, failed, skipped: 0, entries };
}

fs.writeFileSync(OUT_PATH, JSON.stringify(report, null, 2), 'utf-8');
console.log(`\nSaved: ${OUT_PATH}`);
process.exit(anyFail ? 1 : 0);
