const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const call = (name, input) => JSON.parse(execFileSync('docker',
  ['exec','-i', process.argv[2], 'php', '/tmp/'+name+'.php'],
  {input:JSON.stringify(input || {}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
let stage = 'setup';
(async () => {
  const seed = call('rtl');
  assert.equal(new URL(seed.url).origin,'http://localhost');
  const browser = await chromium.launch({channel:'chrome'});
  try {
    const saved = [];
    async function device(index) {
      const context = await browser.newContext({viewport:{width:index ? 360 : 1280,height:840}});
      await context.addCookies([{name:seed.name,value:seed.cookies[index],url:seed.url.split('/courses/')[0]+'/'}]);
      const page = await context.newPage();
      await page.route('**/*', async route => {
        const request = route.request();
        const u = new URL(request.url());
        if (u.origin==='http://localhost' && /^\/wp-content\/themes\/(carmilla-theme|twentytwentyfour)\/([a-z0-9_-]+\/)*[a-z0-9_.-]+\.css$/i.test(u.pathname)) {
          const body=execFileSync('docker',['exec',process.argv[2],'cat','/var/www/html'+u.pathname]);
          return route.fulfill({contentType:'text/css',body});
        }
        if (u.origin !== 'http://localhost' || !(u.pathname.startsWith('/courses/') ||
            u.pathname.endsWith('course-learn.js') || u.pathname.endsWith('admin-post.php') ||
            u.pathname.endsWith('/progress'))) return route.abort();
        const progress = u.pathname.endsWith('/progress');
        const response = call('relay',{path:u.pathname+u.search, headers:await request.allHeaders(),body:request.postData()});
        console.log(request.resourceType(),response.status);
        if (progress && response.status === 200) saved.push(request.postDataJSON());
        await route.fulfill({...response,body:Buffer.from(response.body,'base64')});
      });
      await page.goto(seed.url,{timeout:20000});
      return page;
    }
    const page = await device(1);
    page.setDefaultTimeout(5000);
    stage='video name';
    const video = page.locator('#cl-video');
    assert.ok(await video.getAttribute('aria-label'));
    const row = page.locator('.cl-lesson').first();
    const title = await row.innerText();
    assert.match(title,/تمرین/);
    stage='RTL and text resize';
    await page.locator('#cl, #cl *').evaluateAll(nodes=>{
      const sizes=nodes.map(n=>parseFloat(getComputedStyle(n).fontSize));
      nodes.forEach((n,i)=>n.style.fontSize=(sizes[i]*2)+'px');
    });
    assert.equal(await row.evaluate(n=>getComputedStyle(n).direction),'rtl');
    assert.ok(await row.evaluate(n=>[n,...n.querySelectorAll('*')].every(x=>x.scrollWidth<=x.clientWidth+1 || !x.clientWidth)));
    assert.ok(await row.evaluate(n=>n.getBoundingClientRect().right<=innerWidth && n.getBoundingClientRect().left>=0));
    stage='accessible name';
    const session=await page.context().newCDPSession(page);
    const tree=async()=> (await session.send('Accessibility.getFullAXTree')).nodes.filter(n=>!n.ignored);
    assert.ok((await tree()).some(n=>n.role.value==='button' && n.name?.value.includes('تمرین')));
    stage='keyboard';
    await row.focus();
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    assert.ok(await row.evaluate(n=>document.activeElement===n));
    await page.keyboard.press(process.argv[3]==='plugin'?'Space':'Enter');
    await page.waitForFunction(()=>!document.querySelector('#cl-video').paused,null,{timeout:7000});
    await video.evaluate(v=>v.playbackRate=4);
    stage='completion';
    await page.locator('.cl-done').waitFor({timeout:12000});
    assert.equal(saved.filter(x=>x.completed).length,1);
    assert.ok((await tree()).some(n=>n.role.value==='status'));
    assert.ok((await tree()).some(n=>n.role.value==='button' && n.name?.value.includes('تکمیل')));
    const bounds=await row.evaluate(n=>{
      const r=n.getBoundingClientRect();
      return [r.left,r.right,r.top,r.bottom,document.querySelector('.bottom-nav')?.getBoundingClientRect().top??innerHeight,scrollX];
    });
    console.log('bounds',bounds);
    await page.screenshot({clip:{x:0,y:Math.max(0,bounds[2]),width:360,height:Math.min(bounds[3],840)-Math.max(0,bounds[2])},path:__dirname+'/'+process.argv[3]+'.png'});
    assert.ok(bounds[0]>=0 && bounds[1]<=360 && bounds[2]>=0 && bounds[3]<=bounds[4]);
    console.log('RTL, 200%, keyboard, Chrome AX, completion OK');
  } finally {await browser.close();}
})().catch(error=>{console.error(stage,error.name,error.stack?.match(/rtl.cjs:\d+/)?.[0]);process.exitCode=1;});
