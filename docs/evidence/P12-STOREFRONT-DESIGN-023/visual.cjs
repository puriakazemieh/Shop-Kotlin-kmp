const { chromium } = require('playwright');
const fs = require('node:fs');
const { createHash } = require('node:crypto');
const assert = require('node:assert/strict');
const [, , root, dest] = process.argv;
const {css, views} = JSON.parse(fs.readFileSync(root + '/views.json'));
fs.mkdirSync(dest, {recursive:true});
(async () => {
  const browser = await chromium.launch({channel:'chrome'});
  try {
    console.error(browser.version());
    const page = await browser.newPage();
    await page.route('**/*', route => route.abort());
    for (const width of [390,1280]) {
      await page.setViewportSize({width,height:844});
      for (const [state, parts] of Object.entries(views)) {
        for (const [part, html] of Object.entries(parts)) {
          await page.setContent(`<!doctype html><html lang="fa" dir="rtl"><style>${css}</style><body>${html}</body></html>`);
          const view = page.locator('[data-storefront-contract="1"]');
          assert.equal(await view.getAttribute('data-state'),state);
          assert.equal(await view.getAttribute('dir'),'rtl');
          assert(await view.isVisible());
          assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
          await page.evaluate(async () => {
            await document.fonts.ready;
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
          });
          const name = [width,part,state].join('-')+'.png';
          const bytes = await page.screenshot({path:dest+'/'+name,fullPage:true,animations:'disabled'});
          console.log(createHash('sha256').update(bytes).digest('hex'),' '+name);
        }
      }
    }
    assert.equal(fs.readdirSync(dest).length,30);
  } finally { await browser.close(); }
})();
