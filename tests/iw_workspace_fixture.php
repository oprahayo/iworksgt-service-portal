<?php
declare(strict_types=1);
// Synthetic account and service records; never access a production database.
function e($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function url($p,$q=[]){return '/index.php?'.http_build_query(['page'=>$p]+$q);}
function logo_path(){return '/assets/branding/iworks-compact.svg';}
function favicon_path(){return '/assets/branding/iworks-favicon.svg';}
function iworks_official_favicon_active(){return true;}
function iworks_official_favicon_url($p='iworks-favicon.svg'){return '/assets/branding/'.$p;}
function portal_absolute_url($p){return '/'.ltrim($p,'/');}
function public_url($p,$q=[]){return '/'.rawurlencode($p).($q?'?'.http_build_query($q):'');}
function flash($type){return null;}
function csrf_token(){return 'synthetic';}
function schema_table_exists($table){return ($_GET['mode']??'')!=='unavailable';}
function app_config(){return ['business_hub_invoicing'=>['pilot_enabled'=>true,'pilot_client_ids'=>[2]]];}
function db_one($q,$p=[]){return ['COLUMN_NAME'=>'synthetic'];}
function db_all($q,$p=[]){
 if(!str_contains($q,'bh_companies')||!isset($p['client']))throw new LogicException('Unscoped fixture query');
 return $p['client']===2?[['id'=>17,'name'=>'Example Company Ltd','review_state'=>'verified'],['id'=>18,'name'=>'Example Studio','review_state'=>'pending']]:[];
}
function iworks_client_state_label($state){return ucfirst($state);}
function iworks_customer_product_price($service){return ['display'=>'Contact us','checkout_mode'=>'enquiry','is_enquiry'=>true];}
function iworks_client_service_icon($service){return 'bi-box';}
$user=['id'=>($_GET['mode']??'')==='returning'?2:1,'full_name'=>'Synthetic customer','role'=>'client'];
$title='Your iWorks';$_GET['page']=match($_GET['screen']??''){'hub'=>'business_hub','billing'=>'invoices',default=>'dashboard'};
$clientRecent=in_array($_GET['mode']??'',['returning','order'],true)?[['detail_url'=>'/index.php?page=job&id=25','name'=>'Website project','service'=>'Web design','reference'=>'TEST-001','status'=>'processing']]:[];
$clientCatalogue=[['slug'=>'web-design','name'=>'Web design','short_description'=>'Build your website','category'=>'digital']];
ob_start();require __DIR__.'/../views/partials/client-header.php';$head=ob_get_clean();echo str_replace('<head>','<head><base href="/">',$head);
if(($_GET['screen']??'')==='hub'){
 require_once __DIR__.'/../app/business_hub.php';
 $company=null;$companies=$user['id']===2?[['id'=>17,'name'=>'Example Company Ltd','review_state'=>'verified','registration_number'=>'TEST-001','entity_type'=>'limited_company']]:[];
 $invoiceWorkspaces=$user['id']===2?[['id'=>1,'company_id'=>17]]:[];$invoicingEnabled=$user['id']===2;$today='2026-12-04';
 require __DIR__.'/../views/business-hub.php';
}elseif(($_GET['screen']??'')==='roadmap'){$company=['id'=>17,'jurisdiction'=>'NG'];$id=17;require __DIR__.'/../views/partials/iw-compliance-roadmap.php';
}elseif(($_GET['screen']??'')==='billing'){$invoices=[];$billingVaultAvailable=false;require __DIR__.'/../views/client-billing.php';}
else require __DIR__.'/../views/client-dashboard.php';
echo '</main></div></div></body></html>';
