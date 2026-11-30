<?php
declare(strict_types=1);
require __DIR__.'/../app/business_launch.php';
function check_launch(bool $ok,string $m):void{if(!$ok)throw new RuntimeException($m);}
$p=iw_business_launch_plans();check_launch($p['starter']['NGN']===49000&&$p['professional']['USD']===599&&$p['global']['USD']===899,'Independent launch prices.');
$in=['launch_plan'=>'professional','launch_residence'=>'abroad','launch_ownership'=>'nigerian','full_name'=>'Test Founder','email'=>'founder@example.invalid','phone'=>'','launch_activity'=>'Consulting','price'=>'1'];
$r=iw_business_launch_request($in);check_launch(str_contains($r['message'],'USD 599')&&$r['page_slug']==='business-launch','Server-owned pricing and inbox source.');
$r=iw_business_launch_request(array_replace($in,['launch_ownership'=>'foreign','launch_plan'=>'starter']));check_launch(str_contains($r['message'],'Business Starter')&&str_contains($r['message'],'SPECIALIST ASSESSMENT REQUIRED')&&str_contains($r['message'],'bespoke quotation')&&!str_contains($r['message'],'Published professional fee:'),'Foreign owners require specialist quote.');
foreach([['launch_plan'=>'invalid'],['launch_residence'=>'XX'],['email'=>'bad'],['launch_activity'=>'']] as $bad){try{iw_business_launch_request(array_replace($in,$bad));throw new LogicException('Invalid request was accepted');}catch(InvalidArgumentException $e){}}
$router=file_get_contents(__DIR__.'/../index.php');check_launch(str_contains($router,'$lead=iw_business_launch_request($_POST)')&&str_contains($router,'save_website_lead($lead)'),'Request persists in existing inbox.');
echo "business_launch_test passed\n";
