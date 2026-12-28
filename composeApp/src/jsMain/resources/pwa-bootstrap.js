(() => {
  const budgetMs = 3000;
  const warned = new Set();

  function warnWhenOverBudget(category, duration) {
    if (duration <= budgetMs || warned.has(category)) return;
    warned.add(category);
    console.warn('Performance Budget Exceeded: ' + category + ' ' + Math.round(duration) + ' ms');
  }

  if (typeof PerformanceObserver === 'function') {
    const watch = (type, report) => {
      if (PerformanceObserver.supportedEntryTypes && !PerformanceObserver.supportedEntryTypes.includes(type)) return;
      new PerformanceObserver(list => list.getEntries().forEach(report)).observe({ type, buffered: true });
    };
    watch('paint', entry => {
      if (entry.name === 'first-contentful-paint') warnWhenOverBudget(entry.name, entry.startTime);
    });
    watch('largest-contentful-paint', entry => warnWhenOverBudget(entry.entryType, entry.startTime));
    watch('resource', entry => {
      if (entry.entryType !== 'resource' || entry.duration <= budgetMs) return;
      const path = new URL(entry.name).pathname;
      const category = /\/(?:api|wp-json)(?:\/|$)/.test(path) ? 'api' : 'asset';
      warnWhenOverBudget(category, entry.duration);
    });
  }

  const parameters = new URLSearchParams(window.location.search);
  const explicitApi = parameters.get('api');
  const explicitWordpressApi = parameters.get('wpApi');
  const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';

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

  function validateUrlOverride(candidate, allowedHosts) {
    if (!candidate || typeof candidate !== 'string') return null;
    try {
      const url = new URL(candidate, window.location.origin);
      if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password) return null;
      const isLocal = isPrivateOrLocalHost(url.hostname);
      const isSameOrigin = url.origin === window.location.origin;
      const isAllowed = Array.isArray(allowedHosts) && allowedHosts.some(h => h.toLowerCase() === url.hostname.toLowerCase());
      if (!isLocal && !isSameOrigin && !isAllowed) return null;
      return url.href;
    } catch (e) {
      return null;
    }
  }

  function registerWorker(workerUrl) {
    if (!('serviceWorker' in navigator)) return;
    let reloadingForWorker = false;
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (!reloadingForWorker) {
        reloadingForWorker = true;
        window.location.reload();
      }
    });
    const register = () => {
      navigator.serviceWorker.register(workerUrl).then(registration => registration.update()).catch(error => {
        console.error('Service worker registration failed', error);
      });
    };
    if (document.readyState === 'complete') register();
    else window.addEventListener('load', register, { once: true });
  }

  async function start() {
    const { default: bundledConfig } = await import('./web-build-profile.js');
    const trusted = bundledConfig === null ? null : JSON.parse(bundledConfig);
    if ((!trusted || trusted.environment === 'fixture') && !isLocalhost) {
      throw new Error('A release Web BuildSpec is required.');
    }
    const isSpring = trusted ? trusted.backend.kind === 'SPRING' : parameters.has('api') && !explicitApi?.startsWith('http');
    const profile = isSpring ? 'spring' : 'wp';
    const response = await fetch(trusted ? './app-config.json' : `./app-config-${profile}.json`, { cache: 'no-store' });
    if (!response.ok) throw new Error('Unable to load app configuration.');
    let config = trusted;
    if (trusted) {
      if ((await response.text()).trimEnd() !== bundledConfig) throw new Error('Web configuration does not match the build.');
    } else {
      config = await response.json();
      const apiIsUrl = explicitApi?.startsWith('http://') || explicitApi?.startsWith('https://');
      const candidate = explicitWordpressApi || (apiIsUrl ? explicitApi : null);
      const localWordPress = /^\/pwa(?:\/|$)/.test(window.location.pathname);
      const override = validateUrlOverride(candidate, config.backend?.allowedAuthHosts)
        || (localWordPress ? `${window.location.origin}/wp-json/carmilla/v1/` : null);
      if (!isSpring && override) config.backend.apiRoot = override;
    }
    document.getElementById('pwa-manifest').href = `./manifest-${profile}.json`;
    window.appConfig = config;
    const script = document.createElement('script');
    script.src = './composeApp.js?v=16';
    document.body.appendChild(script);
    registerWorker(`./sw-${profile}.js?v=16`);
  }

  start().catch(error => {
    console.error('Failed to load app config', error.message);
    const message = document.createElement('p');
    message.setAttribute('role', 'alert');
    message.textContent = 'تنظیمات این نسخهٔ وب معتبر نیست. نسخهٔ صحیح را از پشتیبانی دریافت کنید.';
    document.body.replaceChildren(message);
  });
})();
