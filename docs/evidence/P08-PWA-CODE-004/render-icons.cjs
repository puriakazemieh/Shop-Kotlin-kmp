// Render the same lettermark as the Persian app using its bundled font.
const fs = require('node:fs');
const { chromium } = require('playwright');
const root = 'composeApp/src/webMain/resources';
(async () => {
  const browser = await chromium.launch({ channel: process.env.CHROME_CHANNEL || undefined });
  try {
    const page = await browser.newPage();
    const font = fs.readFileSync(root + '/typeface_fa.ttf').toString('base64');
    for (const size of [192, 512]) {
      const png = await page.evaluate(async ({ size, font }) => {
        const face = new FontFace('Shop', 'url(data:font/ttf;base64,' + font + ')');
        document.fonts.add(await face.load());
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#20305c';
        ctx.fillRect(0, 0, size, size);
        ctx.font = 'bold ' + size * 0.78 + 'px Shop';
        ctx.fillStyle = 'white';
        const glyph = 'ک';
        const box = ctx.measureText(glyph);
        ctx.fillText(glyph, (size + box.actualBoundingBoxLeft - box.actualBoundingBoxRight) / 2,
          (size + box.actualBoundingBoxAscent - box.actualBoundingBoxDescent) / 2);
        return canvas.toDataURL().split(',')[1];
      }, { size, font });
      fs.writeFileSync(root + '/icon-' + size + '.png', Buffer.from(png, 'base64'));
    }
  } finally {
    await browser.close();
  }
})();
