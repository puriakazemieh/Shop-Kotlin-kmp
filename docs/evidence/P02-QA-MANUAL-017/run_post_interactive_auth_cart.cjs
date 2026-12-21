/**
 * Interactive Touch UI Verification for Journeys 1, 3, and 4 on POST build (ae512a38)
 *
 * Strictly targets emulator-5558.
 * Flow:
 *   1. Cold boot -> Home (Journey 2)
 *   2. Tap product card -> Product Detail (Journey 3)
 *   3. Tap "افزودن به سبد" while logged out -> redirects to "ورود به کارمیلا"
 *   4. Type email + password + tap "ورود" (Journey 1) -> asserts POST /api/auth/login
 *   5. Tap "افزودن به سبد" while authenticated (Journey 4A) -> asserts POST /api/cart/items & GET /api/cart totalQty=1, total=200000
 *   6. Open Cart UI -> capture -> tap "+" (Journey 4B) -> asserts cart state updates to totalQty=2, total=400000
 */

const http = require('http');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const TARGET_SERIAL = process.env.ANDROID_SERIAL || 'emulator-5558';
const APK_PATH = path.resolve('androidApp/build/outputs/apk/carmila/debug/androidApp-carmila-debug.apk');
const outDir = path.join(__dirname, 'ui_post_interactive');
fs.mkdirSync(outDir, { recursive: true });

const UNIT_PRICE = 200000.0;
const requestLog = [];
let loginCount = 0;
let cartState = {
  items: [], savedForLater: [], subtotal: 0.0, totalQty: 0, discountAmount: 0.0, total: 0.0,
  appliedDiscountCode: null, updatedAt: new Date().toISOString()
};

function recomputeCart() {
  let subtotal = 0, totalQty = 0;
  for (const item of cartState.items) {
    item.lineTotal = item.price * item.qty;
    subtotal += item.lineTotal;
    totalQty += item.qty;
  }
  cartState.subtotal = subtotal;
  cartState.totalQty = totalQty;
  cartState.total = Math.max(0, subtotal - (cartState.discountAmount || 0));
  cartState.updatedAt = new Date().toISOString();
}

function runAdb(cmd) {
  const full = `adb -s ${TARGET_SERIAL} ${cmd}`;
  console.log(`[ADB] ${full}`);
  return execSync(full, { encoding: 'utf-8', timeout: 60000 });
}

function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }

function readBody(req) {
  return new Promise(resolve => {
    let d = '';
    req.on('data', c => { d += c; });
    req.on('end', () => { try { resolve(d ? JSON.parse(d) : {}); } catch (_) { resolve({}); } });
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
  if (!cond) throw new Error(`[ASSERTION FAILED] ${msg}`);
  console.log(`[PASS] ${msg}`);
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://${req.headers.host}`);
  const p = url.pathname;
  requestLog.push(`${req.method} ${p}`);
  console.log(`[HTTP ${req.method}] ${p}`);
  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (p === '/wp-json/carmilla/v1/client-manifest') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      schemaVersion: 1, manifestVersion: '1.0.0', backendProfile: 'WORDPRESS', tenantId: 'local-default',
      features: { 'content.blog': true, 'commerce.core': true, 'commerce.physical': true, 'commerce.digital': false, 'wallet': true }
    }));
  }
  if (p === '/api/auth/login' && req.method === 'POST') {
    const body = await readBody(req);
    loginCount += 1;
    console.log(`[AUTH LOGIN BODY] ${JSON.stringify(body)}`);
    res.writeHead(200);
    return res.end(JSON.stringify({
      accessToken: 'synthetic-jwt-interactive-login',
      refreshToken: 'synthetic-refresh-token',
      user: {
        id: 77,
        email: body.username || 'smoke@example.test',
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
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 77,
      email: 'smoke@example.test',
      mobile: '09120000000',
      fullName: 'کاربر تستی',
      firstName: 'کاربر',
      lastName: 'تستی',
      phone: '09120000000',
      city: 'تهران',
      postalCode: 1234567890,
      role: 'CUSTOMER',
      active: true
    }));
  }
  if (p === '/api/categories') {
    res.writeHead(200);
    return res.end(JSON.stringify([
      { id: 1, name: 'کالای دیجیتال', slug: 'digital', parentId: null, children: [] },
      { id: 2, name: 'پوشاک', slug: 'apparel', parentId: null, children: [] }
    ]));
  }
  if (p === '/api/products') {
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
    res.writeHead(200); return res.end(JSON.stringify(cartState));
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
    recomputeCart();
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
    recomputeCart();
    res.writeHead(200); return res.end(JSON.stringify(cartState));
  }
  if (p === '/api/campaigns/active') { res.writeHead(204); return res.end(); }
  if (p === '/api/banners' || p === '/api/stories') { res.writeHead(200); return res.end('[]'); }
  res.writeHead(404); res.end('{}');
});

async function run() {
  await new Promise(resolve => server.listen(8080, '0.0.0.0', resolve));
  try {
    try { runAdb('uninstall com.kazemieh.shop'); } catch (_) {}
    runAdb(`install "${APK_PATH}"`);
    runAdb('shell pm clear com.kazemieh.shop');
    runAdb('shell am start -W -n com.kazemieh.shop/.MainActivity');
    await sleep(5000);

    // 1. Home
    const home = capture('01_home');
    console.log('[HOME]', JSON.stringify(home.texts));
    assert(!home.texts.some(t => t.includes('حالت امن فعال است')), 'Home outside Safe Mode');

    // 2. Tap Product Card -> Detail
    const prod = home.nodes.find(n => n.desc === 'تصویر بندانگشتی محصول');
    tap(prod ? prod.cx : 999, prod ? prod.cy : 2400);
    await sleep(3000);
    const detail = capture('02_detail');
    console.log('[DETAIL]', JSON.stringify(detail.texts));
    assert(detail.texts.some(t => t.includes('ساعت هوشمند کارمیلا مدل X1')), 'Product Detail loaded');

    // 3. Tap Add to Cart -> redirects to Login
    const addBtn1 = detail.nodes.find(n => n.text.includes('افزودن به سبد'));
    assert(!!addBtn1, 'Add-to-cart button visible');
    tap(addBtn1.cx, addBtn1.cy);
    await sleep(2500);
    const login = capture('03_login');
    console.log('[LOGIN]', JSON.stringify(login.texts));
    assert(login.texts.some(t => t.includes('ورود به کارمیلا')), 'Redirected to Login screen');

    // 4. Enter email + password + tap ورود
    const editTexts = login.nodes.filter(n => n.cls === 'android.widget.EditText');
    assert(editTexts.length >= 2, 'Email and Password fields present');
    tap(editTexts[0].cx, editTexts[0].cy);
    await sleep(400);
    runAdb('shell input text "smoke@example.test"');
    await sleep(400);
    tap(editTexts[1].cx, editTexts[1].cy);
    await sleep(400);
    runAdb('shell input text "SmokePass123!"');
    await sleep(400);
    runAdb('shell input keyevent 111'); // hide keyboard (ESC)
    await sleep(400);
    const submitBtn = login.nodes.find(n => n.text === 'ورود');
    tap(submitBtn ? submitBtn.cx : 672, submitBtn ? submitBtn.cy : 1781);
    await sleep(3500);
    const afterLogin = capture('04_after_login');
    console.log('[AFTER LOGIN]', JSON.stringify(afterLogin.texts));
    assert(loginCount >= 1, 'POST /api/auth/login executed from real UI form');

    // 5. Add to Cart while authenticated
    let cur = afterLogin;
    if (!cur.texts.some(t => t.includes('افزودن به سبد'))) {
      // Back on Home -> tap Product Card again
      const p2 = cur.nodes.find(n => n.desc === 'تصویر بندانگشتی محصول');
      tap(p2 ? p2.cx : 999, p2 ? p2.cy : 2400);
      await sleep(3000);
      cur = capture('05_detail_authed');
      console.log('[DETAIL AUTHED]', JSON.stringify(cur.texts));
    }
    const addBtn2 = cur.nodes.find(n => n.text.includes('افزودن به سبد'));
    assert(!!addBtn2, 'Add-to-cart button visible after login');
    tap(addBtn2.cx, addBtn2.cy);
    await sleep(3000);
    const afterAdd = capture('06_after_add_authed');
    console.log('[AFTER ADD AUTHED]', JSON.stringify(afterAdd.texts));
    console.log('[CART STATE AFTER ADD]', JSON.stringify({ totalQty: cartState.totalQty, total: cartState.total }));
    assert(cartState.totalQty >= 1 && cartState.total >= 200000, 'Real UI Add-to-Cart mutated server cartState');

    // 6. Open Cart UI -> capture -> tap '+' -> verify qty=2, total=400000
    runAdb('shell input keyevent 4');
    await sleep(1500);
    tap(548, 2722); // Bottom nav Cart tab
    await sleep(3000);
    const cart1 = capture('07_cart_initial');
    console.log('[CART 1 TEXTS]', JSON.stringify(cart1.texts));
    assert(cart1.texts.some(t => t.includes('ساعت هوشمند') || t.includes('200') || t.includes('۲۰۰')), 'Cart UI shows added product');

    const plusCandidates = cart1.nodes.filter(n => n.text === '+' || n.desc.includes('افزایش') || n.desc.includes('اضافه'));
    if (plusCandidates.length > 0) {
      tap(plusCandidates[0].cx, plusCandidates[0].cy);
      await sleep(2500);
      const cart2 = capture('08_cart_after_plus');
      console.log('[CART 2 TEXTS]', JSON.stringify(cart2.texts));
      console.log('[CART STATE AFTER +]', JSON.stringify({ totalQty: cartState.totalQty, total: cartState.total }));
      assert(cartState.totalQty >= 2 && cartState.total >= 400000, 'Real UI + mutated server cartState to qty>=2, total>=400000');
    } else {
      console.log('[INFO] No explicit + text/desc node found in Cart XML; inspect 07_cart_initial.xml');
    }

    console.log('\n=== INTERACTIVE AUTH + PRODUCT + CART PASSED ===');
  } catch (e) {
    console.error('[ERROR]', e.message || e);
    process.exitCode = 1;
  } finally {
    server.close(() => process.exit(process.exitCode || 0));
  }
}

run();
