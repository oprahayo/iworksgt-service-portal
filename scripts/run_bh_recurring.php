<?php
declare(strict_types=1);
// CLI only. No emails, payments or cron registration. Dry-run is default.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$mode=$argv[1]??'--check';
if(!in_array($mode,['--check','--apply'],true)||count($argv)>2){fwrite(STDERR,"Usage: php scripts/run_bh_recurring.php --check|--apply\n");exit(2);}
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/business_hub.php';
require dirname(__DIR__).'/app/bh_invoicing.php';
try{
    if(!is_configured()||!bh_inv_ready()||!iw_bh_schema_ready())throw new RuntimeException('Schema unavailable.');
    $today=bh_inv_today();
    $lock=fopen(iw_bh_storage(false).'/invoice-recurring.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Worker lock unavailable.');
    $rows=db_all("SELECT s.id,s.workspace_id,w.client_id FROM bh_inv_schedules s JOIN bh_inv_workspaces w ON w.id=s.workspace_id
        WHERE s.state='active' AND s.next_on<=:today ORDER BY s.next_on,s.id LIMIT 100",['today'=>$today]);
    $eligible=0;$created=0;$failed=0;
    foreach($rows as $s){
        try{
            $u=db_one("SELECT id,role,status,account_state FROM users WHERE id=:id AND deleted_at IS NULL",['id'=>(int)$s['client_id']]);
            if(!$u||$u['role']!=='client'||$u['status']!=='active'||$u['account_state']!=='active'||!bh_inv_pilot($u))continue;
            $eligible++;
            if($mode==='--apply'&&bh_inv_generate_occurrence($u,(int)$s['workspace_id'],(int)$s['id'],$today)!==null)$created++;
        }catch(Throwable $e){$failed++;}
    }
    flock($lock,LOCK_UN);fclose($lock);
    echo "Recurring ".$mode.": eligible=".$eligible." drafts_created=".$created." failed=".$failed."\n";
    exit($failed?1:0);
}catch(Throwable $e){fwrite(STDERR,"BLOCK: recurring worker unavailable (".get_class($e).").\n");exit(3);}
