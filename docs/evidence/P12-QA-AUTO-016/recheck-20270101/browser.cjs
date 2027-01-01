const { chromium } = require(process.cwd() + '/node_modules/playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const dir = __dirname;
const read = (name) => fs.readFileSync(path.join(dir,name),'utf8').trim();
const base = read('origin');
const seed = JSON.parse(read('product.json'));
const wp = read('name')+'-wp';

(async () => {
 const browser = await chromium.launch({channel:'chrome', headless:true});
 try {
  const context = await browser.newContext({viewport:{width:1260,height:900}});
  const page = await context.newPage();
  await page.goto(base+'/wp-login.php');
  await page.locator('#user_login').fill('qa_admin');
  await page.locator('#user_pass').fill(read('login'));
  await page.locator('#wp-submit').click();
  await page.waitForURL('**/wp-admin/**');
  for (const host of ['theme','plugin','both']) {
   execFileSync('docker',['exec',wp,'php','/tmp/p12-switch.php',host]);
   execFileSync('docker',['exec',wp,'php','/tmp/p12-seed.php']);
   const panel = host==='plugin'?'carmilla-plugin-builder':'carmilla-theme-builder';
   const url = base+'/wp-admin/admin.php?page='+panel;
   try {
    await page.goto(url);
    await page.locator('input[name=appName]').fill('Phase 12 '+host);
    await page.locator('input[name=bundleId]').fill('org.example.p12.'+host);
    await page.locator('button[value=save_brand]').click();
    assert.match(await page.locator('.notice-success').allTextContents().then(a=>a.join(' ')),/BRAND_SAVED/);
    const android = page.locator('form').filter({has:page.locator('input[name=target][value=android]')});
    const ios = page.locator('form').filter({has:page.locator('input[name=target][value=ios]')});
    assert.equal(await ios.locator('button[value=submit_job]').isDisabled(),true);
    await android.locator('button[value=preview]').click();
    const preview = JSON.parse(await page.locator('.wrap pre').first().textContent());
    assert.equal(preview.appName,'Phase 12 '+host);
    assert.equal(preview.mode,'MOCK_ONLY');
    assert.equal(preview.origin,base);
    await page.screenshot({path:path.join(dir,'wizard-'+host+'.png')});
    await page.locator('button[value=pair]').click();
    assert.match(await page.locator('.notice-success').allTextContents().then(a=>a.join(' ')),/PAIRED/);
    await android.locator('button[value=submit_job]').click();
    const table=page.locator('table.widefat').filter({hasText:'Job ID'});
    assert.match(await table.textContent(),/QUEUED/);
    assert.match(await table.textContent(),/MOCK_RUNNER/);
    console.log(host,'wizard, brand saved, preview, unpurchased iOS disabled, job labeled MOCK_RUNNER PASS');
   } catch(e) { console.log(host,'wizard FAIL',String(e).split('\n')[0]); process.exitCode=1; }
   try {
    const api=base+'/wp-json/carmilla/v1/';
    const manifest=await context.request.get(api+'client-manifest');
    assert.equal(manifest.status(),200);
    const m=await manifest.json();
    assert.equal(m.hostMode, host==='both'?'co-install':host);
    const products=await context.request.get(api+'api/products');
    assert.equal(products.status(),200);
    const product=(await products.json()).content.find(item=>item.id===seed.id);
    assert.equal(product.minPrice,450000);
    await page.goto(base+seed.path);
    assert.match(await page.locator('body').innerText(),/Phase 12 Synthetic Product/);
    await page.screenshot({path:path.join(dir,'store-'+host+'.png')});
    console.log(host,'HTTP manifest, storefront product and canonical price PASS');
    await page.goto(base+'/wp-admin/admin.php?page=carmilla-settings');
    const form=page.locator('form').filter({has:page.locator('input[name=action][value=carmilla_save_feature_toggles]')});
    const commerce=form.locator('input[name="cb_manifest_features[commerce.core]"]');
    await commerce.uncheck();
    await form.locator('button[type=submit]').click();
    assert.equal(await (await context.request.get(api+'api/products')).status(),403);
    await page.goto(base+'/wp-admin/admin.php?page=carmilla-settings');
    await commerce.check();
    await form.locator('button[type=submit]').click();
    const restored=await context.request.get(api+'api/products');
    assert.equal(restored.status(),200);
    assert.equal((await restored.json()).content.find(item=>item.id===seed.id).minPrice,450000);
    console.log(host,'real admin toggle OFF -> HTTP 403 -> ON -> same Woo record PASS');
   } catch(e) { console.log(host,'store/lifecycle FAIL',String(e).split('\n')[0]); process.exitCode=1; }
  }
 } finally { await browser.close(); }
})().catch(e=>{console.log(e.message);process.exitCode=1;});
