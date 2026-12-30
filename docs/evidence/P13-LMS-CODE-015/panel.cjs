const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const name=process.argv[2];
const call=data=>JSON.parse(execFileSync('docker',['exec','-i',name,'php','/tmp/panel.php'],{input:JSON.stringify(data),maxBuffer:4000000,stdio:['pipe','pipe','ignore']}));
const url='http://localhost/wp-admin/admin.php?page=carmilla-academy';
let stage='setup';
(async()=>{
 const [teacher,student,assigned]=call({op:'init'});
 const browser=await chromium.launch({channel:'chrome'});
 try {
  async function login(uid) {
   const page=await browser.newPage();
   const cookie=Object.entries(call({op:'login',uid})).map(([k,v])=>k+'='+v).join('; ');
   await page.route('**/*',async route=>{
    const req=route.request(),u=new URL(req.url());
    if(u.origin!=='http://localhost'|| !['/wp-admin/admin.php','/wp-admin/admin-post.php'].includes(u.pathname))return route.abort();
    const {status,location,body}=call({uid,path:u.pathname+u.search,cookie,body:req.postData()});
    if(location) {
      const next=new URL(location);
      console.log('redirect',status,next.pathname.slice(0,35));
      if(next.origin!=='http://localhost'||next.pathname!=='/wp-admin/admin.php'){
       if(uid!==student)throw Error('unexpected redirect');
       return route.fulfill({status:403,body:'redirect denied'});
      }
      if(next.pathname==='/wp-admin/admin.php')return route.fulfill({status:200,contentType:'text/html',body:'<script>location.replace('+JSON.stringify(next.href)+')</script>'});
    }
    console.log('response',status);
    return route.fulfill({status,headers:location?{location}:{},contentType:'text/html; charset=UTF-8',body});
   });
   page.setDefaultTimeout(5000);
   return page;
  }
  const admin=await login(1);
  stage='admin';
  const res=await admin.goto(url);
  console.log('admin',res.status());
  assert.equal(res.status(),200);
  await admin.locator('#academy-panel').waitFor();
  const state=id=>call({op:'state',id,student});
  async function save(page,op) {
    stage=op;
    await page.locator('button[value="'+op+'"]').click();
    await page.getByText('تغییرات ذخیره شد.',{exact:true}).waitFor();
  }
  await admin.locator('input[name=course_title]').first().fill('Draft admin');
  await save(admin,'create');
  const id=Number(new URL(admin.url()).searchParams.get('course'));
  assert(id>0);
  assert.equal(state(id)[0],'draft');
  await admin.locator('input[name=course_title]').last().fill('Admin updated');
  await save(admin,'content');
  await admin.locator('input[name=lesson_title]').fill('Sample lesson');
  await save(admin,'lesson');
  await admin.locator('textarea[name=questions]').fill('Example|Yes*|No');
  await save(admin,'quiz');
  await admin.locator('input[name=student]').fill(String(student));
  await save(admin,'access');
  assert.deepEqual(state(id),['draft','Admin updated',true,true,'grant']);
  const select=async x=>admin.locator('input[type=checkbox][value="'+x+'"]').check();
  await select(id);await select(assigned);
  await save(admin,'publish');
  assert.equal(state(id)[0],'publish');
  assert.equal(state(assigned)[0],'publish');
  stage='instructor';
  const editor=await login(teacher);
  console.log(stage,(await editor.goto(url+'&course='+assigned)).status());
  assert.equal(await editor.locator('button[value=create],button[value=access]').count(),0);
  await editor.locator('input[name=course_title]').fill('Teacher updated');
  await save(editor,'content');
  assert.equal(state(assigned)[1],'Teacher updated');
  await editor.goto(url+'&course='+id);
  assert.equal(await editor.locator('button[value=content]').count(),0);
  stage='student';
  const learner=await login(student);
  const denied=await learner.goto(url);
  assert([403,404].includes(denied.status()));
  stage='invalid quiz';
  await admin.goto(url+'&course='+id);
  await admin.locator('textarea[name=questions]').fill('Example|A|B');
  const rejected=admin.waitForResponse(r=>r.url().includes('admin-post.php'));
  await admin.locator('button[value=quiz]').click();
  assert.equal((await rejected).status(),400);
  await admin.goto(url+'&course='+id);
  assert.equal(await admin.locator('textarea[name=questions]').inputValue(),'Example|Yes*|No');
  await select(id);await save(admin,'draft');
  assert.equal(state(id)[0],'draft');
  await select(id);await save(admin,'trash');
  assert.equal(state(id)[0],'trash');
  console.log('draft, edit, publish 2, lessons, quiz, grant, teacher, student, trash OK');
 } finally {await browser.close();}
})().catch(e=>{console.error(stage,e.name,e.stack?.match(/panel.cjs:\d+/)?.[0]);process.exit(1);});
