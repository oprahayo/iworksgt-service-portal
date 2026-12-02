<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_invoicing.php';
require __DIR__.'/app/bh_statements.php';
require __DIR__.'/app/bh_invoice_exports.php';
require_roles(['client']);
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
if(!method_is('GET')){http_response_code(405);exit('Method not allowed.');}
$user=current_user();
if(!bh_inv_pilot($user)||!iw_bh_schema_ready()||!bh_inv_ready()){http_response_code(404);exit('Statement not found.');}
try{
    $wid=(int)($_GET['workspace']??0);$cid=(int)($_GET['customer']??0);
    $from=$_GET['from']??null;$to=$_GET['to']??null;
    if(!is_string($from)||!is_string($to))throw new InvalidArgumentException('Choose a valid period.');
    $statement=bh_statement_get($user,$wid,$cid,$from,$to);
}catch(InvalidArgumentException $e){http_response_code(400);exit('Invalid statement period.');}
catch(Throwable $e){http_response_code(404);exit('Statement not found.');}
session_write_close();
try{
    $export=bh_inv_render_export(['snapshot_json'=>json_encode($statement,JSON_THROW_ON_ERROR)],'pdf',true);
    $name='statement-'.$statement['from'].'-to-'.$statement['to'].'.pdf';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$name.'"');
    header('Content-Length: '.strlen($export['body']));
    echo $export['body'];
}catch(Throwable $e){
    http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');
    echo 'Statement export is temporarily unavailable. Use Print / Save as PDF from the statement preview.';
}
