const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const http = require('node:http');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');

const root = path.resolve(__dirname, '../../..');
const bundle = path.resolve(root, process.argv[2] || '.artifacts/P03-MANIFEST-CODE-011/fresh-pwa');
const output = path.resolve(root, process.argv[3] || '.artifacts/P03-MANIFEST-CODE-011/fresh-browser');
const manifestPath = '/wp-json/carmilla/v1/client-manifest';
const retryText = 'تلاش دوباره';
const fallbackText = 'پیکربندی راه‌دور در دسترس نیست؛ حالت امن فعال است.';
const events = [];
const pageErrors = [];
const mimeTypes = {
  '.html': 'text/html; charset=utf-8',
  '.js': 'text/javascript',
  '.mjs': 'text/javascript',
  '.json': 'application/json',
  '.css': 'text/css',
  '.wasm': 'application/wasm',
  '.ttf': 'font/ttf',
  '.png': 'image/png',
};

let manifestRequests = 0;
let releaseManifest;
const initialManifestGate = new Promise(resolve => { releaseManifest = resolve; });

function json(response, status, value, headers = {}) {
  response.writeHead(status, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store', ...headers });
  response.end(JSON.stringify(value));
}

function sendManifest(response, schemaVersion, features) {
  const now = Date.now();
  json(response, 200, {
    schemaVersion,
    manifestVersion: '2026.12.28',
    backendProfile: 'WORDPRESS',
    tenantId: 'local-default',
    minimumAppVersion: '1.0.0',
    issuedAt: new Date(now - 60_000).toISOString(),
    expiresAt: new Date(now + 600_000).toISOString(),
    features,
  });
}

async function handleRequest(request, response) {
  const pathname = new URL(request.url, 'http://localhost').pathname;
  if (pathname === manifestPath) {
    manifestRequests++;
    events.push('manifest-request-' + manifestRequests);
    if (manifestRequests === 1) {
      await initialManifestGate;
      events.push('invalid-manifest-response');
      sendManifest(response, 99, { 'content.blog': false, 'commerce.core': false });
    } else {
      events.push('valid-manifest-response');
      sendManifest(response, 1, { 'content.blog': true, 'commerce.core': false, 'commerce.digital': true });
    }
    return;
  }
  if (pathname.endsWith('/api/auth/web/refresh')) {
    events.push('guest-session');
    return json(response, 401, { code: 'NO_SESSION', message: 'No fixture session' });
  }
  if (pathname.endsWith('/api/products') || pathname.endsWith('/api/categories')) {
    events.push('catalog-request');
    return json(response, 200, pathname.endsWith('/categories') ? [] : { content: [], totalElements: 0 });
  }
  if (pathname.endsWith('/api/cart')) {
    return json(response, 200, { id: 1, items: [], totalPrice: 0 });
  }
  if (pathname.endsWith('/api/campaigns/active')) {
    response.writeHead(204);
    return response.end();
  }
  if (pathname.includes('/api/')) {
    return json(response, 200, []);
  }
  if (!pathname.startsWith('/pwa/')) {
    response.writeHead(404);
    return response.end();
  }
  const file = path.resolve(bundle, decodeURIComponent(pathname.slice('/pwa/'.length)) || 'index.html');
  if (!file.startsWith(bundle + path.sep)) {
    response.writeHead(400);
    return response.end();
  }
  const contents = await fs.readFile(file);
  response.writeHead(200, { 'Content-Type': mimeTypes[path.extname(file)] || 'application/octet-stream' });
  response.end(contents);
}

async function run() {
  await fs.mkdir(output, { recursive: true });
  const server = http.createServer((request, response) => {
    handleRequest(request, response).catch(() => {
      response.writeHead(404);
      response.end();
    });
  });
  let browser;
  let page;
  try {
    await new Promise((resolve, reject) => server.listen(0, '127.0.0.1', resolve).once('error', reject));
    const origin = 'http://127.0.0.1:' + server.address().port;
    browser = await chromium.launch({ channel: 'chrome', headless: true });
    const context = await browser.newContext({ serviceWorkers: 'block', viewport: { width: 1100, height: 820 } });
    await context.route('**/*', route => {
      if (route.request().url().startsWith(origin + '/')) return route.continue();
      return route.abort();
    });
    page = await context.newPage();
    page.on('pageerror', error => pageErrors.push(error.message));
    await page.goto(origin + '/pwa/');
    await expect.poll(() => manifestRequests, { timeout: 15_000 }).toBe(1);
    await expect.poll(() => events.includes('guest-session')).toBe(true);
    assert.equal(events.includes('catalog-request'), false, 'Catalog must wait for manifest bootstrap');
    const initiallyNavigated = new URL(page.url()).hash !== '';
    assert.equal(initiallyNavigated, false, 'NavHost must wait for manifest bootstrap');
    const navigation = page.getByRole('button', { name: 'آیکون نوار پایین', exact: true });
    await expect(navigation).toHaveCount(0);

    releaseManifest();
    await expect.poll(() => events.includes('catalog-request'), { timeout: 15_000 }).toBe(true);
    const retryButton = page.getByRole('button', { name: retryText, exact: true });
    const fallback = page.getByText(fallbackText, { exact: true }).first();
    await expect(fallback).toBeVisible({ timeout: 10_000 });
    await expect(navigation).toHaveCount(4);
    await page.screenshot({ path: path.join(output, 'local-fallback.png') });

    const beforeRetry = events.filter(event => event === 'catalog-request').length;
    const bounds = await retryButton.boundingBox();
    assert.ok(bounds, 'Retry must have an accessible button with screen bounds');
    // The semantic node reports bounds, while Compose handles pointer events on the canvas.
    await page.mouse.click(bounds.x + bounds.width / 2, bounds.y + bounds.height / 2);
    await expect.poll(() => manifestRequests).toBe(2);
    await expect(fallback).toHaveCount(0);
    await expect(navigation).toHaveCount(3);
    await page.screenshot({ path: path.join(output, 'remote-recovery.png') });
    assert.equal(events.filter(event => event === 'catalog-request').length, beforeRetry);
    assert.deepEqual(pageErrors, []);

    console.log(JSON.stringify({
      browser: browser.version(), manifestRequests, events,
      navigationWhileManifestPending: initiallyNavigated,
      navigationItemsWithLocal: 4,
      navigationItemsWithRemote: 3,
      invalidManifestUsedLocalFeatures: true,
      retryAppliedValidRemoteFeatures: true,
      pageErrors,
    }, null, 2));
  } catch (error) {
    if (page) {
      await page.screenshot({ path: path.join(output, 'bootstrap-debug.png') }).catch(() => {});
      console.error(JSON.stringify({ events, pageErrors, accessibility: await page.accessibility.snapshot() }));
    }
    throw error;
  } finally {
    releaseManifest();
    await browser?.close();
    await new Promise(resolve => server.close(resolve));
  }
}

run().catch(error => {
  console.error(error.message);
  process.exitCode = 1;
});
