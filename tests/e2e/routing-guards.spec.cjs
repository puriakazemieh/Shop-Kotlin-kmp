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

for (const path of ['/profile', '/#/admin', '/#/product/example']) {
  test('serves the public shell on navigation and reload ' + path, async ({ page }, testInfo) => {
    fixtureOnly(testInfo);
    const response = await page.goto(server.url + path, { waitUntil: 'networkidle' });
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toContain('text/html');
    expect(await response.text()).not.toContain('"private":true');
    await page.reload({ waitUntil: 'networkidle' });
    await expect(page).toHaveURL(server.url + path);
    expect(await page.evaluate(() => window.__carmillaE2EFakeAppLoaded)).toBe(true);
  });
}

// Never infer an application guard result from the transport fixture.
test('staging guest cannot open admin orders', async ({ page, baseURL }, testInfo) => {
  const identity = testInfo.project.metadata;
  test.skip(identity.evidenceClass !== 'staging' || !baseURL ||
    identity.sku === 'unconfigured' || identity.fingerprint === 'unconfigured',
    'Requires an identified staging build with guest access.');
  await page.goto(new URL('#/admin/orders', baseURL).href);
  await expect(page).toHaveURL(/#\/login(?:\?|$)/);
  await page.reload();
  await expect(page).toHaveURL(/#\/login(?:\?|$)/);
});

test('staging SKU with checkout disabled shows the feature guard', async ({ page, baseURL }, testInfo) => {
  const identity = testInfo.project.metadata;
  test.skip(identity.evidenceClass !== 'staging' || !baseURL ||
    identity.sku === 'unconfigured' || identity.fingerprint === 'unconfigured' ||
    process.env.E2E_CHECKOUT_DISABLED !== '1', 'Requires an identified checkout-disabled staging SKU.');
  await page.goto(new URL('#/checkout', baseURL).href);
  await expect(page.getByText(/قابلیت .* در حال حاضر غیرفعال است/)).toBeVisible();
  await expect(page.getByText('بازگشت به خانه')).toBeVisible();
});
