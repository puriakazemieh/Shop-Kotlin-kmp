const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const call = (name, input) => JSON.parse(execFileSync('docker',
  ['exec','-i', process.argv[2], 'php', '/tmp/'+name+'.php'],
  {input:JSON.stringify(input || {}), maxBuffer:4*1024*1024, stdio:['pipe','pipe','ignore']}));
(async()=>{
  const {number}=JSON.parse(execFileSync('docker',['exec',process.argv[2],'php','/tmp/cert.php','browser'],{stdio:['ignore','pipe','ignore']}));
  const browser=await chromium.launch({channel:'chrome'});
  try {
    for (const width of [390,1280]) {
      const page=await browser.newPage({viewport:{width,height:840}});
      const url='http://localhost/wp-admin/admin-post.php?action=carmilla_verify';
      await page.route('**/*',async route=>{
        const req=route.request();
        if(req.url()!==url)return route.abort();
        const response=call('relay',{path:url.slice('http://localhost'.length),headers:await req.allHeaders(),body:req.postData()});
        return route.fulfill({...response,body:Buffer.from(response.body,'base64')});
      });
      await page.goto(url);
      for(const valid of [true,false]) {
        await page.getByLabel('شماره گواهی').fill(valid?number:'invalid');
        await page.getByRole('button',{name:'بررسی اعتبار'}).click();
        const result=await page.getByRole('status').innerText({timeout:5000});
        assert.equal(result.includes('QA Verify'),valid);
        assert.equal(result.includes('تأیید نشد'),!valid);
        assert(!result.includes('FixturePrivate'));
        assert(await page.evaluate(()=>document.documentElement.dir==='rtl' && document.documentElement.scrollWidth<=innerWidth));
      }
      await page.close();
      console.log(width,'valid, invalid, RTL, privacy OK');
    }
  } finally { await browser.close(); }
})().catch(err=>{console.error(err.name,err.stack?.match(/page.cjs:\d+/)?.[0]);process.exit(1);});
