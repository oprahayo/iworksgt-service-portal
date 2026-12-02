<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('Forbidden');}
// This script runs from the private release directory; portal root explicitly supplied.
$root=realpath($argv[1]??'');
if(!$root||!is_file($root.'/app/bootstrap.php'))exit(2);
require $root.'/app/bootstrap.php';require $root.'/app/business_hub.php';require $root.'/app/bh_invoicing.php';
try {
    if(!iw_bh_schema_ready()||!bh_inv_ready())throw new RuntimeException('Invoicing schema not installed.');
    $cfg=app_config()['business_hub_invoicing']??[];
    if(array_key_exists('pilot_enabled',$cfg))throw new RuntimeException('Explicit pilot configuration already exists. Do not override it.');
    $dir=iw_bh_storage(false);$path=$dir.'/invoice-pilot.json';
    if(($argv[2]??'')==='--disable'){
        if(is_link($path))throw new RuntimeException('Unsafe pilot configuration.');
        if(is_file($path)&&!unlink($path))throw new RuntimeException('Could not disable pilot.');
        echo "PASS: private invoicing pilot disabled.\n";exit;
    }
    fwrite(STDOUT,"Enter the email of an existing TEST customer account (not an admin): ");
    $email=trim((string)fgets(STDIN));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Invalid email.');
    $row=db_one("SELECT id,role,status,account_state FROM users WHERE email=:email AND deleted_at IS NULL LIMIT 1",['email'=>$email]);
    if(!$row||$row['role']!=='client'||$row['status']!=='active'||$row['account_state']!=='active')throw new RuntimeException('Active customer account not found.');
    fwrite(STDOUT,"Enable the no-charge invoicing pilot for this account only? Type YES: ");
    if(trim((string)fgets(STDIN))!=='YES'){echo "Cancelled.\n";exit;}
    if(is_link($path))throw new RuntimeException('Unsafe pilot configuration.');
    $tmp=tempnam($dir,'.pilot-');
    if($tmp===false)throw new RuntimeException('Could not create pilot configuration.');
    try{
        $payload=json_encode(['enabled'=>true,'client_ids'=>[(int)$row['id']]],JSON_THROW_ON_ERROR);
        if(!chmod($tmp,0600)||file_put_contents($tmp,$payload,LOCK_EX)!==strlen($payload)||!rename($tmp,$path))throw new RuntimeException('Could not save pilot configuration.');
    }finally{if(is_file($tmp))unlink($tmp);}
    echo "PASS: one test customer enabled. No subscription or payment started.\n";
}catch(Throwable $e){
    $safe=['Invoicing schema not installed.','Explicit pilot configuration already exists. Do not override it.','Unsafe pilot configuration.','Could not disable pilot.','Invalid email.','Active customer account not found.','Could not create pilot configuration.','Could not save pilot configuration.'];
    fwrite(STDERR,"BLOCK: ".(in_array($e->getMessage(),$safe,true)?$e->getMessage():get_class($e))."\n");exit(3);
}
