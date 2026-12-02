<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_invoicing.php';
require __DIR__.'/app/bh_invoice_exports.php';
require_roles(['client']);
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
if(!method_is('GET')){http_response_code(405);exit('Method not allowed.');}
$user=current_user();
if(!bh_inv_pilot($user)||!bh_inv_ready()){http_response_code(404);exit('Invoice not found.');}
$type=$_GET['type']??'invoice';
if(!in_array($type,['invoice','estimate'],true)){http_response_code(400);exit('Invalid document type.');}
try {
    $wid=(int)($_GET['workspace']??0);$id=(int)($_GET['id']??0);
    $issued=$type==='estimate'?bh_inv_final_estimate($user,$wid,$id):bh_inv_issued($user,$wid,$id);
}catch(Throwable $e){$issued=null;}
if(!$issued){http_response_code(404);exit('Invoice not found.');}
$format=(string)($_GET['format']??'');
if(!in_array($format,['pdf','png'],true)){http_response_code(400);exit('Invalid format.');}
session_write_close();
try {
    $export=bh_inv_render_export($issued,$format);
    $name=(string)$issued['invoice_number'];
    if(!preg_match('/^(INV|EST)-\d{5,9}$/D',$name))$name=$type;
    header('Content-Type: '.$export['mime']);
    header('Content-Disposition: attachment; filename="'.$name.'.'.$export['extension'].'"');
    header('Content-Length: '.strlen($export['body']));
    echo $export['body'];
}catch(Throwable $e){
    http_response_code(503);header('Content-Type: text/plain; charset=UTF-8');
    echo 'Invoice export is temporarily unavailable. Return to the invoice and use Print / Save as PDF or try again later.';
}
