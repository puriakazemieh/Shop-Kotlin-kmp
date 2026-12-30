// Run against the locally served JS distribution. Only the API is simulated.
const {chromium} = require('playwright');
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const origin = 'http://127.0.0.1:' + (process.env.QA_PORT || 18771);
const output = process.env.QA_CAPTURE || '.artifacts/routing';
fs.mkdirSync(output, {recursive:true});

(async () => {
  const browser = await chromium.launch({
    channel: process.env.CHROME_CHANNEL || undefined,
    args: ['--no-proxy-server', '--enable-unsafe-swiftshader', '--use-angle=swiftshader'],
  });
  try {
    for (const width of [1080,390]) {
      for (const route of ['admin/orders','checkout']) {
        const page = await browser.newPage({viewport:{width,height:750}, serviceWorkers:'block'});
        const errors = [];
        let manifests = 0;
        page.on('pageerror', e => errors.push(e.name));
        const headers = {
          'Access-Control-Allow-Origin': origin,
          'Access-Control-Allow-Credentials': 'true',
          'Access-Control-Allow-Headers': '*',
          'Access-Control-Allow-Methods': 'GET,POST,OPTIONS',
        };
        await page.route('**/*', request => {
          const url = new URL(request.request().url());
          if (url.origin === origin) return request.continue();
          if (request.request().method() === 'OPTIONS') return request.fulfill({status:204,headers});
          if (url.pathname === '/wp-json/carmilla/v1/client-manifest') {
            manifests++;
            return request.fulfill({headers, json:{
              schemaVersion:1, manifestVersion:'1.0.1', tenantId:'local-default',
              backendProfile:'WORDPRESS',
              features:{'commerce.core':false,'commerce.physical':false,'content.blog':true},
            }});
          }
          return request.fulfill({status:401,headers});
        });
        const response = await page.goto(origin + '/#/' + route);
        assert.equal(response.status(),200);
        const capture = async name => {
          await page.locator('canvas').first().waitFor({state:'visible'});
          await page.waitForTimeout(1500);
          return page.screenshot({path:path.join(output,width+'-'+name+'.png')});
        };
        if (route === 'admin/orders') {
          for (const key of ['login','reload']) {
            if (key === 'reload') await page.reload();
            await page.waitForURL(origin+'/#/login');
            await capture(key);
            assert.equal(page.url(),origin+'/#/login');
          }
        } else {
          await page.waitForURL(origin+'/');
          const message = await capture('disabled');
          await page.mouse.click(width/2,395);
          const home = await capture('home');
          assert.notDeepEqual(message,home,'Return button did not change the canvas');
        }
        assert.ok(manifests>0);
        assert.deepEqual(errors,[]);
        console.log(width,route,'PASS',browser.version());
        await page.close();
      }
    }
  } finally { await browser.close(); }
})();
