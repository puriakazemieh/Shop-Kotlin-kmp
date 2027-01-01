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

async function stubPushDependencies(page, permission) {
  await page.addInitScript((selectedPermission) => {
    let subscription = null;
    window.promptCount = 0;
    const registration = {
      addEventListener: () => {},
      pushManager: {
        getSubscription: async () => subscription,
        subscribe: async ({ userVisibleOnly, applicationServerKey }) => {
          if (!userVisibleOnly || applicationServerKey.length !== 65) throw new Error('Invalid options');
          subscription = {
            endpoint: 'https://push.invalid/subscription',
            unsubscribe: async () => { subscription = null; return true; },
          };
          return subscription;
        },
      },
    };
    Object.defineProperty(window, 'Notification', {
      configurable: true,
      value: { requestPermission: async () => { window.promptCount++; return selectedPermission; } },
    });
    Object.defineProperty(navigator, 'serviceWorker', {
      configurable: true,
      value: {
        getRegistration: async () => registration,
        ready: Promise.resolve(registration),
        register: async () => registration,
        addEventListener: () => {},
        controller: null,
      },
    });
  }, permission);
  await page.route('**/app-config-wp.json', route => route.fulfill({
    json: { push: { vapidPublicKey: Buffer.from([4, ...Array(64).fill(1)]).toString('base64url') } },
  }));
}

for (const [name, suffix, expectedId] of [
  ['WordPress', '', 'com.kazemieh.shop.wp'],
  ['Spring', '?api=spring', 'com.kazemieh.shop.spring'],
]) {
  test(`parses the standalone ${name} manifest`, async ({ page }, testInfo) => {
    fixtureOnly(testInfo);

    await page.goto(`${server.url}${suffix}`, { waitUntil: 'networkidle' });
    const manifestHref = await page.locator('#pwa-manifest').getAttribute('href');
    const response = await page.request.get(new URL(manifestHref, page.url()).href);
    const manifest = await response.json();

    expect(response.ok()).toBe(true);
    expect(manifest.id).toBe(expectedId);
    expect(manifest.display).toBe('standalone');
    expect(manifest.start_url).toBe('./' + suffix);
    expect(manifest.scope).toBe('./');
    expect(manifest.icons).toEqual(expect.arrayContaining([
      expect.objectContaining({ sizes: '192x192', type: 'image/png' }),
      expect.objectContaining({ sizes: '512x512', type: 'image/png' }),
    ]));
  });
}

test('resolves a granted push permission without crashing', async ({ page }, testInfo) => {
  fixtureOnly(testInfo);
  await stubPushDependencies(page, 'granted');

  await page.goto(server.url, { waitUntil: 'networkidle' });
  expect(await page.evaluate(() => window.promptCount)).toBe(0);
  const result = await page.evaluate(async () => {
    try {
      const subscription = await window.requestPushPermission();
      return { endpoint: subscription.endpoint };
    } catch (error) {
      return { error: String(error) };
    }
  });

  expect(result).toEqual({ endpoint: 'https://push.invalid/subscription' });
  expect(await page.evaluate(() => window.revokePushPermission())).toBe(true);
  expect(await page.evaluate(async () =>
    (await navigator.serviceWorker.ready).pushManager.getSubscription())).toBeNull();
});

test('rejects a denied push permission without crashing', async ({ page }, testInfo) => {
  fixtureOnly(testInfo);
  await stubPushDependencies(page, 'denied');

  await page.goto(server.url, { waitUntil: 'networkidle' });
  expect(await page.evaluate(() => window.promptCount)).toBe(0);
  const result = await page.evaluate(async () => {
    try {
      await window.requestPushPermission();
      return 'unexpected-success';
    } catch (error) {
      return error.message;
    }
  });

  expect(result).toBe('Permission denied');
  expect(await page.evaluate(async () =>
    (await navigator.serviceWorker.ready).pushManager.getSubscription())).toBeNull();
});
