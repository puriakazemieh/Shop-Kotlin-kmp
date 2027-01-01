#!/usr/bin/env node
/**
 * Behavioral & Reproducibility Test for P04-CI-CODE-043 SKU ZIP Assembler.
 */
const assert = require('assert');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');
const {
  resolveSkuClosure,
  verifyAll16BuilderCombinations,
  assembleZip,
} = require('./assemble-sku-zip.cjs');

let passed = 0;
function check(cond, msg) {
  assert(cond, msg);
  passed++;
}

// 1. Verify all 16 builder combinations for theme & plugin
const theme16 = verifyAll16BuilderCombinations('theme');
const plugin16 = verifyAll16BuilderCombinations('plugin');
check(theme16.length === 16, 'Theme supports all 16 builder combinations');
check(plugin16.length === 16, 'Plugin supports all 16 builder combinations');

// 2. Unknown SKU & host mismatch fail closed
assert.throws(() => resolveSkuClosure('theme', ['sku_theme_base', 'sku_nonexistent']), /Unknown SKU/);
assert.throws(() => resolveSkuClosure('theme', ['sku_plugin_base']), /requires base SKU/);
passed += 2;

// 3. Build Base, Single-Feature (sku_academy), Combined (sku_academy + sku_psych), and Plugin Base in temp dir
const tmpDir = fs.mkdtempSync(path.join(path.resolve(__dirname, '..', '..'), 'build-tmp-043-'));
try {
  const baseZip = path.join(tmpDir, 'theme-base.zip');
  const baseZip2 = path.join(tmpDir, 'theme-base-2.zip');
  const acadZip = path.join(tmpDir, 'theme-academy.zip');
  const combZip = path.join(tmpDir, 'theme-combined.zip');
  const plugZip = path.join(tmpDir, 'plugin-base.zip');

  const invBase1 = assembleZip({ host: 'theme', skus: ['sku_theme_base'], outZip: baseZip });
  const invBase2 = assembleZip({ host: 'theme', skus: ['sku_theme_base'], outZip: baseZip2 });
  const invAcad = assembleZip({ host: 'theme', skus: ['sku_theme_base', 'sku_academy'], outZip: acadZip });
  const invComb = assembleZip({ host: 'theme', skus: ['sku_theme_base', 'sku_academy', 'sku_psych', 'sku_builder_android'], outZip: combZip });
  const invPlug = assembleZip({ host: 'plugin', skus: ['sku_plugin_base'], outZip: plugZip });

  // Reproducibility: identical inputs -> identical SHA-256
  check(invBase1.zipSha256 === invBase2.zipSha256, 'Reproducible build: identical inputs produce identical SHA-256');

  // Different SKU combinations produce genuinely different ZIPs
  check(invBase1.zipSha256 !== invAcad.zipSha256, 'Base vs single-feature ZIPs differ');
  check(invAcad.zipSha256 !== invComb.zipSha256, 'Single-feature vs combined ZIPs differ');

  // Inspect actual ZIP entries
  const toBash = (p) => process.platform === 'win32'
    ? p.replace(/\\/g, '/').replace(/^([A-Za-z]):\//, (_, d) => `/mnt/${d.toLowerCase()}/`)
    : p;
  const listEntries = (z) => execFileSync('bash', ['-c', `unzip -Z1 "${toBash(z)}"`], { encoding: 'utf8' });
  const readCeiling = (z, prefix) => JSON.parse(execFileSync('bash', ['-c', `unzip -p "${toBash(z)}" "${prefix}/packages/carmilla-core/packaging-ceiling.json"`], { encoding: 'utf8' }));
  const baseList = listEntries(baseZip);
  const acadList = listEntries(acadZip);
  const combList = listEntries(combZip);
  const plugList = listEntries(plugZip);
  const readPluginCore = (file) => execFileSync('bash', ['-c',
    `unzip -p "${toBash(plugZip)}" "carmilla-bridge/packages/carmilla-core/inc/${file}.php"`], { encoding: 'utf8' });
  for (const file of ['Adapter/WooCompat', 'Lifecycle/LifecycleManager', 'Rest/RestInfrastructure']) {
    const source = readPluginCore(file);
    check(source.includes(", 'carmilla' )") && !/strpos.*'carmilla-bridge'/.test(source),
      `${file} keeps the Carmilla theme prefix`);
  }
  check(readPluginCore('Privacy/PrivacyManager').includes("__( 'Carmilla Personal Data Anonymizer', 'carmilla-bridge' )"),
    'Plugin ZIP uses its own text domain for shared translations');

  check(!/(cb_(course|psychtest|therapist)|academy\.js|clinic\.js|booking-form|appointments|psych-test|course-detail|certificates\.php)/.test(baseList), 'Base theme has no optional templates or scripts');
  const psychEntries = [
    'carmilla-theme/archive-cb_psychtest.php',
    'carmilla-theme/single-cb_psychtest.php',
    'carmilla-theme/carmilla/psych-test-detail.php',
    'carmilla-theme/packages/carmilla-core/inc/Psych/QuestionnaireForm.php',
  ];
  check(acadList.includes('assets/js/academy.js') && acadList.includes('single-cb_course.php')
    && psychEntries.every((entry) => !acadList.includes(entry)), 'Academy theme keeps its own files');
  check(psychEntries.every((entry) => combList.includes(entry))
    && !combList.includes('assets/js/clinic.js'), 'Combined theme includes only selected verticals');
  for (const [host, entries] of [['theme', baseList], ['plugin', plugList]]) {
    check(!/inc\/(Payment|Commerce)\/|Catalog\/CatalogService|class-cb-(payment|cart|order)-controller/.test(entries),
      host + ' excludes commerce and payment implementations from base');
    check(!entries.includes('BuilderJob') && !entries.includes('builder-panel.php') && entries.includes('BuilderPairingService.php'),
      host + ' excludes jobs but keeps pairing without builder targets');
    for (const target of ['android', 'ios', 'pwa', 'desktop']) {
      const zip = path.join(tmpDir, host + '-' + target + '.zip');
      assembleZip({ host, skus: ['sku_' + host + '_base', 'sku_builder_' + target], outZip: zip });
      const selected = listEntries(zip);
      const flags = readCeiling(zip, host === 'theme' ? 'carmilla-theme' : 'carmilla-bridge').builders;
      check(selected.includes('BuilderJobService.php') && selected.includes('builder-panel.php') &&
        flags[target] && Object.values(flags).filter(Boolean).length === 1, host + ' selects only ' + target);
    }
    const shop = path.join(tmpDir, host + '-shop.zip');
    assembleZip({ host, skus: ['sku_' + host + '_base', 'sku_commerce'], outZip: shop });
    const files = listEntries(shop);
    if (host === 'theme') {
      for (const entry of ['woocommerce/archive-product.php', 'inc/product.php', 'assets/css/woocommerce.css', 'assets/js/compare.js']) {
        check(!entries.includes(entry) && files.includes(entry), 'Shop-only theme resource: ' + entry);
      }
    }
    check(files.includes('inc/Commerce/CartOrderService.php') && files.includes('inc/Payment/PaymentCoreService.php'),
      host + ' includes cart and payment for commerce');
  }
  const pluginAcademy = path.join(tmpDir, 'plugin-academy.zip');
  assembleZip({ host: 'plugin', skus: ['sku_plugin_base', 'sku_academy'], outZip: pluginAcademy });
  const pluginAcademyList = listEntries(pluginAcademy);
  check(!/class-cb-(academy|course-request|clinic|admin-clinic|psychtest)-controller/.test(plugList), 'Base has no optional controllers');
  check(!/seeds\/(academy|clinic|psych|all)-/.test(plugList), 'Base has no optional seed packs');
  check(pluginAcademyList.includes('class-cb-academy-controller.php') && pluginAcademyList.includes('seeds/academy-fa-v1.json')
    && !pluginAcademyList.includes('class-cb-clinic-controller.php'), 'Plugin academy includes only selected vertical');

  const combCeiling = readCeiling(combZip, 'carmilla-theme');
  check(combCeiling.builders && combCeiling.builders.android === true && combCeiling.builders.ios === false, 'Combined ZIP packaging-ceiling.json is valid JSON with expected builders');
  const plugCeiling = readCeiling(plugZip, 'carmilla-bridge');
  check(plugCeiling.host === 'plugin' && plugCeiling.builders && plugCeiling.builders.android === false, 'Plugin ZIP packaging-ceiling.json is valid JSON');

  check(!baseList.includes('inc/Academy/') && !baseList.includes('inc/Psych/'), 'Base ZIP excludes Academy & Psych');
  check(baseList.includes('inc/Builder/BuilderPairingService.php'), 'Base ZIP retains Builder Pairing API as core service');
  check(acadList.includes('inc/Academy/') && !acadList.includes('inc/Psych/'), 'Single-feature ZIP includes Academy only');
  check(combList.includes('inc/Academy/') && combList.includes('inc/Psych/'), 'Combined ZIP includes Academy + Psych');
  check(plugList.includes('inc/Builder/BuilderPairingService.php') && !plugList.includes('inc/Academy/'), 'Plugin Base ZIP retains core Builder API and excludes Academy');
} finally {
  fs.rmSync(tmpDir, { recursive: true, force: true });
}

console.log(`P04-CI-CODE-043 (Node Packager): ${passed} passed, 0 failed.`);
