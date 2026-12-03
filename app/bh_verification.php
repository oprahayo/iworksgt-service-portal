<?php
declare(strict_types=1);
/** Identity and authority verification only. Filing history is a separate process. */
function iw_bh_review_admin(array $user): int {
    if(($user['role']??'')!=='admin'||(int)($user['id']??0)<1)throw new RuntimeException('Access denied.',403);
    return (int)$user['id'];
}
function iw_bh_review_labels():array {
    return ['pending'=>'Awaiting documents','submitted'=>'Ready for review','needs_information'=>'More information needed','verified'=>'Business verified','rejected'=>'Not verified'];
}
function iw_bh_review_evidence(array $docs):bool {
    return (bool)array_intersect(['certificate','status_report'],array_column($docs,'kind'));
}
function iw_bh_review_event(int $id,int $actor,string $kind,string $note):void {
    db_execute('INSERT INTO bh_events (company_id,actor_id,event_key,detail) VALUES (:id,:actor,:key,:detail)',
        ['id'=>$id,'actor'=>$actor,'key'=>'review:'.$kind.':'.bin2hex(random_bytes(12)),'detail'=>$note]);
}
function iw_bh_review_history(int $id):array {
    return db_all("SELECT actor_id,event_key,detail,created_at FROM bh_events WHERE company_id=:id AND event_key LIKE 'review:%' ORDER BY id DESC LIMIT 50",['id'=>$id]);
}
function iw_bh_review_revision(array $company,array $docs):string {
    $ids=array_map(static fn($d)=>(int)$d['id'],$docs);sort($ids,SORT_NUMERIC);
    $last=db_one("SELECT MAX(id) AS last_id FROM bh_events WHERE company_id=:id AND event_key LIKE 'review:%'",['id'=>(int)$company['id']]);
    return hash('sha256',json_encode([(int)$company['id'],$company['review_state'],$company['updated_at'],$ids,(int)($last['last_id']??0)],JSON_THROW_ON_ERROR));
}
function iw_bh_review_docs(int $id):array {
    return db_all('SELECT id,kind,original_name,byte_size,created_at FROM bh_documents WHERE company_id=:id ORDER BY id DESC',['id'=>$id]);
}
function iw_bh_submit_review(array $user,int $id):void {
    $actor=iw_bh_require_client($user);$pdo=db();$pdo->beginTransaction();
    try{
        $company=db_one('SELECT * FROM bh_companies WHERE id=:id AND client_id=:client FOR UPDATE',['id'=>$id,'client'=>$actor]);
        if(!$company)throw new RuntimeException('Business not found.',404);
        if($company['review_state']==='submitted'){$pdo->commit();return;}
        if(!in_array($company['review_state'],['pending','needs_information','rejected'],true))throw new InvalidArgumentException('This business is already verified.');
        if(!iw_bh_review_evidence(iw_bh_review_docs($id)))throw new InvalidArgumentException('Upload a registration certificate or CAC status report first.');
        db_execute("UPDATE bh_companies SET review_state='submitted',verified_at=NULL,verified_by=NULL WHERE id=:id",['id'=>$id]);
        iw_bh_review_event($id,$actor,'submitted','Customer requested verification.');
        notify_roles(['admin'],'Business verification requested','A business is ready for document review.','admin-business-hub.php?id='.$id);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_bh_review_detail(array $user,int $id):array {
    iw_bh_review_admin($user);
    $company=db_one('SELECT c.*,u.full_name AS customer_name,u.email AS customer_email FROM bh_companies c LEFT JOIN users u ON u.id=c.client_id WHERE c.id=:id',['id'=>$id]);
    if(!$company)throw new RuntimeException('Business not found.',404);
    $docs=iw_bh_review_docs($id);
    return ['company'=>$company,'documents'=>$docs,'history'=>iw_bh_review_history($id),'revision'=>iw_bh_review_revision($company,$docs)];
}
function iw_bh_review_queue(array $user,string $filter,string $search,int $offset=0):array {
    iw_bh_review_admin($user);
    if(!in_array($filter,['review','pending','verified','needs_information','rejected','all'],true))$filter='review';
    $where=match($filter){
        'review'=>"WHERE (c.review_state='submitted' OR (c.review_state='pending' AND EXISTS (SELECT 1 FROM bh_documents d WHERE d.company_id=c.id AND d.kind IN ('certificate','status_report'))))",
        'all'=>'WHERE 1=1',
        default=>'WHERE c.review_state=:state'
    };
    $params=in_array($filter,['review','all'],true)?[]:['state'=>$filter];
    if($search!==''){$where.=' AND (c.name LIKE :name OR c.registration_number LIKE :reg OR u.email LIKE :email)';$s='%'.mb_substr($search,0,100).'%';$params+=['name'=>$s,'reg'=>$s,'email'=>$s];}
    $offset=max(0,min(100000,$offset));
    return db_all("SELECT c.id,c.name,c.registration_number,c.review_state,c.updated_at,u.full_name AS customer_name,
        (SELECT COUNT(*) FROM bh_documents d WHERE d.company_id=c.id) AS document_count
        FROM bh_companies c LEFT JOIN users u ON u.id=c.client_id $where ORDER BY c.updated_at DESC,c.id DESC LIMIT 26 OFFSET $offset",$params);
}
function iw_bh_review_decide(array $user,int $id,string $decision,string $note,string $revision,bool $confirmed):void {
    $actor=iw_bh_review_admin($user);$note=trim($note);
    if(!in_array($decision,['verified','needs_information','rejected'],true))throw new InvalidArgumentException('Choose a verification action.');
    if($decision==='verified'&&$note==='')$note='Registration and authority evidence checked.';
    if($note===''||mb_strlen($note)>240||preg_match('/[[:cntrl:]]/u',$note))throw new InvalidArgumentException('Provide a reason (1–240 characters, one line).');
    if($decision==='verified'&&!$confirmed)throw new InvalidArgumentException('Confirm that the registration and authority evidence were checked.');
    $pdo=db();$pdo->beginTransaction();
    try{
        $company=db_one('SELECT * FROM bh_companies WHERE id=:id FOR UPDATE',['id'=>$id]);
        if(!$company)throw new RuntimeException('Business not found.',404);
        $docs=iw_bh_review_docs($id);
        if(!hash_equals(iw_bh_review_revision($company,$docs),$revision))throw new RuntimeException('This review changed. Refresh and check the latest documents.',409);
        if(!in_array($company['review_state'],['submitted','pending'],true))throw new RuntimeException('This request is no longer awaiting review.',409);
        if($decision==='verified'&&!iw_bh_review_evidence($docs))throw new InvalidArgumentException('Registration evidence is required.');
        db_execute('UPDATE bh_companies SET review_state=:state,verified_by=:actor,verified_at='.($decision==='verified'?'NOW()':'NULL').' WHERE id=:id',
            ['state'=>$decision,'actor'=>$decision==='verified'?$actor:null,'id'=>$id]);
        iw_bh_review_event($id,$actor,$decision,$note);
        $message=match($decision){'verified'=>'Your business identity has been verified.','needs_information'=>'More information is needed to verify your business. Open Business Hub to see the request.','rejected'=>'Your business could not be verified. Open Business Hub to see the reason.'};
        create_notification((int)$company['client_id'],iw_bh_review_labels()[$decision],$message,'business-hub.php?id='.$id);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
