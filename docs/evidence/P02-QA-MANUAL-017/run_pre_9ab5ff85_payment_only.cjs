/**
 * Independent Payment-Return 5A/5B/5C Probe on PRE-Foundation build (9ab5ff85)
 * Runs all 3 scenarios WITHOUT short-circuiting so we record exact observed behavior
 * (HTTP calls, DELETE /api/cart count, GET /api/orders/{id} calls, UI text, and Cart UI state).
 */
const http = require('http');
const { execSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const TARGET_SERIAL = process.env.ANDROID_SERIAL || 'emulator-5558';
const outDir = path.join(__dirname, 'ui_pre_9ab5ff85_pay');
fs.mkdirSync(outDir, { recursive: true });

const UNIT_PRICE = 200000.0;
let scenarioLog = [];
let clearCartCount = 0;
let orderGetCount = 0;

function makeFullCart(qty = 2) {
  return {
    items: [{
      id: 1, variantId: 501, qty, productId: 101,
      productTitle: 'ساعت هوشمند کارمیلا مدل X1', productSlug: 'carmilla-smartwatch-x1',
      imageUrl: 'http://10.0.2.2:8080/images/x1.png', options: { color: 'مشکی' },
      price: UNIT_PRICE, compareAtPrice: 300000.0, availableQty: 15,
      savedForLater: false, active: true, lineTotal: UNIT_PRICE * qty
    }],
    savedForLater: [], subtotal: UNIT_PRICE * qty, totalQty: qty,
    discountAmount: 0.0, total: UNIT_PRICE * qty, appliedDiscountCode: null,
    updatedAt: new Date().toISOString()
  };
}
function makeEmptyCart() {
  return {
    items: [], savedForLater: [], subtotal: 0.0, totalQty: 0,
    discountAmount: 0.0, total: 0.0, appliedDiscountCode: null,
    updatedAt: new Date().toISOString()
  };
}
let cartState = makeFullCart(2);

function runAdb(cmd, retries = 2) {
  const full = `adb -s ${TARGET_SERIAL} ${cmd}`;
  try { return execSync(full, { encoding: 'utf-8', timeout: 90000 }); }
  catch (e) {
    if (retries > 0 && /cannot connect to daemon|tcp:5037|device offline/i.test(String(e.message))) {
      try { execSync('adb start-server', { timeout: 15000 }); } catch (_) {}
      return runAdb(cmd, retries - 1);
    }
    throw e;
  }
}
function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }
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
    nodes.push({ text: get('text').trim(), desc: get('content-desc').trim(), cx: Math.round((x1+x2)/2), cy: Math.round((y1+y2)/2), y1 });
  }
  return nodes;
}
function capture(name) {
  const xmlPath = path.join(outDir, `${name}.xml`);
  const pngPath = path.join(outDir, `${name}.png`);
  try { runAdb(`shell uiautomator dump /sdcard/${name}.xml`); runAdb(`pull /sdcard/${name}.xml "${xmlPath}"`); } catch (_) {}
  try { runAdb(`shell screencap -p /sdcard/${name}.png`); runAdb(`pull /sdcard/${name}.png "${pngPath}"`); } catch (_) {}
  const xml = fs.existsSync(xmlPath) ? fs.readFileSync(xmlPath, 'utf-8') : '';
  const nodes = parseNodes(xml);
  return { nodes, texts: nodes.map(n => n.text).filter(Boolean) };
}
function httpJson(method, urlPath) {
  return new Promise((resolve, reject) => {
    const req = http.request({ host: '127.0.0.1', port: 8080, path: urlPath, method, agent: false, headers: { Connection: 'close' } }, res => {
      let d = ''; res.on('data', c => d += c);
      res.on('end', () => { try { resolve({ status: res.statusCode, json: JSON.parse(d) }); } catch (_) { resolve({ status: res.statusCode, json: null }); } });
    });
    req.on('error', reject); req.end();
  });
}

const server = http.createServer((req, res) => {
  const p = new URL(req.url, `http://${req.headers.host}`).pathname;
  scenarioLog.push(`${req.method} ${p}`);
  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  if (p === '/api/users/me') {
    res.writeHead(200);
    return res.end(JSON.stringify({ id: 77, email: 'smoke@example.test', mobile: '09120000000', fullName: 'کاربر تستی', firstName: 'کاربر', lastName: 'تستی', phone: '09120000000', city: 'تهران', postalCode: 1234567890, role: 'CUSTOMER', active: true }));
  }
  if (p === '/api/categories') { res.writeHead(200); return res.end(JSON.stringify([{ id: 1, name: 'کالای دیجیتال', slug: 'digital', parentId: null, children: [] }])); }
  if (p === '/api/products') {
    res.writeHead(200);
    return res.end(JSON.stringify({
      items: [{ id: 101, title: 'ساعت هوشمند کارمیلا مدل X1', slug: 'carmilla-smartwatch-x1', thumbnailUrl: 'http://10.0.2.2:8080/images/x1.png', minPrice: UNIT_PRICE, maxPrice: 250000.0, minDiscountedPrice: UNIT_PRICE, maxDiscountedPrice: UNIT_PRICE, inStock: true, categoryId: 1, categoryName: 'کالای دیجیتال', options: { color: ['مشکی'] }, isFavorite: false, averageRating: 4.8, reviewCount: 12 }],
      page: { size: 20, totalElements: 1, totalPages: 1, number: 0 }
    }));
  }
  if (p === '/api/cart' && req.method === 'GET') { res.writeHead(200); return res.end(JSON.stringify(cartState)); }
  if (p === '/api/cart' && req.method === 'DELETE') {
    clearCartCount += 1;
    cartState = makeEmptyCart();
    res.writeHead(204); return res.end();
  }
  if (p.startsWith('/api/orders/')) {
    orderGetCount += 1;
    const id = Number(p.split('/')[3]);
    if (id === 900 || id === 901) {
      res.writeHead(200);
      return res.end(JSON.stringify({ id, status: id === 900 ? 'processing' : 'cancelled', subtotalPrice: 400000.0, shippingPrice: 25000.0, totalPrice: 425000.0, createdAt: '2026-12-21T12:00:00Z', address: { receiverName: 'خریدار تستی', receiverPhone: '09120000000', country: 'ایران', province: 'تهران', city: 'تهران', addressLine1: 'خیابان آزادی پلاک ۱', addressLine2: null, postalCode: '1234567890' }, items: [{ id: 1, variantId: 501, qty: 2, unitPrice: UNIT_PRICE, title: 'ساعت هوشمند کارمیلا مدل X1', options: { color: 'مشکی' } }], shippingCarrier: 'پیشتاز', trackingCode: `TRK${id}`, shippedAt: null, deliveredAt: null, walletPaidAmount: null, gatewayPaidAmount: id === 900 ? 425000.0 : null, isGift: false, giftMessage: null }));
    }
    res.writeHead(404); return res.end('{}');
  }
  if (p === '/api/campaigns/active') { res.writeHead(204); return res.end(); }
  if (p === '/api/banners' || p === '/api/stories') { res.writeHead(200); return res.end('[]'); }
  res.writeHead(404); res.end('{}');
});

async function runScenario(label, token) {
  console.log(`\n--- ${label} (token=${token}) ---`);
  cartState = makeFullCart(2);
  scenarioLog = [];
  const delBefore = clearCartCount;
  const ordBefore = orderGetCount;
  const preCart = (await httpJson('GET', '/api/cart')).json;

  runAdb('shell am force-stop com.kazemieh.shop');
  runAdb(`shell am start -W -a android.intent.action.VIEW -d "myapp://payment-result?token=${token}" com.kazemieh.shop`);
  await sleep(4500);
  const landing = capture(`${label}_landing`);
  const postCart = (await httpJson('GET', '/api/cart')).json;

  // Open Cart UI to inspect actual rendered cart state
  runAdb('shell input tap 433 2163');
  await sleep(3000);
  const cartUi = capture(`${label}_cart_ui`);

  const record = {
    label, token,
    preCart: { totalQty: preCart.totalQty, total: preCart.total },
    postCart: { totalQty: postCart.totalQty, total: postCart.total },
    deleteCartCalls: clearCartCount - delBefore,
    orderGetCalls: orderGetCount - ordBefore,
    httpRequests: scenarioLog,
    landingTexts: landing.texts,
    cartUiTexts: cartUi.texts
  };
  console.log(JSON.stringify(record, null, 2));
  return record;
}

async function main() {
  await new Promise(resolve => server.listen(8080, '0.0.0.0', resolve));
  try {
    const out = {
      pay900: await runScenario('5a_success_900', '900'),
      pay901: await runScenario('5b_cancelled_901', '901'),
      payInv: await runScenario('5c_invalid_bad', 'INVALID_BAD')
    };
    fs.writeFileSync(path.join(outDir, 'payment_probe_results.json'), JSON.stringify(out, null, 2), 'utf-8');
    console.log('\n=== PAYMENT PROBE COMPLETE ===');
  } finally {
    server.close(() => process.exit(0));
  }
}
main();
