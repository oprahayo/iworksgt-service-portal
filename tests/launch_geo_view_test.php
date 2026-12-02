<?php
declare(strict_types=1);
// Render the actual customer view with no database or production user data.
require __DIR__.'/../app/regional_pricing.php';
require __DIR__.'/../app/business_launch.php';
function e($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function public_url(string $page,array $params=[]):string{return $page==='service'?'/services/'.($params['slug']??'').(isset($params['plan'])?'?plan='.rawurlencode($params['plan']):''):'/'.$page;}
function csrf_token():string{return 'synthetic-token';}
function flash(string $key):?string{return null;}
function current_user():?array{return null;}
function render_region(string $country):string{
 $_SERVER=['REMOTE_ADDR'=>'8.8.8.8','GEOIP_COUNTRY_CODE'=>$country];$_GET=[];
 ob_start();require __DIR__.'/../views/public-business-launch.php';return ob_get_clean();
}
$plans=iw_business_launch_plans();
foreach(['NG'=>'NGN','ES'=>'USD','XX'=>'USD'] as $country=>$market){
 $html=render_region($country);
 if(($dir=getenv('IW_LAUNCH_FIXTURES'))&&is_dir($dir))file_put_contents($dir.'/'.$country.'.html','<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{margin:0;font:15px Arial,sans-serif}</style>'.$html);
 foreach($plans as $plan){
  $expected=iw_business_launch_amount($plan[$market],$market);
  $other=$market==='NGN'?'USD':'NGN';
  $hidden=iw_business_launch_amount($plan[$other],$other);
  if(!str_contains($html,$expected)||str_contains($html,$hidden))throw new RuntimeException("Cross-market price leak or missing fee: $country");
 }
 if(!str_contains($html,'id="launch-request"')||!str_contains($html,'id="iwCompareTitle"')||!str_contains($html,'name="csrf_token"'))throw new RuntimeException('Missing launch form or comparison');
 if(!preg_match('/const plans=(.*?);/s',$html,$m))throw new RuntimeException('Missing browser price data');
 $json=json_decode($m[1],true,512,JSON_THROW_ON_ERROR);
 foreach($json as $plan)if(array_keys($plan)!==['name','fee','items'])throw new RuntimeException('Browser received unexpected tariff data');
 if(!str_contains($html,'data-selected-items')||!str_contains($html,'Full package details'))throw new RuntimeException('Compact package selection unavailable');
 echo "PASS: $country HTML, single-market browser payload and comparison\n";
}
