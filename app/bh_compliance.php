<?php
declare(strict_types=1);
/** Staff-confirmed records only: no inferred legal deadlines, payment or filing actions. */
function iw_bh_compliance_states():array {
    return ['unknown'=>'Not confirmed','outstanding'=>'Outstanding','processing'=>'In progress','submitted'=>'Submitted to registry','filed'=>'Filed','exempt'=>'Exempt'];
}
function iw_bh_compliance_revision(array $company):string {
    $id=(int)$company['id'];
    $last=db_one("SELECT MAX(id) AS last_id FROM bh_events WHERE company_id=:id",['id'=>$id]);
    $rows=db_all('SELECT * FROM bh_obligations WHERE company_id=:id ORDER BY filing_year',['id'=>$id]);
    $docs=db_all('SELECT id,kind,obligation_id FROM bh_documents WHERE company_id=:id ORDER BY id',['id'=>$id]);
    return hash('sha256',json_encode([$id,$company['review_state'],$company['history_verified_at'],$rows,$docs,(int)($last['last_id']??0)],JSON_THROW_ON_ERROR));
}
function iw_bh_compliance_detail(array $admin,array $company):array {
    iw_bh_review_admin($admin);$id=(int)$company['id'];
    $pdo=db();$pdo->beginTransaction();
    try{
    $company=db_one('SELECT * FROM bh_companies WHERE id=:id FOR UPDATE',['id'=>$id]);
    if(!$company)throw new RuntimeException('Business not found.',404);
    $result=['rows'=>db_all('SELECT * FROM bh_obligations WHERE company_id=:id ORDER BY filing_year DESC',['id'=>$id]),
        'evidence'=>db_all("SELECT id,original_name,obligation_id FROM bh_documents WHERE company_id=:id AND kind='annual_return' ORDER BY id DESC",['id'=>$id]),
        'history'=>db_all("SELECT actor_id,detail,created_at FROM bh_events WHERE company_id=:id AND event_key LIKE 'compliance:%' ORDER BY id DESC LIMIT 50",['id'=>$id]),
        'revision'=>iw_bh_compliance_revision($company)];
    $pdo->commit();return $result;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_bh_compliance_lock(array $admin,int $id,string $revision):array {
    iw_bh_review_admin($admin);
    $company=db_one('SELECT * FROM bh_companies WHERE id=:id FOR UPDATE',['id'=>$id]);
    if(!$company)throw new RuntimeException('Business not found.',404);
    if($company['review_state']!=='verified')throw new InvalidArgumentException('Verify the business identity and authority first.');
    if(!hash_equals(iw_bh_compliance_revision($company),$revision))throw new RuntimeException('Compliance records changed. Refresh the review.',409);
    return $company;
}
function iw_bh_compliance_event(array $company,int $actor,string $kind,string $detail,string $message):void {
    $id=(int)$company['id'];
    db_execute('INSERT INTO bh_events (company_id,actor_id,event_key,detail) VALUES (:id,:actor,:key,:detail)',
        ['id'=>$id,'actor'=>$actor,'key'=>'compliance:'.$kind.':'.bin2hex(random_bytes(12)),'detail'=>$detail]);
    // Existing notification service participates in this transaction.
    create_notification((int)$company['client_id'],'Business Hub update',$message,'business-hub.php?id='.$id);
}
function iw_bh_compliance_save(array $admin,int $id,array $input):void {
    $actor=iw_bh_review_admin($admin);
    $year=filter_var($input['filing_year']??null,FILTER_VALIDATE_INT);
    $state=(string)($input['state']??'');
    $due=trim((string)($input['due_on']??''));
    $filed=trim((string)($input['filed_on']??''));
    $source=trim((string)($input['source']??''));
    $docId=max(0,(int)($input['evidence_id']??0));
    $today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    if($year===false||!isset(iw_bh_compliance_states()[$state]))throw new InvalidArgumentException('Choose a filing year and status.');
    if($due!==''&&!iw_bh_date($due))throw new InvalidArgumentException('Enter a valid confirmed deadline.');
    if($source===''||mb_strlen($source)>180||preg_match('/[[:cntrl:]]/u',$source))throw new InvalidArgumentException('Record the review source or explanation (1–180 characters).');
    if($state!=='unknown'&&($input['confirmed']??'')!=='1')throw new InvalidArgumentException('Confirm that the filing status and applicable evidence were checked.');
    if($state==='outstanding'&&$due==='')throw new InvalidArgumentException('Outstanding records require a confirmed deadline.');
    if($state==='filed'&&(!$docId||!iw_bh_date($filed)||$filed>$today))throw new InvalidArgumentException('Filed status requires a filing date and annual-return evidence.');
    if($state!=='filed'&&($filed!==''||$docId))throw new InvalidArgumentException('Filing date and evidence are only used for filed records.');
    $pdo=db();$pdo->beginTransaction();
    try{
        $company=iw_bh_compliance_lock($admin,$id,(string)($input['revision']??''));
        if($year<(int)substr($company['registered_on'],0,4)||$year>(int)substr($today,0,4)+1)throw new InvalidArgumentException('Filing year is outside the business registration period.');
        if(($due!==''&&$due<$company['registered_on'])||($filed!==''&&$filed<$company['registered_on']))throw new InvalidArgumentException('Dates cannot predate registration.');
        $old=db_one('SELECT * FROM bh_obligations WHERE company_id=:id AND filing_year=:year FOR UPDATE',['id'=>$id,'year'=>$year]);
        if($state==='filed'){
            $doc=db_one("SELECT * FROM bh_documents WHERE id=:doc AND company_id=:id AND kind='annual_return' FOR UPDATE",['doc'=>$docId,'id'=>$id]);
            if(!$doc||($doc['obligation_id']!==null&&(!$old||(int)$doc['obligation_id']!==(int)$old['id'])))throw new InvalidArgumentException('Choose annual-return evidence belonging to this business and filing year.');
            // Verify that the selected document still exists in private storage.
            iw_bh_resolve_document($admin,$docId);
        }
        // Never downgrade a payment-linked record from this manual review workspace.
        if($old&&$old['state']==='paid')throw new InvalidArgumentException('This record is payment-linked. Use the filing order workflow.');
        $verified=$state!=='unknown';
        $params=['id'=>$id,'year'=>$year,'due'=>$due?:null,'state'=>$state,'source'=>$source,'actor'=>$verified?$actor:null,'verified'=>$verified?date('Y-m-d H:i:s'):null,'filed'=>$filed?:null];
        db_execute('INSERT INTO bh_obligations (company_id,filing_year,due_on,state,deadline_source,verified_by,verified_at,filed_at)
            VALUES (:id,:year,:due,:state,:source,:actor,:verified,:filed)
            ON DUPLICATE KEY UPDATE due_on=VALUES(due_on),state=VALUES(state),deadline_source=VALUES(deadline_source),verified_by=VALUES(verified_by),verified_at=VALUES(verified_at),filed_at=VALUES(filed_at)',$params);
        $row=db_one('SELECT id FROM bh_obligations WHERE company_id=:id AND filing_year=:year',['id'=>$id,'year'=>$year]);
        if($docId)db_execute('UPDATE bh_documents SET obligation_id=:obligation WHERE id=:doc AND company_id=:id',['obligation'=>(int)$row['id'],'doc'=>$docId,'id'=>$id]);
        db_execute('UPDATE bh_companies SET history_verified_at=NULL WHERE id=:id',['id'=>$id]);
        iw_bh_compliance_event($company,$actor,'year',$year.' · '.iw_bh_compliance_states()[$state].' · '.$source,'Your '.$year.' annual-return record has been updated. Open Business Hub to review the details.');
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_bh_compliance_confirm_history(array $admin,int $id,string $revision,bool $confirmed):void {
    $actor=iw_bh_review_admin($admin);
    if(!$confirmed)throw new InvalidArgumentException('Confirm that all applicable filing years and deadlines have been reviewed.');
    $pdo=db();$pdo->beginTransaction();
    try{
        $company=iw_bh_compliance_lock($admin,$id,$revision);
        if(!empty($company['history_verified_at'])){$pdo->commit();return;}
        $rows=db_all('SELECT * FROM bh_obligations WHERE company_id=:id',['id'=>$id]);
        $today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
        if(!$rows)throw new InvalidArgumentException('Record the applicable filing history first.');
        foreach($rows as $row)if(iw_bh_obligation_state($row,$today)==='unverified')throw new InvalidArgumentException('Resolve unconfirmed filing years before confirming the history.');
        db_execute('UPDATE bh_companies SET history_verified_at=NOW() WHERE id=:id',['id'=>$id]);
        iw_bh_compliance_event($company,$actor,'history','Administrator confirmed applicable filing years and deadlines.','Your recorded filing history has been reviewed. Open Business Hub for the current status.');
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
