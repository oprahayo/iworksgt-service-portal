<?php
declare(strict_types=1);
require __DIR__.'/../scripts/merge_delivery_job_review_view.php';
function check_region(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
$target=file_get_contents(dirname(__DIR__).'/views/job.php');
[$prefix,$region,$suffix]=iw_release_job_review_region($target);
$old="<?php if (\$isClientOwner && \$jobStatus === 'closed'): ?>\n<form><input name=\"form_action\" value=\"submit_order_review\"></form><?php endif; ?>\n\n";
$base=$prefix.$old.$suffix;
$livePrefix=$prefix."<!-- custom mobile header -->\n";
$liveSuffix=$suffix."\n<!-- local file preview -->\n";
$live=$livePrefix.$old.$liveSuffix;
$merged=iw_release_merge_job_review_region($live,$target,[$base]);
check_region($merged===$livePrefix.$region.$liveSuffix,'Only feedback region replaced.');
check_region(iw_release_merge_job_review_region($merged,$target,[$base])===$merged,'Repeat is idempotent.');
$blocked=false;try{iw_release_merge_job_review_region(str_replace('<form>','<form data-custom="true">',$live),$target,[$base]);}catch(RuntimeException $e){$blocked=true;}
check_region($blocked,'Unknown local review modification blocked.');
$blocked=false;try{iw_release_merge_job_review_region($live,$target."\n<!-- unrelated target -->",[$base]);}catch(RuntimeException $e){$blocked=true;}
check_region($blocked,'Unexpected changes beyond review region blocked.');
echo "PASS staff job region upgrade preserves local workspace and blocks unknown edits.\n";
