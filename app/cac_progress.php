<?php
declare(strict_types=1);
/**
 * Post-checkout workflow events are appended to a reserved metadata namespace
 * in the already locked CAC record. Original submitted answers, document
 * references, quotes, payment state and invoice remain untouched.
 */
function iw_cac_progress_templates():array {
    return [
        'name_submitted'=>['Name reservation submitted','We have submitted your proposed name for CAC review. We will update you when a decision is received.','active'],
        'name_approved'=>['Name reservation approved','Your business or company name has been approved for reservation. We can now proceed with the registration filing.','complete'],
        'name_rejected'=>['New name required','The proposed names were not accepted. Please reply with two alternative names or confirm the suggested alternatives.','attention'],
        'names_received'=>['Alternative names received','Thank you. Your revised name choices have been received and will be reviewed by our team.','active'],
        'filing_submitted'=>['Registration application filed','Your registration application has been filed for CAC review. We will notify you when there is a decision.','active'],
        'cac_query'=>['CAC clarification required','CAC has requested clarification. Please review the request below and respond so processing can continue.','attention'],
        'query_received'=>['Clarification received','Your response has been received. Our team will review it and update the filing where appropriate.','active'],
        'registered'=>['Registration approved','CAC registration has been approved. Your registration evidence is attached to this update.','complete'],
        'documents_ready'=>['Deliver registration documents','Your registration documents have been delivered and are available to preview or download.','complete'],
    ];
}
function iw_cac_progress_events(array $row):array {
    $data=json_decode((string)($row['data_json']??'{}'),true);
    $events=$data['_iworks_progress_v1']??[];
    return is_array($events)?array_values(array_filter($events,static fn($e)=>is_array($e)&&isset($e['code'],$e['at'],$e['message']))):[];
}
function iw_cac_progress_get(int $jobId):array {
    $row=db_one('SELECT data_json FROM cac_filing_applications WHERE job_id=:job LIMIT 1',['job'=>$jobId]);
    return $row?iw_cac_progress_events($row):[];
}
function iw_cac_progress_file_referenced(int $jobId,int $fileId):bool {
    foreach(iw_cac_progress_get($jobId) as $event)if((int)($event['proof_id']??0)===$fileId)return true;
    return false;
}
function iw_cac_progress_next(string $last):array {
    return match($last){
        ''=>['name_submitted','name_approved','name_rejected'],
        'name_submitted'=>['name_approved','name_rejected'],
        'name_rejected'=>['names_received'],
        'names_received'=>['name_submitted','name_approved','name_rejected'],
        'name_approved'=>['filing_submitted'],
        'filing_submitted'=>['cac_query','registered'],
        'cac_query'=>['query_received'],
        'query_received'=>['filing_submitted','cac_query','registered'],
        'registered'=>['documents_ready'],
        default=>[],
    };
}
function iw_cac_progress_staff(array $user,array $job):bool {
    return (($job['payment_status_effective']??$job['payment_status']??'')==='paid')
        && !in_array((string)$job['status'],['delivered','closed','cancelled'],true)
        && (($user['role']??'')==='admin'||(($user['role']??'')==='agent'&&(int)$job['agent_id']===(int)$user['id']))
        && (!empty($job['agent_id'])||!empty($job['managed_by_admin_id']));
}
function iw_cac_progress_proofs(int $jobId):array {
    return db_all("SELECT f.id,f.file_name FROM job_files f JOIN users u ON u.id=f.user_id WHERE f.job_id=:job AND u.role IN ('admin','agent') AND f.mime_type IN ('application/pdf','image/png','image/jpeg') ORDER BY f.id DESC",['job'=>$jobId]);
}
function iw_cac_progress_append(array $user,int $jobId,string $code,string $note,int $proofId,string $expected):void {
    if($jobId<1||!isset(iw_cac_progress_templates()[$code]))throw new InvalidArgumentException('Choose a valid registration update.');
    $note=trim($note);if(mb_strlen($note)>1000)throw new InvalidArgumentException('Keep the clarification under 1,000 characters.');
    $clientCodes=['names_received','query_received'];
    $isClient=($user['role']??'')==='client';
    if($isClient!==in_array($code,$clientCodes,true))throw new InvalidArgumentException('This update is not available to your account.');
    $pdo=db();$pdo->beginTransaction();
    try{
        // Serialize the job first, then its registration events.
        db_one('SELECT id FROM jobs WHERE id=:id FOR UPDATE',['id'=>$jobId]);
        $row=db_one("SELECT c.* FROM cac_filing_applications c JOIN jobs j ON j.id=c.job_id AND j.client_id=c.client_id WHERE c.job_id=:job AND c.status<>'draft' FOR UPDATE",['job'=>$jobId]);
        $job=get_job($jobId);
        if(!$row||!$job||!can_access_job($user,$job))throw new InvalidArgumentException('Registration record is not available.');
        if(($job['payment_status_effective']??$job['payment_status']??'')!=='paid'||in_array($job['status'],['delivered','closed','cancelled'],true))throw new InvalidArgumentException('Registration processing is not currently open.');
        if(!$isClient&&!iw_cac_progress_staff($user,$job))throw new InvalidArgumentException('Assign the paid job before updating registration.');
        $events=iw_cac_progress_events($row);$last=$events?end($events):[];
        if((string)($last['event_id']??'')!==$expected||!in_array($code,iw_cac_progress_next((string)($last['code']??'')),true))throw new InvalidArgumentException('The registration was updated. Reload and choose the next available step.');
        if(in_array($code,['name_rejected','cac_query','names_received','query_received'],true)&&$note==='')throw new InvalidArgumentException('Enter the requested names or clarification.');
        if($code==='names_received'){
            $names=array_values(array_filter(array_map('trim',preg_split('/\R/u',$note)?:[])));
            if(count($names)!==2||mb_strtolower($names[0])===mb_strtolower($names[1])||max(array_map('mb_strlen',$names))>190)throw new InvalidArgumentException('Enter two different proposed names, one per line.');
        }
        $proofRequired=in_array($code,['name_approved','registered','documents_ready'],true);
        if($proofRequired&&$proofId<1)throw new InvalidArgumentException('Upload or select the official evidence before publishing this update.');
        if($proofId>0){
            if($isClient)throw new InvalidArgumentException('Use the existing document upload for customer files.');
            $proof=db_one("SELECT f.id FROM job_files f JOIN users u ON u.id=f.user_id WHERE f.id=:id AND f.job_id=:job AND u.role IN ('admin','agent') AND f.mime_type IN ('application/pdf','image/png','image/jpeg') FOR UPDATE",['id'=>$proofId,'job'=>$jobId]);
            if(!$proof)throw new InvalidArgumentException('Select an uploaded staff PDF or image belonging to this order.');
        }
        if(count($events)>=250)throw new InvalidArgumentException('Contact an administrator to review this unusually long registration history.');
        [$title,$message,$tone]=iw_cac_progress_templates()[$code];
        $events[]=['event_id'=>bin2hex(random_bytes(12)),'code'=>$code,'title'=>$title,'message'=>$message,'tone'=>$tone,'note'=>$note,'proof_id'=>$proofId,'actor_id'=>(int)$user['id'],'at'=>now()];
        $data=json_decode((string)$row['data_json'],true,512,JSON_THROW_ON_ERROR);
        $data['_iworks_progress_v1']=$events;
        db_execute('UPDATE cac_filing_applications SET data_json=:data,updated_at=:at WHERE id=:id',['data'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'at'=>now(),'id'=>(int)$row['id']]);
        // Keep the general order status consistent with the specific workflow.
        $targetStatus=in_array($code,['name_rejected','cac_query'],true)?'waiting_client':'in_progress';
        if($code==='documents_ready'){
            update_job_status($jobId,'delivered',(int)$user['id'],(string)$user['role'],'Registration documents delivered.');
        }elseif(in_array($job['status'],['pending','in_progress','waiting_client','revision_requested'],true)&&$job['status']!==$targetStatus){
            db_execute('UPDATE jobs SET status=:status,updated_at=:at WHERE id=:id',['status'=>$targetStatus,'at'=>now(),'id'=>$jobId]);
            record_job_status_change($jobId,(string)$job['status'],$targetStatus,(int)$user['id']);
        }
        // Notifications and their durable email outbox are committed together.
        // Do not include revised names, identification or sensitive clarification in email.
        if($isClient){
            $target=(int)($job['agent_id']??0)?: (int)($job['managed_by_admin_id']??0);
            if($target)create_notification($target,$title,$message,url('job',['id'=>$jobId]));
            else notify_roles(['admin'],$title,$message,url('job',['id'=>$jobId]));
        }elseif($code!=='documents_ready')create_notification((int)$job['client_id'],$title,$message.($note!==''?' Open your order to read the details.':''),url('job',['id'=>$jobId]));
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
