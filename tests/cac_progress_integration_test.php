<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('ACADEMY_CI_DATABASE')!=='1'||getenv('DB_NAME')!=='academy_ci')exit(2);
define('IWORKS_SCHEMA_MIGRATION',true);
require __DIR__.'/../app/bootstrap.php';
require __DIR__.'/../app/cac_progress.php';
function ok(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
function denied(callable $fn):void{$caught=false;try{$fn();}catch(InvalidArgumentException $e){$caught=true;}ok($caught,'Expected workflow validation rejection');}
cac_filing_schema();
if(!schema_column_exists('jobs','managed_by_admin_id'))db_execute('ALTER TABLE jobs ADD COLUMN managed_by_admin_id INT UNSIGNED NULL');
$ids=[];
foreach(['client','agent','admin','client'] as $i=>$role){
 db_execute("INSERT INTO users(full_name,email,password_hash,role,status,account_state,created_at,email_verified_at) VALUES(:n,:e,'synthetic-fixture',:r,'active','active',NOW(),NOW())",['n'=>'CAC journey fixture '.$i,'e'=>'cac-journey-'.$i.'@example.invalid','r'=>$role]);$ids[]=db_last_id();
}
[$clientId,$agentId,$adminId,$otherId]=$ids;$client=['id'=>$clientId,'role'=>'client'];$agent=['id'=>$agentId,'role'=>'agent'];$other=['id'=>$otherId,'role'=>'client'];
db_execute("INSERT INTO services(name,slug,price,created_at) VALUES('CAC journey fixture','cac-journey-ci-fixture',10000,NOW())");$service=db_last_id();
db_execute("INSERT INTO jobs(job_code,client_id,agent_id,service_id,title,invoice_number,payment_status,created_at,updated_at) VALUES('CI-CAC-JOURNEY',:c,:a,:s,'Synthetic filing','CI-CAC-INVOICE','unpaid',NOW(),NOW())",['c'=>$clientId,'a'=>$agentId,'s'=>$service]);$job=db_last_id();
$original=['first_choice'=>'Example Company Limited','people'=>[['full_name'=>'Synthetic director']]];
db_execute("INSERT INTO cac_filing_applications(client_id,kind,status,data_json,docs_json,job_id,quoted_total,quoted_currency,created_at,updated_at) VALUES(:c,'company','awaiting_payment',:d,'{}',:j,10000,'NGN',NOW(),NOW())",['c'=>$clientId,'d'=>json_encode($original),'j'=>$job]);$filing=db_last_id();
$formIds=[];
foreach(['Business registration intake form','Company registration intake form'] as $title){
 db_execute("INSERT INTO intake_forms(title,schema_json,status,created_at,updated_at) VALUES(:t,'{}','active',NOW(),NOW())",['t'=>$title]);$form=db_last_id();$formIds[]=$form;
 db_execute("INSERT INTO service_intake_forms(service_id,intake_form_id,is_required,created_at) VALUES(:s,:f,1,NOW())",['s'=>$service,'f'=>$form]);
}
ok(iworks_cac_owns_job_intake($job),'Wizard owns job intake');
denied(fn()=>iw_cac_progress_append($agent,$job,'name_submitted','',0,''));
mark_invoice_jobs_payment_state(['job_id'=>$job,'client_id'=>$clientId],'paid','CI-SIMULATED');
ok((int)db_one('SELECT COUNT(*) n FROM intake_submissions WHERE job_id=:j',['j'=>$job])['n']===0,'Payment does not recreate attached forms');
foreach($formIds as $form)db_execute("INSERT INTO intake_submissions(intake_form_id,service_id,job_id,client_user_id,form_version_hash,schema_snapshot_json,data_json,files_json,status,created_at,updated_at) VALUES(:f,:s,:j,:c,'fixture','{}','{}','{}','draft',NOW(),NOW())",['f'=>$form,'s'=>$service,'j'=>$job,'c'=>$clientId]);
ok(intake_job_completion_summary($job)['all_submitted']&&list_job_intake_submissions_for_user($job,$client)===[],'Historical duplicate forms not required or visible');
ok(count(list_job_intake_submissions($job))===2,'Original historical records retained');
create_notification($clientId,'Intake form required','Old duplicate form reminder',url('job',['id'=>$job]));
$historical=list_notifications_for_user($clientId,20);ok($historical[0]['title']==='Registration information received','Obsolete reminder corrected without deleting history');
$send=static function(array $actor,string $code,string $note='',int $proof=0)use($job):void{
 $events=iw_cac_progress_get($job);$last=$events?end($events):[];
 iw_cac_progress_append($actor,$job,$code,$note,$proof,(string)($last['event_id']??''));
};
denied(fn()=>$send($other,'name_submitted'));
denied(fn()=>$send($agent,'name_approved'));
$send($agent,'name_submitted');
denied(fn()=>iw_cac_progress_append($agent,$job,'name_rejected','Old form',0,''));
$send($agent,'name_rejected','Please suggest two alternatives.');
ok(get_job($job)['status']==='waiting_client','Customer response updates order state');
denied(fn()=>$send($other,'names_received',"Example One\nExample Two"));
denied(fn()=>$send($client,'names_received','One name only'));
$send($client,'names_received',"Example One Limited\nExample Two Limited");
ok(get_job($job)['status']==='in_progress','Response resumes workflow');
db_execute("INSERT INTO job_files(job_id,user_id,file_name,stored_name,file_path,file_size,mime_type,created_at) VALUES(:j,:a,'Synthetic approval.pdf','synthetic.pdf','/synthetic/fixture.pdf',40,'application/pdf',NOW())",['j'=>$job,'a'=>$agentId]);$proof=db_last_id();
$send($agent,'name_approved','',$proof);$send($agent,'filing_submitted');$send($agent,'cac_query','Please clarify the business activity.');$send($client,'query_received','Synthetic clarification');
$finalIds=[];
foreach(['Certificate','Status report','Constitution'] as $name){db_execute("INSERT INTO job_files(job_id,user_id,file_name,stored_name,file_path,file_size,mime_type,created_at) VALUES(:j,:a,:n,'synthetic.pdf','/synthetic/fixture.pdf',40,'application/pdf',NOW())",['j'=>$job,'a'=>$agentId,'n'=>$name.'.pdf']);$finalIds[]=db_last_id();}
$events=iw_cac_progress_get($job);$expected=(string)end($events)['event_id'];
denied(fn()=>iw_cac_progress_append($agent,$job,'documents_ready','',0,$expected,[$finalIds[0],$finalIds[0],$finalIds[1]]));
denied(fn()=>iw_cac_progress_append($agent,$job,'documents_ready','',0,$expected,[$proof,$finalIds[0],$finalIds[1]]));
iw_cac_progress_append($agent,$job,'documents_ready','',0,$expected,$finalIds);
$events=iw_cac_progress_get($job);ok(count($events)===8&&end($events)['code']==='documents_ready','Single final milestone');
ok(iw_cac_final_document_ids($job)===$finalIds,'All final documents recorded');
foreach($finalIds as $id)ok(iw_cac_progress_file_referenced($job,$id),'Each final document protected');
ok(iw_cac_progress_file_referenced($job,$proof),'Official evidence protected');
ok(get_job($job)['status']==='closed'&&!empty(get_job($job)['delivered_at']),'Final registration milestone automatically delivers the job.');
ok((int)db_one("SELECT COUNT(*) n FROM notifications WHERE user_id=:id AND title='Your iWorks service has been delivered'",['id'=>$clientId])['n']===1,'Exactly one customer delivery notification.');
$row=db_one('SELECT data_json,quoted_total,quoted_currency FROM cac_filing_applications WHERE id=:id',['id'=>$filing]);
$data=json_decode($row['data_json'],true);unset($data['_iworks_progress_v1']);ok($data===$original&&(float)$row['quoted_total']===10000.0&&$row['quoted_currency']==='NGN','Original application and quote unchanged');
ok((int)db_one("SELECT COUNT(*) n FROM notifications WHERE user_id=:id AND target_url LIKE :target",['id'=>$clientId,'target'=>'%page=job%id='.$job])['n']>=5,'Customer milestone notifications persisted');
if(email_notifications_enabled())ok((int)db_one("SELECT COUNT(*) n FROM notification_email_outbox WHERE user_id=:id",['id'=>$clientId])['n']>=5,'Milestone emails queued');
$admin=['id'=>$adminId,'role'=>'admin'];
submit_job_review($job,$client,5,'Synthetic review for moderation, not a real testimonial.',true);
$review=job_review_for_order($job);
ok(iw_job_review_publication_state($review)==='pending','New consented review pending moderation');
$hasPublic=static function()use($job):bool{foreach(list_public_job_reviews(12) as $entry)if($entry['service_name']==='CAC journey fixture')return true;return false;};
ok(!$hasPublic(),'Pending review does not appear publicly');
ok((int)db_one("SELECT COUNT(*) n FROM notifications WHERE user_id=:id AND title='New customer review'",['id'=>$adminId])['n']===1,'Administrator notified of review');
iw_job_review_moderate($job,$admin,'publish');
ok($hasPublic(),'Consented review visible after approval');
iw_job_review_moderate($job,$admin,'hide');
ok(!$hasPublic(),'Admin can hide public feedback');
echo "PASS real MySQL combined company delivery, preserved application, notifications and moderated verified reviews.\n";
