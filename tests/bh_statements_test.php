<?php
declare(strict_types=1);
require __DIR__.'/../app/bh_invoicing.php';
require __DIR__.'/../app/bh_statements.php';
function iw_bh_date($s){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);return $d&&$d->format('Y-m-d')===$s?$d:null;}
function st_check($v,$m){if(!$v)throw new RuntimeException($m);}
$events=[['kind'=>'invoice','amount_minor'=>100000,'event_date'=>'2026-01-01','invoice_id'=>1,'invoice_number'=>'INV-00001'],['kind'=>'payment','amount_minor'=>25000,'event_date'=>'2026-01-02','invoice_id'=>1,'invoice_number'=>'INV-00001'],['kind'=>'reversal','amount_minor'=>25000,'event_date'=>'2026-01-03','invoice_id'=>1,'invoice_number'=>'INV-00001']];
$s=bh_statement_summarize($events,-10000);
st_check($s['closing_minor']===90000&&$s['invoiced_minor']===100000&&$s['payments_minor']===25000&&$s['reversed_minor']===25000,'Balance equation');
st_check(bh_statement_money(-123456789)==='−₦1,234,567.89'&&bh_statement_money(0)==='₦0.00','Exact money formatting');
st_check(bh_statement_summarize([],123)['closing_minor']===123,'Empty period');
try{bh_statement_period('2026-02-31','2026-03-01');throw new LogicException('Invalid date');}catch(InvalidArgumentException $e){}
try{bh_statement_period('2024-01-01','2026-01-01');throw new LogicException('Invalid period');}catch(InvalidArgumentException $e){}
try{bh_statement_summarize(array_fill(0,1001,$events[0]),0);throw new LogicException('Row limit ignored');}catch(InvalidArgumentException $e){}
echo "PASS: statement arithmetic, credit, validation and bounds\n";
