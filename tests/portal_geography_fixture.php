<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'],true)) {
    http_response_code(404); exit;
}
require __DIR__.'/../app/helpers.php';
function app_config(){return ['app'=>['base_url'=>'http://127.0.0.1:8098','public_base_url'=>'http://127.0.0.1:8098']];}
function current_user(){return ['id'=>1,'role'=>'client','full_name'=>'Synthetic test','email'=>'fixture@example.invalid','country'=>'Canada','state_region'=>'Existing custom region','phone'=>'+12025550123'];}
function role_label($role){return ucfirst($role);}
$roleFilter='all';
$users=[current_user()+['created_at'=>'2026-01-01']];
$serviceOptions=[];
$screen=$_GET['screen']??'register';
$view=match($screen){'register'=>'register','users'=>'users','profile'=>'profile','client-profile'=>'client-profile',default=>null};
if(!$view){http_response_code(404);exit;}
if($screen==='register'&&isset($_GET['retry'])) $_POST=['country'=>'United States','state_region'=>'Unlisted region'];
echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>[hidden]{display:none!important}select,input{max-width:100%} .modal{display:block}</style></head><body>';
// Simulate the independent phone selector event without relying on a CDN.
echo '<script>window.intlTelInput=function(){return {getSelectedCountryData:()=>({iso2:"ng"}),setCountry:()=>{}}};</script>';
require __DIR__.'/../views/'.$view.'.php';
echo '</body></html>';
