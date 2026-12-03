<?php
declare(strict_types=1);
/** Once per confirmed deadline; never infer a due date or initiate a filing/payment. */
function iw_bh_reminder_key(int $id,string $due):string {
    return 'annual-reminder:'.$id.':'.$due;
}
function iw_bh_reminders_run(string $today,bool $apply=false,int $limit=250):array {
    $day=iw_bh_date($today);
    if(!$day)throw new InvalidArgumentException('Invalid reminder date.');
    $until=$day->modify('+60 days')->format('Y-m-d');
    $limit=max(1,min(250,$limit));
    $result=['eligible'=>0,'sent'=>0,'skipped'=>0];
    $rows=db_all("SELECT o.id,o.company_id FROM bh_obligations o
        JOIN bh_companies c ON c.id=o.company_id
        JOIN users u ON u.id=c.client_id
        WHERE c.review_state='verified' AND o.state='outstanding'
        AND o.verified_at IS NOT NULL AND o.verified_by IS NOT NULL
        AND o.deadline_source IS NOT NULL AND TRIM(o.deadline_source)<>''
        AND o.due_on BETWEEN :today AND :until
        AND u.role='client' AND u.status='active' AND u.account_state='active' AND u.deleted_at IS NULL
        AND NOT EXISTS (SELECT 1 FROM bh_events e WHERE e.company_id=c.id AND e.event_key=CONCAT('annual-reminder:',o.id,':',o.due_on))
        ORDER BY o.due_on,o.id LIMIT ".$limit,['today'=>$today,'until'=>$until]);
    $result['eligible']=count($rows);
    if(!$apply)return $result;
    foreach($rows as $candidate){
        $pdo=db();$pdo->beginTransaction();
        try{
            $company=db_one('SELECT * FROM bh_companies WHERE id=:id FOR UPDATE',['id'=>(int)$candidate['company_id']]);
            $row=db_one('SELECT * FROM bh_obligations WHERE id=:id AND company_id=:company FOR UPDATE',['id'=>(int)$candidate['id'],'company'=>(int)$candidate['company_id']]);
            $user=$company?db_one('SELECT id,role,status,account_state,deleted_at FROM users WHERE id=:id FOR UPDATE',['id'=>(int)$company['client_id']]):null;
            if(!$company||!$row||!$user||$company['review_state']!=='verified'||$user['role']!=='client'||$user['status']!=='active'||$user['account_state']!=='active'||$user['deleted_at']!==null||
                $row['state']!=='outstanding'||empty($row['verified_by'])||trim((string)$row['deadline_source'])===''||iw_bh_obligation_state($row,$today)!=='due_soon'){
                $pdo->commit();$result['skipped']++;continue;
            }
            $due=(string)$row['due_on'];$key=iw_bh_reminder_key((int)$row['id'],$due);
            if(db_one('SELECT id FROM bh_events WHERE company_id=:id AND event_key=:key',['id'=>(int)$company['id'],'key'=>$key])){
                $pdo->commit();$result['skipped']++;continue;
            }
            db_execute('INSERT INTO bh_events (company_id,actor_id,event_key,detail) VALUES (:id,0,:key,:detail)',
                ['id'=>(int)$company['id'],'key'=>$key,'detail'=>'Automatic annual-return reminder for '.(int)$row['filing_year'].'; confirmed deadline '.$due]);
            create_notification((int)$user['id'],'Annual return reminder',
                'The recorded deadline for your '.(int)$row['filing_year'].' annual return for '.$company['name'].' is '.$due.'. Open Business Hub to review your filing record.',
                'business-hub.php?id='.(int)$company['id']);
            $pdo->commit();$result['sent']++;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    return $result;
}
