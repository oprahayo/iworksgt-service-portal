<?php
/** Customer app launcher. All destinations retain their own authorization checks. */
require __DIR__.'/suite-products.php';
$iwSuiteScope=hash('sha256','iw-suite-v1:'.(int)($user['id']??0));
?>
<details class="iw-suite" id="iwSuite" data-scope="<?= e($iwSuiteScope) ?>">
 <summary class="iw-suite-trigger" aria-label="iWorks apps" title="iWorks apps" aria-controls="iwSuitePanel">
  <svg width="23" height="23" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><?php foreach([5,12,19] as $x):foreach([5,12,19] as $y): ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="2.1"/><?php endforeach;endforeach; ?></svg>
 </summary>
 <section class="iw-suite-panel" id="iwSuitePanel" aria-label="iWorks Business Suite">
  <header class="iw-suite-heading"><div><strong>iWorks</strong><small>Your business suite</small></div><button type="button" class="iw-suite-close" aria-label="Close apps"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header>
  <div class="iw-suite-favorites"><div class="iw-suite-section"><strong>Your favorites</strong><button type="button" class="iw-suite-edit" aria-pressed="false" aria-label="Edit favorites"><i class="bi bi-pencil" aria-hidden="true"></i><span>Edit</span></button></div><div class="iw-suite-grid" data-suite-group="favorites">
  <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if(!$favorite)continue; require __DIR__.'/suite-app-tile.php'; endforeach; ?>
  </div><p class="iw-suite-empty" hidden>No favorites selected.</p></div>
  <div class="iw-suite-section iw-suite-all-title"><strong>More apps</strong></div><div class="iw-suite-grid" data-suite-group="more">
  <?php foreach($iwSuiteApps as [$key,$label,$href,$icon,$color,$favorite]): if($favorite)continue; require __DIR__.'/suite-app-tile.php'; endforeach; ?>
  </div>
  <button type="button" class="iw-install-app" id="iwInstallApp"><i class="bi bi-phone" aria-hidden="true"></i> Install iWorks app</button><p class="iw-install-help" id="iwInstallHelp" role="status" hidden></p>
  <p class="iw-suite-note">Favorites are saved in this browser.</p>
 </section>
</details>
