<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_invoicing.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
if(method_is('POST')){
    header('Content-Type: text/html; charset=UTF-8');
    $token=$_POST['token']??null;
    $result=null;
    try{
        if(is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)&&bh_inv_ready()){
            $row=bh_inv_share_resolve($token);
            if($row){
                $owner=db_one("SELECT id,role,status,account_state FROM users WHERE id=:id AND deleted_at IS NULL",['id'=>(int)$row['client_id']]);
                if($owner&&$owner['role']==='client'&&$owner['status']==='active'&&$owner['account_state']==='active'&&bh_inv_pilot($owner))
                    $result=json_decode($row['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
            }
        }
    }catch(Throwable $e){$result=null;}
    if(!$result){http_response_code(404);exit('This invoice link is invalid, expired or has been revoked. Ask the business for a new link.');}
    $snapshot=$result;$brand=$snapshot['business'];
    $paymentState=bh_inv_payment_state((int)$snapshot['total_minor'],(int)$row['paid_minor'],$snapshot['due_on'],bh_inv_today());
    $accent=preg_match('/^#[a-fA-F0-9]{6}$/D',(string)$brand['color'])?$brand['color']:'#EA580C';
    $layout=in_array($brand['template'],['professional','merchandise','minimal'],true)?$brand['template']:'professional';
    $money=static fn($n)=>'₦'.number_format((int)$n/100,2);
    require __DIR__.'/views/business-invoice-recipient.php';
    exit;
}
if(!method_is('GET')){http_response_code(405);exit('Method not allowed.');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Shared invoice</title><link rel="stylesheet" href="assets/css/bh-invoicing.css?v=2"><style>body{background:#f4f5f7;margin:0;padding:16px;font:14px system-ui,sans-serif;color:#20242b}main{max-width:760px;margin:12px auto}#bhRecipientStatus{max-width:680px;margin:24px auto;text-align:center} @media(max-width:600px){body{padding:8px}}</style></head><body><main><p id="bhRecipientStatus" role="status">Opening invoice…</p><div id="bhRecipientPaper"></div><noscript>JavaScript is required to open this private invoice link.</noscript></main><script src="assets/js/bh-invoice-recipient.js?v=1" defer></script></body></html>
