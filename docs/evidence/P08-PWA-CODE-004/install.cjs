const { chromium } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
  for (const host of ['wp','spring']) {
    const browser = await chromium.launchPersistentContext('', { channel: process.env.CHROME_CHANNEL || undefined });
    try {
      const page = await browser.newPage();
      const protocol = await page.context().newCDPSession(page);
      await protocol.send('Page.enable');
      await page.goto('http://127.0.0.1:18771/' + (host === 'spring' ? '?api=spring' : ''));
      await page.evaluate(() => navigator.serviceWorker.ready.then(() => true));
      const manifest = await protocol.send('Page.getAppManifest');
      assert.ok(manifest.url.endsWith('/manifest-' + host + '.json'));
      assert.deepEqual(manifest.errors, []);
      const { installabilityErrors } = await protocol.send('Page.getInstallabilityErrors');
      console.log(host, installabilityErrors);
      assert.deepEqual(installabilityErrors, []);
      await page.close();
    } finally {
      await browser.close();
    }
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
