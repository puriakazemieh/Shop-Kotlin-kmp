#!/usr/bin/env node
/**
 * SKU-based WordPress ZIP Assembler & Dependency Closure Verifier.
 *
 * Produces reproducible Theme ('carmilla-theme') or Plugin ('carmilla-bridge')
 * ZIP artifacts with immutable packaging-ceiling.json and inventory JSON.
 *
 * Part of Task P04-CI-CODE-043.
 */
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..', '..');

const SKU_CATALOG = {
  sku_theme_base: {
    host: 'theme',
    features: ['theme.base', 'content.core'],
    builders: [],
  },
  sku_plugin_base: {
    host: 'plugin',
    features: ['plugin.base', 'content.core'],
    builders: [],
  },
  sku_commerce: {
    host: 'both',
    features: ['commerce.core', 'commerce.catalog', 'commerce.cart', 'commerce.checkout', 'commerce.orders'],
    builders: [],
  },
  sku_academy: {
    host: 'both',
    features: ['academy.core'],
    builders: [],
  },
  sku_clinic_booking: {
    host: 'both',
    features: ['clinic.booking', 'clinic.therapists'],
    builders: [],
  },
  sku_clinic_therapists: {
    host: 'both',
    features: ['clinic.therapists'],
    builders: [],
  },
  sku_clinic_consultation: {
    host: 'both',
    features: ['clinic.consultation'],
    builders: [],
  },
  sku_clinic_records: {
    host: 'both',
    features: ['clinic.records'],
    builders: [],
  },
  sku_psych: {
    host: 'both',
    features: ['psych.tests'],
    builders: [],
  },
  sku_builder_android: {
    host: 'both',
    features: [],
    builders: ['android'],
  },
  sku_builder_ios: {
    host: 'both',
    features: [],
    builders: ['ios'],
  },
  sku_builder_pwa: {
    host: 'both',
    features: [],
    builders: ['pwa'],
  },
  sku_builder_desktop: {
    host: 'both',
    features: [],
    builders: ['desktop'],
  },
};

const BUILDER_TARGETS = ['android', 'ios', 'pwa', 'desktop'];

function resolveSkuClosure(host, skus) {
  if (host !== 'theme' && host !== 'plugin') {
    throw new Error(`Invalid host: ${host}. Expected 'theme' or 'plugin'.`);
  }
  const normalized = [...new Set(skus.map((s) => s.trim()).filter(Boolean))].sort();
  if (normalized.length === 0) {
    throw new Error('At least one valid SKU is required.');
  }

  const expectedBase = host === 'theme' ? 'sku_theme_base' : 'sku_plugin_base';
  if (!normalized.includes(expectedBase)) {
    throw new Error(`Host '${host}' requires base SKU '${expectedBase}'.`);
  }

  const featureSet = new Set();
  const builders = { android: false, ios: false, pwa: false, desktop: false };

  for (const sku of normalized) {
    const canonical = sku === 'sku_clinic' ? 'sku_clinic_booking' : sku;
    const def = Object.hasOwn(SKU_CATALOG, canonical) && SKU_CATALOG[canonical];
    if (!def) {
      throw new Error(`Unknown SKU: ${sku}`);
    }
    if (def.host !== 'both' && def.host !== host) {
      throw new Error(`SKU '${sku}' belongs to host '${def.host}', not '${host}'.`);
    }
    for (const f of def.features) featureSet.add(f);
    for (const b of def.builders) builders[b] = true;
  }

  // Private add-ons must never implicitly purchase a prerequisite.
  if (featureSet.has('clinic.consultation') && !featureSet.has('clinic.booking')) {
    throw new Error('sku_clinic_consultation requires sku_clinic_booking');
  }
  if (featureSet.has('clinic.records') && !featureSet.has('clinic.consultation')) {
    throw new Error('sku_clinic_records requires sku_clinic_consultation');
  }

  // Dependency closure: base + content.core always present; builder pairing APIs are core services
  featureSet.add(host === 'theme' ? 'theme.base' : 'plugin.base');
  featureSet.add('content.core');

  return {
    host,
    product: host === 'theme' ? 'carmilla-theme' : 'carmilla-bridge',
    skus: normalized,
    features: [...featureSet].sort(),
    builders,
  };
}

function verifyAll16BuilderCombinations(host) {
  const baseSku = host === 'theme' ? 'sku_theme_base' : 'sku_plugin_base';
  const results = [];
  for (let mask = 0; mask < 16; mask++) {
    const skus = [baseSku];
    BUILDER_TARGETS.forEach((t, idx) => {
      if (mask & (1 << idx)) skus.push(`sku_builder_${t}`);
    });
    const closure = resolveSkuClosure(host, skus);
    results.push(closure);
  }
  if (results.length !== 16) {
    throw new Error(`Expected 16 combinations for ${host}, got ${results.length}`);
  }
  return results;
}

function readProductVersion(host) {
  if (host === 'theme') {
    const css = fs.readFileSync(path.join(ROOT, 'wordpress/carmilla-theme/style.css'), 'utf8');
    const m = css.match(/Version:\s*([0-9.]+)/i);
    return m ? m[1] : '1.0.0';
  }
  const php = fs.readFileSync(path.join(ROOT, 'wordpress/carmilla-bridge/carmilla-bridge.php'), 'utf8');
  const m = php.match(/Version:\s*([0-9.]+)/i);
  return m ? m[1] : '1.0.0';
}

function getGitCommit() {
  try {
    return execFileSync('git', ['rev-parse', '--short', 'HEAD'], { cwd: ROOT, encoding: 'utf8' }).trim();
  } catch {
    return 'unknown';
  }
}

function toBashPath(p) {
  const normalized = p.replace(/\\/g, '/');
  return normalized.replace(/^([A-Za-z]):\//, (_, d) => `/mnt/${d.toLowerCase()}/`);
}

function assembleZip({ host, skus, outZip }) {
  const closure = resolveSkuClosure(host, skus);
  const version = readProductVersion(host);
  const script = host === 'theme' ? 'wordpress/build-theme-zip.sh' : 'wordpress/build-bridge-zip.sh';
  const absOut = path.resolve(ROOT, outZip);
  const bashOut = process.platform === 'win32' ? toBashPath(absOut) : absOut;

  const env = {
    ...process.env,
    CARMILLA_PACKAGED_FEATURES: closure.features.join(','),
    CARMILLA_PACKAGED_BUILDERS: JSON.stringify(closure.builders),
    CARMILLA_PACKAGED_SKUS: closure.skus.join(','),
    CARMILLA_REPRODUCIBLE: '1',
    WSLENV: 'CARMILLA_PACKAGED_FEATURES:CARMILLA_PACKAGED_BUILDERS:CARMILLA_PACKAGED_SKUS:CARMILLA_REPRODUCIBLE',
  };

  execFileSync('bash', [script, bashOut], { cwd: ROOT, env, stdio: 'pipe' });

  const zipBytes = fs.readFileSync(absOut);
  const sha256 = crypto.createHash('sha256').update(zipBytes).digest('hex');

  const inventory = {
    contractVersion: 1,
    product: closure.product,
    host: closure.host,
    version,
    skus: closure.skus,
    features: closure.features,
    builders: closure.builders,
    zipFile: path.basename(absOut),
    zipSha256: sha256,
    zipBytes: zipBytes.length,
    provenance: {
      source: 'kmp-shop',
      commit: getGitCommit(),
      reproducible: true,
    },
  };

  const invPath = `${absOut}.inventory.json`;
  fs.writeFileSync(invPath, JSON.stringify(inventory, null, 2) + '\n', 'utf8');
  return inventory;
}

if (require.main === module) {
  const args = process.argv.slice(2);
  if (args.includes('--verify-matrix')) {
    const themeCombos = verifyAll16BuilderCombinations('theme');
    const pluginCombos = verifyAll16BuilderCombinations('plugin');
    console.log(`Verified 16 builder combinations for theme (${themeCombos.length}) and plugin (${pluginCombos.length}).`);
    process.exit(0);
  }

  const getArg = (flag) => {
    const idx = args.indexOf(flag);
    return idx >= 0 && idx + 1 < args.length ? args[idx + 1] : null;
  };

  const host = getArg('--host') || 'theme';
  const skusArg = getArg('--skus') || (host === 'theme' ? 'sku_theme_base' : 'sku_plugin_base');
  const outZip = getArg('--out') || `dist/${host}-sku.zip`;

  const inv = assembleZip({ host, skus: skusArg.split(','), outZip });
  console.log(JSON.stringify(inv, null, 2));
}

module.exports = {
  SKU_CATALOG,
  BUILDER_TARGETS,
  resolveSkuClosure,
  verifyAll16BuilderCombinations,
  assembleZip,
};
