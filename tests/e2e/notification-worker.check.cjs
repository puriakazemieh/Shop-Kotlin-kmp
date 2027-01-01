const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const test = require('node:test');

for (const profile of ['wp', 'spring']) {
  test(profile + ' notification uses generic copy and opens only a known app route', async () => {
    const scope = 'https://example.invalid/shop/';
    const home = scope + (profile === 'spring' ? '?api=spring' : '');
    const handlers = {};
    let notification;
    let opened;
    const worker = fs.readFileSync(path.resolve(__dirname, '../../composeApp/build/generated/pwa/sw-' + profile + '.js'), 'utf8');
    vm.runInNewContext(worker, {
      URL,
      self: {
        addEventListener(type, handler) { handlers[type] = handler; },
        registration: {
          scope,
          async showNotification(title, options) { notification = { title, ...options }; },
        },
      },
      clients: { async openWindow(url) { opened = url; } },
    });
    let pending;
    const waitUntil = promise => { pending = promise; };
    for (const url of ['#/contact', home + '#/contact', scope + '?api=other#/contact', 'https://other.invalid/', '../', '#/contact?token=marker', null]) {
      handlers.push({ waitUntil, data: { json() {
        if (url === null) throw new Error('bad json');
        return { title: 'marker', body: 'marker', url };
      } } });
      await pending;
      assert.doesNotMatch(JSON.stringify(notification), /marker/);
      handlers.notificationclick({ notification: { ...notification, close() {} }, waitUntil });
      await pending;
      assert.equal(opened, home + (url === '#/contact' || url === home + '#/contact' ? '#/contact' : ''));
    }
    handlers.notificationclick({ notification: { data: { url: 'https://other.invalid/' }, close() {} }, waitUntil });
    await pending;
    assert.equal(opened, home);
  });
}
