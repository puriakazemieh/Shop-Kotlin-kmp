<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'isolated' !== getenv( 'CARMILLA_QA' ) ) {
    exit( 1 );
}
update_option('woocommerce_currency','USD');
update_option('woocommerce_price_num_decimals','2');
update_option('woocommerce_coming_soon','no');
update_option('woocommerce_shop_page_display','');
update_option('woocommerce_store_pages_only','no');
update_option('woocommerce_coming_soon_enabled','no');
$p = new WC_Product_Simple();
$p->set_name('QA-Carmilla-457');
$p->set_status('publish');
$p->set_regular_price('32.75');
$p->set_sale_price('22.35');
$p->set_virtual(false);
$id=$p->save();
$cart=wp_insert_post(['post_title'=>'QA Cart','post_content'=>'[woocommerce_cart]','post_status'=>'publish','post_type'=>'page']);
update_option('woocommerce_cart_page_id',$cart);
file_put_contents('/tmp/ids',"$id $cart\n");
