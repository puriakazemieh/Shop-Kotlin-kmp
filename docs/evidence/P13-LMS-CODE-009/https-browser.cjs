const { chromium, devices } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const origin = 'https://localhost:18443';
const container = process.argv[2] || '';
assert.match(container, /^queue-[a-z0-9]+-wp$/);
const seedLesson = () => JSON.parse(execFileSync('docker', [
  'exec', '-e', 'CARMILLA_009B_DISPOSABLE=yes', container, 'php', '/tmp/wp-cli.phar',
  '--allow-root', '--url=' + origin, 'eval-file', '/tmp/queue-seed.php',
], {stdio:['ignore','pipe','ignore']}));
let stage = 'setup';
(async () => {
  const seed = seedLesson();
  assert.equal(new URL(seed.url).origin,origin);
  const browser = await chromium.launch({channel:'chrome'});
  const phoneBrowser = await chromium.launch({channel:'chrome'});
  try {
    const saved = [];
    async function device(index) {
      const context = await (index ? phoneBrowser : browser).newContext({
        ...(index ? devices['Pixel 7'] : {viewport:{width:1280,height:840}}),
        ignoreHTTPSErrors:true
      });
      await context.addCookies([{name:seed.name,value:seed.cookies[index],url:origin + '/'}]);
      const page = await context.newPage();
      page.on('response', response => {
        const url = new URL(response.url());
        if (url.pathname.endsWith('/progress') && response.status() === 200)
          saved.push(response.request().postDataJSON());
        if (url.pathname.endsWith('admin-post.php') || url.pathname.endsWith('/progress') || response.request().isNavigationRequest())
          console.log(response.request().resourceType(),response.status());
      });
      const document = await page.goto(seed.url,{timeout:20000,waitUntil:'domcontentloaded'});
      assert.equal(document.status(),200);
      const layout = await page.evaluate(() => ({
        mobile: navigator.maxTouchPoints>0, vw:document.documentElement.clientWidth,
        page:document.documentElement.scrollWidth,
        video: Math.round(document.querySelector('video#cl-video')?.getBoundingClientRect().width || 0)
      }));
      assert.equal(layout.mobile, Boolean(index));
      assert.equal(layout.page, layout.vw);
      assert.ok(layout.video > 0 && layout.video <= layout.vw);
      console.log(layout);
      return page;
    }
    async function start(page,at) {
      await page.locator('.cl-lesson').first().click({timeout:5000});
      const player = page.locator('video#cl-video');
      await player.waitFor({state:'visible',timeout:5000});
      await player.evaluate(v => v.play());
      await page.waitForFunction(t => {
        const v = document.querySelector('video#cl-video');
        return v && !v.paused && v.currentTime >= t;
      },at,{timeout:6500});
    }
    stage = 'play';
    const first = await device(0);
    await start(first,1);
    stage = 'offline';
    await first.context().setOffline(true);
    assert.equal(await first.evaluate(() => navigator.onLine),false);
    await first.evaluate(() => { const v = document.querySelector('video#cl-video'); v.currentTime=3; v.pause(); });
    await first.getByText(/ذخیره نشد/).waitFor({timeout:3000});
    assert.equal(saved.length,0);
    stage = 'retry';
    const retry = first.waitForResponse(r=>r.url().endsWith('/progress'),{timeout:8000});
    await first.context().setOffline(false);
    assert.equal((await retry).status(),200);
    assert.equal(saved[0].lastPositionSeconds,3);
    stage = 'refresh';
    await first.reload();
    assert.equal(await first.locator('.cl-lesson').first().getAttribute('data-resume'),'3');
    stage = 'second session';
    const other = await device(1);
    assert.equal(await other.locator('.cl-lesson').first().getAttribute('data-resume'),'3');
    await start(other,3);
    if (process.env.QA_SNAPSHOT) await other.screenshot({path:process.env.QA_SNAPSHOT});
    await other.evaluate(() => { document.querySelector('video#cl-video').playbackRate=4; });
    stage = 'completion';
    await other.locator('.cl-lesson.cl-done').waitFor({timeout:10000});
    await first.reload();
    assert.equal(await first.locator('.cl-done').count(),1);
    assert.equal(await first.locator('.cl-done').getAttribute('data-resume'),'0');
    assert.equal(saved.filter(x=>x.completed).length,1);
    console.log('two sessions, resume, interruption, retry and completion OK');
  } finally {await Promise.all([browser.close(),phoneBrowser.close()]);}
})().catch(error=>{console.error(stage,error.name,error.message.split('\n')[0]);process.exitCode=1;});
