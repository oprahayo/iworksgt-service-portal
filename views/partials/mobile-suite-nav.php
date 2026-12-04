<?php
$iwMobileLinks=[
 ['dashboard','Home','bi-house-door',url('dashboard'),$clientRoute==='dashboard'&&($_GET['section']??'')!=='services'],
 ['business_hub','Business','bi-buildings','business-hub.php',$clientRoute==='business_hub'],
 ['applications','Services','bi-grid',url('dashboard',['section'=>'services']),($clientRoute==='dashboard'&&($_GET['section']??'')==='services')||in_array($clientRoute,['applications','trademark','job','jobs'],true)],
 ['apps','Apps','bi-grid-3x3-gap','business-hub.php',false],
];
?>
<nav class="iw-mobile-tabs" aria-label="Quick navigation">
<?php foreach($iwMobileLinks as [$key,$label,$icon,$href,$active]): ?>
<a href="<?= e($href) ?>" class="iw-mobile-tab<?= $active?' active':'' ?>" <?= $active?'aria-current="page"':'' ?> <?= $key==='apps'?'data-iw-open-apps aria-controls="iwSuitePanel" aria-expanded="false"':'' ?>><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span></a>
<?php endforeach; ?>
</nav>
