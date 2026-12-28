const { generateKeyPairSync, sign, verify } = require('node:crypto');
const { mkdirSync, readFileSync, writeFileSync } = require('node:fs');
const { createServer } = require('node:http');
const path = require('node:path');

const shared = require('../P03-MANIFEST-CODE-029A/manifest-signing-v1.json');
const example = shared.cases.find(({ id }) => id === 'valid-wordpress').payload;
const directory = process.argv[2];
if (!directory) throw new Error('Specify the directory for the public trust record and test mode.');
mkdirSync(directory, { recursive: true });
const port = 18731;
const origin = `http://127.0.0.1:${port}`;
const keyId = 'native-test-v1';
const tenantId = 'local-default';
const { publicKey, privateKey } = generateKeyPairSync('ed25519');
const { x } = publicKey.export({ format: 'jwk' });
const json = (value) => JSON.stringify(value, null, 2);
const canonical = (value) => {
    if (Array.isArray(value)) return `[${value.map(canonical).join(',')}]`;
    if (value !== null && typeof value === 'object') {
        return `{${Object.keys(value).sort().map((key) => `${JSON.stringify(key)}:${canonical(value[key])}`).join(',')}}`;
    }
    return JSON.stringify(value);
};
const modeFile = path.join(directory, 'mode.txt');
writeFileSync(modeFile, 'valid', 'utf8');
writeFileSync(path.join(directory, 'trust.json'), json({
    backendProfile: 'WORDPRESS', tenantId, origin, keySetVersion: 'v1', keys: { [keyId]: x },
}), 'utf8');

createServer((request, response) => {
    if (request.url !== '/wp-json/carmilla/v1/client-manifest') {
        response.writeHead(404).end();
        return;
    }
    const mode = readFileSync(modeFile, 'utf8').trim();
    if (!['valid', 'unsigned', 'invalid'].includes(mode)) throw new Error('Unexpected fixture mode.');
    const now = Date.now();
    const { integrity: _integrity, ...payload } = example;
    Object.assign(payload, {
        tenantId,
        minimumAppVersion: '1.0.0',
        issuedAt: new Date(now - 1000).toISOString(),
        expiresAt: new Date(now + 600000).toISOString(),
    });
    const signature = sign(null, Buffer.from(canonical(payload)), privateKey);
    if (mode === 'invalid') payload.features = { ...payload.features, 'commerce.physical': !payload.features['commerce.physical'] };
    if (mode !== 'unsigned') payload.integrity = { algorithm: 'Ed25519', keyId, signature: signature.toString('base64url') };
    const signed = { ...payload };
    delete signed.integrity;
    const verified = !!payload.integrity && verify(null, Buffer.from(canonical(signed)), publicKey, signature);
    if (verified !== (mode === 'valid')) throw new Error('Unexpected server-side fixture verification result.');
    response.writeHead(200, { 'Content-Type': 'application/json; charset=utf-8', 'Cache-Control': 'no-store' }).end(json(payload));
    console.log(JSON.stringify({ utc: new Date().toISOString(), mode, status: 200, fixtureSignatureValid: verified }));
}).listen(port, '127.0.0.1', () => console.log(`Fixture listening on ${origin}`));
