<?php
declare(strict_types=1);
// Opt-in web push. Private dependencies and VAPID keys live outside public_html.
function iw_push_private_dir():string{return dirname(__DIR__,3).'/iworks-web-push';}
function iw_push_public_key():string {
    $path=iw_push_private_dir().'/vapid-public.txt';
    $key=is_readable($path)?trim((string)file_get_contents($path)):'';
    return preg_match('/^[A-Za-z0-9_-]{87}$/D',$key)?$key:'';
}
function iw_push_available():bool {
    return setting('mobile_push_enabled','0')==='1' && iw_push_public_key()!==''
        && is_file(iw_push_private_dir().'/vendor/autoload.php')
        && schema_table_exists('mobile_push_devices') && schema_table_exists('mobile_push_queue');
}
function iw_push_account_allowed(array $user):bool {
    return ($user['role']??'')==='admin'||setting('mobile_push_customer_enabled','0')==='1';
}
function iw_push_decode(string $value):string|false{
    if(!preg_match('/^[A-Za-z0-9_-]+$/D',$value))return false;
    return base64_decode(strtr($value,'-_','+/').str_repeat('=',(4-strlen($value)%4)%4),true);
}
function iw_push_validate(array $sub):array {
    $endpoint=$sub['endpoint']??null;$keys=$sub['keys']??null;
    if(!is_string($endpoint)||strlen($endpoint)>1800||!is_array($keys)||preg_match('/[\x00-\x20\x7f\\\\]/',$endpoint))throw new InvalidArgumentException('Invalid subscription.');
    $p=parse_url($endpoint);
    if(!$p||($p['scheme']??'')!=='https'||isset($p['user'],$p['pass'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||(isset($p['port'])&&$p['port']!==443))throw new InvalidArgumentException('Invalid subscription endpoint.');
    $host=strtolower($p['host']??'');$path=$p['path']??'';
    $allowed=($host==='fcm.googleapis.com'&&str_starts_with($path,'/fcm/send/'))
        || ($host==='updates.push.services.mozilla.com'&&str_starts_with($path,'/wpush/'))
        || ($host==='web.push.apple.com'&&str_starts_with($path,'/'));
    if(!$allowed)throw new InvalidArgumentException('Unsupported push provider.');
    $public=$keys['p256dh']??null;$auth=$keys['auth']??null;
    if(!is_string($public)||!is_string($auth)||strlen($public)!==87||strlen($auth)!==22)throw new InvalidArgumentException('Invalid subscription keys.');
    $raw=iw_push_decode($public);$secret=iw_push_decode($auth);
    if($raw===false||strlen($raw)!==65||$raw[0]!=="\x04"||$secret===false||strlen($secret)!==16)throw new InvalidArgumentException('Invalid subscription keys.');
    return ['endpoint'=>$endpoint,'keys'=>['p256dh'=>$public,'auth'=>$auth],'contentEncoding'=>'aes128gcm'];
}
function iw_push_session_token():string {
    if(!isset($_SESSION['iw_push_device_token']))$_SESSION['iw_push_device_token']=bin2hex(random_bytes(32));
    return hash('sha256',(string)$_SESSION['iw_push_device_token']);
}
function iw_push_register(array $user,array $input):void{
    if(!iw_push_available()||!iw_push_account_allowed($user))throw new RuntimeException('Background alerts are not enabled for this account.');
    $sub=iw_push_validate($input);$hash=hash('sha256',$sub['endpoint']);$token=iw_push_session_token();
    $pdo=db();$pdo->beginTransaction();
    try{
        $old=db_one('SELECT id,user_id FROM mobile_push_devices WHERE endpoint_hash=:h FOR UPDATE',['h'=>$hash]);
        if($old&&(int)$old['user_id']!==(int)$user['id'])throw new InvalidArgumentException('This browser subscription belongs to another account. Disable alerts on that account first.');
        if(!$old){
            $count=(int)(db_one('SELECT COUNT(*) n FROM mobile_push_devices WHERE user_id=:u',['u'=>(int)$user['id']])['n']??0);
            if($count>=10)throw new InvalidArgumentException('Device limit reached. Disable alerts on an old device.');
        }
        db_execute('INSERT INTO mobile_push_devices(user_id,endpoint_hash,device_token,password_marker,subscription_json,created_at,updated_at) VALUES(:u,:h,:t,:p,:s,:c,:a) ON DUPLICATE KEY UPDATE device_token=VALUES(device_token),password_marker=VALUES(password_marker),subscription_json=VALUES(subscription_json),updated_at=VALUES(updated_at)',[
            'u'=>(int)$user['id'],'h'=>$hash,'t'=>$token,'p'=>hash('sha256',(string)$user['password_hash']),'s'=>json_encode($sub,JSON_THROW_ON_ERROR),'c'=>now(),'a'=>now()]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_push_revoke_session():void {
    if(empty($_SESSION['iw_push_device_token']))return;
    if(schema_table_exists('mobile_push_devices')){
        db_execute('DELETE FROM mobile_push_devices WHERE device_token=:t AND user_id=:u',['t'=>hash('sha256',(string)$_SESSION['iw_push_device_token']),'u'=>(int)($_SESSION['user_id']??0)]);
    }
    unset($_SESSION['iw_push_device_token']);
}
function iw_push_enqueue(int $notificationId,int $userId):void {
    if(!iw_push_available())return;
    $account=find_user_by_id($userId);if(!$account||!iw_push_account_allowed($account))return;
    db_execute("INSERT IGNORE INTO mobile_push_queue(device_id,notification_id,status,attempts,next_attempt_at,created_at) SELECT id,:n,'pending',0,:at,:created FROM mobile_push_devices WHERE user_id=:u",['n'=>$notificationId,'u'=>$userId,'at'=>now(),'created'=>now()]);
}
function iw_push_payload():string {
    // Never place customer, company, payment or document details on lock screens.
    return '{"title":"iWorks Global","body":"You have a new portal update. Open iWorks to view it."}';
}
