<?php
/** One-tap product home. Business data remains within Business Hub. */
$iwHomeBusinessAvailable=false;$iwHomeInvoiceAvailable=false;
try{
    require_once __DIR__.'/../../app/business_hub.php';
    $iwHomeBusinessAvailable=iw_bh_schema_ready();
    if($iwHomeBusinessAvailable){
        require_once __DIR__.'/../../app/bh_invoicing.php';
        $iwHomeInvoiceAvailable=bh_inv_pilot($user)&&bh_inv_ready();
    }
}catch(Throwable $ex){error_log('iWorks home availability: '.get_class($ex));}
// Static destinations; each destination independently enforces permissions.
$iwHomeTools=[
 ['Business Hub','building','#4367CD','business-hub.php',!$iwHomeBusinessAvailable],
 ['Invoices','invoice','#EA692B','business-invoicing.php',!$iwHomeInvoiceAvailable],
 ['Estimates','estimate','#7C5BD4','business-invoicing.php?tab=estimates',!$iwHomeInvoiceAvailable],
 ['Customers','people','#277DCA','business-invoicing.php?tab=customers',!$iwHomeInvoiceAvailable],
 ['Products & services','box','#169D91','business-invoicing.php?tab=items',!$iwHomeInvoiceAvailable],
 ['Recurring invoices','repeat','#219A75','business-invoicing.php?tab=recurring',!$iwHomeInvoiceAvailable],
 ['Statements','chart','#5267C7','business-invoicing.php?tab=statements',!$iwHomeInvoiceAvailable],
 ['Reminders','calendar','#CC8D24','business-invoicing.php?tab=reminders',!$iwHomeInvoiceAvailable],
 ['Branding','palette','#B5539B','business-invoicing.php?tab=branding',!$iwHomeInvoiceAvailable],
 ['My orders','folder','#D88928',url('applications'),false],
 ['iWorks services','shop','#E26735',url('dashboard',['section'=>'services']),false],
 ['Business Launch','rocket','#C95637',public_url('service',['slug'=>'business-launch']),false],
 ['iWorks billing','wallet','#416C9E',url('invoices'),false],
 ['Profile','profile','#64748B',url('profile'),false],
 ['Support','help','#168D9C',url('support'),false],
];
$iwHomeIcons=$iwSuiteIcons??[];
$iwHomeIcons['shop']='<path d="M4 10v11h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M9 21v-6h6v6"/>';
$iwHomeIcons['profile']='<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>';
?>
<link rel="stylesheet" href="assets/css/iw-workspace-home.css?v=2">
<section class="iwh iwh-pos" id="iwWorkspace" aria-labelledby="iwWorkspaceTitle">
 <header class="iwh-head"><h1 id="iwWorkspaceTitle">Welcome to your iWorks.</h1></header>
 <nav class="iwh-grid" aria-label="iWorks applications">
 <?php foreach($iwHomeTools as [$label,$glyph,$color,$href,$restricted]): ?>
  <a class="iwh-app" href="<?= e($href) ?>" <?= $restricted?'aria-label="'.e($label.' — access restricted').'"':'' ?>>
   <span class="iwh-app-icon" style="--app-tone:<?= e($color) ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iwHomeIcons[$glyph]??'<path d="M5 5h14v14H5z"/>' ?></svg>
    <?php if($restricted): ?><span class="iwh-app-lock" title="Access restricted"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="7" width="8" height="6" rx="1.5"/><path d="M6 7V5a2 2 0 0 1 4 0v2"/></svg></span><?php endif; ?>
   </span>
   <span class="iwh-app-label"><?= e($label) ?></span>
  </a>
 <?php endforeach; ?>
 </nav>
</section>
