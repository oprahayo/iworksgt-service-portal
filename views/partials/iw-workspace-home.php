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
<link rel="stylesheet" href="assets/css/iw-workspace-home.css?v=3">
<section class="iwh iwh-pos" id="iwWorkspace" aria-labelledby="iwWorkspaceTitle">
 <header class="iwh-head"><h1 id="iwWorkspaceTitle">Welcome to your iWorks.</h1></header>
 <nav class="iwh-grid" aria-label="iWorks products">
 <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if(!in_array($key,$iwSuiteProductKeys,true))continue;
 $restricted=($key==='hub'&&!$iwHomeBusinessAvailable)||($key==='invoice'&&!$iwHomeInvoiceAvailable); ?>
  <a class="iwh-app" href="<?= e($href) ?>" <?= $restricted?'aria-label="'.e($label.' — access restricted').'"':'' ?>>
   <span class="iwh-app-icon" style="--app-tone:<?= e($color) ?>">
    <svg viewBox="0 0 24 24" aria-hidden="true"><?= $iwProductArt[$key] ?></svg>
    <?php if($restricted): ?><span class="iwh-app-lock" title="Access restricted"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="7" width="8" height="6" rx="1.5"/><path d="M6 7V5a2 2 0 0 1 4 0v2"/></svg></span><?php endif; ?>
   </span>
   <span class="iwh-app-label"><?= e($label) ?></span>
  </a>
 <?php endforeach; ?>
 </nav>
 <nav class="iwh-utilities" aria-label="Account shortcuts">
 <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if(in_array($key,$iwSuiteProductKeys,true))continue; ?>
  <a href="<?= e($href) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iwSuiteIcons[$icon] ?></svg><span><?= e($label) ?></span></a>
 <?php endforeach; ?>
 </nav>
</section>
