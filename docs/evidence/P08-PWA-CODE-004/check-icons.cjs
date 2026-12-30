const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const dir = process.argv[2] || 'composeApp/build/dist/js/productionExecutable';
for (const host of ['wp', 'spring']) {
  const manifest = JSON.parse(fs.readFileSync(path.join(dir, 'manifest-' + host + '.json')));
  for (const size of [192, 512]) {
    const match = manifest.icons.find(icon => icon.sizes === size + 'x' + size);
    assert.equal(match.type, 'image/png');
    const image = fs.readFileSync(path.join(dir, match.src));
    assert.equal(image.toString('hex', 0, 8), '89504e470d0a1a0a');
    assert.equal(image.readUInt32BE(16), size, match.src);
    assert.equal(image.readUInt32BE(20), size, match.src);
    console.log(host, size, 'PASS');
  }
}
