<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Forbidden'); }
if (($argv[1] ?? '') !== '--apply' || count($argv) !== 2) {
    fwrite(STDERR,"Usage after database backup: php scripts/migrate_business_hub.php --apply\n");
    exit(2);
}
define('IWORKS_SCHEMA_MIGRATION', true);
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/business_hub.php';
if (!is_configured()) { fwrite(STDERR,"Portal is not configured.\n"); exit(1); }
try { iw_bh_schema(); echo "PASS: Business Hub additive schema ready.\n"; }
catch (Throwable $e) { fwrite(STDERR,"Business Hub migration failed. Inspect private database logs.\n"); exit(1); }
