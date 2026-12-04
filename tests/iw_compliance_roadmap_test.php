<?php
declare(strict_types=1);
require __DIR__.'/../app/iw_compliance_roadmap.php';
function iw_bh_require_client(array $u):int {if(($u['role']??'')!=='client')throw new RuntimeException('Denied');return $u['id'];}
function iw_bh_company(array $u,int $id):?array {return iw_bh_require_client($u)===7&&$id===17?['name'=>'Example Company','registration_number'=>'RC123','jurisdiction'=>'NG']:null;}
function db_one($sql,$p){if($p['client']!==7||$p['subject']!=='Compliance assessment #17 / exporter')throw new RuntimeException('Unscoped query');return $GLOBALS['existing']??null;}
function create_support_ticket($id,$subject,$message,$priority,$category,$attachment){if($id!==7||!str_contains($message,'RC123')||!str_contains($message,'NEPC'))throw new RuntimeException('Incorrect request');$GLOBALS['calls']++;return 42;}
function check($b){if(!$b)throw new RuntimeException('Assertion failed');}
function rejected($fn){try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Invalid request accepted');}
check(isset(iw_roadmap_rows('export')['exporter'])&&!isset(iw_roadmap_rows('export')['food']));
check(isset(iw_roadmap_rows('food')['food'])&&!isset(iw_roadmap_rows('food')['exporter']));
check(iw_roadmap_rows('invalid')===[]&&iw_roadmap_rows([])===[]);
$user=['id'=>7,'role'=>'client'];$GLOBALS['calls']=0;
rejected(fn()=>iw_roadmap_request($user,99,'export','exporter'));
rejected(fn()=>iw_roadmap_request($user,17,'food','exporter'));
rejected(fn()=>iw_roadmap_request($user,17,'trade','scuml'));
check(iw_roadmap_request($user,17,'export','exporter')===42&&$GLOBALS['calls']===1);
$GLOBALS['existing']=['id'=>42];check(iw_roadmap_request($user,17,'export','exporter')===42&&$GLOBALS['calls']===1);
echo "PASS: sector screening, company authorization, self-service rules, support requests and active-ticket reuse\n";
