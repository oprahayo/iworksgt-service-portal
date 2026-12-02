<?php
declare(strict_types=1);
require __DIR__.'/../app/registration_phone.php';
function phone_expect($expected,$actual):void {if($expected!==$actual)throw new RuntimeException('Unexpected phone normalization result.');}
$options=iw_registration_phone_options();
phone_expect(true,count($options)>=240);
foreach(['NG'=>'234','ES'=>'34','GB'=>'44','US'=>'1','CA'=>'1','GH'=>'233','IT'=>'39','IN'=>'91','AE'=>'971','BR'=>'55','JP'=>'81','AD'=>'376'] as $iso=>$code)phone_expect($code,$options[$iso]['code']);
phone_expect('+34612345678',iw_registration_phone_normalize('ES','612 345 678'));
phone_expect('+2348031234567',iw_registration_phone_normalize('NG','0803 123 4567'));
phone_expect('+447700900123',iw_registration_phone_normalize('GB','07700 900123'));
phone_expect('+390212345678',iw_registration_phone_normalize('IT','02 12345678'));
phone_expect('+12025550123',iw_registration_phone_normalize('US','(202) 555-0123'));
phone_expect('+12025550123',iw_registration_phone_normalize('CA','+1 202 555 0123'));
phone_expect('+34612345678',iw_registration_phone_normalize('','+34 612 345 678'));
phone_expect(null,iw_registration_phone_normalize('ES','+2348031234567'));
phone_expect(null,iw_registration_phone_normalize('ZZ','612345678'));
phone_expect(null,iw_registration_phone_normalize('ES','abc123'));
phone_expect(null,iw_registration_phone_normalize('ES','1234567890123456'));
phone_expect(null,iw_registration_phone_normalize('ES','1'));
phone_expect(null,iw_registration_phone_normalize('','08031234567'));
phone_expect(null,iw_registration_phone_normalize('','+999123456789'));
echo "PASS international registration phone code coverage and normalization.\n";
