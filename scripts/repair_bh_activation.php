<?php
declare(strict_types=1);
// CLI only. This file is downloaded outside public_html; it never creates users
// or changes their role, status, passwords, email verification or invoices.
function bh_activation_customer(string $email):array {
    $email=strtolower(trim($email));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)
        throw new RuntimeException('Invalid customer email.');
    $rows=db_all('SELECT id,role,status,account_state,deleted_at FROM users WHERE email = :email LIMIT 2',['email'=>$email]);
    if(count($rows)!==1)throw new RuntimeException(count($rows)?'Multiple matching accounts; resolve the duplicate first.':'Customer email not found.');
    $row=$rows[0];
    if($row['deleted_at']!==null)throw new RuntimeException('Customer account is deleted.');
    if($row['role']!=='client')throw new RuntimeException('This account is not a customer.');
    if($row['status']!=='active'||$row['account_state']!=='active')
        throw new RuntimeException('Customer account is inactive or restricted. Verify it through normal account administration.');
    if((int)$row['id']<1)throw new RuntimeException('Invalid customer identity.');
    return $row;
}
function bh_activation_db_error(Throwable $e):?string {
    for($t=$e;$t!==null;$t=$t->getPrevious()){
        if(!$t instanceof PDOException)continue;
        $state=(string)($t->errorInfo[0]??$t->getCode());
        $driver=(string)($t->errorInfo[1]??'');
        $state=preg_match('/^[A-Z0-9]{5}$/D',$state)?$state:'unknown';
        $driver=preg_match('/^\d{1,5}$/D',$driver)?$driver:'unknown';
        $hint=match($driver){
            '1054','1146'=>'Required user schema differs from the deployed application.',
            '1044','1045','1142'=>'Database account privileges or authentication need correction.',
            '1205','1213'=>'Database contention; rerun the activation check.',
            '2002','2003','2006','2013'=>'Database connection unavailable or interrupted.',
            '1267','1271'=>'Database collation conflict.',
            default=>'Database query failed; inspect the server database logs for this code.'
        };
        return 'SQLSTATE '.$state.' / MySQL '.$driver.' — '.$hint;
    }
    return null;
}
function bh_activation_render_smoke():void {
    // All values are synthetic, passed directly to the renderer. No database rows,
    // PDF archives, share links, customer communications or payments are created.
    $today=bh_inv_today();
    $row=['description'=>'Synthetic render check','quantity_milli'=>1000,'unit_minor'=>100000,'net_minor'=>100000,'tax_minor'=>0,'total_minor'=>100000];
    $invoice=['version'=>1,'number'=>'INV-00001','currency'=>'NGN','business'=>['name'=>'Render test','color'=>'#EA580C','template'=>'executive'],'customer'=>['name'=>'Synthetic customer'],'issue_on'=>$today,'due_on'=>$today,'tax_mode'=>'none','tax_bps'=>0,'lines'=>[$row],'net_minor'=>100000,'tax_minor'=>0,'total_minor'=>100000,'notes'=>'Synthetic test only'];
    foreach(['pdf','png'] as $format){
        $export=bh_inv_render_export(['snapshot_json'=>json_encode($invoice,JSON_THROW_ON_ERROR)],$format);
        if($export['extension']!==$format)throw new RuntimeException('Unexpected invoice export type.');
        echo 'PASS: actual invoice '.strtoupper($format)." rendering\n";
    }
    $statement=['document_type'=>'customer_statement','currency'=>'NGN','business_name'=>'Render test','customer_name'=>'Synthetic customer','from'=>$today,'to'=>$today,'opening_minor'=>0,'invoiced_minor'=>100000,'payments_minor'=>0,'reversed_minor'=>0,'closing_minor'=>100000,'rows'=>[['date'=>$today,'kind'=>'invoice','invoice_id'=>1,'number'=>'INV-00001','amount_minor'=>100000,'balance_minor'=>100000]]];
    $export=bh_inv_render_export(['snapshot_json'=>json_encode($statement,JSON_THROW_ON_ERROR)],'pdf',true);
    if($export['extension']!=='pdf')throw new RuntimeException('Unexpected statement export type.');
    echo "PASS: actual customer statement PDF rendering\n";
}
function bh_activation_run(array $argv):void {
    if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only.');
    $root=realpath($argv[1]??'');
    $mode=$argv[2]??'--verify';$email=$argv[3]??'';
    if(!$root||!is_file($root.'/app/bootstrap.php')||!in_array($mode,['--verify','--enable'],true))
        throw new RuntimeException('Invalid activation command.');
    $GLOBALS['bh_activation_stage']='database connection';
    db_one('SELECT 1 AS ok');
    echo "PASS: database connection\n";
    $GLOBALS['bh_activation_stage']='schema verification';
    if(!iw_bh_schema_ready()||!bh_inv_ready())throw new RuntimeException('Business Hub schema not ready.');
    echo "PASS: installed Business Hub and invoice schema\n";
    $GLOBALS['bh_activation_stage']='customer lookup';
    $row=bh_activation_customer($email);
    echo "PASS: active customer account found\n";
    $GLOBALS['bh_activation_stage']='pilot configuration';
    $cfg=app_config()['business_hub_invoicing']??[];
    if(array_key_exists('pilot_enabled',$cfg)){
        if(!bh_inv_pilot($row))throw new RuntimeException('Explicit pilot configuration prevents activation. Existing configuration was preserved.');
        bh_activation_render_smoke();
        echo "PASS: customer is already authorized by explicit configuration\n";return;
    }
    $dir=iw_bh_storage(false);
    $path=$dir.'/invoice-pilot.json';
    if(is_link($path))throw new RuntimeException('Unsafe pilot configuration.');
    $GLOBALS['bh_activation_stage']='document rendering';
    bh_activation_render_smoke();
    if($mode==='--verify'){echo "PASS: read-only activation checks complete. No access changed.\n";return;}
    $GLOBALS['bh_activation_stage']='private pilot activation';
    $lockpath=$dir.'/invoice-pilot-activation.lock';
    if(is_link($lockpath))throw new RuntimeException('Unsafe activation lock.');
    $lock=fopen($lockpath,'c');
    if(!$lock)throw new RuntimeException('Cannot lock activation.');
    $tmp=null;$created=false;
    try{
        chmod($lockpath,0600);
        if(!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Another activation is running.');
        if(is_link($path))throw new RuntimeException('Unsafe pilot configuration.');
        if(is_file($path)){
            if(!bh_inv_pilot($row))throw new RuntimeException('An existing pilot configuration was preserved. No account added.');
            echo "PASS: customer already authorized\n";return;
        }
        // Repeat eligibility check after the smoke tests and immediately before activation.
        $row=bh_activation_customer($email);
        $tmp=tempnam($dir,'.pilot-');
        if($tmp===false)throw new RuntimeException('Cannot prepare pilot configuration.');
        $data=json_encode(['enabled'=>true,'client_ids'=>[(int)$row['id']]],JSON_THROW_ON_ERROR);
        if(!chmod($tmp,0600)||file_put_contents($tmp,$data,LOCK_EX)!==strlen($data))
            throw new RuntimeException('Cannot write pilot configuration.');
        // Hard-link creation fails if the destination appeared concurrently.
        if(!link($tmp,$path))throw new RuntimeException('Existing pilot configuration preserved or private storage does not support activation.');
        $created=true;clearstatcache(true,$path);
        if(!bh_inv_pilot($row))throw new RuntimeException('Activation could not be verified.');
        $created=false;
        echo "SUCCESS: test customer activated. No subscription, payment or email triggered.\n";
    }finally{
        if($created&&is_file($path)&&!is_link($path))@unlink($path);
        if(is_string($tmp)&&is_file($tmp))@unlink($tmp);
        flock($lock,LOCK_UN);fclose($lock);
    }
}
if(PHP_SAPI==='cli'&&isset($argv[0])&&realpath($argv[0])===__FILE__){
    try{
        // Bootstrap declares $__appConfig in the global scope. Including it
        // inside bh_activation_run() left app_config() reading a null global.
        $GLOBALS['bh_activation_stage']='bootstrap';
        $root=realpath($argv[1]??'');
        if(!$root||!is_file($root.'/app/bootstrap.php'))throw new RuntimeException('Invalid activation command.');
        require $root.'/app/bootstrap.php';
        require $root.'/app/business_hub.php';
        require $root.'/app/bh_invoicing.php';
        require $root.'/app/bh_invoice_exports.php';
        bh_activation_run($argv);
    }
    catch(Throwable $e){
        $safe=['Invalid customer email.','Multiple matching accounts; resolve the duplicate first.','Customer email not found.','Customer account is deleted.','This account is not a customer.','Customer account is inactive or restricted. Verify it through normal account administration.','Invalid customer identity.','Unexpected invoice export type.','Unexpected statement export type.','Invalid activation command.','Business Hub schema not ready.','Explicit pilot configuration prevents activation. Existing configuration was preserved.','Unsafe pilot configuration.','Unsafe activation lock.','Cannot lock activation.','Another activation is running.','An existing pilot configuration was preserved. No account added.','Cannot prepare pilot configuration.','Cannot write pilot configuration.','Existing pilot configuration preserved or private storage does not support activation.','Activation could not be verified.','Invoice renderer not available.','Invoice rendering failed.','Invoice rendering timed out.','Invoice renderer busy.','Statement renderer unavailable.'];
        $detail=bh_activation_db_error($e)??(in_array($e->getMessage(),$safe,true)?$e->getMessage():get_class($e));
        $stage=$GLOBALS['bh_activation_stage']??'startup';
        fwrite(STDERR,"BLOCK [$stage]: ".$detail."\n");exit(3);
    }
}else if(PHP_SAPI!=='cli'){http_response_code(403);exit('Forbidden');}
