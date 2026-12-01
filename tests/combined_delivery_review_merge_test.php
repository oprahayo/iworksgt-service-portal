<?php
declare(strict_types=1);
require __DIR__.'/../scripts/merge_delivery_review_functions.php';
function require_ok(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
$root=dirname(__DIR__);
$target=file_get_contents($root.'/app/job_reviews.php');
$functions=iw_release_review_functions($target);
require_ok(isset($functions['iw_job_review_moderate'],$functions['submit_job_review'],$functions['list_public_job_reviews']),'Real target functions parsed.');
// Synthetic previously recognized function body, plus an unrelated custom
// function and whitespace differences. The real target is the approved release.
$span=$functions['submit_job_review'];
$prior=substr_replace($target,str_replace('Only the customer who placed the order can rate it.','Previous review rule.',$span['code']),$span['start'],$span['end']-$span['start']);
$prior=preg_replace('/^    /m','  ',$prior);
$priorFunctions=iw_release_review_functions($prior);
$moderate=$priorFunctions['iw_job_review_moderate'];
$prior=substr_replace($prior,'',$moderate['start'],$moderate['end']-$moderate['start']);
$local=$prior."\nfunction local_review_extension(): string { return 'preserve me'; }\n";
$merged=iw_release_merge_review_source($local,$target,[$prior]);
require_ok(str_contains($merged,"function local_review_extension(): string { return 'preserve me'; }"),'Unrelated local extension preserved.');
$actual=iw_release_review_functions($merged);
foreach(['submit_job_review','iw_job_review_moderate','list_public_job_reviews'] as $name)require_ok(iw_release_review_fingerprint($actual[$name]['code'])===iw_release_review_fingerprint($functions[$name]['code']),'Target function restored: '.$name);
require_ok(iw_release_merge_review_source($merged,$target,[$prior])===$merged,'Repeat is idempotent.');
$unknown=str_replace('Previous review rule.','Unknown local rule.',$local);
$blocked=false;try{iw_release_merge_review_source($unknown,$target,[$prior]);}catch(RuntimeException $e){$blocked=str_contains($e->getMessage(),'submit_job_review');}
require_ok($blocked,'Unknown overlapping review change must block.');
echo "PASS review merge: recognized mixed versions, local preservation, idempotency, unknown overlap blocked.\n";
