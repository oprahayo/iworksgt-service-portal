<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit('Forbidden');}
$mode=$argv[1]??'--check';
if(!in_array($mode,['--check','--apply'],true)||count($argv)>2){fwrite(STDERR,"Use --check or --apply\n");exit(2);}
try{
    require __DIR__.'/../app/bootstrap.php';
    require __DIR__.'/../app/business_hub.php';
    require __DIR__.'/../app/bh_deadline_reminders.php';
    if(!iw_bh_schema_ready()||!function_exists('create_notification'))throw new RuntimeException('Schema or notification service missing.');
    $today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    $result=iw_bh_reminders_run($today,$mode==='--apply');
    echo ($mode==='--apply'?'APPLIED':'CHECK').': '.json_encode($result,JSON_THROW_ON_ERROR)."\n";
    if($result['eligible']===250)echo "Batch limit reached; remaining eligible records can be processed on a subsequent run.\n";
}catch(Throwable $e){
    fwrite(STDERR,'BLOCK: reminder check failed ('.get_class($e)."). Inspect private application logs.\n");
    error_log('Business Hub reminder job failed: '.get_class($e));
    exit(3);
}
