<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(403); exit('Forbidden'); }
if(($argv[1]??'')!=='--apply'||count($argv)!==2) { fwrite(STDERR,"Usage after database backup: php scripts/migrate_bh_invoicing.php --apply\n");exit(2); }
define('IWORKS_SCHEMA_MIGRATION',true);
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/business_hub.php';
require dirname(__DIR__).'/app/bh_invoicing.php';
try {
    if(!is_configured()||!iw_bh_schema_ready()) throw new RuntimeException('Business Hub foundation required.');
    bh_inv_schema();
    if(!bh_inv_ready()) throw new RuntimeException('Schema incomplete.');
    echo "PASS: invoicing pilot schema ready.\n";
} catch(Throwable $e) { fwrite(STDERR,"BLOCK: invoicing schema initialization (".get_class($e).").\n");exit(1); }
