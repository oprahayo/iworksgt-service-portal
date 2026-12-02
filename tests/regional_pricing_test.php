<?php
declare(strict_types=1);
require __DIR__.'/../app/helpers.php';
require __DIR__.'/../app/regional_pricing.php';
require __DIR__.'/../app/business_launch.php';
require __DIR__.'/../app/customer_service_policy.php';
function geo_check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$ng=['REMOTE_ADDR'=>'41.58.1.1','GEOIP_COUNTRY_CODE'=>'NG'];
$es=['REMOTE_ADDR'=>'8.8.8.8','GEOIP_COUNTRY_CODE'=>'ES'];
$unknown=['REMOTE_ADDR'=>'127.0.0.1'];
$spoof=['REMOTE_ADDR'=>'8.8.8.8','HTTP_CF_IPCOUNTRY'=>'NG'];
$cf=['REMOTE_ADDR'=>'173.245.48.1','HTTP_CF_IPCOUNTRY'=>'NG'];
$local=['role'=>'client','country'=>'Nigeria'];
$foreign=['role'=>'client','country'=>'Spain'];
geo_check(iw_pricing_market(null,$ng)==='NGN','trusted Nigeria network');
geo_check(iw_pricing_market(null,$es)==='USD','foreign network');
geo_check(iw_pricing_market(null,$unknown)==='USD','unknown country fails closed');
geo_check(iw_pricing_market(null,$spoof,static fn()=>null)==='USD','direct spoofed proxy header rejected');
geo_check(iw_pricing_market(null,$cf)==='NGN','verified proxy country');
geo_check(iw_pricing_market(null,array_replace($cf,['HTTP_CF_IPCOUNTRY'=>'ES']))==='USD','verified overseas proxy');
geo_check(iw_pricing_market($local,$es)==='USD','Nigeria account abroad uses USD');
geo_check(iw_pricing_market($foreign,$ng)==='USD','foreign account in Nigeria uses USD');
geo_check(iw_pricing_market($local,$ng)==='NGN','eligible local account');
geo_check(iw_pricing_market(null,$ng+['MM_COUNTRY_CODE'=>'ES'])==='USD','conflicting server hints fail closed');
geo_check(iw_pricing_cf_peer('2606:4700::1')&&!iw_pricing_cf_peer('2606:4701::1')&&!iw_pricing_cf_peer('8.8.8.8'),'IPv6 and IPv4 proxy boundaries');
$dir=sys_get_temp_dir().'/iw-geo-'.bin2hex(random_bytes(6));mkdir($dir,0700);
try{
 file_put_contents($dir.'/ng4.bin',inet_pton('41.58.0.0').inet_pton('41.58.255.255'));
 file_put_contents($dir.'/ng16.bin',inet_pton('2001:4860:1000::').inet_pton('2001:4860:1000::ffff'));
 geo_check(iw_pricing_nigeria_lookup('41.58.1.1',$dir)==='NG'&&iw_pricing_nigeria_lookup('41.59.0.0',$dir)===null,'local range matching');
 geo_check(iw_pricing_nigeria_lookup('2001:4860:1000::1',$dir)==='NG','local IPv6 range matching');
 touch($dir.'/ng4.bin',time()-101*86400);clearstatcache();
 geo_check(iw_pricing_nigeria_lookup('41.58.1.1',$dir)===null,'stale database cannot grant discount');
}finally{unlink($dir.'/ng4.bin');unlink($dir.'/ng16.bin');rmdir($dir);}
$_SERVER=$es;
$in=['launch_plan'=>'starter','launch_residence'=>'nigeria','launch_ownership'=>'nigerian','full_name'=>'Test Founder','email'=>'founder@example.invalid','phone'=>'','launch_activity'=>'Consulting','currency'=>'NGN','price'=>'1'];
$r=iw_business_launch_request($in);$p=iw_business_launch_plans()['starter'];
geo_check(str_contains($r['message'],'USD '.number_format($p['USD']))&&!str_contains($r['message'],'Published professional fee: NGN'),'request cannot select cheaper region');
geo_check(iworks_client_country_currency($local)==='USD','new checkout market matches overseas price');
try{iworks_enforce_client_currency('NGN',$local);throw new LogicException('NGN bypass');}catch(RuntimeException $e){geo_check(str_contains($e->getMessage(),'must use USD'),'new checkout rejects forged local currency');}
$_SERVER=$ng;
geo_check(iworks_client_country_currency($local)==='NGN','domestic new checkout');
geo_check(str_contains(iw_business_launch_request($in)['message'],'NGN '.number_format($p['NGN'])),'domestic quotation');
geo_check(!str_contains(iw_business_launch_request(array_replace($in,['launch_ownership'=>'foreign']))['message'],'Published professional fee:'),'foreign ownership still requires assessment');
