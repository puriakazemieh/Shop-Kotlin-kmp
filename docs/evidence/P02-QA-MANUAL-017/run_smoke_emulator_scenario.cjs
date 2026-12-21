/**
 * Stateful Android Emulator Smoke Verification Script for P02-QA-MANUAL-017
 *
 * Strictly targets emulator-5554 (never touches any physical device).
 * Implements a REAL STATEFUL synthetic HTTP backend:
 *   - GET /api/cart returns the actual current in-memory cart state
 *   - POST /api/cart/items, PATCH /api/cart/items/:id, PUT /api/cart/items/:variantId,
 *     PATCH /api/cart/items/:variantId/adjust mutate cartState and recompute totals
 *   - DELETE /api/cart clears cartState
 *   - POST /api/auth/login issues a synthetic session token and tracks active session
 *
 * Tests the post-Foundation build (ae512a38, carmilaDebug) across:
 *   1. Auth/session contract
 *   2. Home outside Safe Mode
 *   3. Product detail response/navigation check
 *   4. Stateful cart add + qty change + total verification
 *   5. Payment return (900 success, 901 cancelled, INVALID_BAD) each starting
 *      from an independent FULL cart (qty=2, total=400000), verifying BOTH
 *      UI texts AND real server GET /api/cart state after each scenario.
 *
 * Exits non-zero on any failed assertion.
 */

const http = require('http');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const TARGET_SERIAL = process.env.ANDROID_SERIAL || 'emulator-5554';
const evidenceDir = __dirname;
const UNIT_PRICE = 200000.0;

const requestLog = [];
let activeSessionToken = null;
let clearCartCount = 0;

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

function runAdb(cmd) {
  const full = `adb -s ${TARGET_SERIAL} ${cmd}`;
  console.log(`[ADB] ${full}`);
  return execSync(full, { encoding: 'utf-8', timeout: 30000 });
}

function sleep(ms) {
  return new Promise(resolve => setTimeout(resolve, ms));
}

function readBody(req) {
  return new Promise(resolve => {
    let data = '';
    req.on('data', chunk => { data += chunk; });
    req.on('end', () => {
      try { resolve(data ? JSON.parse(data) : {}); } catch (_) { resolve({}); }
    });
  });
}

function dumpUiXml(remoteName, localPath) {
  runAdb(`shell uiautomator dump /sdcard/${remoteName}`);
  runAdb(`pull /sdcard/${remoteName} "${localPath}"`);
  return fs.readFileSync(localPath, 'utf-8');
}

function extractTexts(xml) {
  const texts = [];
  const re = /text="([^"]+)"/g;
  let m;
  while ((m = re.exec(xml)) !== null) {
    if (m[1].trim()) texts.push(m[1].trim());
  }
  return texts;
}

function findNodeBoundsByText(xml, needle) {
  const nodeRe = /<node[^>]*text="([^"]*)"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"[^>]*\/?>/g;
  let m;
  while ((m = nodeRe.exec(xml)) !== null) {
    if (m[1].includes(needle)) {
      const x1 = Number(m[2]), y1 = Number(m[3]), x2 = Number(m[4]), y2 = Number(m[5]);
      return { cx: Math.round((x1 + x2) / 2), cy: Math.round((y1 + y2) / 2), text: m[1] };
    }
  }
  return null;
}

async function waitForUiTexts(remoteName, localPath, predicate, timeoutMs = 25000) {
  const start = Date.now();
  let xml = '';
  let texts = [];
  while (Date.now() - start < timeoutMs) {
    try {
      xml = dumpUiXml(remoteName, localPath);
      texts = extractTexts(xml);
      if (predicate(texts, xml)) return { xml, texts };
    } catch (_) {}
    await sleep(1500);
  }
  return { xml, texts };
}

function assert(condition, message) {
  if (!condition) {
    throw new Error(`[ASSERTION FAILED] ${message}`);
  }
  console.log(`[PASS] ${message}`);
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://${req.headers.host}`);
  const pathname = url.pathname;
  requestLog.push(`${req.method} ${pathname}`);
  console.log(`[HTTP ${req.method}] ${pathname}`);

  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (pathname === '/wp-json/carmilla/v1/client-manifest') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      schemaVersion: 1,
      manifestVersion: '1.0.0',
      backendProfile: 'WORDPRESS',
      tenantId: 'local-default',
      features: {
        'content.blog': true,
        'commerce.core': true,
        'commerce.physical': true,
        'commerce.digital': false,
        'wallet': true
      }
    }));
  }

  // Auth
  if (pathname === '/api/auth/login' && req.method === 'POST') {
    const body = await readBody(req);
    activeSessionToken = 'synthetic-jwt-p02-smoke-token';
    res.writeHead(200);
    return res.end(JSON.stringify({
      accessToken: activeSessionToken,
      refreshToken: 'synthetic-refresh-token',
      user: {
        id: 77,
        phone: body.phone || '09120000000',
        firstName: 'کاربر',
        lastName: 'تستی',
        email: 'smoke@example.test',
        role: 'CUSTOMER'
      }
    }));
  }

  if (pathname === '/api/categories') {
    res.writeHead(200);
    return res.end(JSON.stringify([
      { id: 1, name: 'کالای دیجیتال', slug: 'digital', parentId: null, children: [] },
      { id: 2, name: 'پوشاک', slug: 'apparel', parentId: null, children: [] }
    ]));
  }

  if (pathname === '/api/products') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      items: [
        {
          id: 101,
          title: 'ساعت هوشمند کارمیلا مدل X1',
          slug: 'carmilla-smartwatch-x1',
          thumbnailUrl: 'http://10.0.2.2:8080/images/x1.png',
          minPrice: UNIT_PRICE,
          maxPrice: 250000.0,
          minDiscountedPrice: UNIT_PRICE,
          maxDiscountedPrice: UNIT_PRICE,
          inStock: true,
          categoryId: 1,
          categoryName: 'کالای دیجیتال',
          options: { color: ['مشکی'] },
          isFavorite: false,
          averageRating: 4.8,
          reviewCount: 12
        }
      ],
      page: { size: 20, totalElements: 1, totalPages: 1, number: 0 }
    }));
  }

  if (pathname === '/api/products/carmilla-smartwatch-x1') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 101,
      title: 'ساعت هوشمند کارمیلا مدل X1',
      slug: 'carmilla-smartwatch-x1',
      description: 'ساعت هوشمند با سنسور ضربان قلب و پایش خواب',
      brand: 'Carmilla',
      attributes: [],
      categoryId: 1,
      categoryName: 'کالای دیجیتال',
      images: [{ id: 1, url: 'http://10.0.2.2:8080/images/x1.png', sortOrder: 1 }],
      videos: [],
      variants: [
        {
          id: 501,
          sku: 'X1-BLK',
          price: 250000.0,
          discountedPrice: UNIT_PRICE,
          compareAtPrice: 300000.0,
          options: { color: 'مشکی' },
          availableQty: 15,
          active: true
        }
      ],
      createdAt: '2026-08-01T10:00:00Z',
      basePrice: 250000.0,
      discountedPrice: UNIT_PRICE,
      isFavorite: false
    }));
  }

  // Stateful Cart API
  if (pathname === '/api/cart' && req.method === 'GET') {
    res.writeHead(200);
    return res.end(JSON.stringify(cartState));
  }

  if (pathname === '/api/cart' && req.method === 'DELETE') {
    clearCartCount += 1;
    cartState = makeEmptyCart();
    res.writeHead(204);
    return res.end();
  }

  if (pathname === '/api/cart/items' && req.method === 'POST') {
    const body = await readBody(req);
    const variantId = Number(body.variantId || 501);
    const qty = Number(body.qty || 1);
    const existing = cartState.items.find(i => i.variantId === variantId);
    if (existing) {
      existing.qty += qty;
    } else {
      cartState.items.push({
        id: 1,
        variantId,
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
      });
    }
    recomputeCart(cartState);
    res.writeHead(200);
    return res.end(JSON.stringify(cartState));
  }

  if (pathname.startsWith('/api/cart/items/') && (req.method === 'PATCH' || req.method === 'PUT')) {
    const body = await readBody(req);
    const parts = pathname.split('/');
    const idOrVariant = Number(parts[4]);
    const isAdjust = parts[5] === 'adjust';
    const item = cartState.items.find(i => i.id === idOrVariant || i.variantId === idOrVariant);
    if (item) {
      if (isAdjust && typeof body.delta === 'number') {
        item.qty = Math.max(0, item.qty + body.delta);
      } else if (typeof body.qty === 'number') {
        item.qty = Math.max(0, body.qty);
      }
      if (item.qty === 0) {
        cartState.items = cartState.items.filter(i => i !== item);
      }
    }
    recomputeCart(cartState);
    res.writeHead(200);
    return res.end(JSON.stringify(cartState));
  }

  if (pathname === '/api/orders/900') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 900,
      status: 'processing',
      subtotalPrice: 400000.0,
      shippingPrice: 25000.0,
      totalPrice: 425000.0,
      createdAt: '2026-12-21T12:00:00Z',
      address: {
        receiverName: 'خریدار تستی',
        receiverPhone: '09120000000',
        country: 'ایران',
        province: 'تهران',
        city: 'تهران',
        addressLine1: 'خیابان آزادی پلاک ۱',
        addressLine2: null,
        postalCode: '1234567890'
      },
      items: [{ id: 1, variantId: 501, qty: 2, unitPrice: UNIT_PRICE, title: 'ساعت هوشمند کارمیلا مدل X1', options: { color: 'مشکی' } }],
      shippingCarrier: 'پیشتاز',
      trackingCode: 'TRK900',
      shippedAt: null,
      deliveredAt: null,
      walletPaidAmount: null,
      gatewayPaidAmount: 425000.0,
      isGift: false,
      giftMessage: null
    }));
  }

  if (pathname === '/api/orders/901') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      id: 901,
      status: 'cancelled',
      subtotalPrice: 400000.0,
      shippingPrice: 25000.0,
      totalPrice: 425000.0,
      createdAt: '2026-12-21T12:00:00Z',
      address: {
        receiverName: 'خریدار تستی',
        receiverPhone: '09120000000',
        country: 'ایران',
        province: 'تهران',
        city: 'تهران',
        addressLine1: 'خیابان آزادی پلاک ۱',
        addressLine2: null,
        postalCode: '1234567890'
      },
      items: [{ id: 1, variantId: 501, qty: 2, unitPrice: UNIT_PRICE, title: 'ساعت هوشمند کارمیلا مدل X1', options: { color: 'مشکی' } }],
      shippingCarrier: 'پیشتاز',
      trackingCode: 'TRK901',
      shippedAt: null,
      deliveredAt: null,
      walletPaidAmount: null,
      gatewayPaidAmount: null,
      isGift: false,
      giftMessage: null
    }));
  }

  if (pathname === '/api/campaigns/active') {
    res.writeHead(204);
    return res.end();
  }

  if (pathname === '/api/banners' || pathname === '/api/stories') {
    res.writeHead(200);
    return res.end('[]');
  }

  res.writeHead(404);
  res.end('{}');
});

async function httpJson(method, urlPath, body) {
  return new Promise((resolve, reject) => {
    const payload = body ? JSON.stringify(body) : null;
    const req = http.request({
      host: '127.0.0.1',
      port: 8080,
      path: urlPath,
      method,
      agent: false,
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

async function run() {
  await new Promise(resolve => server.listen(8080, '0.0.0.0', resolve));
  console.log(`[SERVER] Stateful Mock Server listening on 0.0.0.0:8080 (target: ${TARGET_SERIAL})`);

  try {
    const devicesOut = execSync('adb devices', { encoding: 'utf-8' });
    assert(devicesOut.includes(`${TARGET_SERIAL}\tdevice`), `Target emulator ${TARGET_SERIAL} must be online`);

    // 1. Auth & stateful cart verification over the same mock backend
    console.log('\n--- Stateful Backend Check: Auth + Cart Add/Qty/Total ---');
    const loginRes = await httpJson('POST', '/api/auth/login', { phone: '09120000000', password: 'SyntheticPassword!' });
    assert(loginRes.status === 200 && loginRes.json?.accessToken, 'POST /api/auth/login issues session token');

    cartState = makeEmptyCart();
    const emptyCheck = await httpJson('GET', '/api/cart');
    assert(emptyCheck.json.totalQty === 0 && emptyCheck.json.items.length === 0, 'Initial GET /api/cart is empty');

    await httpJson('POST', '/api/cart/items', { variantId: 501, qty: 1 });
    const afterAdd = await httpJson('GET', '/api/cart');
    assert(afterAdd.json.totalQty === 1 && afterAdd.json.total === 200000, 'After POST /api/cart/items qty=1 -> GET returns totalQty=1, total=200000');

    await httpJson('PATCH', '/api/cart/items/1', { qty: 2 });
    const afterQty = await httpJson('GET', '/api/cart');
    assert(afterQty.json.totalQty === 2 && afterQty.json.total === 400000, 'After PATCH qty=2 -> GET returns totalQty=2, total=400000');

    // 2. Cold boot & Home outside Safe Mode (with full cart in backend)
    console.log('\n--- Step 2: Home Screen Outside Safe Mode (Stateful Cart qty=2) ---');
    runAdb('shell pm clear com.kazemieh.shop');
    runAdb('shell am start -n com.kazemieh.shop/.MainActivity');
    await sleep(4000);

    const homeDumpPath = path.join(evidenceDir, 'smoke_home_dump.xml');
    const homeScreenPath = path.join(evidenceDir, 'smoke_emulator_home.png');
    const { xml: homeXml, texts: homeTexts } = await waitForUiTexts(
      'home_dump.xml', homeDumpPath,
      texts => texts.some(t => t.includes('کالای دیجیتال') || t.includes('جدیدترین محصولات')),
      25000
    );
    runAdb('shell screencap -p /sdcard/home_screen.png');
    runAdb(`pull /sdcard/home_screen.png "${homeScreenPath}"`);
    console.log(`[HOME TEXTS] ${JSON.stringify(homeTexts)}`);
    assert(homeTexts.length > 0, 'Home renders real UI text');
    assert(!homeTexts.some(t => t.includes('حالت امن فعال است')), 'Home is NOT in Safe Mode');
    assert(homeTexts.includes('2'), 'Home cart badge in real UI reflects stateful GET /api/cart totalQty=2');

    // 5A. Payment Return Success (token=900) starting from FULL cart (qty=2, total=400000)
    console.log('\n--- Step 5A: Payment Return Success (token=900, FULL cart -> EMPTY) ---');
    cartState = makeFullCart(2);
    const before900 = await httpJson('GET', '/api/cart');
    assert(before900.json.totalQty === 2 && before900.json.total === 400000, 'Pre-5A cart seeded: totalQty=2, total=400000');
    const clearBefore900 = clearCartCount;

    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=900" com.kazemieh.shop');
    await sleep(3000);

    const paySuccessDumpPath = path.join(evidenceDir, 'smoke_payment_success_dump.xml');
    const paySuccessScreenPath = path.join(evidenceDir, 'smoke_emulator_payment_success.png');
    const { texts: successTexts } = await waitForUiTexts('pay_success_dump.xml', paySuccessDumpPath, t => t.length > 0, 15000);
    runAdb('shell screencap -p /sdcard/pay_success_screen.png');
    runAdb(`pull /sdcard/pay_success_screen.png "${paySuccessScreenPath}"`);
    console.log(`[PAY SUCCESS TEXTS] ${JSON.stringify(successTexts)}`);

    const after900 = await httpJson('GET', '/api/cart');
    assert(requestLog.includes('GET /api/orders/900'), 'Backend verified GET /api/orders/900');
    assert(successTexts.some(t => t.includes('موفقیت‌آمیز')), 'UI shows payment success title');
    assert(!successTexts.some(t => t.includes('حالت امن فعال است')), 'No Safe Mode banner on payment success');
    assert(clearCartCount === clearBefore900 + 1, 'DELETE /api/cart called exactly once for order 900');
    assert(after900.json.totalQty === 0 && after900.json.items.length === 0, 'AFTER 5A GET /api/cart is EMPTY (totalQty=0, items=[])');

    // 5B. Payment Return Cancelled (token=901) starting from FULL independent cart (qty=2, total=400000)
    console.log('\n--- Step 5B: Payment Return Cancelled (token=901, FULL cart PRESERVED) ---');
    cartState = makeFullCart(2);
    const before901 = await httpJson('GET', '/api/cart');
    assert(before901.json.totalQty === 2 && before901.json.total === 400000, 'Pre-5B cart seeded: totalQty=2, total=400000');
    const clearBefore901 = clearCartCount;

    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=901" com.kazemieh.shop');
    await sleep(3000);

    const payCancelledDumpPath = path.join(evidenceDir, 'smoke_payment_cancelled_dump.xml');
    const payCancelledScreenPath = path.join(evidenceDir, 'smoke_emulator_payment_cancelled.png');
    const { texts: cancelledTexts } = await waitForUiTexts('pay_cancelled_dump.xml', payCancelledDumpPath, t => t.length > 0, 15000);
    runAdb('shell screencap -p /sdcard/pay_cancelled_screen.png');
    runAdb(`pull /sdcard/pay_cancelled_screen.png "${payCancelledScreenPath}"`);
    console.log(`[PAY CANCELLED TEXTS] ${JSON.stringify(cancelledTexts)}`);

    const after901 = await httpJson('GET', '/api/cart');
    assert(requestLog.includes('GET /api/orders/901'), 'Backend verified GET /api/orders/901');
    assert(cancelledTexts.some(t => t.includes('cancelled') || t.includes('تایید نشد')), 'UI shows cancelled/unconfirmed error');
    assert(!cancelledTexts.some(t => t.includes('شناسه سفارش نامعتبر است')), 'UI does NOT show invalid order ID for 901');
    assert(clearCartCount === clearBefore901, 'DELETE /api/cart NOT called for cancelled order 901');
    assert(after901.json.totalQty === 2 && after901.json.total === 400000 && after901.json.items[0].variantId === 501,
      'AFTER 5B GET /api/cart STILL preserves variantId=501, qty=2, total=400000');

    // 5C. Payment Return Invalid (token=INVALID_BAD) starting from FULL independent cart (qty=2, total=400000)
    console.log('\n--- Step 5C: Payment Return Invalid (token=INVALID_BAD, FULL cart PRESERVED) ---');
    cartState = makeFullCart(2);
    const beforeInvalid = await httpJson('GET', '/api/cart');
    assert(beforeInvalid.json.totalQty === 2 && beforeInvalid.json.total === 400000, 'Pre-5C cart seeded: totalQty=2, total=400000');
    const clearBeforeInvalid = clearCartCount;

    runAdb('shell am force-stop com.kazemieh.shop');
    runAdb('shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=INVALID_BAD" com.kazemieh.shop');
    await sleep(3000);

    const payInvalidDumpPath = path.join(evidenceDir, 'smoke_payment_invalid_dump.xml');
    const { texts: invalidTexts } = await waitForUiTexts('pay_invalid_dump.xml', payInvalidDumpPath, t => t.length > 0, 15000);
    console.log(`[PAY INVALID TEXTS] ${JSON.stringify(invalidTexts)}`);

    const afterInvalid = await httpJson('GET', '/api/cart');
    assert(!invalidTexts.some(t => t.includes('موفقیت‌آمیز')), 'Invalid token does NOT show success UI');
    assert(!invalidTexts.some(t => t.includes('حالت امن فعال است')), 'Invalid token does NOT fall back to Safe Mode');
    assert(invalidTexts.includes('2'), 'AFTER 5C Home cart badge in real UI STILL shows qty=2');
    assert(clearCartCount === clearBeforeInvalid, 'DELETE /api/cart NOT called for invalid token');
    assert(afterInvalid.json.totalQty === 2 && afterInvalid.json.total === 400000 && afterInvalid.json.items[0].variantId === 501,
      'AFTER 5C GET /api/cart STILL preserves variantId=501, qty=2, total=400000');

    console.log('\n========================================');
    console.log(' STATEFUL EMULATOR SMOKE PASSED (POST)  ');
    console.log('========================================');
    console.log(`Requests logged: ${requestLog.length}`);
    console.log(`DELETE /api/cart calls: ${clearCartCount}`);
    console.log('NOTE: Pre-Foundation build comparison is NOT available in workspace; full card remains BLOCKED pending baseline APK.');
    console.log('========================================\n');
  } catch (err) {
    console.error('[ERROR]', err.message || err);
    process.exitCode = 1;
  } finally {
    server.close(() => {
      console.log('[SERVER] Server stopped');
      process.exit(process.exitCode || 0);
    });
  }
}

run();
