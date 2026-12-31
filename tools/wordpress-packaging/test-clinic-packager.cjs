const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { assembleZip, resolveSkuClosure } = require('./assemble-sku-zip.cjs');

const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'clinic-sku-'));
try {
  for (const host of ['theme', 'plugin']) {
    const base = 'sku_' + host + '_base';
    const booking = 'sku_clinic_booking';
    const session = 'sku_clinic_consultation';
    const records = 'sku_clinic_records';
    assert.throws(() => resolveSkuClosure(host, [base, session]), /requires sku_clinic_booking/);
    assert.throws(() => resolveSkuClosure(host, [base, booking, records]), /requires sku_clinic_consultation/);
    assert.deepEqual(resolveSkuClosure(host, [base, 'sku_clinic']).features,
      resolveSkuClosure(host, [base, booking]).features);

    for (const [addons, expected] of [
      [['sku_clinic_therapists'], ['clinic.therapists']],
      [[booking], ['clinic.booking', 'clinic.therapists']],
      [[booking, session], ['clinic.booking', 'clinic.consultation', 'clinic.therapists']],
      [[booking, session, records], ['clinic.booking', 'clinic.consultation', 'clinic.records', 'clinic.therapists']],
    ]) {
      const outZip = path.join(tmp, host + '-' + expected.length + '.zip');
      const inventory = assembleZip({ host, skus: [base, ...addons], outZip });
      const ceiling = JSON.parse(execFileSync('unzip', ['-p', outZip,
        inventory.product + '/packages/carmilla-core/packaging-ceiling.json'], { encoding: 'utf8' }));
      assert.deepEqual(ceiling.features, inventory.features);
      assert.deepEqual(ceiling.features.filter(id => id.startsWith('clinic.')), expected);
      assert(!ceiling.features.includes('psych.tests'));
      assert.equal(ceiling.host, host);
      console.log(host, expected.join(','), inventory.zipSha256);
    }
  }
} finally {
  fs.rmSync(tmp, { recursive: true, force: true });
}
