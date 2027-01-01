(() => {
  const parameters = new URLSearchParams(window.location.search);
  const release = document.currentScript?.dataset?.backend;
  const installable = document.currentScript?.dataset?.target !== 'WEB';
  const isSpring = release ? release === 'SPRING' : parameters.get('api') === 'spring';
  const explicitApi = parameters.get('api');
  const explicitWordpressApi = parameters.get('wpApi');
  const isLocalhost = !release && (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1');
  // The isolated local QA fixture serves the PWA from the same WordPress
  // origin. Keep that connection after hash-route navigation drops a query
  // string; shipped non-local bundles still use their generated API root.
  const isLocalWordpressFixture = !isSpring
    && isLocalhost
    && /^\/pwa(?:\/|$)/.test(window.location.pathname);

  function isPrivateOrLocalHost(hostname) {
    if (!hostname) return true;
    if (hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]' || hostname.endsWith('.localhost')) {
      return true;
    }
    const ipv4Match = /^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/.exec(hostname);
    if (ipv4Match) {
      const octets = ipv4Match.slice(1, 5).map(Number);
      if (octets[0] === 10) return true;
      if (octets[0] === 172 && octets[1] >= 16 && octets[1] <= 31) return true;
      if (octets[0] === 192 && octets[1] === 168) return true;
      if (octets[0] === 127) return true;
      if (octets[0] === 169 && octets[1] === 254) return true;
      if (octets[0] === 0) return true;
    }
    if (hostname.endsWith('.local') || hostname.endsWith('.internal') || hostname.endsWith('.lan') || !hostname.includes('.')) {
      return true;
    }
    return false;
  }

  function validateUrlOverride(candidate, isRelease, allowedHosts) {
    if (!candidate || typeof candidate !== 'string') return null;
    try {
      const url = new URL(candidate, window.location.origin);
      if (isRelease) {
        // In release: HTTPS only, no localhost/loopback, no private IP, and host must match origin or allowedAuthHosts
        if (url.protocol !== 'https:') return null;
        if (isPrivateOrLocalHost(url.hostname)) return null;
        const isSameOrigin = url.origin === window.location.origin;
        const isAllowed = Array.isArray(allowedHosts) && allowedHosts.some(h => h.toLowerCase() === url.hostname.toLowerCase());
        if (!isSameOrigin && !isAllowed) return null;
      } else {
        // In local development
        const isLocal = isPrivateOrLocalHost(url.hostname);
        const isSameOrigin = url.origin === window.location.origin;
        const isAllowed = Array.isArray(allowedHosts) && allowedHosts.some(h => h.toLowerCase() === url.hostname.toLowerCase());
        if (!isLocal && !isSameOrigin && !isAllowed) return null;
      }
      return url.href;
    } catch (e) {
      return null;
    }
  }

  // Keep each generated PWA self-contained when it is hosted in a subdirectory.
  const configUrl = isSpring ? './app-config-spring.json' : './app-config-wp.json';
  // Service-worker scripts are checked through their own URL. Version the
  // local bundle so a freshly deployed QA build can replace a worker that
  // otherwise keeps serving its previously cached HTML shell.
  const workerUrl = isSpring ? './sw-spring.js?v=14' : './sw-wp.js?v=14';

  if (installable) document.getElementById('pwa-manifest').href = isSpring ? './manifest-spring.json' : './manifest-wp.json';

  fetch(configUrl)
    .then(response => {
      if (!response.ok) throw new Error('Unable to load app configuration.');
      return response.json();
    })
    .then(config => {
      if (release && (config.backend?.kind !== release || !config.tenantId ||
          !validateUrlOverride(config.backend.apiRoot, true, config.backend.allowedAuthHosts))) {
        throw new Error('Invalid release profile.');
      }
      const isRelease = !isLocalhost;
      const allowedHosts = config.backend?.allowedAuthHosts || [];
      const candidate = explicitWordpressApi || explicitApi;
      const candidateOverride = candidate && /^https?:\/\//i.test(candidate) ? candidate : null;
      const validatedOverride = isLocalhost ? validateUrlOverride(candidateOverride, isRelease, allowedHosts) : null;
      const effectiveWpOverride = validatedOverride || (isLocalWordpressFixture ? `${window.location.origin}/wp-json/carmilla/v1/` : null);

      if (!isSpring && effectiveWpOverride) {
        config.backend.apiRoot = effectiveWpOverride;
      }
      window.appConfig = config;
      const script = document.createElement('script');
      // Keep a deployed bundle from being confused with an older service-worker cache.
      script.src = './composeApp.js?v=14';
      document.body.appendChild(script);
    })
    .catch(error => console.error('Failed to load app config', error));

  // Compose draws the focus ring, but keeps DOM keyboard input on its canvas.
  // Announce the matching semantics button without moving focus away from Compose.
  let activeNavigation = null;
  let nextButtonId = 0;
  const announcement = document.createElement('div');
  announcement.setAttribute('role', 'status');
  announcement.setAttribute('aria-live', 'polite');
  announcement.style.cssText = 'position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)';

  window.carmillaNavigationFocus = (title, focused) => {
    if (!focused && activeNavigation?.title !== title) return;
    activeNavigation?.dispose();
    if (!focused) return;
    const root = document.body.shadowRoot;
    const canvas = root?.activeElement;
    if (canvas?.tagName !== 'CANVAS') return;
    // Some screen readers expose the active descendant but do not speak its name.
    if (announcement.parentNode !== root) root.appendChild(announcement);
    const originalRole = canvas.getAttribute('role');
    let frame;
    function sync() {
      const button = Array.from(root.querySelectorAll('[role="button"]')).find(element =>
        element.textContent.trim() === title || element.getAttribute('aria-label') === title);
      if (!button) {
        canvas.removeAttribute('aria-activedescendant');
        canvas.removeAttribute('aria-owns');
        return;
      }
      if (!button.id) button.id = 'carmilla-nav-' + (++nextButtonId);
      if (canvas.getAttribute('aria-activedescendant') === button.id) return;
      canvas.setAttribute('role', 'group');
      canvas.setAttribute('aria-owns', button.id);
      canvas.setAttribute('aria-activedescendant', button.id);
      if (announcement.textContent !== title) announcement.textContent = title;
    }
    // The semantics layer can replace its DOM nodes after recomposition.
    const observer = new MutationObserver(() => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(sync);
    });
    function dispose() {
      observer.disconnect();
      cancelAnimationFrame(frame);
      canvas.removeEventListener('blur', dispose);
      canvas.removeAttribute('aria-activedescendant');
      canvas.removeAttribute('aria-owns');
      if (originalRole === null) canvas.removeAttribute('role');
      else canvas.setAttribute('role', originalRole);
      announcement.textContent = '';
      activeNavigation = null;
    }
    activeNavigation = { title, dispose };
    canvas.addEventListener('blur', dispose);
    observer.observe(root, { childList: true, subtree: true, characterData: true });
    frame = requestAnimationFrame(sync);
  };

  // Call only from an explicit user gesture. Deployment supplies the tenant public key.
  window.requestPushPermission = async () => {
    const key = window.appConfig?.push?.vapidPublicKey;
    if (!key || !('Notification' in window) || !('serviceWorker' in navigator)) {
      throw new Error('Push unavailable');
    }
    const raw = atob(key.replace(/-/g, '+').replace(/_/g, '/'));
    const applicationServerKey = Uint8Array.from(raw, c => c.charCodeAt(0));
    if (applicationServerKey.length !== 65 || applicationServerKey[0] !== 4) {
      throw new Error('Invalid public key');
    }
    if (await Notification.requestPermission() !== 'granted') throw new Error('Permission denied');
    const registration = await navigator.serviceWorker.ready;
    return registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey });
  };

  window.revokePushPermission = async () => {
    const registration = await navigator.serviceWorker.getRegistration();
    const subscription = await registration?.pushManager?.getSubscription();
    return subscription ? subscription.unsubscribe() : true;
  };

  if ('PerformanceObserver' in window) {
    for (const type of ['paint', 'largest-contentful-paint']) {
      if (PerformanceObserver.supportedEntryTypes && !PerformanceObserver.supportedEntryTypes.includes(type)) continue;
      const observer = new PerformanceObserver(list => {
        for (const entry of list.getEntries()) {
          const metric = type === 'paint' ? entry.name : type;
          if (metric === 'first-paint' || entry.startTime <= 3000) continue;
          console.warn('Performance Budget Exceeded:', metric, Math.round(entry.startTime));
        }
      });
      observer.observe({ type, buffered: true });
    }
  }

  if (installable && 'serviceWorker' in navigator) {
    let reloadingForWorker = false;
    let previousWorker = navigator.serviceWorker.controller;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      const replaced = previousWorker;
      previousWorker = navigator.serviceWorker.controller;
      if (replaced && previousWorker && !reloadingForWorker) {
        reloadingForWorker = true;
        window.location.reload();
      }
    });
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(workerUrl).then(registration => {
        const seen = new WeakSet();
        function watch(worker) {
          if (!worker || seen.has(worker)) return;
          seen.add(worker);
          function offerUpdate() {
            if (worker.state !== 'installed' || !navigator.serviceWorker.controller) return;
            if (window.confirm('نسخهٔ جدید آماده است. صفحه اکنون بازخوانی شود؟')) {
              worker.postMessage({ type: 'SKIP_WAITING' });
            }
          }
          worker.addEventListener('statechange', offerUpdate);
          offerUpdate();
        }
        registration.addEventListener('updatefound', () => watch(registration.installing));
        watch(registration.waiting);
        watch(registration.installing);
      }).catch(error => {
        console.error('Service worker registration failed', error);
      });
    });
  }
})();
