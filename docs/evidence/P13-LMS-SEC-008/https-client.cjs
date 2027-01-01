const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {readFileSync} = require('node:fs');
const https = require('node:https');
const {createHash} = require('node:crypto');

const origin = 'https://localhost:18443';
const prefix = '/wp-json/carmilla/v1/api';
const container = process.argv[2] || '';
const ca = readFileSync(process.argv[3]);
assert.match(container, /^queue-[a-z0-9]+-wp$/);

function request(path, {body, token, range} = {}) {
  const url = new URL(path, origin);
  assert.equal(url.origin, origin);
  const headers = {};
  if (body) headers['content-type'] = 'application/json';
  if (token) headers.authorization = 'Bearer ' + token;
  if (range) headers.range = 'bytes=' + range;
  return new Promise((resolve, reject) => {
    const req = https.request(url, {family:4, ca, method:body ? 'POST' : 'GET', headers}, (res) => {
      const chunks = [];
      res.on('data', (part) => chunks.push(part));
      res.on('end', () => resolve({status:res.statusCode, headers:res.headers, bytes:Buffer.concat(chunks)}));
      res.on('error', reject);
    });
    req.on('error', reject);
    req.setTimeout(8000, () => req.destroy(new Error('HTTPS request timed out')));
    req.end(body ? JSON.stringify(body) : undefined);
  });
}

function unpack(bytes) {
  const response = JSON.parse(bytes);
  return response.data ?? response;
}

async function login({username, password}) {
  const result = await request(prefix + '/auth/login', {body:{username,password}});
  assert.equal(result.status, 200, 'login status');
  const {accessToken} = unpack(result.bytes);
  assert.ok(accessToken, 'REST login issued an access token');
  return accessToken;
}

async function details(slug, token) {
  const result = await request(prefix + '/courses/' + slug, {token});
  assert.equal(result.status, 200, 'course status');
  assert.ok(!result.bytes.includes('example.invalid'), 'private origin omitted');
  return unpack(result.bytes).sections[0].lessons[0];
}

async function media(label, url, options, expected, size) {
  const result = await request(url, options);
  assert.equal(result.status, expected, label + " HTTP " + result.status);
  if (size !== undefined) assert.equal(result.bytes.length, size, label);
  assert.match(result.headers['cache-control'], /no-store/);
  console.log(label, result.status);
}

(async () => {
  const fixture = JSON.parse(execFileSync('docker', [
    'exec', '-e', 'CARMILLA_009B_DISPOSABLE=yes', container, 'php', '/tmp/wp-cli.phar',
    '--allow-root', '--url=' + origin, 'eval-file', '/tmp/queue-media-seed.php',
  ], {stdio:['ignore','pipe','ignore']}));
  const owner = await login(fixture.actors.owner);
  const peer = await login(fixture.actors.peer);
  const one = await details(fixture.courses.one.slug, owner);
  const two = await details(fixture.courses.two.slug, owner);
  const guest = await details(fixture.courses.one.slug);
  assert.ok(one.videoUrl && two.videoUrl && !guest.videoUrl, 'media URL visibility');
  await media('owner range', one.videoUrl, {token:owner, range:'0-7'}, 206, 8);
  await media('other course owner range', two.videoUrl, {token:owner, range:'0-7'}, 206, 8);
  await media('anonymous', one.videoUrl, {}, 403);
  await media('other authenticated account', one.videoUrl, {token:peer}, 403);
  const crossCourse = new URL(one.videoUrl);
  crossCourse.searchParams.set('lesson', new URL(two.videoUrl).searchParams.get('lesson'));
  await media('other course binding', crossCourse, {token:owner}, 403);
  await new Promise(resolve => setTimeout(resolve, 1200));
  await media('expired legitimate URL', fixture.short, {token:owner}, 403);
  const name = createHash('sha256').update('https://example.invalid/qa.webm').digest('hex') + '.webm';
  const direct = await request('/qa-media/1/' + fixture.courses.one.id + '/' + name, {token:owner});
  assert.equal(direct.status, 404, 'public path missing');
  console.log('public path', direct.status);
})().catch(error => {
  console.error(error.name, error.message.split('\n')[0]);
  process.exitCode = 1;
});
