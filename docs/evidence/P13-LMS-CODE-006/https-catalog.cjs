const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { join } = require('node:path');
const { mkdirSync } = require('node:fs');

const origin = 'https://localhost:18443';
const api = '/wp-json/carmilla/v1/api/courses';
const slug = 'catalog-qa-course';
const container = process.argv[2] || '';
const output = process.argv[3];
assert.match(container, /^queue-[a-z0-9]+-wp$/);
assert.ok(output);
mkdirSync(output, { recursive: true });
const spki = process.env.QA_SPKI;
assert.match(spki || '', /^[a-zA-Z0-9+/]+=*$/);

function wordpress(args) {
  execFileSync('docker', ['exec', container, ...args], {stdio:'ignore'});
}

function wp(args) {
  wordpress(['php', '/tmp/wp-cli.phar', '--allow-root', '--url=' + origin, ...args]);
}

const setAccess = (licensed, enabled) => {
  const skus = ['sku_theme_base','sku_plugin_base','sku_commerce'];
  if (licensed) skus.push('sku_academy');
  wp(['option','update','carmilla_license_claims',JSON.stringify({status:'active',site_url:origin,skus}),'--format=json']);
  wp(['option','update','cb_manifest_features',JSON.stringify({'academy.core':enabled,'academy.courses':enabled}),'--format=json']);
};

async function verify(browser, host, scenario) {
  const allowed = scenario === 'enabled';
  const context = await browser.newContext({viewport:{width:1280,height:950},ignoreHTTPSErrors:true});
  try {
    for (const [path, expected] of [[api + '/' + slug, allowed ? 200 : 403], ['/courses/' + slug + '/', allowed ? 200 : 404]]) {
      const r = await context.request.get(origin + path);
      assert.equal(r.status(), expected, host + ' ' + scenario + ' ' + path);
      assert.equal((await r.text()).includes('Catalog QA Course'), allowed);
    }
    const page = await context.newPage();
    const queried = [];
    page.on('request', request => {
      if (new URL(request.url()).pathname.startsWith(api)) queried.push(request);
    });
    const manifest = page.waitForResponse(r => new URL(r.url()).pathname.endsWith('/client-manifest'));
    await page.goto(origin + '/qa-client/', {waitUntil:'domcontentloaded'});
    assert.equal((await manifest).status(), 200);
    await page.locator('canvas').first().waitFor({timeout:18000});
    await page.waitForTimeout(2000);
    await page.mouse.click(1239,162);
    await page.waitForTimeout(850);
    if (allowed) {
      const list = page.waitForResponse(r => new URL(r.url()).pathname === api);
      await page.mouse.click(690,240);
      const listing = await list;
      assert.equal(listing.status(),200);
      assert.match(await listing.text(), /Catalog QA Course/);
      await page.waitForTimeout(850);
      const detail = page.waitForResponse(r => new URL(r.url()).pathname === api + '/' + slug);
      await page.mouse.click(960,119);
      const item = await detail;
      assert.equal(item.status(),200);
      assert.match(await item.text(), /Catalog QA Course/);
    } else {
      assert.equal(queried.length,0, 'disabled curriculum must not send requests');
    }
    await page.waitForTimeout(650);
    await page.screenshot({path:join(output, host + '-' + scenario + '.png')});
    console.log(host, scenario, allowed ? 'app catalog and detail 200; direct catalog visible' : 'no client requests; direct REST 403 and page 404');
  } finally {
    await context.close();
  }
}

(async () => {
  const browser = await chromium.launch({channel:'chrome',args:[
    '--use-angle=swiftshader','--enable-unsafe-swiftshader',
    '--ignore-certificate-errors-spki-list=' + spki,
  ]});
  try {
    for (const host of ['theme','plugin','both']) {
      wordpress(['php','/tmp/switch.php',host]);
      for (const [scenario, licensed, enabled] of [['enabled',true,true],['disabled',true,false],['unlicensed',false,true]]) {
        setAccess(licensed, enabled);
        if (scenario === 'enabled') wp(['rewrite','flush']);
        await verify(browser, host, scenario);
      }
    }
  } finally {
    setAccess(true, true);
    await browser.close();
  }
})().catch(error => {
  console.error(error.name, error.message.split('\n')[0]);
  process.exitCode = 1;
});
