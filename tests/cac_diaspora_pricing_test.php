<?php
declare(strict_types=1);
$settings=[];$actor=['role'=>'client','country'=>'Spain'];
function setting(string $key,string $default=''):string{global $settings;return (string)($settings[$key]??$default);}
function current_user():array{global $actor;return $actor;}
function iworks_client_country_currency(array $u):string{return $u['country']==='Nigeria'?'NGN':'USD';}
$fx=1600.0;
function fx_ngn_per_usd():float{global $fx;return $fx;}
function get_service_by_slug(string $slug):?array{return ['id'=>1,'slug'=>$slug,'price'=>60000,'currency'=>'NGN'];}
function default_currency():string{return 'NGN';}
function money(float $a,string $c):string{return $c.' '.number_format($a,2);}
function cac_virtual_address_eligible():bool{return true;}
require __DIR__.'/../app/cac_filing.php';
require __DIR__.'/../app/customer_service_policy.php';
require __DIR__.'/../app/gateway_verification.php';
function ok(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
$data=['people'=>[['role'=>'Director']],'currency'=>'NGN','share_capital'=>1000000];
$blocked=false;try{cac_filing_quote('company',$data);}catch(RuntimeException $e){$blocked=true;}
ok($blocked,'Unconfigured international prices require a quote.');
$settings=['cac_diaspora_fixed_enabled'=>'1','cac_filing_tax_percent'=>'7.5','cac_diaspora_office_usd'=>'45','cac_diaspora_privacy_usd'=>'35'];
$q=cac_filing_quote('company',$data);
$ack=cac_quote_acknowledgement($q);
ok(cac_market_partner_price('USD')===39.0&&cac_market_extra_price(50000,'USD','privacy')===35.0,'Option prices use the same tariff');
$settings['cac_diaspora_company_usd']='139';
ok(cac_quote_acknowledgement(cac_filing_quote('company',$data))!==$ack,'Changed price requires renewed review');
unset($settings['cac_diaspora_company_usd']);
ok($q['subtotal']===129.0&&$q['total']===138.68&&$q['currency']==='USD','Fixed USD price and tax');
$display=iworks_customer_product_price(['slug'=>'company-registration','price'=>60000,'currency'=>'NGN']);
ok($display['amount']===129.0&&$display['currency']==='USD','Catalogue matches checkout');
$data['people'][]=['role'=>'Director'];$data['share_capital']=2000000;$data['privacy_advisory']=true;
$q=cac_filing_quote('company',$data);ok($q['display_base']===274.0&&$q['display_extras']['privacy_advisory']===70.0&&$q['subtotal']===344.0,'Growth and extra director plus advisory');
$q=cac_filing_quote('business',['structure'=>'partnership','people'=>[['role'=>'partner'],['role'=>'partner']],'currency'=>'NGN']);ok($q['subtotal']===138.0,'Partner pricing');
$officeData=['people'=>[['role'=>'Director']],'address_mode'=>'virtual'];
$officeQuote=cac_filing_quote('company',$officeData);
ok($officeQuote['display_extras']['registered_office']===45.0,'Office is an explicit paid add-on.');
$fx=2100.0;
ok(cac_filing_quote('company',$officeData)['total']===$officeQuote['total'],'An FX change must not change USD office or filing prices.');
$settings['cac_diaspora_office_usd']='0';
$blocked=false;try{cac_filing_quote('company',$officeData);}catch(RuntimeException $e){$blocked=true;}
ok($blocked,'An unpriced overseas address option cannot be added for free.');
$actor['country']='Nigeria';$q=cac_filing_quote('company',['people'=>[['role'=>'Director']],'currency'=>'USD']);ok($q['subtotal']===60000.0&&$q['currency']==='NGN','Nigeria price locked to registered residence');
$payment=['gateway_provider'=>'stripe','reference'=>'STRIPE-TEST','pay_currency'=>'USD','amount'=>129,'invoice_id'=>1,'client_id'=>2,'job_id'=>3,'gateway_session_id'=>'cs_test_fixture'];
$verified=['id'=>'cs_test_fixture','mode'=>'payment','status'=>'complete','payment_status'=>'paid','client_reference_id'=>'STRIPE-TEST','currency'=>'usd','amount_total'=>12900,'presentment_details'=>['presentment_currency'=>'eur','presentment_amount'=>12000]];
ok(iworks_gateway_verified_matches('stripe',$payment,$verified),'Adaptive pricing verifies frozen USD amount');
$verified['amount_total']=12899;ok(!iworks_gateway_verified_matches('stripe',$payment,$verified),'Converted amount cannot bypass integration amount verification');
$root=dirname(__DIR__);ok(str_contains(file_get_contents($root.'/app/domain.php'),"['adaptive_pricing[enabled]']='true'"),'Stripe opt-in payload');
ok(cac_market_start_price(150000,'company','USD',2000000)===249.0,'Growth pathway uses fixed tariff');
ok(str_contains(file_get_contents($root.'/views/public-service-detail.php'),'cac_market_start_price('),'Public structure cards must use the same pricing helper');
ok(str_contains(file_get_contents($root.'/app/domain.php'),"['payment_method_types[0]']='card'"),'Localized checkout restricted to cards');
echo "PASS diaspora tariff, tax, catalogue, market lock and localized payment verification.\n";
