<?php
// Run inside the disposable WordPress container. Only loopback, no credentials.
if ( 'cli' !== PHP_SAPI || 'yes' !== getenv('CARMILLA_DISPOSABLE') ) exit(2);
require 'wp-load.php';
if (home_url() !== 'http://localhost:8080' || get_option('cb_manifest_tenant_id','local-default') !== 'local-default') exit(2);
$option = 'cb_telemetry_aggregate_v1';
$before = get_option($option, null);
$event = ['name'=>'catalog_viewed','client'=>'pwa','tenantId'=>'local-default','consent'=>true];
$cases = [
    'positive'=>[[],202],
    'opt-out'=>[['consent'=>false],400],
    'string-false'=>[['consent'=>'false'],400],
    'number'=>[['consent'=>1],400],
    'unknown'=>[['name'=>'synthetic_unknown'],400],
    'extra'=>[['token'=>'synthetic-marker','email'=>'synthetic-marker'],202],
    'invalid-tenant'=>[['tenantId'=>['synthetic']],400],
    'wrong-tenant'=>[['tenantId'=>'different'],400],
    'foreign-origin'=>[[],403],
    'no-origin'=>[[],403],
    'android'=>[['client'=>'android'],202],
    'limited'=>[[],429],
];
$errors=0;
try {
    update_option($option, ['2000-01-01|synthetic|pwa|app_error'=>1],false);
    foreach($cases as $label=>[$patch,$expected]){
        $origin = $label==='foreign-origin' ? 'https://other.invalid' : home_url();
        if ($label==='limited') {
            $bucket='cb_telemetry_minute_pwa_'.gmdate('YmdHi');
            set_transient($bucket,120,60);
        }
        $ch=curl_init('http://127.0.0.1/wp-json/carmilla/v1/telemetry/events');
        curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Host: localhost:8080','Content-Type: application/json',in_array($label,['no-origin','android'],true)?'Origin:':'Origin: '.$origin],CURLOPT_RETURNTRANSFER=>true,CURLOPT_POSTFIELDS=>json_encode($patch+$event),CURLOPT_TIMEOUT=>6]);
        curl_exec($ch);
        $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
        echo "$label $status expected=$expected\n";
        $errors+=(int)($status!==$expected);
    }
    wp_cache_flush();
    $expected=[gmdate('Y-m-d').'|local-default|pwa|catalog_viewed'=>2,gmdate('Y-m-d').'|local-default|android|catalog_viewed'=>1];
    $valid=get_option($option)===$expected;
    echo 'aggregate-and-retention '.($valid?'PASS':'FAIL')."\n";
    $errors+=(int)!$valid;
} finally {
    wp_cache_flush();
    if(isset($bucket)) delete_transient($bucket);
    if($before===null) delete_option($option); else update_option($option,$before,false);
}
exit($errors?1:0);
