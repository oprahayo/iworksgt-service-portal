<?php
declare(strict_types=1);
// Synthetic branding view only; no database, account, or production configuration.
require __DIR__.'/../app/business_hub.php';
require __DIR__.'/../app/bh_invoicing.php';
function e($s):string{return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function db_one(string $q,array $p=[]):?array{return null;}
function csrf_token():string{return 'synthetic';}
function bh_inv_link(int $wid=0,string $tab='invoices',int $draft=0):string{return '?workspace='.$wid.'&tab='.$tab;}
$pilot=true;$wid=1;$tab='branding';$taxProfiles=[];
$ws=['id'=>1,'name'=>'Example business','template'=>'professional','accent_color'=>'#EA580C','default_term'=>15,'tax_mode'=>'none','tax_bps'=>0];
$today='2026-12-02';$draft=null;$customers=[['id'=>1,'name'=>'Example customer','phone'=>'','email'=>'','billing_address'=>'Example billing address']];$items=[['id'=>1,'name'=>'Logo design','unit_minor'=>6000000,'detail'=>'Corporate logo','kind'=>'service']];
if(($_GET['editor']??'')==='1')$tab='editor';
$workspaces=[$ws];$companies=[['id'=>17,'name'=>'Example registered company']];
if(($_GET['setup']??'')==='1'){$ws=null;$wid=0;}
if(($_GET['shell']??'')==='1'){
 $user=['id'=>1,'full_name'=>'Synthetic customer','role'=>'client'];$title='Fixture';$_GET['page']='business_hub';
 function url($p){return '/index.php?page='.rawurlencode($p);}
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
