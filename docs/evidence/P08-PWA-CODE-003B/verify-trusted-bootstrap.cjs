const assert = require('node:assert/strict');
const { createServer } = require('node:http');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { chromium } = require('playwright');

const work = process.argv[2] || '.artifacts/P08-PWA-CODE-003B';
const files = {
  '/': ['index.html', 'text/html'],
  '/pwa-bootstrap.js': ['pwa-bootstrap.js', 'text/javascript'],
  '/web-build-profile.js': ['web-build-profile.js', 'text/javascript'],
  '/app-config.json': ['app-config.json', 'application/json'],
};

async function runCase(browser, testCase) {
  const dir = join(work, testCase.profile);
  const server = createServer((request, response) => {
    const { pathname } = new URL(request.url, 'http://localhost');
    const file = files[pathname];
    if (pathname === '/composeApp.js') {
      response.writeHead(200, { 'Content-Type': 'text/javascript' }).end('document.body.dataset.qaApp = "started";');
      return;
    }
    if (!file) { response.writeHead(404).end(); return; }
    const bytes = readFileSync(join(dir, file[0]));
    const body = pathname === '/web-build-profile.js' && testCase.noSpec ? 'export default null;'
      : pathname === '/app-config.json' && testCase.mutate ? JSON.stringify(testCase.mutate(JSON.parse(bytes))) : bytes;
    response.writeHead(200, { 'Content-Type': file[1], 'Cache-Control': 'no-store' }).end(body);
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const base = `http://preview.example.test:${server.address().port}/`;
  const context = await browser.newContext({ serviceWorkers: 'block' });
  await context.route('**/*', route => new URL(route.request().url()).origin === new URL(base).origin ? route.continue() : route.abort());
  const page = await context.newPage();
  const requests = [];
  page.on('request', request => requests.push(request.url()));
  try {
    const response = await page.goto(base + (testCase.query || ''));
    assert.equal(response.status(), 200);
    if (testCase.mutate || testCase.noSpec) {
      await page.getByRole('alert').waitFor({ timeout: 10000 });
      assert(!requests.some(value => new URL(value).pathname === '/composeApp.js'));
      assert(!requests.some(value => new URL(value).origin !== new URL(base).origin));
      return { case: testCase.name, appBlocked: true };
    }
    await page.locator('body[data-qa-app="started"]').waitFor({ timeout: 10000 });
    const { config, manifest, csp } = await page.evaluate(() => ({
      config: window.appConfig,
      manifest: document.querySelector('#pwa-manifest').getAttribute('href'),
      csp: document.querySelector('meta[http-equiv="Content-Security-Policy"]').content,
    }));
    const expected = JSON.parse(readFileSync(join(dir, 'app-config.json')));
    assert.deepEqual(config, expected);
    assert.equal(manifest, `./manifest-${expected.backend.kind === 'SPRING' ? 'spring' : 'wp'}.json`);
    assert(csp.includes(`connect-src 'self' ${new URL(expected.backend.apiRoot).origin};`));
    assert(!csp.includes('http://localhost:*'));
    const worker = expected.backend.kind === 'SPRING' ? 'sw-spring.js' : 'sw-wp.js';
    const workerSource = readFileSync(join(dir, worker), 'utf8');
    assert(workerSource.includes(`encodeURIComponent(${JSON.stringify(expected.tenantId)})`));
    assert(!requests.some(value => new URL(value).origin !== new URL(base).origin));
    return { case: testCase.name, backend: config.backend.kind, tenant: config.tenantId, manifest, explicitCsp: true, workerTenant: true };
  } finally {
    await context.close();
    server.closeAllConnections();
    server.close();
  }
}

async function main() {
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || undefined,
    args: ['--host-resolver-rules=MAP preview.example.test 127.0.0.1', '--no-proxy-server'] });
  const tests = [
    { name: 'wordpress-normal', profile: 'wordpress' },
    { name: 'wordpress-ignores-backend-query', profile: 'wordpress', query: '?api=spring&wpApi=https://outside.invalid/' },
    { name: 'spring-ignores-api-query', profile: 'spring', query: '?api=https://outside.invalid/' },
    { name: 'unspecified-release-profile', profile: 'wordpress', noSpec: true },
    { name: 'modified-api-root', profile: 'wordpress', mutate: value => ({ ...value, backend: { ...value.backend, apiRoot: 'https://outside.invalid/' } }) },
    { name: 'modified-auth-hosts', profile: 'wordpress', mutate: value => ({ ...value, backend: { ...value.backend, allowedAuthHosts: ['outside.invalid'] } }) },
    { name: 'feature-outside-build', profile: 'wordpress', mutate: value => ({ ...value, features: [...value.features, 'clinic.booking'] }) },
  ];
  try {
    const rows = [];
    for (const testCase of tests) rows.push(await runCase(browser, testCase));
    console.log(JSON.stringify({ browser: browser.version(), rows }, null, 2));
  } finally {
    await browser.close();
  }
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; });
