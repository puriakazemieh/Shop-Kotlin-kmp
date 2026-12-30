const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const origin = 'http://127.0.0.1:' + (process.env.QA_PORT || 18771);

(async () => {
  const browser = await chromium.launch({
    channel: process.env.CHROME_CHANNEL || 'chrome',
    args: ['--use-angle=swiftshader','--enable-unsafe-swiftshader','--no-proxy-server'],
  });
  try {
    for (const [mode, query, sku, port, endpoint] of [
      ['spring','?api=spring','academy','8081','/api/v1/manifest'],
      ['wp','','carmila','8080','/wp-json/carmilla/v1/client-manifest'],
    ]) {
      const page = await browser.newPage({serviceWorkers:'block'});
      const errors = [];
      const hits = [];
      page.on('pageerror', e => errors.push(e.name));
      await page.route('**/*', req => {
        const url = new URL(req.request().url());
        if (url.origin === origin) return req.continue();
        const headers = {'Access-Control-Allow-Origin':origin, 'Access-Control-Allow-Credentials':'true'};
        if (req.request().method() === 'OPTIONS') return req.fulfill({status:204,headers});
        if (url.pathname.endsWith('manifest')) {
          hits.push([url.hostname,url.port,url.pathname]);
          return req.fulfill({headers,json:{
            schemaVersion:1, manifestVersion:'1.0.1', tenantId:'local-default',
            backendProfile:mode === 'wp' ? 'WORDPRESS' : 'SPRING',
            features:{'commerce.core':true,'content.blog':true},
          }});
        }
        return req.fulfill({status:401,headers});
      });
      const base = origin + '/' + query;
      await page.goto(base + '#/admin/orders');
      for (let run=0;run<2;run++) {
        if (run) await page.reload();
        await page.locator('canvas').first().waitFor({timeout:20000});
        await page.waitForURL(base+'#/login',{timeout:15000});
        assert.equal(await page.evaluate(()=>window.appConfig.sku),sku);
        assert.equal(await page.locator('#pwa-manifest').getAttribute('href'),'./manifest-'+mode+'.json');
        assert.equal(hits.length,run+1);
        assert.deepEqual(hits.at(-1),['localhost',port,endpoint]);
      }
      assert.deepEqual(errors,[]);
      console.log(mode,sku,endpoint,'login and reload PASS');
      await page.close();
    }
  } finally { await browser.close(); }
})();
