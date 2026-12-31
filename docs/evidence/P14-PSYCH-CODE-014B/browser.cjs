const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const call = (name, input) => JSON.parse(execFileSync('docker',
  ['exec','-i', process.argv[2], 'php', '/tmp/'+name+'.php'],
  {input:JSON.stringify(input || {}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
let stage = 'seed';
(async () => {
  const { name, value, url } = call('quiz');
  const origin = 'http://localhost';
  assert.equal(new URL(url).origin, origin);
  const server = require('node:http').createServer(async (req,res)=>{
    try {
      if (req.headers['sec-fetch-dest'] !== 'document') return res.writeHead(404).end();
      const chunks = [];
      for await (const chunk of req) chunks.push(chunk);
      const raw = Buffer.concat(chunks).toString();
      const r = call('relay144',{path:req.url,headers:req.headers,body:raw || null});
      console.log(req.method,r.status);
      if (r.status === 303) {
        const location = new URL(r.headers.location,origin);
        assert.equal(location.origin,origin);
        r.headers.location = local + location.pathname + location.search;
      }
      res.writeHead(r.status,r.headers);
      res.end(Buffer.from(r.body,'base64').toString().replaceAll(origin+'/',local+'/'));
    } catch { res.writeHead(500).end(); }
  });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const local = 'http://127.0.0.1:'+server.address().port;
  const browser = await chromium.launch({channel:'chrome'});
  try {
    const context = await browser.newContext({javaScriptEnabled:false,viewport:{width:390,height:844}});
    await context.addCookies([{name,value,url:local+'/'}]);
    const page = await context.newPage();
    page.setDefaultTimeout(6000);
    await page.route('**/*', route => route.request().url().startsWith(local+'/') ? route.continue() : route.abort());
    stage='initial';
    await page.goto(url.replace(origin,local));
    const form = page.locator('[data-carmilla-questionnaire]');
    assert.equal(await form.count(),1);
    assert(!/score=|پایان تمرین/.test(await form.innerHTML()));
    const first = form.getByRole('radio').first();
    await first.check();
    stage='save';
    await form.locator('[value="save"]').click();
    await page.getByText('پاسخ‌های ذخیره‌شده بازیابی شدند.').waitFor();
    await page.reload();
    assert(await first.isChecked());
    stage='submit';
    await form.getByRole('radio').last().check();
    await form.locator('[value="submit"]').click();
    await page.getByText('پایان تمرین',{exact:true}).first().waitFor();
    assert.equal(await form.count(),0);
    console.log('zero choice, save, refresh, final OK');
  } finally { await browser.close(); server.close(); }
})().catch(()=>{ console.error('failed at',stage);process.exitCode=1; });
