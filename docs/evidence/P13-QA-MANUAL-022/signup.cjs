const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const call = (name, input) => JSON.parse(execFileSync('docker',
  ['exec','-i', process.argv[2], 'php', '/tmp/'+name+'.php'],
  {input:JSON.stringify(input || {}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
let stage = 'setup';
(async () => {
  const seed = call('signup');
  assert.equal(new URL(seed.url).origin,'http://localhost');
  const browser = await chromium.launch({channel:'chrome'});
  try {
    let fail = false;
    const saved = [];
    async function device(index) {
      const context = await browser.newContext({viewport:{width:index ? 390 : 1280,height:840}});
      await context.addCookies([{name:seed.name,value:seed.cookies[index],url:'http://localhost/'}]);
      const page = await context.newPage();
      await page.route('**/*', async route => {
        const request = route.request();
        const u = new URL(request.url());
        if (u.origin !== 'http://localhost' || !(request.resourceType()==='document' || u.pathname.endsWith('/enroll') ||
            u.pathname.endsWith('course-learn.js') || u.pathname.endsWith('admin-post.php') ||
            u.pathname.endsWith('/progress'))) return route.abort();
        const progress = u.pathname.endsWith('/progress');
        if (fail && progress) return route.abort();
        const response = call('relay',{path:u.pathname+u.search, headers:await request.allHeaders(),body:request.method()==='POST' ? (request.postData() ?? '') : null});
        if (request.resourceType()==='document' || u.pathname.endsWith('/enroll')) console.log(request.resourceType(),response.status);
        if (progress && response.status === 200) saved.push(request.postDataJSON());
        await route.fulfill({...response,body:Buffer.from(response.body,'base64')});
      });
      await page.goto(seed.url,{timeout:20000});
      return page;
    }
    async function start(page,at) {
      await page.locator('.cl-lesson').first().click({timeout:5000});
      await page.waitForFunction(t => {
        const v = document.querySelector('video#cl-video');
        return v && !v.paused && v.currentTime >= t;
      },at,{timeout:6500});
    }
    const page = await device(0);
    page.setDefaultTimeout(5000);
    stage='catalog';
    const item=page.locator('[data-course-id="'+seed.course+'"] a').first();
    console.log('list',await page.locator('[data-course-id]').count(),await item.count(),await page.locator('[data-carmilla-surface]').count(),await page.locator('body').innerText().then(x=>[x.includes('carmilla_courses'),x.includes('Playback')]));
    await item.click();
    stage='signup';
    const signup=page.locator('#cl-enroll');
    await signup.waitFor();
    assert.equal(await page.locator('[data-url]:not([data-url=""])').count(),0);
    const enroll=page.waitForResponse(r=>r.url().endsWith('/enroll'));
    await signup.click();
    assert.equal((await enroll).status(),200);
    stage='playback';
    await page.locator('.cl-lesson[data-playable="1"]').first().waitFor();
    await start(page,1);
    await page.locator('video#cl-video').evaluate(v=>{v.playbackRate=4;});
    await page.locator('.cl-done').waitFor({timeout:12000});
    stage='persisted';
    await page.reload();
    await page.locator('.cl-done').waitFor();
    assert.equal(saved.filter(x=>x.completed).length,1);
    await page.locator('#cl').screenshot({path:__dirname+'/'+process.argv[3]+'.png'});
    console.log('catalog, enrollment, playback, saved completion OK');
  } finally {await browser.close();}
})().catch(error=>{console.error(stage,error.name);process.exitCode=1;});
