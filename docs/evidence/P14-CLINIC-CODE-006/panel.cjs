const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');

(async () => {
  const [encoded, result] = execFileSync('docker',
    ['exec', '-e', 'REVIEW_006=screenshot', process.argv[2], 'php', '/tmp/review.php'],
    { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).split('\n');
  assert(result.endsWith('approval OK'));
  const panel = Buffer.from(encoded, 'base64').toString('utf8');
  assert(!/nonce|PRIVATE-REF|<script|type="hidden"/i.test(panel));
  const browser = await chromium.launch({channel: 'chrome'});
  try {
    const page = await browser.newPage({javaScriptEnabled: false, viewport: {width: 375, height: 800}});
    await page.route('**/*', route => route.abort());
    await page.setContent('<html dir="rtl" lang="fa"><body>' + panel + '</body></html>');
    const box = page.locator('#carmilla-review .inside');
    assert.equal(await box.locator('input').count(), 1);
    await box.screenshot({path: __dirname + '/panel.png'});
    console.log(result);
  } finally { await browser.close(); }
})().catch(() => { console.error('Review panel verification failed'); process.exitCode = 1; });
