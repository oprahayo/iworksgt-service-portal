<?php
declare(strict_types=1);
require __DIR__.'/../app/mobile_push.php';
function ok(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
$encode=static fn($x)=>rtrim(strtr(base64_encode($x),'+/','-_'),'=');
$keys=['p256dh'=>$encode("\x04".str_repeat("\x01",64)),'auth'=>$encode(str_repeat("\x02",16))];
foreach(['https://fcm.googleapis.com/fcm/send/abc','https://updates.push.services.mozilla.com/wpush/v2/abc','https://web.push.apple.com/abc'] as $url)ok(iw_push_validate(['endpoint'=>$url,'keys'=>$keys])['endpoint']===$url,'Supported provider');
foreach(['http://fcm.googleapis.com/fcm/send/abc','https://localhost/foo','https://127.0.0.1/foo','https://fcm.googleapis.com.evil.test/fcm/send/abc','https://fcm.googleapis.com@evil.test/fcm/send/abc','https://fcm.googleapis.com:444/fcm/send/abc','https://fcm.googleapis.com/other','https://web.push.apple.com/a#b','https://fcm.googleapis.com/fcm/send/a\\b'] as $url){
 $denied=false;try{iw_push_validate(['endpoint'=>$url,'keys'=>$keys]);}catch(InvalidArgumentException $e){$denied=true;}ok($denied,'Unsafe endpoint must be denied');
}
$bad=false;try{iw_push_validate(['endpoint'=>'https://web.push.apple.com/a','keys'=>['p256dh'=>'a','auth'=>'b']]);}catch(InvalidArgumentException $e){$bad=true;}ok($bad,'Malformed keys rejected');
ok(!str_contains(iw_push_payload(),'job_id'),'Generic lock-screen payload');
$root=dirname(__DIR__);$sw=file_get_contents($root.'/portal-sw.js');ok(!str_contains($sw,"addEventListener('fetch'")&&!str_contains($sw,'caches.'),'No private-page caching');
ok(str_contains(file_get_contents($root.'/app/auth.php'),'iw_push_revoke_session()'),'Sign-out revocation');
ok(str_contains(file_get_contents($root.'/push-subscription.php'),'require_csrf()'),'Subscription changes require CSRF');
echo "PASS mobile push endpoint validation, privacy, CSRF and logout contracts.\n";
