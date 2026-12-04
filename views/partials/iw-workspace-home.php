<?php
/** Product-level home, not a financial dashboard or a service catalogue. */
require __DIR__.'/suite-products.php';
$iwHomeBusinessAvailable=false;$iwHomeInvoiceAvailable=false;
try{
 require_once __DIR__.'/../../app/business_hub.php';
 $iwHomeBusinessAvailable=iw_bh_schema_ready();
 if($iwHomeBusinessAvailable){
  require_once __DIR__.'/../../app/bh_invoicing.php';
  $iwHomeInvoiceAvailable=bh_inv_pilot($user)&&bh_inv_ready();
 }
}catch(Throwable $ex){error_log('iWorks home availability: '.get_class($ex));}
?>
<link rel="stylesheet" href="assets/css/iw-workspace-home.css?v=4">
<section class="iwh iwh-pos" id="iwWorkspace" aria-labelledby="iwWorkspaceTitle">
 <header class="iwh-head"><h1 id="iwWorkspaceTitle">Welcome to iWorks Workspace</h1></header>
 <nav class="iwh-grid" aria-label="iWorks products">
 <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if(!in_array($key,$iwSuiteProductKeys,true))continue;
 $restricted=($key==='hub'&&!$iwHomeBusinessAvailable)||($key==='invoice'&&!$iwHomeInvoiceAvailable); ?>
  <a class="iwh-app" href="<?= e($href) ?>" <?= $restricted?'aria-label="'.e($label.' — access restricted').'"':'' ?>>
   <span class="iwh-app-icon" style="--app-tone:<?= e($color) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><?= $iwProductArt[$key] ?></svg>
   </span>
   <span class="iwh-app-label"><?= e($label) ?></span><?php if($restricted): ?><small class="iwh-app-availability"><?= $key==='invoice'?'Early access':'Unavailable' ?></small><?php endif; ?>
  </a>
 <?php endforeach; ?>
 </nav>
</section>
