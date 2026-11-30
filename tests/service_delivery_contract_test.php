<?php
declare(strict_types=1);
require __DIR__.'/../app/service_delivery.php';
$fixture=[];
function list_intake_forms_for_service(int $id,bool $active):array{global $fixture;return $fixture;}
function normalize_intake_schema(array $s):array{return $s;}
function intake_decode_json_array(string $s):array{return json_decode($s,true);}
function ok(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
function rejected(callable $f):void{$failed=false;try{$f();}catch(RuntimeException $e){$failed=true;}ok($failed,'Expected rejection');}
ok(iw_service_checkout_description(1,['description'=>'Website update'])==='Website update','Ordinary requirements saved');
rejected(fn()=>iw_service_checkout_description(1,['description'=>'']));
$fixture=[['intake_form_id'=>2,'is_required'=>1,'schema_json'=>json_encode(['steps'=>[['fields'=>[['key'=>'name','label'=>'Business name','type'=>'text','required'=>true]]]]])]];
$schema=iw_service_checkout_requirements(1);$key=array_key_first($schema['fields']);
rejected(fn()=>iw_service_checkout_description(1,['description'=>'Registration support']));
ok(str_contains(iw_service_checkout_description(1,['description'=>'Registration support','service_answers'=>[$key=>'Sample Ltd']]),'Business name: Sample Ltd'),'Required fields captured before invoice');
$fixture[0]['schema_json']=json_encode(['steps'=>[['fields'=>[['key'=>'file','label'=>'Document','type'=>'file','required'=>true]]]]]);
ok(iw_service_checkout_requirements(1)['manual'],'Complex forms must not silently skip documents');
rejected(fn()=>iw_service_checkout_description(1,['description'=>'Registration support']));
$job=['payment_status'=>'paid','status'=>'pending','agent_id'=>4,'managed_by_admin_id'=>null];
ok(iw_service_progress_staff(['id'=>4,'role'=>'agent'],$job),'Assigned staff allowed');
ok(!iw_service_progress_staff(['id'=>5,'role'=>'agent'],$job),'Other staff denied');
$job['payment_status']='unpaid';ok(!iw_service_progress_staff(['id'=>4,'role'=>'agent'],$job),'Unpaid processing denied');
ok(iw_service_comment_display(['comment_type'=>'system','comment'=>'[Service update: clarification] Your response is required'])['tone']==='attention','Query colour');
ok(iw_service_comment_display(['comment_type'=>'user','comment'=>'[Service update: approved] Fake'])['tone']==='neutral','Customer cannot forge milestone');
echo "PASS pre-payment validation, staff authority, and progress message rendering.\n";
