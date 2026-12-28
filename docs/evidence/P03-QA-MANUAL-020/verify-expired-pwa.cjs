const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { mkdir, readFile, writeFile } = require('node:fs/promises');
const http = require('node:http');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');

const [bundleArgument, outputArgument] = process.argv.slice(2);
const manifestPath = '/wp-json/carmilla/v1/client-manifest';
const contentTypes = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript',
  '.json': 'application/json',
  '.css': 'text/css',
  '.wasm': 'application/wasm',
  '.ttf': 'font/ttf',
  '.png': 'image/png',
};

function sendJson(response, status, value) {
  response.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
  response.end(JSON.stringify(value));
}

async function run() {
  assert.ok(bundleArgument && outputArgument, 'Usage: node verify-expired-pwa.cjs <bundle> <output>');
  const bundle = path.resolve(bundleArgument);
  const output = path.resolve(outputArgument);
  const scriptBytes = await readFile(path.join(bundle, 'composeApp.js'));
  const requests = [];
  const pageErrors = [];
  let catalogRequests = 0;
  await mkdir(output, { recursive: true });

  async function handleRequest(request, response) {
    const pathname = new URL(request.url, 'http://127.0.0.1').pathname;
    if (pathname === manifestPath) {
      const now = Date.now();
      const expiresAt = new Date(now + (requests.length === 0 ? -30_000 : 600_000)).toISOString();
      requests.push({ status: 200, observedAt: new Date(now).toISOString(), expiresAt });
      return sendJson(response, 200, {
        schemaVersion: 1,
        manifestVersion: '2026.12.28',
        backendProfile: 'WORDPRESS',
        tenantId: 'local-default',
        minimumAppVersion: '1.0.0',
        issuedAt: new Date(now - 60_000).toISOString(),
        expiresAt,
        features: { 'content.blog': true, 'commerce.core': false },
      });
    }
    if (pathname.endsWith('/api/auth/web/refresh')) {
      return sendJson(response, 401, { code: 'NO_SESSION', message: 'No fixture session' });
    }
    if (pathname.endsWith('/api/products')) {
      catalogRequests++;
      return sendJson(response, 200, { content: [], totalElements: 0 });
    }
    if (pathname.endsWith('/api/cart')) {
      return sendJson(response, 200, { id: 1, items: [], totalPrice: 0 });
    }
    if (pathname.endsWith('/api/campaigns/active')) {
      response.writeHead(204).end();
      return;
    }
    if (pathname.includes('/api/')) return sendJson(response, 200, []);
    assert.ok(pathname.startsWith('/pwa/'));
    const file = path.resolve(bundle, decodeURIComponent(pathname.slice(5)) || 'index.html');
    assert.ok(file.startsWith(bundle + path.sep));
    const contents = await readFile(file);
    response.writeHead(200, { 'Content-Type': contentTypes[path.extname(file)] || 'application/octet-stream' });
    response.end(contents);
  }

  const server = http.createServer((request, response) => {
    handleRequest(request, response).catch(() => response.writeHead(404).end());
  });
  let browser;
  try {
    await new Promise((resolve, reject) => server.listen(0, '127.0.0.1', resolve).once('error', reject));
    const origin = 'http://127.0.0.1:' + server.address().port;
    browser = await chromium.launch({ channel: 'chrome', headless: true });
    const context = await browser.newContext({ serviceWorkers: 'block', viewport: { width: 1100, height: 820 } });
    await context.route('**/*', route => route.request().url().startsWith(origin + '/') ? route.continue() : route.abort());
    const page = await context.newPage();
    page.on('pageerror', error => pageErrors.push(error.message));
    await page.goto(origin + '/pwa/');
    const navigation = page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
    const fallback = page.getByText('پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.', { exact: true }).first();
    await expect(fallback).toBeVisible({ timeout: 15_000 });
    assert.equal(requests.length, 1);
    await expect(navigation).toHaveCount(4);
    await expect.poll(() => catalogRequests).toBeGreaterThan(0);
    await page.screenshot({ path: path.join(output, 'expired-fallback.png') });

    const beforeRetry = catalogRequests;
    const retry = page.getByRole('button', { name: 'تلاش دوباره', exact: true });
    const bounds = await retry.boundingBox();
    assert.ok(bounds);
    await page.mouse.click(bounds.x + bounds.width / 2, bounds.y + bounds.height / 2);
    await expect.poll(() => requests.length).toBe(2);
    await expect(fallback).toHaveCount(0);
    await expect(navigation).toHaveCount(3);
    await page.screenshot({ path: path.join(output, 'valid-recovery.png') });
    assert.equal(catalogRequests - beforeRetry, 0);
    assert.deepEqual(pageErrors, []);

    const result = {
      browser: browser.version(),
      bundleSha256: createHash('sha256').update(scriptBytes).digest('hex'),
      requests,
      navigationItemsWithExpiredManifest: 4,
      navigationItemsAfterRetry: 3,
      catalogRequestsAfterRetry: catalogRequests - beforeRetry,
      pageErrors,
    };
    await writeFile(path.join(output, 'expired-browser.json'), JSON.stringify(result, null, 2) + '\n');
    console.log(JSON.stringify(result, null, 2));
  } finally {
    await browser?.close();
    await new Promise(resolve => server.close(resolve));
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
