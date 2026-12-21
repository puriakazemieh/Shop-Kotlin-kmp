const fs = require('fs');
const path = require('path');

const ROOTS = ['composeApp', 'androidApp'];
for (const group of ['core', 'feature']) {
  if (fs.existsSync(group)) {
    for (const e of fs.readdirSync(group, { withFileTypes: true })) {
      if (e.isDirectory()) ROOTS.push(path.join(group, e.name));
    }
  }
}

const rows = [];
function walkTestResults(d, mod) {
  if (!fs.existsSync(d)) return;
  for (const e of fs.readdirSync(d, { withFileTypes: true })) {
    const p = path.join(d, e.name);
    if (e.isDirectory()) walkTestResults(p, mod);
    else if (e.isFile() && e.name.startsWith('TEST-') && e.name.endsWith('.xml')) {
      const c = fs.readFileSync(p, 'utf8');
      const m = c.match(/<testsuite[^>]*tests="(\d+)"[^>]*skipped="(\d+)"[^>]*failures="(\d+)"[^>]*errors="(\d+)"/);
      if (m) {
        rows.push({
          mod: mod.replace(/\\/g, '/'),
          suite: e.name,
          tests: +m[1], skipped: +m[2], failures: +m[3], errors: +m[4],
          path: path.relative(process.cwd(), p).replace(/\\/g, '/')
        });
      }
    }
  }
}

for (const r of ROOTS) {
  walkTestResults(path.join(r, 'build', 'test-results'), r);
}

const byMod = {};
let T = 0, S = 0, F = 0, E = 0;
for (const r of rows) {
  T += r.tests; S += r.skipped; F += r.failures; E += r.errors;
  const b = byMod[r.mod] || (byMod[r.mod] = { suites: 0, tests: 0, skipped: 0, failures: 0, errors: 0 });
  b.suites++; b.tests += r.tests; b.skipped += r.skipped; b.failures += r.failures; b.errors += r.errors;
}
const out = { date: new Date().toISOString(), command: '.\\gradlew.bat test --no-daemon --stacktrace', exitCode: 0, totals: { suites: rows.length, tests: T, skipped: S, failures: F, errors: E }, byModule: byMod, suites: rows };
const outPath = path.join(__dirname, 'kmp_junit_summary.json');
fs.writeFileSync(outPath, JSON.stringify(out, null, 2), 'utf8');
console.log('TOTALS:', JSON.stringify(out.totals));
console.log('BY_MODULE:', JSON.stringify(byMod, null, 2));
