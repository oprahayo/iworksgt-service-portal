<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/mobile_push.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$user=current_user();
if(!$user){http_response_code(401);echo '{"success":false}';exit;}
if(($_SERVER['HTTP_HOST']??'')!=='portal.iworksgt.com'){http_response_code(403);echo '{"success":false}';exit;}
if(!method_is('POST')){
    $enabled=iw_push_available();$registered=false;
    if(!empty($_SESSION['iw_push_device_token'])&&schema_table_exists('mobile_push_devices'))$registered=(bool)db_one('SELECT id FROM mobile_push_devices WHERE user_id=:u AND device_token=:t LIMIT 1',['u'=>(int)$user['id'],'t'=>hash('sha256',(string)$_SESSION['iw_push_device_token'])]);
    echo json_encode(['success'=>true,'available'=>$enabled,'registered'=>$registered,'public_key'=>$enabled?iw_push_public_key():'']);exit;
}
require_csrf();
try{
    if(($_POST['action']??'')==='disable'){iw_push_revoke_session();}
    elseif(($_POST['action']??'')==='subscribe'){
        $raw=$_POST['subscription']??'';
        if(!is_string($raw)||strlen($raw)>4096)throw new InvalidArgumentException('Invalid subscription.');
        $input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Invalid subscription.');
        iw_push_register($user,$input);
    }else throw new InvalidArgumentException('Unsupported action.');
    echo '{"success":true}';
}catch(Throwable $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Alerts could not be updated. Try again later.']);}
