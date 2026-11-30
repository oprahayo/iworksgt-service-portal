<?php
declare(strict_types=1);
require __DIR__.'/../scripts/patch_mobile_auth_layout.php';
function check_patch(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
foreach(['header','footer'] as $kind){
 $current=file_get_contents(__DIR__.'/../views/partials/'.$kind.'.php');
 check_patch(iw_auth_layout_patch($current,$kind)===$current,'Already installed template unchanged');
}
$header=file_get_contents(__DIR__.'/../views/partials/header.php');
$withoutPush=preg_replace('~^.*(?:rel="manifest"|rel="apple-touch-icon" href="/assets/branding/iworks-favicon-180.png").*\R~m','',$header);
check_patch(iw_auth_layout_patch($withoutPush,'header')===$withoutPush,'Do not introduce push markup');
$custom=str_replace('$logo = logo_path();','$logo = logo_path(); // independent live customization',$withoutPush);
check_patch(iw_auth_layout_patch($custom,'header')===$custom,'Preserve custom live code');
$blocked=false;try{iw_auth_layout_patch('<?php echo "unknown";','header');}catch(RuntimeException $e){$blocked=true;}
check_patch($blocked,'Unknown template must fail closed');
echo "PASS auth patch idempotency, push independence and unknown-source rejection.\n";
