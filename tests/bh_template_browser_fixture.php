<?php
declare(strict_types=1);
// Synthetic branding view only; no database, account, or production configuration.
require __DIR__.'/../app/business_hub.php';
require __DIR__.'/../app/bh_invoicing.php';
function e($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function db_one(string $q,array $p=[]):?array{return null;}
function csrf_token():string{return 'synthetic';}
function bh_inv_link(int $wid=0,string $tab='invoices',int $draft=0):string{return '?workspace='.$wid.'&tab='.$tab;}
$pilot=($_GET['locked']??'')!=='1';$wid=1;$tab='branding';$taxProfiles=[];
$ws=['id'=>1,'name'=>'Example business','template'=>'professional','accent_color'=>'#EA580C','default_term'=>15,'tax_mode'=>'none','tax_bps'=>0];
if(isset($_GET['color'])&&preg_match('/^#[0-9A-Fa-f]{6}$/D',(string)$_GET['color']))$ws['accent_color']=strtoupper($_GET['color']);
$today='2026-12-02';$draft=null;$customers=[['id'=>1,'name'=>'Example customer','phone'=>'','email'=>'','billing_address'=>'Example billing address']];$items=[['id'=>1,'name'=>'Logo design','unit_minor'=>6000000,'detail'=>'Corporate logo','kind'=>'service']];
if(($_GET['editor']??'')==='1')$tab='editor';
if(($_GET['register']??'')==='invoice')$tab='invoices';
if(($_GET['register']??'')==='estimate')$tab='estimates';
$dt=new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos'));
$past=$dt->modify('-10 days')->format('Y-m-d');$next=$dt->modify('+10 days')->format('Y-m-d');
$drafts=[
 ['id'=>1,'customer_name'=>'Alpha Ltd','issue_on'=>$past,'due_on'=>$past,'total_minor'=>6000000,'paid_minor'=>1000000,'issued_id'=>11,'invoice_number'=>'INV-001'],
 ['id'=>2,'customer_name'=>'Beta Ltd','issue_on'=>$dt->format('Y-m-d'),'due_on'=>$next,'total_minor'=>2000000,'paid_minor'=>0,'issued_id'=>12,'invoice_number'=>'INV-002'],
 ['id'=>3,'customer_name'=>'Gamma Ltd','issue_on'=>$past,'due_on'=>$next,'total_minor'=>3000000,'paid_minor'=>0,'issued_id'=>null,'invoice_number'=>null],
 ['id'=>4,'customer_name'=>'Delta Ltd','issue_on'=>$past,'due_on'=>$past,'total_minor'=>1000000,'paid_minor'=>1000000,'issued_id'=>14,'invoice_number'=>'INV-004']
];
$estimates=[
 ['id'=>1,'customer_name'=>'Alpha Ltd','issue_on'=>$past,'due_on'=>$next,'total_minor'=>6000000,'finalized_id'=>21,'estimate_number'=>'EST-001','converted_draft_id'=>0],
 ['id'=>2,'customer_name'=>'Beta Ltd','issue_on'=>$past,'due_on'=>$past,'total_minor'=>2000000,'finalized_id'=>22,'estimate_number'=>'EST-002','converted_draft_id'=>0],
 ['id'=>3,'customer_name'=>'Gamma Ltd','issue_on'=>$past,'due_on'=>$past,'total_minor'=>3000000,'finalized_id'=>null,'estimate_number'=>null,'converted_draft_id'=>0],
 ['id'=>4,'customer_name'=>'Delta Ltd','issue_on'=>$past,'due_on'=>$past,'total_minor'=>1000000,'finalized_id'=>24,'estimate_number'=>'EST-004','converted_draft_id'=>4]
];
$salesSeries=[['label'=>'Nov','invoiced'=>6000000,'received'=>1000000]];

$workspaces=[$ws];$companies=[['id'=>17,'name'=>'Example registered company']];
if(($_GET['setup']??'')==='1'){$ws=null;$wid=0;}
if(($_GET['shell']??'')==='1'){
 $user=['id'=>1,'full_name'=>'Synthetic customer','role'=>'client'];$title='Fixture';$_GET['page']='business_hub';
 function url($p,$q=[]){return '/index.php?'.http_build_query(['page'=>$p]+$q);}
 function logo_path(){return '/assets/branding/iworks-compact.svg';}
 function favicon_path(){return '/assets/branding/iworks-favicon.svg';}
 function iworks_official_favicon_active(){return true;}
 function iworks_official_favicon_url($p='iworks-favicon.svg'){return '/assets/branding/'.$p;}
 function portal_absolute_url($p){return '/'.ltrim($p,'/');}
 function public_url($p){return '/';}
 function flash($type){return null;}
 ob_start();require __DIR__.'/../views/partials/client-header.php';$head=ob_get_clean();echo str_replace('<head>','<head><base href="/">',$head);
 require __DIR__.'/../views/business-invoicing.php';
 echo '</main></div></div></body></html>';return;
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="/"><style>body{margin:0;padding:8px;font:14px Arial,sans-serif}*{box-sizing:border-box}input,select,button{max-width:100%}.row{display:flex;flex-wrap:wrap;gap:8px}.col-12{width:100%}.col-6{width:47%}.form-control{display:block;width:100%}</style></head><body><?php require __DIR__.'/../views/business-invoicing.php'; ?></body></html>
