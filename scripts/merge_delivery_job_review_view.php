<?php
declare(strict_types=1);
/** Replace the recognized review region only, never the surrounding job workspace. */
function iw_release_job_review_region(string $source): array {
    $staff='<?php if(iw_job_review_can_request($user,$job)):';
    $client='<?php if ($isClientOwner && $jobStatus === \'closed\'): ?>';
    $clientDelivered='<?php if ($isClientOwner && in_array($jobStatus,[\'delivered\',\'closed\'],true) && $jobPaymentStatus===\'paid\'): ?>';
    $end='<div class="row g-3 mb-3 iw-job-metrics"';
    $starts=[];
    foreach([$staff,$client,$clientDelivered] as $marker){
        $n=substr_count($source,$marker);
        if($n>1)throw new RuntimeException('Ambiguous review region.');
        if($n===1)$starts[]=strpos($source,$marker);
    }
    if(!$starts||substr_count($source,$end)!==1)throw new RuntimeException('Review region boundaries not recognized.');
    $a=min($starts);$b=strpos($source,$end);
    if($b<=$a)throw new RuntimeException('Invalid review boundaries.');
    $region=substr($source,$a,$b-$a);
    if(substr_count($region,'name="form_action" value="submit_order_review"')!==1)throw new RuntimeException('Review form not uniquely identified.');
    return [substr($source,0,$a),$region,substr($source,$b)];
}
function iw_release_review_region_normalize(string $region):string {
    return preg_replace('/[ \t]+$/m','',str_replace("\r\n","\n",$region));
}
function iw_release_merge_job_review_region(string $live,string $target,array $historical):string {
    [$prefix,$region,$suffix]=iw_release_job_review_region($live);
    [$targetPrefix,$targetRegion,$targetSuffix]=iw_release_job_review_region($target);
    if(!$historical)throw new RuntimeException('Missing canonical source.');
    [$canonicalPrefix,,$canonicalSuffix]=iw_release_job_review_region($historical[0]);
    if($canonicalPrefix!==$targetPrefix||$canonicalSuffix!==$targetSuffix)throw new RuntimeException('Release contains changes outside review region.');
    if($region===$targetRegion)return $live;
    $recognized=false;
    foreach($historical as $source){
        try{[,$old,]=iw_release_job_review_region($source);}catch(RuntimeException $e){continue;}
        if(iw_release_review_region_normalize($old)===iw_release_review_region_normalize($region)){$recognized=true;break;}
    }
    if(!$recognized)throw new RuntimeException('Unknown local review markup; source reconciliation required.');
    return $prefix.$targetRegion.$suffix;
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        if($argc<5)throw new RuntimeException('Missing inputs.');
        $read=static function(string $p):string{$s=file_get_contents($p);if($s===false||$s==='')throw new RuntimeException('Missing source.');return $s;};
        $merged=iw_release_merge_job_review_region($read($argv[1]),$read($argv[2]),array_map($read,array_slice($argv,4)));
        if(file_put_contents($argv[3],$merged)===false)throw new RuntimeException('Could not write staged view.');
        echo "PASS exact recognized review section; all surrounding job markup preserved.\n";
    }catch(Throwable $e){fwrite(STDERR,"BLOCK: ".$e->getMessage()."\n");exit(3);}
}
