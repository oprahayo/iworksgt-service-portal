<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_invoicing.php';
require_roles(['client']);
header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow');header('Referrer-Policy: no-referrer');
if(!method_is('GET')){http_response_code(405);exit('Method not allowed.');}
$user=current_user();
if(!bh_inv_pilot($user)||!bh_inv_ready()){http_response_code(404);exit('Receipt not found.');}
$wid=(int)($_GET['workspace']??0);$id=(int)($_GET['id']??0);$pid=(int)($_GET['payment']??0);
try{
    $issued=bh_inv_issued($user,$wid,$id);
    $payment=$issued?db_one('SELECT * FROM bh_inv_payments WHERE issued_id=:id AND id=:p',['id'=>$id,'p'=>$pid]):null;
}catch(Throwable $e){$payment=null;}
if(!$payment){http_response_code(404);exit('Receipt not found.');}
$s=json_decode($issued['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
$money=static fn($n)=>'₦'.number_format((int)$n/100,2);
$uri=bh_inv_logo_uri((string)($s['business']['logo']??''));
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Payment receipt</title><style>body{font:15px system-ui,sans-serif;background:#f4f5f7;color:#20242b;margin:0;padding:16px}main{max-width:560px;margin:12px auto;background:#fff;border:1px solid #e1e4e8;padding:24px;border-radius:12px;overflow-wrap:anywhere}h1{font-size:24px;margin:12px 0}dl{display:grid;grid-template-columns:1fr 1fr;gap:12px}dt{color:#525e6b}dd{margin:0;text-align:right;font-weight:600}.amount{font-size:28px;font-weight:700;border-block:1px solid #e1e4e8;padding:16px 0}.reversed{color:#a32222;font-weight:700}button,a{font:inherit}button{padding:10px 18px}@media print{body{background:white;padding:0}main{border:0;margin:0;max-width:none}.actions{display:none}}</style></head><body><main>
<?php if($uri): ?><img src="<?= e($uri) ?>" alt="" style="max-width:170px;max-height:65px;object-fit:contain"><?php endif; ?>
<div><?= e($s['business']['name']) ?></div><h1>Payment receipt</h1>
<?php if($payment['reversed_at']): ?><p class="reversed">REVERSED — not valid as proof of payment</p><?php endif; ?>
<div class="amount"><?= e($money($payment['amount_minor'])) ?></div><dl><dt>Receipt reference</dt><dd><?= e($s['number'].'-P'.$payment['id']) ?></dd><dt>Invoice</dt><dd><?= e($s['number']) ?></dd><dt>Customer</dt><dd><?= e($s['customer']['name']) ?></dd><dt>Payment date</dt><dd><?= e($payment['paid_on']) ?></dd><dt>Method</dt><dd><?= e(str_replace('_',' ',$payment['method'])) ?></dd><?php if($payment['reference_text']!==''): ?><dt>Reference</dt><dd><?= e($payment['reference_text']) ?></dd><?php endif; ?><?php if($payment['reversed_at']): ?><dt>Correction reason</dt><dd><?= e($payment['reversal_reason']) ?></dd><?php endif; ?></dl>
<p>Payment recorded by the issuing business. iWorks has not independently verified or processed this payment.</p><div class="actions"><button type="button" onclick="window.print()">Print / Save as PDF</button> <a href="business-invoicing.php?workspace=<?= $wid ?>&amp;tab=issued&amp;draft=<?= $id ?>">Back to invoice</a></div></main></body></html>
