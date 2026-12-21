/**
 * Full 5-Journey Interactive Touch UI Verification for PRE-Foundation build (9ab5ff85)
 * Task: P02-QA-MANUAL-017
 *
 * Strictly targets emulator-5558 (never touches physical device RZCT30TXDFB).
 * Uses a stateful synthetic HTTP backend on 0.0.0.0:8080 (10.0.2.2:8080 in emulator).
 */

const http = require('http');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const TARGET_SERIAL = process.env.ANDROID_SERIAL || 'emulator-5558';
const APK_PATH = path.resolve('.artifacts/wt-pre-foundation-19e622bf/composeApp/build/outputs/apk/carmila/debug/composeApp-carmila-debug.apk');
const outDir = path.join(__dirname, 'ui_pre_9ab5ff85');
fs.mkdirSync(outDir, { recursive: true });

const UNIT_PRICE = 200000.0;
const requestLog = [];
let clearCartCount = 0;
let loginCount = 0;

function makeFullCart(qty = 2) {
  return {
    items: [
      {
        id: 1,
        variantId: 501,
        qty,
        productId: 101,
        productTitle: 'ساعت هوشمند کارمیلا مدل X1',
        productSlug: 'carmilla-smartwatch-x1',
        imageUrl: 'http://10.0.2.2:8080/images/x1.png',
        options: { color: 'مشکی' },
        price: UNIT_PRICE,
        compareAtPrice: 300000.0,
        availableQty: 15,
        savedForLater: false,
        active: true,
        lineTotal: UNIT_PRICE * qty
      }
    ],
    savedForLater: [],
    subtotal: UNIT_PRICE * qty,
    totalQty: qty,
    discountAmount: 0.0,
    total: UNIT_PRICE * qty,
    appliedDiscountCode: null,
    updatedAt: new Date().toISOString()
  };
}

function makeEmptyCart() {
  return {
    items: [],
    savedForLater: [],
    subtotal: 0.0,
    totalQty: 0,
    discountAmount: 0.0,
    total: 0.0,
    appliedDiscountCode: null,
    updatedAt: new Date().toISOString()
  };
}

function recomputeCart(state) {
  let subtotal = 0;
  let totalQty = 0;
  for (const item of state.items) {
    item.lineTotal = item.price * item.qty;
    subtotal += item.lineTotal;
    totalQty += item.qty;
  }
  state.subtotal = subtotal;
  state.totalQty = totalQty;
  state.total = Math.max(0, subtotal - (state.discountAmount || 0));
  state.updatedAt = new Date().toISOString();
  return state;
}

let cartState = makeEmptyCart();

function runAdb(cmd, retries = 2) {
  const full = `adb -s ${TARGET_SERIAL} ${cmd}`;
  console.log(`[ADB] ${full}`);
  try {
    return execSync(full, { encoding: 'utf-8', timeout: 90000 });
  } catch (e) {
    if (retries > 0 && /cannot connect to daemon|tcp:5037|device offline/i.test(String(e.message))) {
      console.warn(`[WARN] transient adb error, retrying (${retries} left)...`);
      try { execSync('adb start-server', { timeout: 15000 }); } catch (_) {}
      return runAdb(cmd, retries - 1);
    }
    throw e;
  }
}

function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }

function readBody(req) {
  return new Promise(resolve => {
    let data = '';
    req.on('data', c => { data += c; });
    req.on('end', () => { try { resolve(data ? JSON.parse(data) : {}); } catch (_) { resolve({}); } });
  });
}

function parseNodes(xml) {
  const nodes = [];
  const re = /<node\s+([^>]*?)\/?>/g;
  let m;
  while ((m = re.exec(xml)) !== null) {
    const a = m[1];
    const get = k => { const am = a.match(new RegExp(`${k}="([^"]*)"`)); return am ? am[1] : ''; };
    const bm = get('bounds').match(/\[(\d+),(\d+)\]\[(\d+),(\d+)\]/);
    if (!bm) continue;
    const x1 = +bm[1], y1 = +bm[2], x2 = +bm[3], y2 = +bm[4];
    nodes.push({
      text: get('text').trim(), desc: get('content-desc').trim(), cls: get('class'),
      clickable: get('clickable') === 'true', x1, y1, x2, y2,
      cx: Math.round((x1 + x2) / 2), cy: Math.round((y1 + y2) / 2)
    });
  }
  return nodes;
}

function capture(name) {
  const xmlPath = path.join(outDir, `${name}.xml`);
  const pngPath = path.join(outDir, `${name}.png`);
  try {
    runAdb(`shell uiautomator dump /sdcard/${name}.xml`);
    runAdb(`pull /sdcard/${name}.xml "${xmlPath}"`);
  } catch (e) { console.warn(`[WARN] dump ${name}: ${e.message}`); }
  try {
    runAdb(`shell screencap -p /sdcard/${name}.png`);
    runAdb(`pull /sdcard/${name}.png "${pngPath}"`);
  } catch (e) { console.warn(`[WARN] screencap ${name}: ${e.message}`); }
  const xml = fs.existsSync(xmlPath) ? fs.readFileSync(xmlPath, 'utf-8') : '';
  const nodes = parseNodes(xml);
  return { xml, nodes, texts: nodes.map(n => n.text).filter(Boolean) };
}

function tap(x, y) { runAdb(`shell input tap ${x} ${y}`); }
function assert(cond, msg) {
  if (!cond) throw new Error(`[ASSERTION FAILED][PRE_9ab5ff85] ${msg}`);
  console.log(`[PASS][PRE_9ab5ff85] ${msg}`);
}

function httpJson(method, urlPath, body) {
  return new Promise((resolve, reject) => {
    const payload = body ? JSON.stringify(body) : null;
    const req = http.request({
      host: '127.0.0.1', port: 8080, path: urlPath, method, agent: false,
      headers: payload
        ? { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(payload), Connection: 'close' }
        : { Connection: 'close' }
    }, res => {
      let data = '';
      res.on('data', c => { data += c; });
      res.on('end', () => {
        let json = null;
        try { json = data ? JSON.parse(data) : null; } catch (_) {}
        resolve({ status: res.statusCode, json });
      });
    });
    req.on('error', reject);
    if (payload) req.write(payload);
    req.end();
  });
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://${req.headers.host}`);
  const p = url.pathname;
  const entry = { method: req.method, path: p, status: 200 };
  console.log(`[HTTP ${req.method}] ${p}`);
  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (p === '/wp-json/carmilla/v1/client-manifest') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      schemaVersion: 1, manifestVersion: '1.0.0', backendProfile: 'WORDPRESS', tenantId: 'local-default',
      features: { 'content.blog': true, 'commerce.core': true, 'commerce.physical': true, 'commerce.digital': false, 'wallet': true }
    }));
  }
  if (p === '/api/auth/login' && req.method === 'POST') {
    const body = await readBody(req);
    loginCount += 1;
    entry.status = 200; requestLog.push(entry);
    console.log(`[AUTH LOGIN BODY] ${JSON.stringify(body)}`);
    res.writeHead(200);
    return res.end(JSON.stringify({
      accessToken: 'synthetic-jwt-pre-9ab5ff85',
      refreshToken: 'synthetic-refresh-token',
      user: {
        id: 77,
        email: body.username || body.email || 'smoke@example.test',
        mobile: '09120000000',
        fullName: 'کاربر تستی',
        firstName: 'کاربر',
        lastName: 'تستی',
        phone: '09120000000',
        city: 'تهران',
        postalCode: 1234567890,
        role: 'CUSTOMER',
        active: true
      }
    }));
  }
  if (p === '/api/users/me' || p === '/api/profile' || p === '/api/customer/me') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 77, email: 'smoke@example.test', mobile: '09120000000',
      fullName: 'کاربر تستی', firstName: 'کاربر', lastName: 'تستی',
      phone: '09120000000', city: 'تهران', postalCode: 1234567890,
      role: 'CUSTOMER', active: true
    }));
  }
  if (p === '/api/categories') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify([
      { id: 1, name: 'کالای دیجیتال', slug: 'digital', parentId: null, children: [] },
      { id: 2, name: 'پوشاک', slug: 'apparel', parentId: null, children: [] }
    ]));
  }
  if (p === '/api/products') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      items: [{
        id: 101, title: 'ساعت هوشمند کارمیلا مدل X1', slug: 'carmilla-smartwatch-x1',
        thumbnailUrl: 'http://10.0.2.2:8080/images/x1.png',
        minPrice: UNIT_PRICE, maxPrice: 250000.0, minDiscountedPrice: UNIT_PRICE, maxDiscountedPrice: UNIT_PRICE,
        inStock: true, categoryId: 1, categoryName: 'کالای دیجیتال', options: { color: ['مشکی'] },
        isFavorite: false, averageRating: 4.8, reviewCount: 12
      }],
      page: { size: 20, totalElements: 1, totalPages: 1, number: 0 }
    }));
  }
  if (p === '/api/products/carmilla-smartwatch-x1' || p === '/api/products/101') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 101, title: 'ساعت هوشمند کارمیلا مدل X1', slug: 'carmilla-smartwatch-x1',
      description: 'ساعت هوشمند با سنسور ضربان قلب و پایش خواب', brand: 'Carmilla',
      attributes: [], categoryId: 1, categoryName: 'کالای دیجیتال',
      images: [{ id: 1, url: 'http://10.0.2.2:8080/images/x1.png', sortOrder: 1 }], videos: [],
      variants: [{
        id: 501, sku: 'X1-BLK', price: 250000.0, discountedPrice: UNIT_PRICE,
        compareAtPrice: 300000.0, options: { color: 'مشکی' }, availableQty: 15, active: true
      }],
      createdAt: '2026-08-01T10:00:00Z', basePrice: 250000.0, discountedPrice: UNIT_PRICE, isFavorite: false
    }));
  }
  if (p === '/api/cart' && req.method === 'GET') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200); return res.end(JSON.stringify(cartState));
  }
  if (p === '/api/cart' && req.method === 'DELETE') {
    clearCartCount += 1;
    cartState = makeEmptyCart();
    entry.status = 204; requestLog.push(entry);
    res.writeHead(204); return res.end();
  }
  if (p === '/api/cart/items' && req.method === 'POST') {
    const body = await readBody(req);
    console.log(`[CART ADD BODY] ${JSON.stringify(body)}`);
    const variantId = Number(body.variantId || 501);
    const qty = Number(body.qty || 1);
    const ex = cartState.items.find(i => i.variantId === variantId);
    if (ex) ex.qty += qty;
    else cartState.items.push({
      id: 1, variantId, qty, productId: 101, productTitle: 'ساعت هوشمند کارمیلا مدل X1',
      productSlug: 'carmilla-smartwatch-x1', imageUrl: 'http://10.0.2.2:8080/images/x1.png',
      options: { color: 'مشکی' }, price: UNIT_PRICE, compareAtPrice: 300000.0,
      availableQty: 15, savedForLater: false, active: true, lineTotal: UNIT_PRICE * qty
    });
    recomputeCart(cartState);
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200); return res.end(JSON.stringify(cartState));
  }
  if (p.startsWith('/api/cart/items/') && (req.method === 'PATCH' || req.method === 'PUT')) {
    const body = await readBody(req);
    console.log(`[CART UPDATE ${req.method} ${p}] ${JSON.stringify(body)}`);
    const parts = p.split('/');
    const idOrVariant = Number(parts[4]);
    const isAdjust = parts[5] === 'adjust';
    const item = cartState.items.find(i => i.id === idOrVariant || i.variantId === idOrVariant);
    if (item) {
      if (isAdjust && typeof body.delta === 'number') item.qty = Math.max(0, item.qty + body.delta);
      else if (typeof body.qty === 'number') item.qty = Math.max(0, body.qty);
      if (item.qty === 0) cartState.items = cartState.items.filter(i => i !== item);
    }
    recomputeCart(cartState);
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200); return res.end(JSON.stringify(cartState));
  }
  if (p === '/api/orders/900') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 900, status: 'processing', subtotalPrice: 400000.0, shippingPrice: 25000.0, totalPrice: 425000.0,
      createdAt: '2026-12-21T12:00:00Z',
      address: { receiverName: 'خریدار تستی', receiverPhone: '09120000000', country: 'ایران', province: 'تهران', city: 'تهران', addressLine1: 'خیابان آزادی پلاک ۱', addressLine2: null, postalCode: '1234567890' },
      items: [{ id: 1, variantId: 501, qty: 2, unitPrice: UNIT_PRICE, title: 'ساعت هوشمند کارمیلا مدل X1', options: { color: 'مشکی' } }],
      shippingCarrier: 'پیشتاز', trackingCode: 'TRK900', shippedAt: null, deliveredAt: null, walletPaidAmount: null, gatewayPaidAmount: 425000.0, isGift: false, giftMessage: null
    }));
  }
  if (p === '/api/orders/901') {
    entry.status = 200; requestLog.push(entry);
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 901, status: 'cancelled', subtotalPrice: 400000.0, shippingPrice: 25000.0, totalPrice: 425000.0,
      createdAt: '2026-12-21T12:00:00Z',
      address: { receiverName: 'خریدار تستی', receiverPhone: '09120000000', country: 'ایران', province: 'تهران', city: 'تهران', addressLine1: 'خیابان آزادی پلاک ۱', addressLine2: null, postalCode: '1234567890' },
      items: [{ id: 1, variantId: 501, qty: 2, unitPrice: UNIT_PRICE, title: 'ساعت هوشمند کارمیلا مدل X1', options: { color: 'مشکی' } }],
      shippingCarrier: 'پیشتاز', trackingCode: 'TRK901', shippedAt: null, deliveredAt: null, walletPaidAmount: null, gatewayPaidAmount: null, isGift: false, giftMessage: null
    }));
  }
  if (p === '/api/campaigns/active') { entry.status = 204; requestLog.push(entry); res.writeHead(204); return res.end(); }
  if (p === '/api/banners' || p === '/api/stories') { entry.status = 200; requestLog.push(entry); res.writeHead(200); return res.end('[]'); }
  entry.status = 404; requestLog.push(entry);
  res.writeHead(404); res.end('{}');
});

async function run() {
  await new Promise(resolve => server.listen(8080, '0.0.0.0', resolve));
  const results = {};
  try {
    const devs = execSync('adb devices', { encoding: 'utf-8' });
    assert(devs.includes(`${TARGET_SERIAL}\tdevice`), `Emulator ${TARGET_SERIAL} must be online`);
    assert(fs.existsSync(APK_PATH), `PRE APK exists: ${APK_PATH}`);

    try { runAdb('uninstall com.kazemieh.shop'); } catch (_) {}
    runAdb(`install "${APK_PATH}"`);
    runAdb('logcat -c');
    runAdb('shell pm clear com.kazemieh.shop');
    cartState = makeEmptyCart();

    runAdb('shell am start -W -n com.kazemieh.shop/.MainActivity');
    await sleep(7000);

    // Check crash logcat right after launch
    const logcat = runAdb('logcat -d -s AndroidRuntime:E FATAL:*');
    fs.writeFileSync(path.join(outDir, 'launch_logcat.txt'), logcat, 'utf-8');
    if (logcat.includes('FATAL EXCEPTION')) {
      throw new Error(`PRE APK crashed on cold boot! See launch_logcat.txt:\n${logcat.slice(0, 1000)}`);
    }

    // Journey 2: Home
    let home = capture('01_home');
    for (let i = 0; i < 6 && !home.texts.some(t => t.includes('کالای دیجیتال') || t.includes('جدیدترین محصولات') || t.includes('ساعت هوشمند')); i++) {
      await sleep(2000);
      home = capture('01_home');
    }
    console.log('[HOME TEXTS]', JSON.stringify(home.texts));
    assert(home.texts.length > 0, 'Home rendered UI texts');
    assert(!home.texts.some(t => t.includes('حالت امن فعال است')), 'Home is NOT in Safe Mode');
    results.home = { pass: true, texts: home.texts };

    // Journey 3: Product Detail
    const prodCard = home.nodes.find(n => n.desc === 'تصویر بندانگشتی محصول' || n.text.includes('ساعت هوشمند'));
    assert(!!prodCard, 'Product card visible on Home');
    tap(prodCard.cx, prodCard.cy);
    await sleep(3500);
    const detail = capture('02_detail');
    console.log('[DETAIL TEXTS]', JSON.stringify(detail.texts));
    assert(detail.texts.some(t => t.includes('ساعت هوشمند کارمیلا مدل X1')), 'Product Detail shows title');
    const addBtn1 = detail.nodes.find(n => n.text.includes('افزودن به سبد') || n.text.includes('افزودن'));
    assert(!!addBtn1, 'Product Detail shows Add-to-Cart button');
    results.product = { pass: true, texts: detail.texts };

    // Journey 1: Add-to-cart redirects to Login (or open Login)
    tap(addBtn1.cx, addBtn1.cy);
    await sleep(3000);
    let login = capture('03_after_add_logged_out');
    console.log('[AFTER ADD LOGGED OUT]', JSON.stringify(login.texts));
    let editTexts = login.nodes.filter(n => n.cls === 'android.widget.EditText');
    if (editTexts.length < 2) {
      // Maybe it needs tapping profile/login tab
      const loginTab = login.nodes.find(n => n.text.includes('ورود') || n.desc.includes('پروفایل') || n.text.includes('حساب'));
      if (loginTab) { tap(loginTab.cx, loginTab.cy); await sleep(2500); login = capture('03b_login'); editTexts = login.nodes.filter(n => n.cls === 'android.widget.EditText'); }
    }
    if (editTexts.length >= 2) {
      tap(editTexts[0].cx, editTexts[0].cy); await sleep(400);
      runAdb('shell input text "smoke@example.test"'); await sleep(400);
      tap(editTexts[1].cx, editTexts[1].cy); await sleep(400);
      runAdb('shell input text "SmokePass123!"'); await sleep(400);
      runAdb('shell input keyevent 111'); await sleep(500);
      const submitBtn = login.nodes.find(n => n.text === 'ورود' || n.text.includes('ورود به حساب'));
      assert(!!submitBtn, 'Login submit button visible');
      tap(submitBtn.cx, submitBtn.cy); await sleep(3500);
      const afterLogin = capture('04_after_login');
      console.log('[AFTER LOGIN]', JSON.stringify(afterLogin.texts));
      assert(loginCount >= 1, 'POST /api/auth/login executed from real UI form');
      results.auth = { pass: true, loginCount, texts: afterLogin.texts };

      // Journey 4A: Add to cart while authenticated
      let cur = afterLogin;
      if (!cur.texts.some(t => t.includes('افزودن به سبد'))) {
        const p2 = cur.nodes.find(n => n.desc === 'تصویر بندانگشتی محصول' || n.text.includes('ساعت هوشمند'));
        if (p2) { tap(p2.cx, p2.cy); await sleep(3000); cur = capture('05_detail_authed'); }
      }
      const addBtn2 = cur.nodes.find(n => n.text.includes('افزودن به سبد') || n.text.includes('افزودن'));
      assert(!!addBtn2, 'Add-to-Cart button visible after login');
      tap(addBtn2.cx, addBtn2.cy); await sleep(3000);
      capture('06_after_add_authed');
      const cartAfterAdd = (await httpJson('GET', '/api/cart')).json;
      console.log('[CART AFTER ADD]', JSON.stringify({ totalQty: cartAfterAdd.totalQty, total: cartAfterAdd.total }));
      assert(cartAfterAdd.totalQty >= 1 && cartAfterAdd.total >= 200000, 'Add-to-Cart mutated server cartState to qty>=1');

      // Open Cart UI (3rd bottom-nav icon in RTL order, carrying badge "1")
      runAdb('shell input keyevent 4'); await sleep(1500);
      const backScreen = capture('06b_back_home');
      const navIcons = backScreen.nodes.filter(n => n.desc === 'آیکون نوار پایین' && n.y1 > 2000).sort((a, b) => b.cx - a.cx);
      const cartIcon = navIcons.length >= 3 ? navIcons[2] : null;
      if (cartIcon) tap(cartIcon.cx, cartIcon.cy);
      else tap(433, 2163);
      await sleep(3000);
      const cart1 = capture('07_cart_initial');
      console.log('[CART 1 TEXTS]', JSON.stringify(cart1.texts));
      assert(cart1.texts.some(t => t.includes('ساعت هوشمند') || t.includes('200') || t.includes('۲۰۰')), 'Cart UI shows added product');

      // Find '+' button on Cart screen (by text, content-desc, or small clickable/view button next to qty)
      let plusBtn = cart1.nodes.find(n => n.text === '+' || n.desc.includes('افزایش') || n.desc.includes('اضافه'));
      if (!plusBtn) {
        console.log('[INFO] Cart nodes for inspection:', JSON.stringify(cart1.nodes.filter(n => n.y1 < 1800 && (n.text || n.desc || n.clickable))));
        throw new Error('Cart UI + button not found by text/desc; inspect 07_cart_initial.xml');
      }
      tap(plusBtn.cx, plusBtn.cy); await sleep(2500);
      const cart2 = capture('08_cart_after_plus');
      const cartAfterPlus = (await httpJson('GET', '/api/cart')).json;
      console.log('[CART 2 TEXTS]', JSON.stringify(cart2.texts));
      console.log('[CART AFTER +]', JSON.stringify({ totalQty: cartAfterPlus.totalQty, total: cartAfterPlus.total }));
      assert(cartAfterPlus.totalQty === 2 && cartAfterPlus.total === 400000, 'Cart UI + mutated server cartState to qty=2, total=400000');
      assert(cart2.texts.some(t => t.includes('400') || t.includes('۴۰۰')), 'Cart UI displays updated total 400,000');
      results.cart = { pass: true, afterAdd: { qty: cartAfterAdd.totalQty, total: cartAfterAdd.total }, afterPlus: { qty: cartAfterPlus.totalQty, total: cartAfterPlus.total }, texts: cart2.texts };
    } else {
      throw new Error('Could not find Email/Password EditText fields on Login screen');
    }

    // Journey 5A: Success (900)
    cartState = makeFullCart(2);
    assert((await httpJson('GET', '/api/cart')).json.totalQty === 2, 'Pre-5A cart seeded qty=2');
    const clearBefore900 = clearCartCount;
    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=900" com.kazemieh.shop');
    await sleep(3500);
    const pay900 = capture('09a_payment_900');
    console.log('[PAY 900 TEXTS]', JSON.stringify(pay900.texts));
    const after900 = (await httpJson('GET', '/api/cart')).json;
    assert(pay900.texts.some(t => t.includes('موفقیت‌آمیز')), '5A UI shows success');
    assert(clearCartCount === clearBefore900 + 1, '5A called DELETE /api/cart once');
    assert(after900.totalQty === 0 && after900.items.length === 0, '5A server cart is EMPTY');
    results.pay900 = { pass: true, texts: pay900.texts, serverCart: { totalQty: after900.totalQty, total: after900.total } };

    // Journey 5B: Cancelled (901)
    cartState = makeFullCart(2);
    assert((await httpJson('GET', '/api/cart')).json.totalQty === 2, 'Pre-5B cart seeded qty=2');
    const clearBefore901 = clearCartCount;
    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=901" com.kazemieh.shop');
    await sleep(3500);
    const pay901 = capture('09b_payment_901');
    console.log('[PAY 901 TEXTS]', JSON.stringify(pay901.texts));
    const after901 = (await httpJson('GET', '/api/cart')).json;
    assert(pay901.texts.some(t => t.includes('cancelled') || t.includes('تایید نشد') || t.includes('لغو')), '5B UI shows cancelled error');
    assert(clearCartCount === clearBefore901, '5B did NOT call DELETE /api/cart');
    assert(after901.totalQty === 2 && after901.total === 400000, '5B server cart preserves qty=2, total=400000');
    results.pay901 = { pass: true, texts: pay901.texts, serverCart: { totalQty: after901.totalQty, total: after901.total } };

    // Journey 5C: Invalid (INVALID_BAD)
    cartState = makeFullCart(2);
    assert((await httpJson('GET', '/api/cart')).json.totalQty === 2, 'Pre-5C cart seeded qty=2');
    const clearBeforeInv = clearCartCount;
    runAdb('shell am force-stop com.kazemieh.shop');
    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=INVALID_BAD" com.kazemieh.shop');
    await sleep(4500);
    const payInv = capture('09c_payment_invalid');
    console.log('[PAY INVALID TEXTS]', JSON.stringify(payInv.texts));
    const afterInv = (await httpJson('GET', '/api/cart')).json;
    assert(!payInv.texts.some(t => t.includes('موفقیت‌آمیز')), '5C UI does NOT show success');
    assert(clearCartCount === clearBeforeInv, '5C did NOT call DELETE /api/cart');
    assert(afterInv.totalQty === 2 && afterInv.total === 400000, '5C server cart preserves qty=2, total=400000');
    results.payInv = { pass: true, texts: payInv.texts, serverCart: { totalQty: afterInv.totalQty, total: afterInv.total } };

    console.log('\n=== ALL 5 JOURNEYS ON PRE (9ab5ff85) PASSED ===');
  } catch (e) {
    console.error('[ERROR]', e.message || e);
    results.error = e.message || String(e);
    process.exitCode = 1;
  } finally {
    fs.writeFileSync(path.join(outDir, 'requests.json'), JSON.stringify(requestLog, null, 2), 'utf-8');
    fs.writeFileSync(path.join(outDir, 'results.json'), JSON.stringify(results, null, 2), 'utf-8');
    server.close(() => process.exit(process.exitCode || 0));
  }
}

run();
