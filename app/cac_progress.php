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
        'documents_ready'=>['Registration approved & documents delivered','Your registration is complete. Your official documents are available to preview or download.','complete'],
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
    foreach(iw_cac_progress_get($jobId) as $event)if(in_array($fileId,iw_cac_event_file_ids($event),true))return true;
    return false;
}
function iw_cac_event_file_ids(array $event):array {
    return array_values(array_unique(array_filter(array_map('intval',array_merge((array)($event['proof_ids']??[]),[(int)($event['proof_id']??0)])),static fn(int $id):bool=>$id>0)));
}
function iw_cac_delivery_minimum(string $kind):int {return $kind==='company'?3:1;}
function iw_cac_final_document_ids(int $jobId):array {
    $events=iw_cac_progress_get($jobId);
    for($i=count($events)-1;$i>=0;$i--) {
        if(($events[$i]['code']??'')==='documents_ready' && !empty($events[$i]['combined_delivery'])) return iw_cac_event_file_ids($events[$i]);
    }
    return [];
}
function iw_cac_progress_next(string $last):array {
    return match($last){
        ''=>['name_submitted','name_approved','name_rejected'],
        'name_submitted'=>['name_approved','name_rejected'],
        'name_rejected'=>['names_received'],
        'names_received'=>['name_submitted','name_approved','name_rejected'],
        'name_approved'=>['filing_submitted'],
        'filing_submitted'=>['cac_query','documents_ready'],
        'cac_query'=>['query_received'],
        'query_received'=>['filing_submitted','cac_query','documents_ready'],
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
function iw_cac_progress_append(array $user,int $jobId,string $code,string $note,int $proofId,string $expected,array $proofIds=[],array $uploads=[]):void {
    if($jobId<1||!isset(iw_cac_progress_templates()[$code]))throw new InvalidArgumentException('Choose a valid registration update.');
    $note=trim($note);if(mb_strlen($note)>1000)throw new InvalidArgumentException('Keep the clarification under 1,000 characters.');
    $clientCodes=['names_received','query_received'];
    $isClient=($user['role']??'')==='client';
    if($isClient!==in_array($code,$clientCodes,true))throw new InvalidArgumentException('This update is not available to your account.');
    $pdo=db();$pdo->beginTransaction();$newPaths=[];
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
        $final=$code==='documents_ready';
        if(!$final && ($proofIds||$uploads))throw new InvalidArgumentException('Multiple documents are only accepted for final registration delivery.');
        $ids=array_values(array_unique(array_filter(array_map('intval',array_merge($proofIds,[$proofId])),static fn(int $id):bool=>$id>0)));
        if($isClient&&$ids)throw new InvalidArgumentException('Use the existing document upload for customer files.');
        if(count($ids)+count($uploads)>12)throw new InvalidArgumentException('Select at most 12 delivery documents.');
        if($final&&count($ids)+count($uploads)<iw_cac_delivery_minimum((string)$row['kind']))throw new InvalidArgumentException('Company registrations need at least three distinct official documents; other registrations need at least one.');
        if($code==='name_approved'&&!$ids)throw new InvalidArgumentException('Select the official name approval evidence.');
        foreach($uploads as $file){
            if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file((string)($file['tmp_name']??'')))throw new InvalidArgumentException('A delivery upload failed. Select all documents again.');
            if(!in_array(mime_content_type($file['tmp_name']),['application/pdf','image/png','image/jpeg'],true))throw new InvalidArgumentException('Delivery documents must be official PDF, PNG or JPEG files.');
        }
        foreach($uploads as $file){
            $fileId=store_uploaded_file($jobId,(int)$user['id'],$file,false);
            $stored=db_one('SELECT file_path FROM job_files WHERE id=:id AND job_id=:job',['id'=>$fileId,'job'=>$jobId]);
            if(!$stored)throw new RuntimeException('Uploaded document could not be recorded.');
            $newPaths[]=(string)$stored['file_path'];$ids[]=$fileId;
        }
        $ids=array_values(array_unique($ids));
        $nameProofIds=[];
        foreach($events as $event)if(($event['code']??'')==='name_approved')$nameProofIds=array_merge($nameProofIds,iw_cac_event_file_ids($event));
        foreach($ids as $id){
            if($final&&in_array($id,$nameProofIds,true))throw new InvalidArgumentException('Name reservation evidence is not a final registration document. Select the final documents.');
            $proof=db_one("SELECT f.id FROM job_files f JOIN users u ON u.id=f.user_id WHERE f.id=:id AND f.job_id=:job AND u.role IN ('admin','agent') AND f.mime_type IN ('application/pdf','image/png','image/jpeg') FOR UPDATE",['id'=>$id,'job'=>$jobId]);
            if(!$proof)throw new InvalidArgumentException('Select uploaded staff PDFs or images belonging to this order.');
        }
        if($final&&count($ids)<iw_cac_delivery_minimum((string)$row['kind']))throw new InvalidArgumentException('Required final registration documents are missing.');
        $proofId=$ids[0]??0;
        if(count($events)>=250)throw new InvalidArgumentException('Contact an administrator to review this unusually long registration history.');
        [$title,$message,$tone]=iw_cac_progress_templates()[$code];
        $events[]=['event_id'=>bin2hex(random_bytes(12)),'code'=>$code,'title'=>$title,'message'=>$message,'tone'=>$tone,'note'=>$note,'proof_id'=>$proofId,'proof_ids'=>$ids,'combined_delivery'=>$final,'actor_id'=>(int)$user['id'],'at'=>now()];
        $data=json_decode((string)$row['data_json'],true,512,JSON_THROW_ON_ERROR);
        $data['_iworks_progress_v1']=$events;
        db_execute('UPDATE cac_filing_applications SET data_json=:data,updated_at=:at WHERE id=:id',['data'=>json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'at'=>now(),'id'=>(int)$row['id']]);
        // Keep the general order status consistent with the specific workflow.
        $targetStatus=in_array($code,['name_rejected','cac_query'],true)?'waiting_client':'in_progress';
        if($code==='documents_ready'){
            update_job_status($jobId,'closed',(int)$user['id'],(string)$user['role'],'Registration approved and official documents delivered. Job closed by the service team.',true);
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
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($newPaths as $path)if(is_file($path))@unlink($path);throw $e;}
}
