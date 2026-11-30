<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/mobile_push.php';
$dir=iw_push_private_dir();
if(!is_dir($dir)||is_link($dir)||!is_file($dir.'/vendor/autoload.php'))throw new RuntimeException('Private Composer installation unavailable.');
require $dir.'/vendor/autoload.php';
if(!is_file($dir.'/vapid.json')){
 $keys=\Minishlink\WebPush\VAPID::createVapidKeys();
 $fp=fopen($dir.'/vapid.json','x');if(!$fp)throw new RuntimeException('Could not create private key file.');
 chmod($dir.'/vapid.json',0600);
 fwrite($fp,json_encode($keys,JSON_THROW_ON_ERROR));fclose($fp);
}
$keys=json_decode((string)file_get_contents($dir.'/vapid.json'),true,512,JSON_THROW_ON_ERROR);
if(!preg_match('/^[A-Za-z0-9_-]{87}$/D',$keys['publicKey']??'')||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$keys['privateKey']??''))throw new RuntimeException('Invalid VAPID keys.');
chmod($dir.'/vapid.json',0600);
if(file_put_contents($dir.'/vapid-public.txt',$keys['publicKey'],LOCK_EX)===false)throw new RuntimeException('Could not save public key.');
chmod($dir.'/vapid-public.txt',0600);
$push=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'https://portal.iworksgt.com','publicKey'=>$keys['publicKey'],'privateKey'=>$keys['privateKey']]],['TTL'=>300,'urgency'=>'normal'],new \GuzzleHttp\Client(['timeout'=>10,'connect_timeout'=>5,'allow_redirects'=>false,'verify'=>true]));
if(!schema_table_exists('mobile_push_devices')||!schema_table_exists('mobile_push_queue'))throw new RuntimeException('Missing push schema.');
echo "PASS push dependencies, keys, schema and transport construction (no message sent).\n";
