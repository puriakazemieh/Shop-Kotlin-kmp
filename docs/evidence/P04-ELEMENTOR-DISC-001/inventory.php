<?php
require '/var/www/html/wp-load.php';
$manager = \Elementor\Plugin::$instance;
$inventory = ['wordpress'=>get_bloginfo('version'),'php'=>PHP_VERSION,'elementor'=>ELEMENTOR_VERSION,'theme'=>get_template(),'pro'=>defined('ELEMENTOR_PRO_VERSION') ? ELEMENTOR_PRO_VERSION : null, 'widgets'=>[], 'experiments'=>[]];
foreach($manager->widgets_manager->get_widget_types() as $name=>$widget) {
 $inventory['widgets'][$name]=get_class($widget);
}
foreach($manager->experiments->get_features() as $name=>$feature){
 $inventory['experiments'][$name]=$manager->experiments->is_feature_active($name);
}
echo wp_json_encode($inventory, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
