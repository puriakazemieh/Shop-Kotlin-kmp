const { readFileSync } = require('node:fs');
const { withWordPressFixture } = require('../P03-MANIFEST-CODE-029B/verify-live.cjs');

withWordPressFixture(async ({ php }) => {
  php(`require_once ABSPATH . 'wp-admin/includes/plugin.php';
    switch_theme('carmilla-theme');
    if (is_wp_error(activate_plugin('carmilla-bridge/carmilla-bridge.php'))) exit(6);`);

  const checks = [
    ['wordpress/packages/carmilla-core/tests', 'vendor/carmilla-core/tests', 'test-seed-importer-002.php'],
    ['wordpress/packages/carmilla-core/tests', 'vendor/carmilla-core/tests', 'test-seed-rollback-007.php'],
    ['wordpress/carmilla-bridge/tests', 'tests', 'test-migration-denylist-022.php'],
  ];
  for (const [src, dir, file] of checks) {
    const contents = readFileSync(`${src}/${file}`).toString('base64');
    php(`$dir = WP_PLUGIN_DIR . '/carmilla-bridge/${dir}';
      if (!wp_mkdir_p($dir) || !file_put_contents($dir . '/${file}', base64_decode('${contents}'))) exit(9);`);
    console.log(file);
    console.log(php(`require WP_PLUGIN_DIR . '/carmilla-bridge/${dir}/${file}';`));
  }
}).catch(error => { console.error(error.stack); process.exitCode = 1; });
