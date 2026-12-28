const assert = require('node:assert/strict');
const wordpress = require('../P03-MANIFEST-CODE-029B/http-after.json');
const rollout = require('../P03-MANIFEST-CODE-029G/matrix.json');

assert.equal(wordpress.baseline, false);
assert.equal(wordpress.rows.length, 33);
assert.equal(rollout.cases.length, 54);
assert.equal(rollout.requests.length, 90);
assert.equal(rollout.pageErrors.length, 0);
assert.match(rollout.artifacts.apk, /^[0-9a-f]{64}$/);
assert.match(rollout.artifacts.pwa, /^[0-9a-f]{64}$/);

for (const host of ['theme', 'plugin', 'co-install']) {
  const backend = wordpress.rows.filter(row => row.mode === host);
  assert.equal(backend.length, 11);
  assert(backend.some(row => row.verified && row.status === 200));
  for (const [client, expectedCount] of [['pwa', 10], ['android', 8]]) {
    const checks = rollout.cases.filter(row => row.host === host && row.client === client);
    assert.equal(checks.length, expectedCount);
    assert.equal(new Set(checks.map(row => row.scenario)).size, expectedCount);
    assert(checks.every(row => row.result === 'PASS'));
    for (const scenario of ['signed-v1', 'unsigned', 'tampered', 'unpinned-signer', 'offline-after-restart']) {
      assert(checks.some(row => row.scenario === scenario));
    }
    console.log(`PASS ${host}/${client}: ${checks.length} rollout scenarios`);
  }
}
console.log('PASS 33 WordPress HTTP checks and 54 rollout checks accounted for in the evidence');
