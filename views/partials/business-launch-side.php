<?php
/** Shared Business Launch promotion. Prices and scope come from the existing package page. */
require_once __DIR__ . '/../../app/business_launch.php';
$iwStarterPlan = iw_business_launch_plans()['starter'];
?>
<aside class="iw-launch-side" aria-label="iWorks Business Launch">
  <div class="iw-launch-badge"><span class="iw-launch-symbol"><i class="bi bi-rocket-takeoff" aria-hidden="true"></i></span><span>BUSINESS LAUNCH</span></div>
  <h2>Start your business with iWorks.</h2>
  <p>Get registration, branding and digital setup in one package, with options for founders at home and abroad.</p>
  <ul>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Business registration support</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Branding &amp; identity options</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Website &amp; digital setup options</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Guided compliance &amp; remote support</span></li>
  </ul>
  <div class="iw-launch-price"><small>Packages from</small><strong><?= e(iw_business_launch_amount($iwStarterPlan['NGN'], 'NGN')) ?> <span>/ <?= e(iw_business_launch_amount($iwStarterPlan['USD'], 'USD')) ?></span></strong><small>Professional fees; scope varies by package.</small></div>
  <a class="iw-launch-cta" href="<?= e(public_url('service', ['slug'=>'business-launch'])) ?>">Explore launch packages <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</aside>
