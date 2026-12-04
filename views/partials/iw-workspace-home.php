<?php
/** Product home. Existing controller supplies recent authorized orders. */
$iwHomeCompanies=[];$iwHomeBusinessAvailable=false;$iwHomeInvoiceAvailable=false;
try {
    require_once __DIR__.'/../../app/business_hub.php';
    $iwHomeBusinessAvailable=iw_bh_schema_ready();
    if($iwHomeBusinessAvailable){
        $iwHomeCompanies=iw_bh_list($user);
        require_once __DIR__.'/../../app/bh_invoicing.php';
        $iwHomeInvoiceAvailable=bh_inv_pilot($user)&&bh_inv_ready();
    }
}catch(Throwable $ex){error_log('iWorks home business tools: '.get_class($ex));}
$iwHomeRecent=array_slice($clientRecent??[],0,3);
$iwHomeReturning= !empty($iwHomeCompanies)||!empty($iwHomeRecent);
$iwHomeTools=[
 ['Invoices','invoice','#C65312','business-invoicing.php',true],
 ['Estimates','estimate','#2563EB','business-invoicing.php?tab=estimates',true],
 ['Customers','people','#7056B3','business-invoicing.php?tab=customers',true],
 ['Products & services','box','#087E8B','business-invoicing.php?tab=items',true],
 ['Recurring invoices','repeat','#14806B','business-invoicing.php?tab=recurring',true],
 ['Statements','chart','#2563EB','business-invoicing.php?tab=statements',true],
 ['Reminders','calendar','#A66512','business-invoicing.php?tab=reminders',true],
 ['Branding','palette','#8A4AA6','business-invoicing.php?tab=branding',true],
 ['My orders','folder','#087E8B',url('applications'),false],
 ['iWorks billing','wallet','#465975',url('invoices'),false],
 ['Profile','people','#465975',url('profile'),false],
 ['Support','help','#14806B',url('support'),false],
];
?>
<link rel="stylesheet" href="assets/css/iw-workspace-home.css?v=1">
<div class="iwh" id="iwWorkspace">
<header class="iwh-head">
 <div><div class="iwh-kicker"><span class="iwh-dot"></span> Your workspace</div><h1>Welcome to your iWorks.</h1><p>Your business, in one place.</p></div>
 <a class="iwh-head-action" href="<?= e(url('dashboard',['section'=>'services'])) ?>">Explore services <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
</header>
<div class="iwh-layout">
 <section class="iwh-primary" aria-label="Business applications">
  <article class="iwh-hero">
   <div class="iwh-hero-copy">
    <span class="iwh-hero-tag"><i class="bi bi-buildings" aria-hidden="true"></i> Business Hub</span>
    <h2><?= $iwHomeCompanies?'Your businesses, connected.':($iwHomeReturning?'Keep your business moving.':'Build your business.') ?></h2>
    <p><?= $iwHomeCompanies?'Manage your businesses, documents and compliance.':'Connect an existing business or get started with iWorks.' ?></p>
    <?php if($iwHomeBusinessAvailable): ?><a href="business-hub.php" class="iwh-hero-action"><?= $iwHomeCompanies?'Open Business Hub':'Set up Business Hub' ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php else: ?><span class="iwh-hero-unavailable">Business Hub is temporarily unavailable.</span><?php endif; ?>
   </div>
   <svg class="iwh-hero-art" viewBox="0 0 220 165" fill="none" aria-hidden="true">
    <circle cx="125" cy="82" r="79" fill="#FAD2B7" opacity=".62"/>
    <circle cx="125" cy="82" r="62" stroke="#E8AE88" stroke-dasharray="3 7"/>
    <rect x="38" y="33" width="145" height="103" rx="13" fill="#F8E3D4" transform="rotate(-8 38 33)"/>
    <rect x="52" y="24" width="140" height="104" rx="12" fill="white" stroke="#E4BDA5"/>
    <path d="M52 45h140" stroke="#F0DDD0"/><circle cx="64" cy="35" r="2.5" fill="#E8AC86"/><circle cx="73" cy="35" r="2.5" fill="#E8AC86"/>
    <rect x="66" y="56" width="41" height="7" rx="3" fill="#AEB8C5"/><rect x="66" y="69" width="35" height="4" rx="2" fill="#D9DFE5"/>
    <rect x="66" y="86" width="14" height="25" rx="3" fill="#F8B991"/><rect x="86" y="79" width="14" height="32" rx="3" fill="#EF955D"/><rect x="106" y="65" width="14" height="46" rx="3" fill="#EA580C"/>
    <path d="M139 60h34m-34 13h27m-27 13h22m-22 13h30" stroke="#CBD5E1" stroke-width="4" stroke-linecap="round"/>
    <rect x="155" y="104" width="49" height="49" rx="14" fill="#C65312" stroke="white" stroke-width="3"/><path d="M169 128l7 7 15-17" stroke="white" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
   </svg>
  </article>
  <div class="iwh-section-head"><h2>Business tools</h2><span>Sales &amp; Payments</span></div>
  <?php if(!$iwHomeInvoiceAvailable): ?><p class="iwh-access-note">Sales tools are currently available to eligible accounts. <a href="business-invoicing.php">Check access</a></p><?php endif; ?>
  <div class="iwh-grid">
   <?php foreach(array_slice($iwHomeTools,0,8) as [$label,$glyph,$color,$href,$pilotOnly]): ?>
    <a class="iwh-app" href="<?= e($href) ?>"><span class="iwh-app-icon" style="--app-tone:<?= e($color) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iwSuiteIcons[$glyph]??'<path d="M5 5h14v14H5z"/>' ?></svg></span><span><?= e($label) ?></span><?php if(!$iwHomeInvoiceAvailable): ?><i class="bi bi-lock iwh-app-lock" aria-label="Access restricted"></i><?php endif; ?></a>
   <?php endforeach; ?>
  </div>
  <div class="iwh-section-head"><h2>Account &amp; services</h2></div>
  <div class="iwh-grid iwh-account-grid">
   <?php foreach(array_slice($iwHomeTools,8) as [$label,$glyph,$color,$href,$pilotOnly]): ?>
    <a class="iwh-app" href="<?= e($href) ?>"><span class="iwh-app-icon" style="--app-tone:<?= e($color) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iwSuiteIcons[$glyph]??'<path d="M5 5h14v14H5z"/>' ?></svg></span><span><?= e($label) ?></span></a>
   <?php endforeach; ?>
  </div>
 </section>
 <aside class="iwh-secondary" aria-label="Your activity and services">
  <?php if($iwHomeCompanies): ?><section class="iwh-side-card"><div class="iwh-side-head"><h2>My businesses</h2><a href="business-hub.php">View all</a></div>
   <?php foreach(array_slice($iwHomeCompanies,0,3) as $company): ?><a class="iwh-business-row" href="business-hub.php?id=<?= (int)$company['id'] ?>"><span class="iwh-business-avatar"><?= e(mb_strtoupper(mb_substr((string)$company['name'],0,1))) ?></span><span class="iwh-row-copy"><strong><?= e($company['name']) ?> <?php if(($company['review_state']??'')==='verified'): ?><i class="bi bi-patch-check-fill iwh-verified" role="img" aria-label="Verified by iWorks"></i><?php endif; ?></strong><small><?= ($company['review_state']??'')==='verified'?'Identity verified':'Verification pending' ?></small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endforeach; ?>
  </section><?php endif; ?>
  <section class="iwh-side-card"><div class="iwh-side-head"><h2>Recent orders</h2><a href="<?= e(url('applications')) ?>">View all</a></div>
   <?php if($iwHomeRecent):foreach($iwHomeRecent as $recent): ?><a class="iwh-business-row" href="<?= e((string)$recent['detail_url']) ?>"><span class="iwh-order-avatar"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></span><span class="iwh-row-copy"><strong><?= e((string)$recent['name']) ?></strong><small><?= e(iworks_client_state_label((string)$recent['status'])) ?></small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endforeach;else: ?><div class="iwh-empty"><i class="bi bi-inbox" aria-hidden="true"></i><span>No recent orders</span><small>New service requests will appear here.</small></div><?php endif; ?>
  </section>
  <section class="iwh-market"><span class="iwh-market-tag">iWORKS GLOBAL</span><h2>Expert help, when you need it.</h2><p>Registration, branding, websites and more.</p><a href="<?= e(url('dashboard',['section'=>'services'])) ?>">Browse services <i class="bi bi-arrow-right"></i></a><a href="<?= e(public_url('service',['slug'=>'business-launch'])) ?>">Business Launch <i class="bi bi-arrow-up-right"></i></a></section>
 </aside>
</div>
</div>
