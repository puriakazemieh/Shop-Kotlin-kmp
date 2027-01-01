"""Build a separate Chrome real-zoom fixture from the original lesson test."""
from pathlib import Path
import sys

here = Path(__file__).parent
out = Path(sys.argv[1])
seed = (here / 'rtl.php').read_text().replace('/tmp/qa.webm', '/tmp/demo.webm')
seed = seed.replace('// Pipe directly', r"""$track = 'https://example.invalid/demo.en.vtt';
update_post_meta( $id, 'cb_lesson_files_0', [ [ 'url' => $track, 'name' => 'demo.en.vtt' ] ] );
file_put_contents( "$dir/" . hash( 'sha256', $track ) . '.vtt', "WEBVTT\n\n00:00.000 --> 00:02.500\nWelcome to the practice lesson.\n\n00:02.500 --> 00:07.900\nUse your keyboard to play or pause this video.\n" );
// Pipe directly""")
(out / 'zoom.php').write_text(seed)
s = (here / 'rtl.cjs').read_text().replace("call('rtl')", "call('zoom')")
s = s.replace("const browser = await chromium.launch({channel:'chrome'});", """const fs = require('node:fs');
  const dir = fs.mkdtempSync(__dirname+'/profile-');
  fs.mkdirSync(dir+'/Default');
  const zoom = Math.log(2)/Math.log(1.2);
  fs.writeFileSync(dir+'/Default/Preferences', JSON.stringify({profile:{default_zoom_level:zoom},partition:{default_zoom_level:{x:zoom}}}));
  const browser = await chromium.launchPersistentContext(dir,{channel:'chrome', viewport:{width:1024,height:1100}});""")
s=s.replace('await browser.close();','await browser.close(); fs.rmSync(dir,{recursive:true});')
s=s.replace('await browser.newContext({viewport:{width:index ? 360 : 1280,height:840}})','browser')
s=s[:s.index("    stage='RTL")] + """    stage='real page zoom';
    assert.deepEqual(await page.evaluate(()=>[innerWidth,devicePixelRatio]),[512,2]);
""" + s[s.index("    assert.equal(await row.evaluate"):]
s=s.replace('await video.evaluate(v=>v.playbackRate=4);',"""stage='active captions';
    await page.waitForFunction(()=>document.querySelector('#cl-video').textTracks[0]?.activeCues?.length>0,null,{timeout:4000});
    const url = new URL(await video.locator('track').getAttribute('src'));
    const denied=call('relay',{path:url.pathname+url.search,headers:{}});
    assert.equal(denied.status,403);
    assert.ok(!Buffer.from(denied.body,'base64').toString().includes('WEBVTT'));
    console.log('guest captions denied',denied.status);
    const info=await video.evaluate(v=>{
      v.pause();
      return [v.paused,v.textTracks.length,v.textTracks[0].language,v.textTracks[0].activeCues[0].text];
    });
    assert.deepEqual(info.slice(0,3),[true,1,'en']);
    assert.match(info[3],/practice lesson|keyboard/);
    await video.evaluate(v=>v.scrollIntoView({block:'center',behavior:'instant'})); await page.waitForTimeout(350); fs.writeFileSync(__dirname+'/caption-'+process.argv[3]+'.png',Buffer.from((await session.send('Page.captureScreenshot',{format:'png'})).data,'base64'));
    await video.evaluate(v=>{v.playbackRate=4;return v.play()});
    await row.focus();""")
s=s[:s.index('    await page.screenshot')] + """    await row.evaluate(n=>n.scrollIntoView({block:'center',behavior:'instant'}));
    await page.waitForTimeout(350);
    fs.writeFileSync(__dirname+'/focus-'+process.argv[3]+'.png',Buffer.from((await session.send('Page.captureScreenshot',{format:'png'})).data,'base64'));
""" + s[s.index('    assert.ok(bounds'):]
s=s.replace('bounds[1]<=360','bounds[1]<=512').replace('rtl.cjs:', 'zoom.cjs:')
(out / 'zoom.cjs').write_text(s)
