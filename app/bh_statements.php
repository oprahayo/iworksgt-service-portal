<?php
declare(strict_types=1);
/** Read-only customer ledger, using issued invoices and recorded payment events only. */
function bh_statement_period(string $from,string $to):array {
    $a=bh_inv_date($from);$b=bh_inv_date($to);
    if($a>$b||$b->format('Y-m-d')>bh_inv_today()||$a->diff($b)->days>366)
        throw new InvalidArgumentException('Choose a valid statement period of up to 367 calendar days, ending no later than today.');
    return [$a->format('Y-m-d'),$b->format('Y-m-d')];
}
function bh_statement_add(int $a,int $b):int {
    if($b>0&&$a>PHP_INT_MAX-$b||$b<0&&$a<PHP_INT_MIN-$b)throw new RuntimeException('Statement balance exceeds supported range.');
    return $a+$b;
}
function bh_statement_summarize(array $events,int $opening):array {
    if(count($events)>1000)throw new InvalidArgumentException('More than 1,000 transactions. Select a shorter period.');
    $balance=$opening;$invoiced=0;$paid=0;$reversed=0;$rows=[];
    foreach($events as $event){
        $kind=$event['kind'];$amount=(int)$event['amount_minor'];
        if($amount<0||!in_array($kind,['invoice','payment','reversal'],true))throw new RuntimeException('Invalid statement event.');
        if($kind==='invoice')$invoiced=bh_statement_add($invoiced,$amount);
        elseif($kind==='payment')$paid=bh_statement_add($paid,$amount);
        else $reversed=bh_statement_add($reversed,$amount);
        $balance=bh_statement_add($balance,$kind==='payment'?-$amount:$amount);
        $rows[]=['date'=>$event['event_date'],'kind'=>$kind,'invoice_id'=>(int)$event['invoice_id'],
            'number'=>$event['invoice_number'],'amount_minor'=>$amount,'balance_minor'=>$balance];
    }
    return ['opening_minor'=>$opening,'invoiced_minor'=>$invoiced,'payments_minor'=>$paid,
        'reversed_minor'=>$reversed,'closing_minor'=>$balance,'rows'=>$rows];
}
/** The single read statement keeps opening and period balances on the same DB snapshot.
 * Reversals appear on their recorded Lagos date; backdated payments retain their payment date.
 * An advance payment may result in a credit balance before its invoice date.
 */
function bh_statement_get(array $user,int $wid,int $cid,string $from,string $to):array {
    $ws=bh_inv_workspace($user,$wid);
    [$from,$to]=bh_statement_period($from,$to);
    $customer=db_one('SELECT id,name FROM bh_inv_customers WHERE workspace_id=:wid AND id=:cid',['wid'=>$wid,'cid'=>$cid]);
    if(!$customer)throw new RuntimeException('Customer not found.',404);
    $events=db_all("WITH scoped AS (
        SELECT i.id AS invoice_id,i.invoice_number,i.total_minor,d.issue_on
        FROM bh_inv_issued i JOIN bh_inv_drafts d ON d.id=i.draft_id AND d.workspace_id=i.workspace_id
        WHERE i.workspace_id=:wid AND d.customer_id=:cid
    ), ledger AS (
        SELECT issue_on AS event_date,0 AS priority,'invoice' AS kind,invoice_id,invoice_number,invoice_id AS event_id,total_minor AS amount_minor FROM scoped
        UNION ALL
        SELECT p.paid_on,1,'payment',s.invoice_id,s.invoice_number,p.id,p.amount_minor
        FROM scoped s JOIN bh_inv_payments p ON p.issued_id=s.invoice_id
        UNION ALL
        SELECT GREATEST(p.paid_on,DATE(DATE_ADD(p.reversed_at,INTERVAL 1 HOUR))),2,'reversal',s.invoice_id,s.invoice_number,p.id,p.amount_minor
        FROM scoped s JOIN bh_inv_payments p ON p.issued_id=s.invoice_id WHERE p.reversed_at IS NOT NULL
    )
    SELECT CAST(NULL AS DATE) AS event_date,-1 AS priority,'opening' AS kind,0 AS invoice_id,'' AS invoice_number,0 AS event_id,
        COALESCE(SUM(CASE WHEN kind='payment' THEN -CAST(amount_minor AS SIGNED) ELSE CAST(amount_minor AS SIGNED) END),0) AS amount_minor
    FROM ledger WHERE event_date<:opening
    UNION ALL
    SELECT event_date,priority,kind,invoice_id,invoice_number,event_id,amount_minor FROM ledger
    WHERE event_date>=:from_date AND event_date<=:to_date
    ORDER BY event_date,priority,invoice_id,event_id LIMIT 1002",
        ['wid'=>$wid,'cid'=>$cid,'opening'=>$from,'from_date'=>$from,'to_date'=>$to]);
    $first=array_shift($events);
    if(!$first||$first['kind']!=='opening')throw new RuntimeException('Statement opening balance unavailable.');
    $opening=filter_var((string)$first['amount_minor'],FILTER_VALIDATE_INT);
    if($opening===false)throw new RuntimeException('Statement opening balance exceeds supported range.');
    return ['document_type'=>'customer_statement','currency'=>'NGN','business_name'=>$ws['name'],
        'customer_name'=>$customer['name'],'from'=>$from,'to'=>$to]+bh_statement_summarize($events,$opening);
}
function bh_statement_money(int $minor):string {
    // Decimal formatting without loss of integer precision.
    $s=(string)$minor;$negative=$s[0]==='-';$digits=ltrim($s,'-');$digits=str_pad($digits,3,'0',STR_PAD_LEFT);
    $whole=preg_replace('/\B(?=(\d{3})+(?!\d))/',',',substr($digits,0,-2));
    return ($negative?'−':'').'₦'.$whole.'.'.substr($digits,-2);
}
