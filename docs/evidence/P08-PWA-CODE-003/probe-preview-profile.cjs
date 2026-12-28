const assert = require('node:assert/strict');
const { createServer } = require('node:http');
const { readFileSync } = require('node:fs');
const { chromium } = require('playwright');

const staticRoot = 'composeApp/src/jsMain/resources';
const generatedRoot = 'composeApp/build/generated/pwa';
const files = new Map([
  ['/', [staticRoot + '/index.html', 'text/html']],
  ['/pwa-bootstrap.js', [staticRoot + '/pwa-bootstrap.js', 'text/javascript']],
  ...['wp', 'spring'].map(profile => [`/app-config-${profile}.json`,
    [generatedRoot + `/app-config-${profile}.json`, 'application/json']]),
]);
const server = createServer((request, response) => {
  const path = new URL(request.url, 'http://localhost').pathname;
  const file = files.get(path);
  if (file) {
    response.writeHead(200, { 'Content-Type': file[1], 'Cache-Control': 'no-store' });
    response.end(readFileSync(file[0]));
  } else if (path === '/composeApp.js') {
    response.writeHead(200, { 'Content-Type': 'text/javascript' });
    response.end('');
  } else {
    response.writeHead(404).end();
  }
});

async function main() {
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || undefined,
    args: ['--host-resolver-rules=MAP preview.example.test 127.0.0.1', '--no-proxy-server'] });
  const url = `http://preview.example.test:${server.address().port}/`;
  try {
    const rows = [];
    for (const query of ['', '?api=spring']) {
      const page = await browser.newPage();
      const config = page.waitForResponse(response => /\/app-config-(wp|spring)\.json$/.test(response.url()));
      const response = await page.goto(url + query);
      assert.equal(response.status(), 200);
      const loaded = await config;
      assert.equal(loaded.status(), 200);
      const settings = await loaded.json();
      rows.push({ query, manifest: await page.locator('#pwa-manifest').getAttribute('href'),
        config: new URL(loaded.url()).pathname, backend: settings.backend.kind, sku: settings.sku });
      await page.close();
    }
    const changed = rows[0].backend !== rows[1].backend;
    console.log(JSON.stringify({ browser: browser.version(), preview: 'non-loopback hostname mapped to loopback HTTP server',
      observations: rows, backendChangedByQuery: changed }, null, 2));
    if (changed) process.exitCode = 1;
  } finally {
    await browser.close();
  }
}

main().catch(error => { console.error(error.stack); process.exitCode = 1; }).finally(() => server.close());
