<?php
if (PHP_SAPI !== 'cli' || getenv('CARMILLA_009B_DISPOSABLE') !== 'yes') exit(2);
require '/var/www/html/wp-load.php';
update_option('carmilla_license_claims', ['status'=>'active','site_url'=>get_site_url(),'skus'=>['sku_theme_base','sku_plugin_base','sku_commerce'],'builders'=>['android'=>true,'pwa'=>true]]);
update_option('cb_manifest_features', ['content.core'=>true,'content.blog'=>true,'commerce.core'=>true]);
update_option('carmilla_builder_targets', ['android'=>true,'pwa'=>true]);
$id = wc_get_product_id_by_sku('p12-synthetic-qa');
if (!$id) {
  $p = new WC_Product_Simple;
  $p->set_name('Phase 12 Synthetic Product');
  $p->set_sku('p12-synthetic-qa');
  $p->set_regular_price('450000');
  $p->set_status('publish');
  $id=$p->save();
}
echo json_encode(['id'=>$id,'path'=>wp_make_link_relative(get_permalink($id))]);
