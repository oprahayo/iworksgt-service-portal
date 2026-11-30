<?php
declare(strict_types=1);
require __DIR__.'/../scripts/patch_portal_mobile_header.php';
function check_mobile_merge(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
$target=file_get_contents(__DIR__.'/../views/partials/header.php');
$before=file_get_contents(__DIR__.'/../tests/fixtures/portal_mobile_header_base.php.txt');
check_mobile_merge(iw_portal_mobile_header_patch($before)===$target,'Approved baseline transforms exactly to tested header');
check_mobile_merge(iw_portal_mobile_header_patch($target)===$target,'Repeat installation is a no-op');
$custom=str_replace('  <link rel="stylesheet" href="assets/css/admin-editorial.css?v=20261112a">','  <!-- unrelated production stylesheet -->',$before);
check_mobile_merge(iw_portal_mobile_header_patch($custom)===str_replace('  <link rel="stylesheet" href="assets/css/admin-editorial.css?v=20261112a">','  <!-- unrelated production stylesheet -->',$target),'Unrelated live stylesheet preserved');
$older=file_get_contents(__DIR__.'/../tests/fixtures/portal_mobile_header_legacy.php.txt');
$merged=iw_portal_mobile_header_patch($older);
check_mobile_merge(str_contains($merged,'id="iwGuestAccountLayout"')&&str_contains($merged,'id="iwPortalMobileLayout"')&&str_contains($merged,"require __DIR__.'/portal-account-menu.php'"),'Legacy authentication header gains all required controls');
check_mobile_merge(iw_portal_mobile_header_patch($merged)===$merged,'Legacy merge idempotent');
try{iw_portal_mobile_header_patch(str_replace('id="sidebarOpenBtn"','id="customSidebarOpen"',$before));throw new LogicException('Conflict was accepted');}catch(RuntimeException $e){}
echo "PASS precise mobile header merge, older auth layout, custom source preservation, idempotency and conflict rejection.\n";
