const { expect, test } = require('@playwright/test');
const { startPwaTestServer } = require('./pwa-test-server.cjs');

let server;

test.beforeAll(async () => {
  server = await startPwaTestServer();
});

test.afterAll(async () => {
  await server?.close();
});

function fixtureOnly(testInfo) {
  test.skip(testInfo.project.metadata.evidenceClass !== 'fixture', 'Real environments require a declared endpoint and release identity.');
}

test.describe('Offline Fallback & Service Worker Update Lifecycle', () => {
  test('serves cached fallback when offline', async ({ page, context }, testInfo) => {
    fixtureOnly(testInfo);

    await page.goto(server.url, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => navigator.serviceWorker.controller);
    await page.evaluate(async () => {
      await fetch('/catalog/products');
      navigator.serviceWorker.controller.postMessage({ type: 'CARMILLA_LOGOUT' });
    });
    await expect.poll(() => page.evaluate(async () => !!(await caches.match('/catalog/products')))).toBe(false);
    await context.setOffline(true);
    // Chromium can still give the worker a live network after the page goes offline.
    server.setNetworkAvailable(false);
    let response;
    try {
      response = await page.goto(server.url + '/uncached-public-page');
    } finally {
      server.setNetworkAvailable(true);
    }
    expect(response.fromServiceWorker()).toBe(true);
    expect(response.ok()).toBe(true);
    await expect(page.getByRole('heading', { name: 'شما آفلاین هستید' })).toBeVisible();
  });

  test('prompts before replacing a live worker and reloads once', async ({ page }, testInfo) => {
    fixtureOnly(testInfo);
    await page.goto(server.url, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => navigator.serviceWorker.controller);
    await page.evaluate(async () => {
      const registration = await navigator.serviceWorker.ready;
      registration.addEventListener('updatefound', () => sessionStorage.setItem('found', 'yes'));
      navigator.serviceWorker.addEventListener('controllerchange', () => sessionStorage.setItem('changed', 'yes'));
    });
    server.changeWorker();
    const dialog = page.waitForEvent('dialog');
    await page.evaluate(async () => { await (await navigator.serviceWorker.ready).update(); });
    const prompt = await dialog;
    expect(prompt.type()).toBe('confirm');
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), prompt.accept()]);
    expect(await page.evaluate(() => [sessionStorage.found, sessionStorage.changed])).toEqual(['yes', 'yes']);
    expect(await page.evaluate(async () => (await navigator.serviceWorker.ready).waiting)).toBeNull();
  });
});
