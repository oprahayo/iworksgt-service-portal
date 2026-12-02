<?php
declare(strict_types=1);
// CI ONLY: never use this fixture with production config or databases.
if(PHP_SAPI!=='cli'||getenv('BH_TEST_DB')!=='business_hub_test'||getenv('CI')!=='true')exit(2);
$root=realpath($argv[1]??'');
if(!$root||!str_ends_with($root,'/public_html/bh-acceptance-fixture')||is_file($root.'/app/config.php'))exit(2);
define('IWORKS_SCHEMA_MIGRATION',true);
require $root.'/app/bootstrap.php';
require $root.'/app/business_hub.php';
require $root.'/app/bh_invoicing.php';
if(db_one('SELECT DATABASE() AS name')['name']!=='business_hub_test')exit(2);
iw_bh_schema();bh_inv_schema();
db_execute('CREATE TABLE users (id INT NOT NULL PRIMARY KEY, email VARCHAR(254) NOT NULL, full_name VARCHAR(200) NOT NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, account_state VARCHAR(20) NOT NULL, deleted_at DATETIME NULL, country VARCHAR(80) NOT NULL, last_seen_at DATETIME NULL)');
db_execute('CREATE TABLE app_settings (setting_key VARCHAR(100) PRIMARY KEY, setting_value TEXT NOT NULL)');
$credentials=[];
foreach([9001,9002,9003] as $id){
    $hash=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
    db_execute("INSERT INTO users (id,email,full_name,password_hash,role,status,account_state,country) VALUES (:id,:email,:name,:hash,'client','active','active','Nigeria')",['id'=>$id,'email'=>"customer-$id@example.invalid",'name'=>"Synthetic customer $id",'hash'=>$hash]);
    if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
    session_id(bin2hex(random_bytes(24)));session_start();session_regenerate_id(true);
    $_SESSION=['user_id'=>$id,'auth_password_marker'=>hash('sha256',$hash),'csrf_token'=>bin2hex(random_bytes(32))];
    $credentials[(string)$id]=['session'=>session_id(),'csrf'=>$_SESSION['csrf_token']];
    session_write_close();
}
$company=iw_bh_add_company(['id'=>9001,'role'=>'client'],['name'=>'Acceptance Company','registration_number'=>'RC9001','entity_type'=>'limited_company','registered_on'=>'2024-01-01']);
$credentials['company']=$company;
$storage=iw_bh_storage(true);
file_put_contents($storage.'/invoice-pilot.json',json_encode(['enabled'=>true,'client_ids'=>[9001,9002]],JSON_THROW_ON_ERROR));chmod($storage.'/invoice-pilot.json',0600);
file_put_contents($argv[2],json_encode($credentials,JSON_THROW_ON_ERROR));chmod($argv[2],0600);
echo "PASS: isolated acceptance fixture seeded; no production users or credentials used\n";
