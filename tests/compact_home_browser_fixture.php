<?php
declare(strict_types=1);
function current_user(): ?array { return ['id'=>123,'role'=>'client','email_verified_at'=>'2026-12-02 12:00:00','first_name'=>'Demo']; }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function url(string $p,array $q=[]): string { return '/index.php?'.http_build_query(['page'=>$p]+$q); }
function public_url(string $p,array $q=[]): string { return $p==='service'?'/services/'.($q['slug']??''):'/'.$p; }
function iworks_customer_product_price(array $s): array { return ['display'=>'₦49,000','checkout_mode'=>'fixed','is_enquiry'=>false]; }
function iworks_client_service_icon(array $s): string { return 'bi-building'; }
function iworks_client_state_label(string $s): string { return ucfirst($s); }
$root=dirname(__DIR__);
$out=$root.'/test-results/compact-home';
if (!is_dir($out)) mkdir($out,0777,true);
$common=['app.css','reviews.css','brand-color-pass.css','site-launch-polish.css','admin-editorial.css'];
$publicCss=['public-unified.css','public-clean.css','public-polish.css','ux-finish.css','public-layout-fixes.css','public-inner-clean.css','public-mobile-audit.css','public-editorial-refinement.css','editorial-brand.css'];
$head=static function(array $css,string $class):void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../../node_modules/bootstrap/dist/css/bootstrap.min.css">';
    foreach($css as $f) echo '<link rel="stylesheet" href="../../assets/css/'.e($f).'">';
    echo '<style>:root{--brand-primary:#f58220;--brand-primary-dark:#b94a0b;--brand-accent:#f58220}body{font-family:Arial,sans-serif}</style></head><body class="'.e($class).'">';
};
$clientCatalogue=[
 ['slug'=>'cac-business-name','name'=>'Business name registration','category'=>'business-registration','short_description'=>'Register a business name with filing support.'],
 ['slug'=>'company-registration','name'=>'Private limited company registration','category'=>'business-registration','short_description'=>'Corporate incorporation documents and guided filing.'],
 ['slug'=>'trademark','name'=>'Trademark registration','category'=>'trademark','short_description'=>'Protect your brand identity and intellectual property.'],
 ['slug'=>'website-design','name'=>'Website design and digital setup','category'=>'growth','short_description'=>'Professional website, hosting and digital services.'],
];
$clientRecent=[];
foreach([true,false] as $welcome){
    $_SESSION=$welcome?['iw_new_client_welcome'=>123]:[];
    ob_start();$head($common,'portal-client');
    echo '<div class="portal-layout"><aside class="portal-sidebar" aria-hidden="true"></aside><div class="portal-main"><main class="portal-content">';
    require $root.'/views/client-dashboard.php';
    echo '</main></div></div></body></html>';
    file_put_contents($out.'/client-'.($welcome?'first':'returning').'.html',ob_get_clean());
}
$source=file_get_contents($root.'/views/public-home-clean.php');
$start=strpos($source,'  <?php require __DIR__ . \'/partials/compact-home-styles.php\'; ?>');
$end=strpos($source,'  <section class="iw-clean-section iw-clean-process"');
if($start===false||$end===false||$end<=$start) throw new RuntimeException('Public service section missing');
$fragment=substr($source,$start,$end-$start);
$fragment=str_replace("__DIR__ . '/partials/","__DIR__ . '/../views/partials/",$fragment);
$serviceHeading='What do you need help with?';
$businessUrl='/services/company-registration';$trademarkUrl='/services/trademark';$websiteUrl='/services/website-design';
ob_start();$head(array_merge($common,$publicCss),'portal-guest page-public page-public-home');
echo '<main class="public-main iw-clean-home">';
eval('?>'.$fragment);
echo '</main></body></html>';
file_put_contents($out.'/public-services.html',ob_get_clean());
