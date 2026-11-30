<?php
declare(strict_types=1);
// Simulated database/invoice boundary; no gateways, credentials or real customers.
final class TrademarkFixturePdo extends PDO {
    private bool $active=false;
    private array $snapshot=[];
    public function __construct(){}
    public function beginTransaction():bool{$this->snapshot=[$GLOBALS['row'],$GLOBALS['created']];$this->active=true;return true;}
    public function commit():bool{$this->active=false;return true;}
    public function rollBack():bool{[$GLOBALS['row'],$GLOBALS['created']]=$this->snapshot;$this->active=false;return true;}
    public function inTransaction():bool{return $this->active;}
}
$pdo=new TrademarkFixturePdo();$created=[];$settings=['trademark_price_ngn_per_class'=>'60000'];
$actor=['id'=>3,'role'=>'client','country'=>'Nigeria'];
function db():PDO{return $GLOBALS['pdo'];}
function now():string{return '2026-11-30 09:00:00';}
function setting(string $key,string $default=''):string{return $GLOBALS['settings'][$key]??$default;}
function current_user():array{return $GLOBALS['actor'];}
function iworks_client_country_currency(array $user):string{return $user['country']==='Nigeria'?'NGN':'USD';}
function fx_ngn_per_usd():float{return 1600.0;}
function get_service_by_slug(string $slug):array{return ['id'=>5,'slug'=>$slug];}
function db_one(string $sql,array $params=[]):?array{
    if(!str_contains($sql,'FOR UPDATE'))throw new RuntimeException('Checkout must lock its application.');
    return $params['id']===$GLOBALS['row']['id']&&$params['client']===$GLOBALS['row']['client_id']?$GLOBALS['row']:null;
}
function create_job(array $payload,array $options=[]):int{$GLOBALS['created'][]=$payload;return 22;}
function get_invoice_by_job_id(int $job):array{return ['id'=>33];}
function db_execute(string $sql,array $params=[]):bool{
    if(!str_starts_with($sql,'UPDATE trademark_applications'))throw new RuntimeException('Unexpected mutation.');
    $GLOBALS['row']=array_replace($GLOBALS['row'],['status'=>$params['status'],'total_amount'=>$params['total'],'pay_currency'=>$params['currency']]);
    return true;
}
require __DIR__.'/../app/trademark_applications.php';
function verify(bool $condition,string $reason):void{if(!$condition)throw new RuntimeException($reason);}
function deny(callable $action):void{$failed=false;try{$action();}catch(RuntimeException $e){$failed=true;}verify($failed,'Expected checkout rejection.');}
$submitted=['client_id'=>3,'job_id'=>22];
$assignedJob=['id'=>22,'client_id'=>3,'agent_id'=>4,'payment_status'=>'paid'];
verify(trademark_can_view_application(['id'=>3,'role'=>'client'],$submitted,null),'Customer can read their own application artwork.');
verify(!trademark_can_view_application(['id'=>9,'role'=>'client'],$submitted,$assignedJob),'Another customer cannot read the artwork.');
verify(trademark_can_view_application(['id'=>4,'role'=>'agent'],$submitted,$assignedJob),'Assigned staff can read submitted details and artwork.');
verify(!trademark_can_view_application(['id'=>5,'role'=>'agent'],$submitted,$assignedJob),'Other staff cannot read the artwork.');
verify(!trademark_can_view_application(['id'=>4,'role'=>'agent'],$submitted,array_replace($assignedJob,['agent_id'=>null])),'Pool membership does not expose original artwork.');
verify(!trademark_can_view_application(['id'=>4,'role'=>'agent'],$submitted,array_replace($assignedJob,['payment_status'=>'unpaid'])),'Unpaid application artwork is not exposed to staff.');
verify(trademark_can_view_application(['id'=>1,'role'=>'admin'],$submitted,$assignedJob),'Admin can review a linked application.');
verify(!trademark_can_view_application(['id'=>1,'role'=>'admin'],$submitted,null),'Unsubmitted customer drafts remain private.');
verify(!trademark_can_view_application(['id'=>1,'role'=>'admin'],$submitted,array_replace($assignedJob,['client_id'=>8])),'Mismatched application links cannot disclose artwork.');
$payload=['mark_name'=>'Example Brand','mark_type'=>'word','country'=>'Nigeria','classes'=>[9,35],
    'owner_name'=>'Demo Customer','owner_email'=>'customer@example.invalid','owner_phone'=>'08000000000',
    'owner_address'=>'Example Street, Lagos','description'=>'Software products','currency'=>'USD'];
$row=['id'=>7,'client_id'=>3,'status'=>'draft','payload_json'=>json_encode($payload),'logo_filename'=>null];
$draft=$row;
$ack=trademark_quote_acknowledgement(trademark_market_quote([9,35],'NGN',1600));
deny(fn()=>trademark_checkout(7,4,$ack));
deny(fn()=>trademark_checkout(7,3,''));
verify($created===[]&&$row===$draft,'Wrong owner or missing acknowledgement cannot create an invoice.');
$settings['trademark_price_ngn_per_class']='65000';
deny(fn()=>trademark_checkout(7,3,$ack));
verify($created===[]&&$row===$draft,'A stale reviewed fee rolls back without creating a job.');
$settings['trademark_price_ngn_per_class']='60000';
verify(trademark_checkout(7,3,$ack)===33,'Valid reviewed order creates an invoice.');
verify(count($created)===1&&$created[0]['amount']===120000.0&&$created[0]['currency']==='NGN','Account country overrides tampered saved USD preference.');
verify($row['total_amount']===120000.0&&$row['pay_currency']==='NGN','Invoice total is frozen on the submitted application.');
$settings['trademark_price_ngn_per_class']='90000';
deny(fn()=>trademark_checkout(7,3,$ack));
verify(count($created)===1&&$row['total_amount']===120000.0,'A retry cannot duplicate or reprice an issued invoice.');
$row=$draft;$actor['country']='Spain';
$ack=trademark_quote_acknowledgement(trademark_market_quote([9,35],'USD',1600));
verify(trademark_checkout(7,3,$ack)===33&&end($created)['amount']===370.0&&end($created)['currency']==='USD','International checkout uses the separate per-class fee.');
echo "PASS trademark ownership, country lock, reviewed prices, frozen invoices and duplicate prevention.\n";
