<?php
declare(strict_types=1);
// Only the isolated disposable database. Never load app/config.php.
if(PHP_SAPI!=='cli'||getenv('BH_TEST_DB')!=='business_hub_test')exit(2);
function app_config():array{return ['db'=>['host'=>'127.0.0.1','port'=>3306,'name'=>'business_hub_test','user'=>'bh_test','pass'=>(string)getenv('BH_TEST_PASSWORD')]];}
require __DIR__.'/../app/db.php';
require __DIR__.'/../scripts/repair_bh_activation.php';
db_execute('CREATE TEMPORARY TABLE users (id INT NOT NULL, email VARCHAR(254) NOT NULL, role VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, account_state VARCHAR(20) NOT NULL, deleted_at DATETIME NULL)');
db_execute("INSERT INTO users VALUES (1,'active@example.invalid','client','active','active',NULL),(2,'admin@example.invalid','admin','active','active',NULL),(3,'inactive@example.invalid','client','inactive','active',NULL),(4,'restricted@example.invalid','client','active','restricted',NULL),(5,'deleted@example.invalid','client','active','active','2026-01-01'),(6,'duplicate@example.invalid','client','active','active',NULL),(7,'duplicate@example.invalid','client','active','active',NULL)");
if((int)bh_activation_customer(' ACTIVE@EXAMPLE.INVALID ')['id']!==1)throw new RuntimeException('Canonical lookup failed');
foreach(['missing'=>'Customer email not found.','admin'=>'This account is not a customer.','inactive'=>'Customer account is inactive or restricted. Verify it through normal account administration.','restricted'=>'Customer account is inactive or restricted. Verify it through normal account administration.','deleted'=>'Customer account is deleted.','duplicate'=>'Multiple matching accounts; resolve the duplicate first.'] as $name=>$expected){
    try{bh_activation_customer($name.'@example.invalid');throw new LogicException('Unauthorized account accepted');}
    catch(RuntimeException $e){if($e->getMessage()!==$expected)throw $e;}
}
try{db_one('SELECT nonexistent_column FROM users');throw new LogicException('Expected PDO error');}
catch(PDOException $e){$detail=bh_activation_db_error($e);if(!str_contains((string)$detail,'42S22 / MySQL 1054')||str_contains((string)$detail,'nonexistent_column'))throw new RuntimeException('Unsafe or missing SQL diagnostic');}
echo "PASS: real MySQL lookup, normalization, missing/duplicate/deleted/restricted/admin account rejection and sanitized SQL diagnostics\n";
