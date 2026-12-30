const { chromium } = require('playwright');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ channel:'chrome', args:['--ignore-certificate-errors-spki-list='+process.env.PIN] });
  try {
    const page = await browser.newPage({ serviceWorkers: 'block' });
    await page.route('**/*', route => route.request().resourceType() === 'document' ? route.continue() : route.abort());
    const messages = [];
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('Log.enable');
    cdp.on('Log.entryAdded', ({entry}) => messages.push(entry.text));
    page.on('console', message => messages.push(message.text()));
    const proxy = 'https://127.0.0.1:19443/';
    const response = await page.goto(proxy);
    assert.equal(await page.title(), 'kmp-shop');
    const headers = response.headers();
    assert.equal(headers['content-security-policy'], "frame-ancestors 'none';");
    assert.equal(headers['x-frame-options'], 'DENY');
    assert.equal(headers['x-content-type-options'], 'nosniff');
    assert.equal(headers['referrer-policy'], 'strict-origin-when-cross-origin');
    assert(!messages.some(text => /frame-ancestors/i.test(text)));
    await page.route('**/parent', route => route.fulfill({contentType:'text/html', body:'<body></body>'}));
    await page.goto('http://127.0.0.1:19080/parent');
    await page.setContent('<iframe src="http://127.0.0.1:19080/"></iframe>');
    assert.equal(await page.frames()[1].title(), 'kmp-shop');
    await page.goto(proxy+"parent");
    await page.setContent('<iframe src="'+proxy+'"></iframe>');
    await cdp.send("Page.getFrameTree");
    assert(!page.frames().some(frame => frame.url() === proxy));
    assert(messages.some(text => text.includes("frame-ancestors 'none'")), JSON.stringify(messages));
    console.log(browser.version(), 'PASS direct, unprotected iframe allowed, HTTPS proxy iframe denied by CSP');
  } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exitCode=1;});
