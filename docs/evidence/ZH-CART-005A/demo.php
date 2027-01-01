<?php
// For the disposable test fixtures from ZH-QA-003 only.
if (!defined('WP_CLI') || !WP_CLI || getenv('CARMILLA_QA') !== 'isolated' ||
    home_url() !== 'https://127.0.0.1' || !is_file('/tmp/ids') ||
    get_option('blogname') !== 'فروشگاه آزمایشی') {
    exit(1);
}
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
[$id, $cart] = explode(' ', trim(file_get_contents('/tmp/ids')));
if (get_the_title($id) !== 'QA-Carmilla-457') exit(2);
update_option('blogname', 'کاغذ و رنگ');
update_option('woocommerce_currency', 'IRR');
update_option('woocommerce_price_num_decimals', '0');
wp_update_post(['ID'=>(int)$cart,'post_title'=>'سبد خرید']);
wp_update_term((int)get_option('default_product_cat'), 'product_cat', ['name'=>'دفتر و برنامه‌ریز']);
foreach (['دفتر نقطه‌ای دریا','دفتر یادداشت سپیده','برنامه‌ریز هفتگی جنگل','دفتر طراحی شب'] as $n=>$title) {
    $p = $n === 0 ? wc_get_product($id) : new WC_Product_Simple();
    $p->set_name($title);
    $p->set_slug('paper-'.($n+1));
    $p->set_status('publish');
    $p->set_short_description('جلد مات، صحافی دوخت و کاغذ کرم‌رنگ در قطع وزیری');
    $p->set_regular_price((string)(1850000+$n*200000));
    $p->set_sale_price($n === 0 ? '1480000' : ($n === 2 ? '1800000' : ''));
    $p->set_stock_status($n === 3 ? 'outofstock' : 'instock');
    $img=media_handle_sideload(['name'=>"paper-$n.png",'tmp_name'=>"/tmp/paper-$n.png"],0);
    if (is_wp_error($img)) throw new RuntimeException($img->get_error_message());
    $images[]=$img;
    $p->set_image_id($img);
    $p->save();
}
foreach (['انتخاب دفتر برای طراحی','چطور برای هفته برنامه بریزیم؟'] as $k=>$title) {
    $post=wp_insert_post(['post_title'=>$title,'post_content'=>'برای شروع، یک صفحه را به یادداشت ایده‌ها و صفحه دیگر را به برنامه روزانه اختصاص دهید.','post_status'=>'publish','post_type'=>'post']);
}
if (get_the_title(1) === 'Hello world!') wp_update_post(['ID'=>1,'post_status'=>'draft']);
foreach (get_posts(['numberposts'=>2]) as $k=>$post) set_post_thumbnail($post->ID,$images[$k+1]);
