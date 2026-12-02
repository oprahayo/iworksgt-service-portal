<?php
declare(strict_types=1);
// Run on CI with the real PHP export service and the actual Python renderers.
// Private temp storage outside public_html; no application database or user records.
require $argv[1].'/app/bh_invoice_exports.php';
require __DIR__.'/../scripts/repair_bh_activation.php';
function iw_bh_storage(bool $create=false):string{return (string)getenv('BH_RENDER_TEST_PRIVATE');}
function bh_inv_today():string{return '2026-12-02';}
bh_activation_render_smoke();
echo "PASS: activation rendering smoke test complete\n";
