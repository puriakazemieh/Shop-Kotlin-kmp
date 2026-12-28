const assert = require('node:assert/strict');
const { cpSync, readFileSync } = require('node:fs');
const { join, resolve } = require('node:path');

const root = process.cwd();
const project = join(root, 'build/js/packages/kmp-shop-composeApp');
const webpack = require(join(root, 'build/js/node_modules/webpack'));
const config = require(join(project, 'webpack.config.js'));
const destination = resolve('.artifacts/P08-PWA-PERF-014/current-unminified');

config.context = project;
config.devtool = false;
config.module.rules = config.module.rules.filter(rule => !rule.use?.includes('source-map-loader'));
config.optimization = { ...config.optimization, minimize: false };
config.output = { ...config.output, path: destination, clean: false };

webpack(config, (error, stats) => {
  if (error || stats.hasErrors()) {
    console.error(error || stats.toString({ all: false, errors: true }));
    process.exitCode = 1;
    return;
  }

  cpSync(join(root, 'composeApp/build/processedResources/js/main'), destination, { recursive: true });
  const bootstrap = 'pwa-bootstrap.js';
  assert(readFileSync(join(destination, bootstrap)).equals(readFileSync(join(root, 'composeApp/src/jsMain/resources', bootstrap))));
  console.log(`Fresh Kotlin/JS production-mode artifact (without source maps or minification): ${stats.hash}`);
});
