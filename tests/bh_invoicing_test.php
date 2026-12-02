<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/business_hub.php';
require dirname(__DIR__).'/app/bh_invoicing.php';
function expect_bh($expected,$actual):void { if($expected!==$actual) throw new RuntimeException('Expected '.var_export($expected,true).' got '.var_export($actual,true)); }
expect_bh(1075000,bh_inv_totals([['quantity_milli'=>1000,'unit_minor'=>1000000]],'exclusive',750)['total_minor']);
$incl=bh_inv_totals([['quantity_milli'=>1000,'unit_minor'=>1075000]],'inclusive',750);
expect_bh(1000000,$incl['net_minor']);expect_bh(75000,$incl['tax_minor']);expect_bh(1075000,$incl['total_minor']);
expect_bh(15002,bh_inv_totals([['quantity_milli'=>1500,'unit_minor'=>10001]],'none',0)['total_minor']);
expect_bh('2028-02-29',bh_inv_due('2028-02-24','5'));
expect_bh('2026-12-17',bh_inv_due('2026-12-02','15'));
expect_bh('2026-12-02',bh_inv_due('2026-12-02','0'));
expect_bh('2026-12-25',bh_inv_due('2026-12-02','custom','2026-12-25'));
expect_bh(['name'=>'Walk-in','phone'=>'','email'=>'','billing_address'=>''],bh_inv_customer_data(['name'=>'Walk-in']));
expect_bh('john@example.com',bh_inv_customer_data(['name'=>'John','email'=>'john@example.com'])['email']);
expect_bh('+34 600 000 000',bh_inv_customer_data(['name'=>'John','phone'=>'+34 600 000 000'])['phone']);
expect_bh(12345,bh_inv_scaled('123.45',2,1000000000));
foreach(['-1','1e4','1.999','999999999999'] as $invalid) {
    try { bh_inv_scaled($invalid,2,1000000000);throw new LogicException('Invalid decimal accepted'); } catch(InvalidArgumentException $e){}
}
try { bh_inv_due('2026-12-02','custom','2026-12-01');throw new LogicException('Invalid due date accepted'); } catch(InvalidArgumentException $e){}
echo "PASS: invoice integer totals, tax-inclusive/exclusive, dates and optional customer contacts.\n";

expect_bh('Partially paid',bh_inv_payment_state(10000,5000,'2026-12-10','2026-12-02')['status']);
expect_bh('Overdue',bh_inv_payment_state(10000,5000,'2026-12-01','2026-12-02')['status']);
expect_bh('Paid',bh_inv_payment_state(10000,10000,'2026-12-01','2026-12-02')['status']);
expect_bh('2027-02-28',bh_inv_occurrence('2027-01-31','monthly',1));
expect_bh('2027-03-31',bh_inv_occurrence('2027-01-31','monthly',2));
expect_bh('2028-02-29',bh_inv_occurrence('2024-02-29','yearly',4));
expect_bh('2026-12-09',bh_inv_occurrence('2026-12-02','weekly',1));
echo "PASS: payment status and calendar-anchored recurrence calculations.\n";

expect_bh("Storage\nEmail",bh_inv_item_detail("Storage\r\nEmail"));
try{bh_inv_item_detail(str_repeat('x',601));throw new LogicException('Long item detail accepted');}catch(InvalidArgumentException $e){}

expect_bh(30,substr_count(bh_inv_item_detail(implode("\n",array_fill(0,31,'Detail'))),"\n"));

$baseLines=[['quantity_milli'=>1000,'unit_minor'=>1000000],['quantity_milli'=>1000,'unit_minor'=>1000000]];
$discount=bh_inv_totals($baseLines,'exclusive',750,'percent',1000);
expect_bh(1935000,$discount['total_minor']);expect_bh(200000,bh_inv_discount_amount($discount['lines']));
expect_bh(100000,$discount['lines'][0]['discount_minor']);
$discount=bh_inv_totals($baseLines,'inclusive',750,'fixed',100000);
expect_bh(1900000,$discount['total_minor']);expect_bh(100000,bh_inv_discount_amount($discount['lines']));
expect_bh(25000000000000,bh_inv_ratio(25000000000000,50000000000000,50000000000000));
expect_bh(1,bh_inv_ratio(1,1,2));
try{bh_inv_totals($baseLines,'none',0,'fixed',2000001);throw new LogicException('Excess discount accepted');}catch(InvalidArgumentException $e){}
expect_bh(0,bh_inv_totals($baseLines,'exclusive',750,'percent',10000)['total_minor']);
echo "PASS: fixed and percent discounts, proportional allocation, tax rounding and overflow protection.\n";

$lineBase=['quantity_milli'=>1000,'unit_minor'=>1000000,'description'=>'Sample','detail'=>''];
$lines=[$lineBase,$lineBase+['line_tax_mode'=>'none','line_tax_bps'=>0,'line_tax_label'=>''],$lineBase+['line_tax_mode'=>'inclusive','line_tax_bps'=>1000,'line_tax_label'=>'VAT']];
$t=bh_inv_totals($lines,'exclusive',750,'percent',1000);
expect_bh(2767500,$t['total_minor']);expect_bh(2618182,$t['net_minor']);expect_bh(149318,$t['tax_minor']);
expect_bh('Item taxes',bh_inv_tax_summary_label(['lines'=>$t['lines'],'tax_mode'=>'exclusive','tax_bps'=>750]));
expect_bh('VAT 10% (included)',bh_inv_line_tax_caption($t['lines'][2]));
expect_bh('No tax',bh_inv_line_tax_caption($t['lines'][1]));
expect_bh('10.00',bh_inv_line_input($t['lines'][2])['line_tax_rate']);
expect_bh([],bh_inv_line_tax_input(['line_tax_mode'=>'inherit']));
expect_bh(['line_tax_mode'=>'exclusive','line_tax_bps'=>750,'line_tax_label'=>'VAT'],bh_inv_line_tax_input(['line_tax_mode'=>'exclusive','line_tax_rate'=>'7.50','line_tax_label'=>'VAT']));
foreach([['line_tax_mode'=>'bad','line_tax_rate'=>'0'],['line_tax_mode'=>'exclusive','line_tax_rate'=>'101'],['line_tax_mode'=>'inclusive','line_tax_rate'=>'abc']] as $invalid){
 try{bh_inv_line_tax_input($invalid);throw new LogicException('Invalid item tax accepted');}catch(InvalidArgumentException $e){}
}
echo "PASS: mixed item taxes, discount allocation, copied tax labels, and validation.\n";

$doc=bh_inv_document_settings(['invoice_title'=>'Service invoice','column_quantity'=>'Hours','footer'=>'Thank you']);
expect_bh('Service invoice',$doc['invoice_title']);expect_bh('Hours',$doc['column_quantity']);
expect_bh('ESTIMATE',$doc['estimate_title']);
expect_bh($doc,bh_inv_document_read(json_encode($doc,JSON_THROW_ON_ERROR)));
expect_bh('INVOICE',bh_inv_document_snapshot([])['invoice_title']);
try{bh_inv_document_settings(['invoice_title'=>str_repeat('a',33)]);throw new LogicException('Long title accepted');}catch(InvalidArgumentException $e){}
echo "PASS: document settings validation and legacy fallback.\n";

expect_bh(['custom_value'=>'SKU-01'],bh_inv_custom_line(['custom_value'=>' SKU-01 ']));
expect_bh([],bh_inv_custom_line([]));
expect_bh('SKU-01',bh_inv_line_input(['quantity_milli'=>1000,'unit_minor'=>100,'description'=>'Sample','custom_value'=>'SKU-01'])['custom_value']);
try{bh_inv_custom_line(['custom_value'=>str_repeat('x',41)]);throw new LogicException('Overlong reference accepted');}catch(InvalidArgumentException $e){}
echo "PASS: optional custom column item values.\n";

expect_bh(8,count(bh_inv_templates()));
foreach(array_keys(bh_inv_templates()) as $key)expect_bh($key,bh_inv_template($key));
expect_bh('professional',bh_inv_template('unknown'));
echo "PASS: eight template variants and safe fallback.\n";
