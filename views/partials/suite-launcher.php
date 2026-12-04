<?php
/** Customer app launcher. All destinations retain their own authorization checks. */
$iwSuiteApps=[
 ['hub','Business Hub','business-hub.php','building','#2563eb',true],
 ['invoice','Invoicing','business-invoicing.php','invoice','#c64e0a',true],
 ['services','My orders',url('applications'),'folder','#0f766e',true],
 ['customers','Customers','business-invoicing.php?tab=customers','people','#7c3aed',true],
 ['products','Products & services','business-invoicing.php?tab=items','box','#087e8b',true],
 ['statements','Statements','business-invoicing.php?tab=statements','chart','#2563eb',true],
 ['estimates','Estimates','business-invoicing.php?tab=estimates','estimate','#0f766e',false],
 ['reminders','Reminders','business-invoicing.php?tab=reminders','calendar','#b45309',false],
 ['branding','Branding','business-invoicing.php?tab=branding','palette','#7c3aed',false],
 ['new','iWorks services',url('dashboard',['section'=>'services']),'plus','#c64e0a',false],
 ['billing','iWorks billing',url('invoices'),'wallet','#2563eb',false],
 ['support','Support',url('support'),'help','#0f766e',false],
 ['launch','Business Launch','https://iworksgt.com/services/business-launch','rocket','#c64e0a',false],
 ['recurring','Recurring invoices','business-invoicing.php?tab=recurring','repeat','#087e8b',false],
];
$iwSuiteIcons=[
 'building'=>'<path d="M5 21V7l10-4v18M15 10h4v11M3 21h19M8 9v1m0 3v1m0 3v1m4-10v1m0 3v1m0 3v1"/>',
 'invoice'=>'<path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6m-6 4h3"/>',
 'folder'=>'<path d="M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9H3zM3 11h18"/>',
 'people'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/>',
 'box'=>'<path d="m12 3 9 5-9 5-9-5zM3 8v9l9 5 9-5V8m-9 5v9M7 5l9 5"/>',
 'chart'=>'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 16v-3m4 3V9m4 7V6M7 18h10"/>',
 'estimate'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8m-8 4h8m-8 4h3m3 2 1 1 3-3"/>',
 'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/>',
 'palette'=>'<path d="M12 3a9 9 0 1 0 0 18h2a2 2 0 0 0 1-4c-1-1 0-3 2-3h2c5-5-1-11-7-11Z"/><circle cx="7" cy="10" r=".8"/><circle cx="11" cy="7" r=".8"/><circle cx="16" cy="8" r=".8"/>',
 'plus'=>'<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8v8m-4-4h8"/>',
 'wallet'=>'<rect x="3" y="6" width="18" height="14" rx="3"/><path d="m5 6 12-3v3m4 5h-6a2 2 0 0 0 0 4h6m-5-2h.01"/>',
 'help'=>'<path d="M4 13v-2a8 8 0 0 1 16 0v2m-4 7h-4"/><rect x="3" y="11" width="4" height="7" rx="2"/><rect x="17" y="11" width="4" height="7" rx="2"/>',
 'rocket'=>'<path d="M9 15 5 19l1-5 3-3m6 4 4-4c2-3 2-6 2-8-3 0-6 0-9 3l-4 5 5 5m2-1-3 5-2-4M5 20l-2 2"/><circle cx="16" cy="8" r="2"/>',
 'repeat'=>'<path d="M20 7H7a4 4 0 0 0-4 4m13-8 4 4-4 4M4 17h13a4 4 0 0 0 4-4m-13 8-4-4 4-4"/>'
];
$iwSuiteScope=hash('sha256','iw-suite-v1:'.(int)($user['id']??0));
?>
<details class="iw-suite" id="iwSuite" data-scope="<?= e($iwSuiteScope) ?>">
 <summary class="iw-suite-trigger" aria-label="iWorks apps" title="iWorks apps" aria-controls="iwSuitePanel">
  <svg width="23" height="23" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><?php foreach([5,12,19] as $x):foreach([5,12,19] as $y): ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="2.1"/><?php endforeach;endforeach; ?></svg>
 </summary>
 <section class="iw-suite-panel" id="iwSuitePanel" aria-label="iWorks Business Suite">
  <header class="iw-suite-heading"><div><strong>Business Suite</strong><small>All your business tools</small></div><button type="button" class="iw-suite-close" aria-label="Close apps"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header>
  <div class="iw-suite-favorites"><div class="iw-suite-section"><strong>Your favorites</strong><button type="button" class="iw-suite-edit" aria-pressed="false" aria-label="Edit favorites"><i class="bi bi-pencil" aria-hidden="true"></i><span>Edit</span></button></div><div class="iw-suite-grid" data-suite-group="favorites">
  <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if(!$favorite)continue; require __DIR__.'/suite-app-tile.php'; endforeach; ?>
  </div><p class="iw-suite-empty" hidden>No favorites selected.</p></div>
  <div class="iw-suite-section iw-suite-all-title"><strong>More apps</strong></div><div class="iw-suite-grid" data-suite-group="more">
  <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if($favorite)continue; require __DIR__.'/suite-app-tile.php'; endforeach; ?>
  </div>
  <button type="button" class="iw-install-app" id="iwInstallApp"><i class="bi bi-phone" aria-hidden="true"></i> Install iWorks app</button><p class="iw-install-help" id="iwInstallHelp" role="status" hidden></p>
  <p class="iw-suite-note">Invoicing tools are available to eligible accounts. Favorites are saved in this browser.</p>
 </section>
</details>
