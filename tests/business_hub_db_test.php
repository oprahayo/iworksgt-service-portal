<?php
declare(strict_types=1);
// This test may only run against its isolated disposable database, never app/config.php.
if (PHP_SAPI!=='cli' || getenv('BH_TEST_DB')!=='business_hub_test') exit(2);
function app_config(): array {
    return ['db'=>['host'=>'127.0.0.1','port'=>3306,'name'=>'business_hub_test','user'=>'bh_test','pass'=>(string)getenv('BH_TEST_PASSWORD')]];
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
