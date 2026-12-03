<?php
declare(strict_types=1);
// This test may only run against its isolated disposable database, never app/config.php.
if (PHP_SAPI!=='cli' || getenv('BH_TEST_DB')!=='business_hub_test') exit(2);
function app_config(): array {
    return ['files'=>['business_hub_private_dir'=>(string)getenv('BH_TEST_STORAGE')],'db'=>['host'=>'127.0.0.1','port'=>3306,'name'=>'business_hub_test','user'=>'bh_test','pass'=>(string)getenv('BH_TEST_PASSWORD')]];
}
function iworks_schema_mutation_allowed(): bool { return true; }
function schema_table_exists(string $table): bool {
    return db_one('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:name',['name'=>$table])!==null;
}
require dirname(__DIR__).'/app/db.php';
require dirname(__DIR__).'/app/business_hub.php';
function bh_assert(bool $ok,string $label): void { if(!$ok) throw new RuntimeException($label); }
iw_bh_schema();
iw_bh_schema();
$one=['role'=>'client','id'=>101];
$two=['role'=>'client','id'=>102];
$input=['name'=>'Example Company','registration_number'=>'RC123456','entity_type'=>'limited_company','registered_on'=>'2020-06-05'];
$id=iw_bh_add_company($one,$input);
bh_assert($id===iw_bh_add_company($one,array_replace($input,['name'=>'Changed name'])),'Duplicate submission changed identity');
bh_assert(iw_bh_company($one,$id)['name']==='Example Company','Duplicate altered company');
bh_assert(iw_bh_company($two,$id)===null,'Cross-owner company read');
$other=iw_bh_add_company($two,$input);
bh_assert($id!==$other,'Another claimant silently acquired company record');
bh_assert(count(iw_bh_list($one))===1 && count(iw_bh_list($two))===1,'Unscoped list');
db_execute("INSERT INTO bh_obligations (company_id,filing_year,due_on,state,verified_at) VALUES (:id,2025,'2026-01-15','outstanding',NOW())",['id'=>$id]);
bh_assert(count(iw_bh_obligations($one,$id))===1,'Missing filing year');
try { iw_bh_obligations($two,$id); throw new LogicException('Cross-owner year read'); } catch (RuntimeException $e) { bh_assert($e->getCode()===404,'Incorrect rejection'); }
try {
    db_execute("INSERT INTO bh_obligations (company_id,filing_year) VALUES (:id,2025)",['id'=>$id]);
    throw new LogicException('Duplicate year accepted');
} catch (PDOException $e) { bh_assert($e->getCode()==='23000','Unexpected SQL error'); }
db_execute("INSERT INTO bh_documents (company_id,uploaded_by,kind,storage_key,original_name,mime,byte_size) VALUES (:id,101,'certificate',:storage,'certificate.pdf','application/pdf',100)",['id'=>$id,'storage'=>str_repeat('a',48).'.pdf']);
$docs=iw_bh_documents($one,$id);
bh_assert(count($docs)===1,'Missing document');
try { iw_bh_resolve_document($two,(int)$docs[0]['id']); throw new LogicException('Cross-owner document read'); } catch (RuntimeException $e) { bh_assert($e->getCode()===404,'Incorrect document rejection'); }
bh_assert(count(db_all('SELECT id FROM bh_events WHERE company_id=:id',['id'=>$id]))===1,'Duplicate audit event');
echo "PASS: additive migrations, duplicate identities/years, owner isolation, document metadata isolation.\n";

require dirname(__DIR__).'/app/bh_invoicing.php';
bh_inv_schema();bh_inv_schema();
$w1=bh_inv_create_workspace($one,['company_id'=>$id]);
$w2=bh_inv_create_workspace($two,['company_id'=>$other]);
bh_assert($w1===bh_inv_create_workspace($one,['company_id'=>$id]),'Duplicate workspace');
try { bh_inv_workspace($two,$w1);throw new LogicException('Cross-owner workspace'); } catch(RuntimeException $e){bh_assert($e->getCode()===404,'Workspace rejection');}
try { bh_inv_create_workspace($two,['company_id'=>$id]);throw new LogicException('Cross-owner company'); } catch(RuntimeException $e){bh_assert($e->getCode()===404,'Company rejection');}
$c=bh_inv_add_customer($one,$w1,['name'=>'Walk-in']);
$c2=bh_inv_add_customer($two,$w2,['name'=>'Different customer']);
$i=bh_inv_add_item($one,$w1,['name'=>'Design','price'=>'10000']);
$i2=bh_inv_add_item($two,$w2,['name'=>'Other item','price'=>'25']);
bh_inv_defaults($one,$w1,['tax_mode'=>'exclusive','tax_rate'=>'7.5','term'=>'15','template'=>'professional','color'=>'#EA580C']);
$payload=['customer_id'=>$c['id'],'issue_on'=>'2026-12-02','term'=>'15','lines'=>[['item_id'=>$i['id'],'description'=>'Design','quantity'=>'1','price'=>'10000']]];
$d=bh_inv_save_draft($one,$w1,$payload);
$draft=bh_inv_draft($one,$w1,$d);
bh_assert((int)$draft['total_minor']===1075000&&$draft['due_on']==='2026-12-17','Incorrect tax or term');
bh_assert(bh_inv_draft($two,$w2,$d)===null,'Draft leakage');
$rev=bh_inv_revision($draft);
bh_assert(bh_inv_save_draft($one,$w1,$payload+['draft_id'=>$d,'revision'=>$rev])===$d,'Draft update created duplicate');
$changed=$payload;$changed['notes']='Different notes';
bh_inv_save_draft($one,$w1,$changed+['draft_id'=>$d,'revision'=>$rev]);
try{bh_inv_save_draft($one,$w1,$payload+['draft_id'=>$d,'revision'=>$rev]);throw new LogicException('Stale draft accepted');}
catch(RuntimeException $e){bh_assert($e->getCode()===409,'Expected draft conflict');}
bh_assert(bh_inv_draft($one,$w1,$d)['notes']==='Different notes','Stale write changed draft');
foreach([array_replace($payload,['customer_id'=>$c2['id']]),array_replace($payload,['lines'=>[['item_id'=>$i2['id'],'description'=>'Other','quantity'=>'1','price'=>'25']]])] as $bad){
  try{bh_inv_save_draft($one,$w1,$bad);throw new LogicException('Cross-tenant reference accepted');}catch(InvalidArgumentException $e){}
}
bh_assert(count(bh_inv_list($one,$w1,'drafts'))===1,'Unexpected draft inserted');
bh_assert(count(bh_inv_list($two,$w2,'customers'))===1,'Customer isolation');
echo "PASS: invoice workspace, catalogue and draft database isolation, tax and saved defaults.\n";

$latest=bh_inv_draft($one,$w1,$d);
$issueRev=bh_inv_issue_review($latest,bh_inv_workspace($one,$w1),$c);
try{bh_inv_issue($one,$w1,$d,$rev);throw new LogicException('Stale issue accepted');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Stale issue rejection');}
$issued=bh_inv_issue($one,$w1,$d,$issueRev);
bh_assert(bh_inv_issue($one,$w1,$d,$issueRev)===$issued,'Duplicate issue');
$record=bh_inv_issued($one,$w1,$issued);$snapshot=json_decode($record['snapshot_json'],true);
bh_assert($record['invoice_number']==='INV-00001'&&$snapshot['total_minor']===1075000,'Incorrect issue number or total');
bh_assert(bh_inv_issued($two,$w2,$issued)===null,'Cross-tenant issued document');
try{bh_inv_save_draft($one,$w1,$changed+['draft_id'=>$d,'revision'=>bh_inv_revision($latest)]);throw new LogicException('Issued draft edited');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Issued draft rejection');}
bh_inv_defaults($one,$w1,['tax_mode'=>'none','tax_rate'=>'0','term'=>'30','template'=>'minimal','color'=>'#222222']);
bh_assert(bh_inv_issued($one,$w1,$issued)['snapshot_json']===$record['snapshot_json'],'Brand changes modified issued snapshot');
$copy=bh_inv_duplicate($one,$w1,$issued);
bh_assert($copy!==$d&&(int)bh_inv_draft($one,$w1,$copy)['total_minor']===1075000,'Duplicate invoice amount or identity');
$issued2=bh_inv_issue($one,$w1,$copy,bh_inv_issue_review(bh_inv_draft($one,$w1,$copy),bh_inv_workspace($one,$w1),$c));
bh_assert(bh_inv_issued($one,$w1,$issued2)['invoice_number']==='INV-00002','Sequence skipped or reused');
echo "PASS: immutable issued invoices, numbering, duplicates and tenant isolation.\n";

$token=bh_inv_share_create($one,$w1,$issued);
bh_assert(strlen($token)===64&&bh_inv_share_resolve($token)!==null,'Share link creation');
$stored=db_one('SELECT token_hash FROM bh_inv_shares WHERE issued_id=:id',['id'=>$issued]);
bh_assert($stored['token_hash']===hash('sha256',$token)&&$stored['token_hash']!==$token,'Raw share token stored');
try{bh_inv_share_create($two,$w2,$issued);throw new LogicException('Cross-tenant share');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Share isolation');}
$replacement=bh_inv_share_create($one,$w1,$issued);
bh_assert($replacement!==$token&&bh_inv_share_resolve($token)===null&&bh_inv_share_resolve($replacement)!==null,'Share rotation');
db_execute('UPDATE bh_inv_shares SET expires_at=UTC_TIMESTAMP()-INTERVAL 1 SECOND WHERE issued_id=:id',['id'=>$issued]);
bh_assert(bh_inv_share_resolve($replacement)===null,'Expired share still active');
$replacement=bh_inv_share_create($one,$w1,$issued);
bh_inv_share_revoke($one,$w1,$issued);
bh_assert(bh_inv_share_resolve($replacement)===null,'Revoked share still active');
echo "PASS: recipient link hashing, expiry, rotation, revocation, owner isolation.\n";

$paymentInput=['payment_key'=>str_repeat('c',64),'amount'=>'5000','paid_on'=>'2026-01-01','method'=>'bank_transfer','reference'=>'test'];
$pid=bh_inv_record_payment($one,$w1,$issued,$paymentInput);
bh_assert(bh_inv_record_payment($one,$w1,$issued,$paymentInput)===$pid,'Duplicate manual payment');
bh_assert(bh_inv_payment_total($issued)===500000,'Partial payment amount');
try{bh_inv_record_payment($one,$w1,$issued,array_replace($paymentInput,['amount'=>'5001']));throw new LogicException('Reused payment request accepted');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Replay mismatch');}
try{bh_inv_record_payment($one,$w1,$issued,array_replace($paymentInput,['payment_key'=>str_repeat('d',64),'amount'=>'6000']));throw new LogicException('Overpayment accepted');}catch(InvalidArgumentException $e){}
try{bh_inv_record_payment($two,$w2,$issued,$paymentInput);throw new LogicException('Foreign payment');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Payment isolation');}
$pid2=bh_inv_record_payment($one,$w1,$issued,array_replace($paymentInput,['payment_key'=>str_repeat('e',64),'amount'=>'5750']));
bh_assert(bh_inv_payment_total($issued)===1075000,'Full payment balance');
bh_inv_reverse_payment($one,$w1,$issued,$pid2,'Mistaken entry');
bh_inv_reverse_payment($one,$w1,$issued,$pid2,'Second attempt');
bh_assert(bh_inv_payment_total($issued)===500000,'Duplicate reversal');
bh_assert(count(bh_inv_payment_rows($one,$w1,$issued))===2,'Audit row deleted');
bh_assert(bh_inv_issued($one,$w1,$issued)['snapshot_json']===$record['snapshot_json'],'Payment changed invoice document');
echo "PASS: partial/full payments, replay safety, overpayment rejection, owner isolation and reversal history.\n";

$start=bh_inv_today();
$sid=bh_inv_schedule_create($one,$w1,$issued,['start_on'=>$start,'frequency'=>'monthly']);
bh_assert(bh_inv_schedule_create($one,$w1,$issued,['start_on'=>$start,'frequency'=>'weekly'])===$sid,'Duplicate schedule');
$recurring=bh_inv_generate_occurrence($one,$w1,$sid,$start);
bh_assert($recurring!==null&&(int)bh_inv_draft($one,$w1,$recurring)['total_minor']===1075000,'Recurring draft snapshot total');
bh_assert(bh_inv_generate_occurrence($one,$w1,$sid,$start)===null,'Duplicate recurrence');
$next=bh_inv_occurrence($start,'monthly',1);
bh_inv_schedule_toggle($one,$w1,$sid,false);
bh_assert(bh_inv_generate_occurrence($one,$w1,$sid,$next)===null,'Paused schedule generated invoice');
bh_inv_schedule_toggle($one,$w1,$sid,true);
bh_assert(bh_inv_generate_occurrence($one,$w1,$sid,$next)!==null,'Resumed schedule failed');
try{bh_inv_schedule_toggle($two,$w2,$sid,false);throw new LogicException('Foreign schedule');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Schedule isolation');}
bh_assert(count(bh_inv_schedules($one,$w1))===1,'Duplicate schedule persisted');
echo "PASS: recurring draft generation, cursor dedupe, pause/resume and tenant isolation.\n";

$series=bh_inv_sales_series($one,$w1,'2026-12-02');
bh_assert(count($series)===12,'Monthly chart range');
$byMonth=array_column($series,null,'month');
bh_assert($byMonth['2026-01']['received']===500000,'Receipts must use payment date and exclude reversals');
$foreign=bh_inv_sales_series($two,$w2,'2026-12-02');
bh_assert(array_sum(array_column($foreign,'invoiced'))===0&&array_sum(array_column($foreign,'received'))===0,'Chart leaked foreign data');
echo "PASS: monthly chart tenant scope, actual recorded receipts and reversals.\n";

$extra=bh_inv_add_item($one,$w1,['name'=>'Managed hosting','price'=>'3000','kind'=>'service','detail'=>"Storage\nEmail"]);
bh_assert($extra['detail']==="Storage\nEmail",'Catalogue multiline detail');
$copyPayload=$payload;$copyPayload['lines']=[['item_id'=>$extra['id'],'description'=>$extra['name'],'detail'=>$extra['detail'],'quantity'=>'1','price'=>'3000']];
$detailDraft=bh_inv_save_draft($one,$w1,$copyPayload);
$details=json_decode(bh_inv_draft($one,$w1,$detailDraft)['lines_json'],true);
bh_inv_save_item($one,$w1,$extra['id'],['name'=>'Updated hosting','price'=>'4000','detail'=>'New details']);
bh_assert($details[0]['detail']==="Storage\nEmail"&&json_decode(bh_inv_draft($one,$w1,$detailDraft)['lines_json'],true)===$details,'Catalogue update modified saved invoice');
$edit=bh_inv_edit_customer($one,$w1,$c['id'],['name'=>'Updated client','email'=>'client@example.com']);
bh_assert($edit['email']==='client@example.com'&&bh_inv_issued($one,$w1,$issued)['snapshot_json']===$record['snapshot_json'],'Customer edit changed issued snapshot');
try{bh_inv_edit_customer($two,$w2,$c['id'],['name'=>'Not authorized']);throw new LogicException('Foreign customer edit');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Customer edit isolation');}
try{bh_inv_save_item($two,$w2,$extra['id'],['name'=>'Not authorized','price'=>'0']);throw new LogicException('Foreign item edit');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Catalogue edit isolation');}
echo "PASS: reusable item details, customer and catalogue edits, saved invoice preservation and owner isolation.\n";

$estInput=['customer_id'=>$c['id'],'issue_on'=>bh_inv_today(),'term'=>'30','lines'=>[['item_id'=>0,'description'=>'Quote service','quantity'=>'2','price'=>'1000']],'tax_mode'=>'exclusive','tax_rate'=>'7.5'];
$beforeEstimate=bh_inv_sales_series($one,$w1,bh_inv_today());
$ref=null;$estId=bh_inv_save_draft($one,$w1,$estInput,$ref,true);
$est=bh_inv_estimate($one,$w1,$estId);
bh_assert((int)$est['total_minor']===215000,'Estimate total');
bh_assert(bh_inv_estimate($two,$w2,$estId)===null,'Estimate ownership');
bh_assert(bh_inv_sales_series($one,$w1,bh_inv_today())===$beforeEstimate,'Estimate counted as sales');
$estRev=bh_inv_revision($est);$estInput['notes']='Quote updated';
bh_inv_save_draft($one,$w1,$estInput+['draft_id'=>$estId,'revision'=>$estRev],$ref,true);
try{bh_inv_convert_estimate($one,$w1,$estId,$estRev);throw new LogicException('Stale estimate converted');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Stale estimate guard');}
$converted=bh_inv_convert_estimate($one,$w1,$estId,$ref);
bh_assert((int)bh_inv_draft($one,$w1,$converted)['total_minor']===215000,'Conversion total changed');
bh_assert(bh_inv_convert_estimate($one,$w1,$estId,$ref)===$converted,'Duplicate conversion');
try{bh_inv_save_draft($one,$w1,$estInput+['draft_id'=>$estId,'revision'=>$ref],$ignored,true);throw new LogicException('Converted estimate editable');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Converted estimate locked');}
echo "PASS: estimate totals, isolation, revision checks, one-time conversion and sales exclusion.\n";

$quoteInput=$estInput;$quoteInput['notes']='Final quotation';
$quoteId=bh_inv_save_draft($one,$w1,$quoteInput,$ignored,true);
$q=bh_inv_estimate($one,$w1,$quoteId);$qc=bh_inv_customer_data($edit);
$qrev=bh_inv_issue_review($q,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1));
$finalId=bh_inv_issue($one,$w1,$quoteId,$qrev,true);
bh_assert(bh_inv_issue($one,$w1,$quoteId,$qrev,true)===$finalId,'Duplicate final estimate');
$finalQuote=bh_inv_final_estimate($one,$w1,$finalId);
$qs=json_decode($finalQuote['snapshot_json'],true);
bh_assert($finalQuote['invoice_number']==='EST-00001'&&$qs['document_type']==='estimate'&&$qs['total_minor']===215000,'Final quote snapshot');
bh_assert(bh_inv_final_estimate($two,$w2,$finalId)===null,'Foreign quote');
try{bh_inv_save_draft($one,$w1,$quoteInput+['draft_id'=>$quoteId,'revision'=>bh_inv_revision($q)],$ignored,true);throw new LogicException('Final quote edited');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Final quote immutable');}
$qd=bh_inv_convert_estimate($one,$w1,$quoteId,bh_inv_revision($q));
bh_assert((int)bh_inv_draft($one,$w1,$qd)['total_minor']===215000,'Final quote conversion');
bh_assert(bh_inv_final_estimate($one,$w1,$finalId)['snapshot_json']===$finalQuote['snapshot_json'],'Conversion changed final quote');
bh_assert(bh_inv_sales_series($one,$w1,bh_inv_today())===$beforeEstimate,'Quote counted as sales');
echo "PASS: final estimate numbering, immutable snapshot, tenant isolation and conversion.\n";

$discountInput=$estInput+['discount_mode'=>'percent','discount_value'=>'10'];
$discountId=bh_inv_save_draft($one,$w1,$discountInput,$ignored,true);
$discountDraft=bh_inv_estimate($one,$w1,$discountId);
bh_assert((int)$discountDraft['total_minor']===193500,'Discounted estimate');
$discountRev=bh_inv_issue_review($discountDraft,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1));
$discountFinal=bh_inv_issue($one,$w1,$discountId,$discountRev,true);
$discountInvoice=bh_inv_convert_estimate($one,$w1,$discountId,bh_inv_revision($discountDraft));
$discountSaved=bh_inv_draft($one,$w1,$discountInvoice);
bh_assert((int)$discountSaved['total_minor']===193500,'Conversion lost discount');
$discountIssued=bh_inv_issue($one,$w1,$discountInvoice,bh_inv_issue_review($discountSaved,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1)));
$discountDuplicate=bh_inv_duplicate($one,$w1,$discountIssued);
bh_assert((int)bh_inv_draft($one,$w1,$discountDuplicate)['total_minor']===193500,'Duplication lost discount');
$discountSchedule=bh_inv_schedule_create($one,$w1,$discountIssued,['start_on'=>bh_inv_today(),'frequency'=>'monthly']);
$discountRecurring=bh_inv_generate_occurrence($one,$w1,$discountSchedule,bh_inv_today());
bh_assert((int)bh_inv_draft($one,$w1,$discountRecurring)['total_minor']===193500,'Recurring draft lost discount');
echo "PASS: discount preservation through finalization, conversion, duplication and recurring drafts.\n";

$taxProfile=bh_inv_tax_profile_save($one,$w1,0,['name'=>'Sample VAT','abbreviation'=>'VAT','mode'=>'exclusive','rate'=>'7.50']);
bh_assert($taxProfile['rate_bps']===750,'Profile tax basis points');
bh_assert(count(bh_inv_tax_profiles($one,$w1))===1&&count(bh_inv_tax_profiles($two,$w2))===0,'Profile isolation');
try{bh_inv_tax_profile_save($two,$w2,$taxProfile['id'],['name'=>'Foreign','mode'=>'inclusive','rate'=>'1']);throw new LogicException('Foreign tax profile edited');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Tax profile owner guard');}
try{bh_inv_tax_profile_save($one,$w1,0,['name'=>'Sample VAT','mode'=>'exclusive','rate'=>'7.5']);throw new LogicException('Duplicate profile accepted');}catch(InvalidArgumentException $e){}
bh_inv_tax_profile_save($one,$w1,$taxProfile['id'],['name'=>'Sample VAT','mode'=>'inclusive','rate'=>'8']);
bh_assert((int)bh_inv_tax_profiles($one,$w1)[0]['rate_bps']===800,'Profile update');
bh_assert((int)bh_inv_draft($one,$w1,$discountInvoice)['total_minor']===193500,'Tax profile changed saved document');
bh_inv_tax_profile_archive($one,$w1,$taxProfile['id']);
bh_assert(bh_inv_tax_profiles($one,$w1)===[],'Archived profile still selectable');
echo "PASS: workspace tax profiles, unique names, editing, archival and saved rates preserved.\n";

$mixedInput=$estInput;
$mixedInput['lines']=[
 ['item_id'=>0,'description'=>'Taxable service','quantity'=>'1','price'=>'1000'],
 ['item_id'=>0,'description'=>'No tax product','quantity'=>'1','price'=>'1000','line_tax_mode'=>'none'],
 ['item_id'=>0,'description'=>'Inclusive item','quantity'=>'1','price'=>'1100','line_tax_mode'=>'inclusive','line_tax_rate'=>'10','line_tax_label'=>'Sample VAT']
];
$mixedId=bh_inv_save_draft($one,$w1,$mixedInput,$ignored,true);
$mixed=bh_inv_estimate($one,$w1,$mixedId);
bh_assert((int)$mixed['total_minor']===317500&&(int)$mixed['tax_minor']===17500,'Mixed estimate totals');
$mixedFinal=bh_inv_issue($one,$w1,$mixedId,bh_inv_issue_review($mixed,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1)),true);
$mixedInvoice=bh_inv_convert_estimate($one,$w1,$mixedId,bh_inv_revision($mixed));
$mixedSaved=bh_inv_draft($one,$w1,$mixedInvoice);
bh_assert((int)$mixedSaved['total_minor']===317500,'Mixed tax conversion');
$mixedIssued=bh_inv_issue($one,$w1,$mixedInvoice,bh_inv_issue_review($mixedSaved,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1)));
$mixedSnapshot=json_decode(bh_inv_issued($one,$w1,$mixedIssued)['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
bh_assert($mixedSnapshot['lines'][2]['line_tax_bps']===1000&&$mixedSnapshot['lines'][2]['line_tax_label']==='Sample VAT','Mixed tax snapshot');
$mixedDuplicate=bh_inv_duplicate($one,$w1,$mixedIssued);
bh_assert((int)bh_inv_draft($one,$w1,$mixedDuplicate)['total_minor']===317500,'Mixed tax duplication');
$mixedSchedule=bh_inv_schedule_create($one,$w1,$mixedIssued,['start_on'=>bh_inv_today(),'frequency'=>'monthly']);
$mixedRecurring=bh_inv_generate_occurrence($one,$w1,$mixedSchedule,bh_inv_today());
bh_assert((int)bh_inv_draft($one,$w1,$mixedRecurring)['total_minor']===317500,'Mixed tax recurrence');
echo "PASS: mixed item tax in estimates, issued snapshots, conversion, duplication and recurring drafts.\n";

$docDefaults=['tax_mode'=>'none','tax_rate'=>'0','term'=>'15','template'=>'professional','color'=>'#EA580C','document_settings'=>['invoice_title'=>'Service invoice','column_quantity'=>'Hours','custom_column'=>'SKU','default_notes'=>'Thank you','footer'=>'Example footer']];
bh_inv_defaults($one,$w1,$docDefaults);
$docInput=$mixedInput;$docInput['lines'][0]['custom_value']='SKU-01';unset($docInput['notes']);$docId=bh_inv_save_draft($one,$w1,$docInput);
$docDraft=bh_inv_draft($one,$w1,$docId);$docSettings=bh_inv_document_read($docDraft['document_settings_json']);
bh_assert($docSettings['invoice_title']==='Service invoice'&&$docDraft['notes']==='Thank you','New document defaults');
$docDefaults['document_settings']['invoice_title']='New title';bh_inv_defaults($one,$w1,$docDefaults);
bh_assert(bh_inv_document_read(bh_inv_draft($one,$w1,$docId)['document_settings_json'])['invoice_title']==='Service invoice','Defaults changed existing draft');
$docIssued=bh_inv_issue($one,$w1,$docId,bh_inv_issue_review($docDraft,bh_inv_workspace($one,$w1),$qc,bh_inv_logo($w1)));
$docSnapshot=json_decode(bh_inv_issued($one,$w1,$docIssued)['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
bh_assert($docSnapshot['document_settings']['column_quantity']==='Hours'&&$docSnapshot['document_settings']['custom_column']==='SKU'&&$docSnapshot['lines'][0]['custom_value']==='SKU-01','Snapshot lost custom labels or values');
$docCopy=bh_inv_duplicate($one,$w1,$docIssued);
bh_assert(bh_inv_document_read(bh_inv_draft($one,$w1,$docCopy)['document_settings_json'])['invoice_title']==='Service invoice','Duplicate lost title');
bh_assert(bh_inv_document_read(bh_inv_workspace($two,$w2)['document_settings_json'])['invoice_title']==='INVOICE','Workspace settings leaked');
echo "PASS: document defaults, existing draft isolation, snapshots and duplication.\n";
bh_assert(json_decode(bh_inv_draft($one,$w1,$docCopy)['lines_json'],true)[0]['custom_value']==='SKU-01','Duplicate lost custom column value');

require dirname(__DIR__).'/app/bh_statements.php';
$sc=bh_inv_add_customer($one,$w1,['name'=>'Statement customer']);
$sd=bh_inv_today();$sy=bh_inv_date($sd)->modify('-1 day')->format('Y-m-d');
$sp=['customer_id'=>$sc['id'],'issue_on'=>$sy,'term'=>'15','tax_mode'=>'none','tax_rate'=>'0','lines'=>[['item_id'=>0,'description'=>'Statement service','quantity'=>'1','price'=>'1000']]];
$si=bh_inv_save_draft($one,$w1,$sp);$sr=bh_inv_draft($one,$w1,$si);
$sf=bh_inv_issue($one,$w1,$si,bh_inv_issue_review($sr,bh_inv_workspace($one,$w1),bh_inv_customer_data($sc),bh_inv_logo($w1)));
$payment=['payment_key'=>str_repeat('a',64),'amount'=>'200','paid_on'=>$sy,'method'=>'cash','reference'=>'Statement prior payment'];
$stp=bh_inv_record_payment($one,$w1,$sf,$payment);
$stp2=bh_inv_record_payment($one,$w1,$sf,array_replace($payment,['payment_key'=>str_repeat('b',64),'amount'=>'100','paid_on'=>$sd]));
bh_inv_reverse_payment($one,$w1,$sf,$stp,'Incorrect prior payment');
bh_inv_save_draft($one,$w1,array_replace($sp,['issue_on'=>$sd]));
$statement=bh_statement_get($one,$w1,(int)$sc['id'],$sd,$sd);
bh_assert($statement['opening_minor']===80000&&$statement['invoiced_minor']===0&&$statement['payments_minor']===10000&&$statement['reversed_minor']===20000&&$statement['closing_minor']===90000,'Statement opening, reversals, draft exclusion');
bh_assert(array_column($statement['rows'],'kind')===['payment','reversal'],'Statement order');
$previous=bh_statement_get($one,$w1,(int)$sc['id'],$sy,$sy);
bh_assert($previous['opening_minor']===0&&$previous['closing_minor']===80000,'Historical reversal date');
try{bh_statement_get($two,$w1,(int)$sc['id'],$sd,$sd);throw new LogicException('Foreign workspace statement');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Workspace isolation');}
try{bh_statement_get($one,$w1,(int)$c2['id'],$sd,$sd);throw new LogicException('Foreign customer statement');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Customer isolation');}
echo "PASS: customer statement opening, payment reversal history, draft exclusion and workspace isolation.\n";

$originalStatementInvoice=bh_inv_issued($one,$w1,$sf)['snapshot_json'];
foreach(['executive','studio','classic'] as $template){
 bh_inv_defaults($one,$w1,['tax_mode'=>'none','tax_rate'=>'0','term'=>'15','template'=>$template,'color'=>'#126688']);
 $ti=bh_inv_save_draft($one,$w1,$sp);$tr=bh_inv_draft($one,$w1,$ti);
 $tf=bh_inv_issue($one,$w1,$ti,bh_inv_issue_review($tr,bh_inv_workspace($one,$w1),bh_inv_customer_data($sc),bh_inv_logo($w1)));
 $ts=json_decode(bh_inv_issued($one,$w1,$tf)['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
 bh_assert($ts['business']['template']===$template&&$ts['total_minor']===100000,'New template persisted or total changed');
}
bh_assert(bh_inv_issued($one,$w1,$sf)['snapshot_json']===$originalStatementInvoice,'New default changed issued invoice');
echo "PASS: new template defaults persist without changing earlier issued snapshots.\n";

require dirname(__DIR__).'/app/bh_verification.php';
db_execute('CREATE TABLE IF NOT EXISTS users (id INT NOT NULL PRIMARY KEY, full_name VARCHAR(200) NOT NULL, email VARCHAR(254) NOT NULL)');
db_execute("INSERT INTO users (id,full_name,email) VALUES (101,'Example client','client@example.invalid'),(102,'Another client','other@example.invalid')");
db_execute('CREATE TABLE bh_test_notices (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,message TEXT,target_url VARCHAR(200))');
function notify_roles(array $roles,string $title,string $message,string $targetUrl=''):void {
    bh_assert($roles===['admin'],'Unexpected verification notification recipients');
    create_notification(1001,$title,$message,$targetUrl);
}
$admin=['role'=>'admin','id'=>1001];
$staff=['role'=>'agent','id'=>1002];
$reviewId=iw_bh_add_company($one,array_replace($input,['registration_number'=>'RC987654']));
try{iw_bh_submit_review($one,$reviewId);throw new LogicException('Submission without evidence');}catch(InvalidArgumentException $e){}
try{iw_bh_submit_review($two,$reviewId);throw new LogicException('Foreign submission');}catch(RuntimeException $e){bh_assert($e->getCode()===404,'Owner guard');}
try{iw_bh_review_queue($staff,'all','');throw new LogicException('Staff queue exposure');}catch(RuntimeException $e){bh_assert($e->getCode()===403,'Admin guard');}
db_execute("INSERT INTO bh_documents (company_id,uploaded_by,kind,storage_key,original_name,mime,byte_size) VALUES (:id,101,'certificate',:storage,'certificate.pdf','application/pdf',100)",['id'=>$reviewId,'storage'=>str_repeat('b',48).'.pdf']);
iw_bh_submit_review($one,$reviewId);iw_bh_submit_review($one,$reviewId);
$detail=iw_bh_review_detail($admin,$reviewId);
bh_assert(count($detail['history'])===1,'Duplicate submission history');
bh_assert(in_array($reviewId,array_map('intval',array_column(iw_bh_review_queue($admin,'review','RC987654'),'id')),true),'Queue missing submission');
try{iw_bh_review_decide($one,$reviewId,'verified','Checked',$detail['revision'],true);throw new LogicException('Customer self approval');}catch(RuntimeException $e){bh_assert($e->getCode()===403,'Admin decision guard');}
try{iw_bh_review_decide($admin,$reviewId,'verified','Checked',$detail['revision'],false);throw new LogicException('Approval without confirmation');}catch(InvalidArgumentException $e){}
iw_bh_review_decide($admin,$reviewId,'needs_information','Please provide authority evidence.',$detail['revision'],false);
iw_bh_submit_review($one,$reviewId);
$detail=iw_bh_review_detail($admin,$reviewId);
db_execute("INSERT INTO bh_documents (company_id,uploaded_by,kind,storage_key,original_name,mime,byte_size) VALUES (:id,101,'other',:storage,'authority.pdf','application/pdf',100)",['id'=>$reviewId,'storage'=>str_repeat('c',48).'.pdf']);
try{iw_bh_review_decide($admin,$reviewId,'verified','Checked',$detail['revision'],true);throw new LogicException('Stale evidence accepted');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Stale review guard');}
$detail=iw_bh_review_detail($admin,$reviewId);
iw_bh_review_decide($admin,$reviewId,'verified','',$detail['revision'],true);
$verified=iw_bh_company($one,$reviewId);
bh_assert($verified['review_state']==='verified'&&(int)$verified['verified_by']===1001&&$verified['verified_at']!==null,'Approval metadata');
bh_assert(iw_bh_portfolio_state($verified,[],bh_inv_today())==='unverified','Identity approval must not certify compliance');
bh_assert(count(iw_bh_review_detail($admin,$reviewId)['history'])===4,'Audit history');
$verificationNotices=db_all('SELECT * FROM bh_test_notices ORDER BY id');
bh_assert(count($verificationNotices)===4,'Duplicate or missing verification notices');
bh_assert(array_map('intval',array_column($verificationNotices,'user_id'))===[1001,101,1001,101],'Verification recipient isolation');
bh_assert($verificationNotices[0]['target_url']==='admin-business-hub.php?id='.$reviewId&&$verificationNotices[3]['target_url']==='business-hub.php?id='.$reviewId,'Incorrect verification links');
bh_assert(iw_bh_review_detail($admin,$reviewId)['history'][0]['detail']==='Registration and authority evidence checked.','Automatic approval audit missing');
db_execute('DELETE FROM bh_test_notices');
echo "PASS: comment-free approval, notification recipients, duplicate prevention, automatic audit and existing verification guards.\n";

require dirname(__DIR__).'/app/bh_compliance.php';
// Isolated notification adapter: verify correct recipient and transaction,
 // without triggering configured email or push delivery.

function create_notification(int $userId,string $title,string $message,string $targetUrl=''):void {
    if(!db()->inTransaction())throw new LogicException('Notification outside transaction');
    db_execute('INSERT INTO bh_test_notices (user_id,message,target_url) VALUES (:id,:msg,:url)',['id'=>$userId,'msg'=>$message,'url'=>$targetUrl]);
}
$private=sys_get_temp_dir().'/bh-compliance-'.bin2hex(random_bytes(12));
mkdir($private,0700);putenv('BH_TEST_STORAGE='.$private);
$key=str_repeat('d',48).'.pdf';file_put_contents($private.'/'.$key,"%PDF-1.4\nSynthetic test fixture\n");chmod($private.'/'.$key,0600);
register_shutdown_function(static function()use($private,$key){@unlink($private.'/'.$key);@rmdir($private);});
db_execute("INSERT INTO bh_documents (company_id,uploaded_by,kind,storage_key,original_name,mime,byte_size) VALUES (:id,101,'annual_return',:storage,'filing.pdf','application/pdf',32)",['id'=>$reviewId,'storage'=>$key]);
$evidenceId=db_last_id();
$rev=static fn()=>iw_bh_compliance_revision(iw_bh_company($one,$reviewId));
$filing=['filing_year'=>'2025','state'=>'outstanding','due_on'=>'2026-01-15','source'=>'Reviewed registry record','confirmed'=>'1','revision'=>$rev()];
try{iw_bh_compliance_save($one,$reviewId,$filing);throw new LogicException('Client changed filing');}catch(RuntimeException $e){bh_assert($e->getCode()===403,'Admin guard');}
try{iw_bh_compliance_save($admin,$reviewId,array_replace($filing,['due_on'=>'']));throw new LogicException('Unconfirmed deadline');}catch(InvalidArgumentException $e){}
iw_bh_compliance_save($admin,$reviewId,$filing);
try{iw_bh_compliance_save($admin,$reviewId,$filing);throw new LogicException('Stale update');}catch(RuntimeException $e){bh_assert($e->getCode()===409,'Stale filing guard');}
$rows=iw_bh_obligations($one,$reviewId);
bh_assert(count($rows)===1&&iw_bh_obligation_state($rows[0],'2026-12-03')==='overdue','Confirmed outstanding state');
$pay=array_replace($filing,['state'=>'filed','filed_on'=>'2026-11-30','evidence_id'=>$evidenceId,'revision'=>$rev()]);
try{iw_bh_compliance_save($admin,$reviewId,array_replace($pay,['evidence_id'=>0]));throw new LogicException('Filed without evidence');}catch(InvalidArgumentException $e){}
iw_bh_compliance_save($admin,$reviewId,$pay);
bh_assert((int)db_one('SELECT obligation_id FROM bh_documents WHERE id=:id',['id'=>$evidenceId])['obligation_id']===(int)$rows[0]['id'],'Evidence not linked');
try{iw_bh_compliance_save($admin,$reviewId,array_replace($pay,['filing_year'=>'2024','revision'=>$rev()]));throw new LogicException('Reused evidence');}catch(InvalidArgumentException $e){}
iw_bh_compliance_confirm_history($admin,$reviewId,$rev(),true);
bh_assert(iw_bh_portfolio_state(iw_bh_company($one,$reviewId),iw_bh_obligations($one,$reviewId),'2026-12-03')==='up_to_date','History confirmation');
iw_bh_compliance_confirm_history($admin,$reviewId,$rev(),true);
iw_bh_compliance_save($admin,$reviewId,array_replace($filing,['filing_year'=>'2026','state'=>'unknown','due_on'=>'','revision'=>$rev()]));
bh_assert(iw_bh_company($one,$reviewId)['history_verified_at']===null,'Changed history not invalidated');
try{iw_bh_compliance_confirm_history($admin,$reviewId,$rev(),true);throw new LogicException('Unconfirmed year accepted');}catch(InvalidArgumentException $e){}
$notices=db_all('SELECT * FROM bh_test_notices');
bh_assert(count($notices)===4,'Duplicate or missing notices');
foreach($notices as $notice)bh_assert((int)$notice['user_id']===101&&$notice['target_url']==='business-hub.php?id='.$reviewId,'Incorrect notice recipient');
echo "PASS: compliance records, evidence ownership, history confirmation, stale edits and notification transaction.\n";

require dirname(__DIR__).'/app/bh_deadline_reminders.php';
db_execute("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'client', ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active', ADD COLUMN account_state VARCHAR(20) NOT NULL DEFAULT 'active', ADD COLUMN deleted_at DATETIME NULL");
db_execute('DELETE FROM bh_test_notices');
$reminderToday='2031-01-01';
$setReminder=static function(int $company,int $year,string $due,string $state='outstanding',bool $verified=true):void {
    db_execute('INSERT INTO bh_obligations (company_id,filing_year,due_on,state,verified_by,verified_at,deadline_source) VALUES (:id,:year,:due,:state,:actor,:at,:source) ON DUPLICATE KEY UPDATE due_on=VALUES(due_on),state=VALUES(state),verified_by=VALUES(verified_by),verified_at=VALUES(verified_at),deadline_source=VALUES(deadline_source)', ['id'=>$company,'year'=>$year,'due'=>$due,'state'=>$state,'actor'=>$verified?1001:null,'at'=>$verified?'2030-12-01 00:00:00':null,'source'=>'Synthetic test evidence']);
};
$setReminder($reviewId,2025,'2031-03-02'); // exactly 60 days
$setReminder($reviewId,2026,'2031-03-03'); // 61 days
$setReminder($reviewId,2027,'2031-01-01','filed');
$setReminder($reviewId,2028,'2031-01-02','outstanding',false);
$setReminder($reviewId,2029,'2030-12-31');
$setReminder($reviewId,2030,'2031-01-05','processing');
bh_assert(iw_bh_reminders_run($reminderToday,false)['eligible']===1,'60 day boundary or eligibility');
bh_assert(count(db_all('SELECT * FROM bh_test_notices'))===0,'Dry-run sent notices');
db_execute("UPDATE users SET account_state='restricted' WHERE id=101");
bh_assert(iw_bh_reminders_run($reminderToday,true)['sent']===0,'Restricted account received reminder');
db_execute("UPDATE users SET account_state='active' WHERE id=101");
bh_assert(iw_bh_reminders_run($reminderToday,true)['sent']===1,'Reminder not sent');
bh_assert(iw_bh_reminders_run($reminderToday,true)['sent']===0,'Duplicate reminder');
$notices=db_all('SELECT * FROM bh_test_notices');
bh_assert(count($notices)===1&&(int)$notices[0]['user_id']===101&&$notices[0]['target_url']==='business-hub.php?id='.$reviewId,'Reminder recipient/link');
$setReminder($reviewId,2025,'2031-03-01');
bh_assert(iw_bh_reminders_run($reminderToday,true)['sent']===1,'Changed confirmed deadline not recognized');
echo "PASS: confirmed deadline reminders, boundary, no duplicates, inactive-account restriction and dry-run.\n";
