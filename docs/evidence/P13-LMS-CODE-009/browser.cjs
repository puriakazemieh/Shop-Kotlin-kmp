const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const fixturePrefix = process.env.QA_FIXTURE_PREFIX || '';
assert.match(fixturePrefix, /^(?:[a-z0-9]+-)*$/);
const call = (name, input) => JSON.parse(execFileSync('docker',
  ['exec','-i','-e','CARMILLA_009B_DISPOSABLE=yes', process.argv[2], 'php', '/tmp/'+fixturePrefix+name+'.php'],
  {input:JSON.stringify(input || {}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
let stage = 'setup';
(async () => {
  const seed = call('seed');
  assert.equal(new URL(seed.url).origin,'http://localhost');
  const browser = await chromium.launch({channel:'chrome'});
  const phoneBrowser = await chromium.launch({channel:'chrome'});
  try {
    const saved = [];
    async function device(index) {
      const context = await (index ? phoneBrowser : browser).newContext({viewport:{width:index ? 390 : 1280,height:840},hasTouch:!!index});
      await context.addCookies([{name:seed.name,value:seed.cookies[index],url:seed.url.split('/courses/')[0]+'/'}]);
      const page = await context.newPage();
      await page.route('**/*', async route => {
        const request = route.request();
        const u = new URL(request.url());
        if (u.origin !== 'http://localhost' || !(u.pathname.startsWith('/courses/') ||
            u.pathname.endsWith('course-learn.js') || u.pathname.endsWith('admin-post.php') ||
            u.pathname.endsWith('/progress'))) return route.abort();
        const progress = u.pathname.endsWith('/progress');
        if (progress && !await page.evaluate(() => navigator.onLine)) return route.abort();
        const response = call('relay',{path:u.pathname+u.search, headers:await request.allHeaders(),body:request.postData()});
        console.log(request.resourceType(),response.status);
        if (progress && response.status === 200) saved.push(request.postDataJSON());
        await route.fulfill({...response,body:Buffer.from(response.body,'base64')});
      });
      await page.goto(seed.url,{timeout:20000});
      return page;
    }
    async function start(page,at) {
      await page.locator('.cl-lesson').first().click({timeout:5000});
      const player = page.locator('video#cl-video');
      await player.waitFor({state:'visible',timeout:5000});
      if (await player.evaluate(v => v.paused)) await player.click();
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
    await first.evaluate(() => { const v = document.querySelector('video'); v.currentTime=3; v.pause(); });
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
    await other.evaluate(() => { document.querySelector('video').playbackRate=4; });
    stage = 'completion';
    await other.locator('.cl-lesson.cl-done').waitFor({timeout:10000});
    await first.reload();
    assert.equal(await first.locator('.cl-done').count(),1);
    assert.equal(await first.locator('.cl-done').getAttribute('data-resume'),'0');
    assert.equal(saved.filter(x=>x.completed).length,1);
    console.log('two sessions, resume, interruption, retry and completion OK');
  } finally {await Promise.all([browser.close(),phoneBrowser.close()]);}
})().catch(error=>{console.error(stage,error.name);process.exitCode=1;});
