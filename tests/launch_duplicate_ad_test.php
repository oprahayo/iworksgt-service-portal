<?php
declare(strict_types=1);
require __DIR__.'/../scripts/remove_duplicate_launch_ad.php';
$sidebar=<<<'SRC'
<?php require __DIR__ . '/partials/business-launch-side.php'; ?>
SRC;
$old=<<<'SRC'
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border:1px solid #f0d7c6;background:#fff9f5;border-radius:10px;padding:16px;margin:16px 0"><div><strong>iWorks Business Launch</strong><p style="font-size:13px;color:#657386;margin:5px 0 0">Starting a business? Get registration, branding and digital setup in one package.</p></div><a href="<?= e(public_url('service',['slug'=>'business-launch'])) ?>" style="font-weight:650;color:#c65312">Explore launch packages <i class="bi bi-arrow-right"></i></a></div>
SRC;
$input="<section>\n".$old."\n".$sidebar."\n</section>";
$out=iw_remove_duplicate_launch_ad($input);
if($out!=="<section>\n".$sidebar."\n</section>")throw new RuntimeException('Unexpected homepage removal');
if(iw_remove_duplicate_launch_ad($out)!==$out)throw new RuntimeException('Not idempotent');
try{iw_remove_duplicate_launch_ad($old);throw new LogicException('Missing sidebar accepted');}catch(RuntimeException $e){}
echo "PASS homepage duplicate removal and idempotence\n";
