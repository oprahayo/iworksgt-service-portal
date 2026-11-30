<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/mobile_push.php';
if(!iw_push_available())exit("Mobile push disabled or not configured.\n");
$dir=iw_push_private_dir();$lock=fopen($dir.'/worker.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit;
require $dir.'/vendor/autoload.php';
$keys=json_decode((string)file_get_contents($dir.'/vapid.json'),true,512,JSON_THROW_ON_ERROR);
if(!is_array($keys)||($keys['publicKey']??'')!==iw_push_public_key())throw new RuntimeException('VAPID key mismatch.');
$http=new \GuzzleHttp\Client(['timeout'=>10,'connect_timeout'=>5,'allow_redirects'=>false,'verify'=>true]);
$push=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'https://portal.iworksgt.com','publicKey'=>$keys['publicKey'],'privateKey'=>$keys['privateKey']]],['TTL'=>300,'urgency'=>'normal','topic'=>'iworks-update'],$http);
$rows=db_all("SELECT id,device_id FROM mobile_push_queue WHERE status='pending' AND next_attempt_at<=:at ORDER BY id LIMIT 10",['at'=>now()]);
$accepted=0;$failed=0;
foreach($rows as $row){
    $pdo=db();$pdo->beginTransaction();
    try{
        // Lock device through submission so explicit logout cannot race the same device.
        $device=db_one("SELECT d.*,u.password_hash,u.status,u.account_state,u.deleted_at,u.role FROM mobile_push_devices d JOIN users u ON u.id=d.user_id WHERE d.id=:id FOR UPDATE",['id'=>(int)$row['device_id']]);
        $queue=db_one("SELECT * FROM mobile_push_queue WHERE id=:id AND status='pending' FOR UPDATE",['id'=>(int)$row['id']]);
        if(!$device||!$queue){$pdo->commit();continue;}
        if(!iw_push_account_allowed($device)){db_execute("UPDATE mobile_push_queue SET status='failed' WHERE id=:id",['id'=>(int)$queue['id']]);$pdo->commit();continue;}
        if($device['status']!=='active'||$device['account_state']!=='active'||$device['deleted_at']!==null||!hash_equals($device['password_marker'],hash('sha256',(string)$device['password_hash']))){
            db_execute('DELETE FROM mobile_push_devices WHERE id=:id',['id'=>(int)$device['id']]);$pdo->commit();continue;
        }
        $attempt=(int)$queue['attempts']+1;$state='pending';
        try{
            $subscription=\Minishlink\WebPush\Subscription::create(iw_push_validate(json_decode($device['subscription_json'],true,512,JSON_THROW_ON_ERROR)));
            $report=$push->sendOneNotification($subscription,iw_push_payload());
            if($report->isSubscriptionExpired()){
                db_execute('DELETE FROM mobile_push_devices WHERE id=:id',['id'=>(int)$device['id']]);$pdo->commit();continue;
            }
            if($report->isSuccess()){$state='sent';$accepted++;}
        }catch(Throwable $error){/* Never log endpoint URLs, keys or provider payloads. */}
        if($state!=='sent'&&$attempt>=5){$state='failed';$failed++;}
        db_execute('UPDATE mobile_push_queue SET status=:s,attempts=:n,next_attempt_at=:at WHERE id=:id',['s'=>$state,'n'=>$attempt,'at'=>date('Y-m-d H:i:s',time()+min(3600,60*(2**$attempt))),'id'=>(int)$queue['id']]);
        $pdo->commit();
    }catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();error_log('Mobile push worker could not process a queued update.');}
}
db_execute("DELETE FROM mobile_push_queue WHERE status IN ('sent','failed') AND created_at<:at",['at'=>date('Y-m-d H:i:s',time()-30*86400)]);
if($accepted||$failed)echo "Mobile push accepted=$accepted failed=$failed\n";
