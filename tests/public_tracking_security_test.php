<?php
declare(strict_types=1);
require __DIR__.'/../app/domain.php';
function db_one(string $sql,array $params=[]):?array {
    return ['job_code'=>$params['job_code'],'status'=>'closed','client_email'=>'owner@example.invalid','client_phone'=>'','description'=>'secret','amount'=>123];
}
function check(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
check(!iw_public_track_contact_matches('nonsense','owner@example.invalid',''),'Blank phone cannot authenticate.');
check(iw_public_track_contact_matches('OWNER@example.invalid','owner@example.invalid',''),'Email is case-insensitive.');
check(iw_public_track_contact_matches('+234 801 123 4567','','2348011234567'),'Phone formatting normalized.');
check(find_public_job_track('JOB-20261130-ABCD','wrong@example.invalid')===null,'Legacy code requires real contact.');
check(find_public_job_track('JOB-20261130-ABCD','owner@example.invalid')===['job_code'=>'JOB-20261130-ABCD','status'=>'Completed'],'Legacy status only.');
$code=job_code();check(strlen($code)===28&&iw_public_track_strong_code($code),'New code uses 96 random bits.');
check(find_public_job_track($code,'')===['job_code'=>$code,'status'=>'Completed'],'Strong job code alone, no private details.');
echo "public_tracking_security_test passed\n";
