const assert = require('node:assert/strict');
const { createServer } = require('node:http');
const { readFile } = require('node:fs/promises');
const { resolve, extname, sep } = require('node:path');
const { createHash } = require('node:crypto');
const { gzipSync } = require('node:zlib');
const { chromium, devices } = require('playwright');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

const dist = resolve(process.argv[3] || 'composeApp/build/dist/js/productionExecutable');
const route = '/wp-json/carmilla/v1/client-manifest';
const mime = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript',
  '.json': 'application/json', '.wasm': 'application/wasm', '.css': 'text/css', '.svg': 'image/svg+xml' };
const limitMs = 3000;

function host(upstream) {
  const staticFiles = new Map();
  return createServer(async (request, response) => {
    const url = new URL(request.url, 'http://localhost');
    try {
      if (url.pathname === route) {
        const manifest = await fetch(upstream + route, { signal: AbortSignal.timeout(20000) });
        response.writeHead(manifest.status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        response.end(Buffer.from(await manifest.arrayBuffer()));
        return;
      }
      const prefix = '/pwa/';
      const file = resolve(dist, url.pathname.slice(prefix.length) || 'index.html');
      if (!url.pathname.startsWith(prefix) || !file.startsWith(dist + sep)) {
        response.writeHead(404).end();
        return;
      }
      const contentType = mime[extname(file)] || 'application/octet-stream';
      if (!staticFiles.has(file)) staticFiles.set(file, gzipSync(await readFile(file)));
      response.writeHead(200, { 'Content-Type': contentType, 'Content-Encoding': 'gzip', 'Cache-Control': 'no-store' });
      response.end(staticFiles.get(file));
    } catch (error) {
      response.writeHead(error.code === 'ENOENT' ? 404 : 502).end();
    }
  });
}

async function observe(browser, origin, scenario) {
  const context = await browser.newContext({ ...scenario.device, serviceWorkers: 'block' });
  try {
    const page = await context.newPage();
    const client = await context.newCDPSession(page);
    if (scenario.throttle) {
      await client.send('Emulation.setCPUThrottlingRate', { rate: 4 });
      await client.send('Network.emulateNetworkConditions', { offline: false, latency: 150,
        downloadThroughput: 192 * 1024, uploadThroughput: 96 * 1024 });
    }
    const warnings = [];
    page.on('console', message => {
      if (message.type() === 'warning' && message.text().startsWith('Performance Budget Exceeded: ')) {
        warnings.push(message.text());
      }
    });
    await page.addInitScript(() => {
      window.qaPaints = [];
      new PerformanceObserver(list => window.qaPaints.push(...list.getEntries().map(entry => Math.round(entry.startTime))))
        .observe({ type: 'largest-contentful-paint', buffered: true });
    });
    const response = await page.goto(origin + '/pwa/', { waitUntil: 'domcontentloaded', timeout: 120000 });
    assert.equal(response.status(), 200);
    await page.locator('canvas').first().waitFor({ state: 'attached', timeout: 120000 });
    const metrics = await page.evaluate(async route => {
      const appCanvasMs = Math.round(performance.now());
      const response = await fetch(route, { cache: 'no-store' });
      const payload = await response.json();
      await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      const resources = performance.getEntriesByType('resource');
      const api = resources.filter(entry => new URL(entry.name).pathname === route);
      const assets = resources.filter(entry => new URL(entry.name).pathname.startsWith('/pwa/'));
      return {
        appCanvasMs,
        fcpMs: Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime || 0) || null,
        lcpMs: window.qaPaints.at(-1) ?? null,
        apiMs: Math.round(api.at(-1)?.duration || 0) || null,
        apiStatus: response.status,
        hostMode: payload.hostMode,
        assets: assets.length,
        assetBytes: assets.reduce((bytes, entry) => bytes + entry.encodedBodySize, 0),
        slowestAssetMs: Math.round(Math.max(0, ...assets.map(entry => entry.duration))) || null,
      };
    }, route);
    assert.equal(metrics.apiStatus, 200);
    assert.equal(metrics.hostMode, 'plugin');
    assert(metrics.apiMs && metrics.assets && metrics.assetBytes && metrics.slowestAssetMs);
    return { scenario: scenario.name, ...metrics, warnings,
      overBudget: Object.fromEntries(['appCanvasMs', 'fcpMs', 'lcpMs', 'apiMs', 'slowestAssetMs']
        .map(name => [name, metrics[name] == null ? null : metrics[name] > limitMs])) };
  } finally {
    await context.close();
  }
}

withWordPressFixture(async ({ origin: upstream, php, versions }) => {
  php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(4);`);
  const fixture = host(upstream);
  await new Promise(resolve => fixture.listen(0, '127.0.0.1', resolve));
  const origin = `http://127.0.0.1:${fixture.address().port}`;
  const browser = await chromium.launch({ channel: process.env.E2E_BROWSER_CHANNEL || undefined });
  try {
    const runs = [];
    const scenarios = [{ name: 'desktop', device: devices['Desktop Chrome'] }];
    if (!process.argv.includes('--desktop-only')) {
      scenarios.push({ name: 'mobile-throttled', device: devices['Pixel 5'], throttle: true });
    }
    for (const scenario of scenarios) {
      runs.push(await observe(browser, origin, scenario));
    }
    const webpackSha256 = createHash('sha256').update(await readFile(resolve(dist, 'composeApp.js'))).digest('hex');
    console.log(JSON.stringify({ browser: browser.version(), versions, limitMs, webpackSha256, runs }, null, 2));
    if (process.argv.includes('--enforce') && runs.some(row => Object.values(row.overBudget).some(Boolean))) process.exitCode = 1;
  } finally {
    await browser.close();
    fixture.closeAllConnections();
    fixture.close();
  }
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
