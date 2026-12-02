<?php
$tabs=['invoices'=>'Invoicing','customers'=>'Customers','branding'=>'Branding & defaults','recurring'=>'Recurring','reminders'=>'Reminders'];
$today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
$money=static fn($n)=>'₦'.number_format((int)$n/100,2);
?>
<link rel="stylesheet" href="assets/css/bh-invoicing.css?v=2">
<div class="bh-inv">
<div class="bh-inv-head"><div><a class="small text-decoration-none" href="business-hub.php"><i class="bi bi-arrow-left"></i> Business Hub</a><h1>Invoicing</h1></div>
<?php if($ws): ?><form method="get" class="bh-switch"><label for="bhWorkspace" class="visually-hidden">Business workspace</label><select class="form-select" id="bhWorkspace" name="workspace" onchange="this.form.submit()"><?php foreach($workspaces as $w): ?><option value="<?= (int)$w['id'] ?>" <?= (int)$w['id']===$wid?'selected':'' ?>><?= e($w['name']) ?></option><?php endforeach; ?></select><noscript><button>Switch</button></noscript></form><?php endif; ?></div>
<nav class="bh-inv-tabs" aria-label="Invoicing sections"><?php foreach($tabs as $k=>$label): ?><?php if($pilot&&$ws&&in_array($k,['invoices','customers','branding'],true)): ?><a class="<?= ($tab===$k||($k==='invoices'&&$tab==='editor'))?'active':'' ?>" href="<?= e(bh_inv_link($wid,$k)) ?>"><?= e($label) ?></a><?php else: ?><span aria-disabled="true"><?= e($label) ?> <i class="bi bi-lock small"></i></span><?php endif; ?><?php endforeach; ?></nav>
<?php if(!$pilot): ?>
<section class="bh-inv-offer"><div><span class="bh-kicker">COMING SOON</span><h2>Send invoices and get paid.</h2><p>Professional invoices, reusable customers and items, your branding and payment tracking.</p></div><div class="bh-offer-card"><h3>Your first 12 months free</h3><p>Activation and renewal pricing will be available when invoicing launches. No billing information or payment is collected here.</p><span class="badge text-bg-secondary">Not yet available</span></div></section>
<?php elseif(!$ws): ?>
<section class="bh-panel"><h2 class="h5">Set up your invoice workspace</h2><p class="small text-muted">Private pilot. No subscription or merchant payment is activated.</p><form method="post" class="row g-2">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="workspace">
<div class="col-md-6"><label class="form-label" for="bhCompany">Registered business (optional)</label><select class="form-select" name="company_id" id="bhCompany"><option value="0">Use a trading name</option><?php foreach($companies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="bhTrade">Trading name (if not selecting a business)</label><input id="bhTrade" class="form-control" name="name" maxlength="200"></div><div><button class="btn bh-primary">Create workspace</button></div></form></section>
<?php else: ?>
<div class="bh-pilot-note"><i class="bi bi-info-circle"></i> Private pilot · invoice issuing enabled · no billing or online payments</div>
<?php if($tab==='invoices'): ?>
<div class="bh-inv-head"><h2 class="h5 mb-0">Invoices</h2><a class="btn bh-primary" href="<?= e(bh_inv_link($wid,'editor')) ?>"><i class="bi bi-plus"></i> New invoice</a></div>
<section class="bh-panel"><?php if(!$drafts): ?><div class="bh-empty"><i class="bi bi-receipt"></i><h3>No invoices yet</h3><p>Start your first invoice draft.</p></div><?php else: ?><?php foreach($drafts as $d): ?><a class="bh-list-row" href="<?= e(bh_inv_link($wid,$d['issued_id']?'issued':'editor',(int)($d['issued_id']?:$d['id']))) ?>"><span><strong><?= e($d['customer_name']) ?></strong><small>Due <?= e($d['due_on']) ?></small></span><span class="text-end"><strong><?= e($money($d['total_minor'])) ?></strong><small><?= $d['issued_id']?e($d['invoice_number']).' · Issued':'Draft' ?></small></span><i class="bi bi-chevron-right"></i></a><?php endforeach; ?><?php endif; ?></section>
<?php elseif($tab==='customers'): ?>
<div class="bh-inv-head"><h2 class="h5 mb-0">Customers</h2><button class="btn bh-primary" type="button" data-bh-open="customer"><i class="bi bi-plus"></i> Add customer</button></div>
<section class="bh-panel" id="bhCustomerDirectory"><?php foreach($customers as $c): ?><div class="bh-list-row"><span><strong><?= e($c['name']) ?></strong><small><?= e(implode(' · ',array_filter([$c['phone'],$c['email']]))) ?></small></span></div><?php endforeach; ?><?php if(!$customers): ?><p class="text-muted mb-0">No customers saved yet.</p><?php endif; ?></section>
<?php elseif($tab==='branding'): ?>
<section class="bh-panel"><h2 class="h5">Invoice defaults</h2><form method="post" class="row g-2">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="defaults">
<div class="col-6"><label class="form-label" for="bhDefaultTerm">Payment terms</label><select class="form-select" name="term" id="bhDefaultTerm"><?php foreach([0,5,7,15,30,60] as $n): ?><option value="<?= $n ?>" <?= (int)$ws['default_term']===$n?'selected':'' ?>><?= $n?$n.' days':'Due now' ?></option><?php endforeach; ?></select></div>
<div class="col-6"><label class="form-label" for="bhColor">Brand color</label><input class="form-control form-control-color" type="color" id="bhColor" name="color" value="<?= e($ws['accent_color']) ?>"></div>
<div class="col-6"><label class="form-label" for="bhDefaultTax">Tax treatment</label><select class="form-select" name="tax_mode" id="bhDefaultTax"><?php foreach(['none'=>'No tax','exclusive'=>'Add tax','inclusive'=>'Tax included'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $ws['tax_mode']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
<div class="col-6"><label class="form-label" for="bhDefaultRate">Tax rate (%)</label><input class="form-control" id="bhDefaultRate" name="tax_rate" inputmode="decimal" value="<?= e(number_format((int)$ws['tax_bps']/100,2,'.','')) ?>"></div>
<div class="col-12"><label class="form-label" for="bhTemplate">Template preference</label><select class="form-select" id="bhTemplate" name="template"><?php foreach(['professional'=>'Professional','merchandise'=>'General merchandise','minimal'=>'Modern minimal'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $ws['template']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select><small class="text-muted">Choose a layout for the draft preview. Logo upload and document exports are planned.</small></div>
<div><button class="btn bh-primary">Save defaults</button></div></form></section>
<?php elseif(in_array($tab,['review','issued'],true)): ?>
<?php require __DIR__.'/business-invoice-paper.php'; ?>
<?php elseif($tab==='editor'):
$initial=$submitted??[
'draft_id'=>(int)($draft['id']??0),'revision'=>$draft?bh_inv_revision($draft):'','customer_id'=>(int)($draft['customer_id']??0),
'issue_on'=>$draft['issue_on']??$today,'term'=>$draft?'custom':(string)$ws['default_term'],
'due_on'=>$draft['due_on']??bh_inv_due($today,(string)$ws['default_term']),
'tax_mode'=>$draft['tax_mode']??$ws['tax_mode'],'tax_rate'=>number_format((int)($draft['tax_bps']??$ws['tax_bps'])/100,2,'.',''),
'notes'=>$draft['notes']??'','lines'=>array_map(static fn($l)=>['item_id'=>$l['item_id'],'description'=>$l['description'],'quantity'=>number_format($l['quantity_milli']/1000,3,'.',''),'price'=>number_format($l['unit_minor']/100,2,'.','')],$draft?json_decode($draft['lines_json'],true,512,JSON_THROW_ON_ERROR):[])
];
$initial['lines']=is_array($initial['lines']??null)?array_values(array_filter($initial['lines'],'is_array')):[];
?>
<div class="bh-inv-head"><h2 class="h5 mb-0"><?= $draft?'Edit draft':'New invoice' ?></h2><div class="d-flex align-items-center gap-2"><span class="bh-save-state" id="bhSaveState" role="status"><?= $draft?'Saved draft':'Unsaved draft' ?></span><?php if($draft): ?><a id="bhReviewLink" class="btn btn-sm btn-outline-secondary" href="<?= e(bh_inv_link($wid,'review',(int)$draft['id'])) ?>">Review &amp; issue</a><?php endif; ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(bh_inv_link($wid)) ?>" aria-label="Close editor"><i class="bi bi-x-lg"></i></a></div></div>
<?php if(isset($formError)): ?><div class="alert alert-danger" role="alert"><?= e($formError) ?></div><?php endif; ?>
<form method="post" id="bhEditor" class="bh-panel bh-editor">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="draft"><input type="hidden" name="draft_id" value="<?= (int)$initial['draft_id'] ?>"><input type="hidden" name="revision" id="bhRevision" value="<?= e((string)($initial['revision']??'')) ?>">
<div class="bh-editor-fields">
<div class="bh-field bh-customer-field"><label for="bhCustomerSearch">Customer</label><div class="bh-picker"><input id="bhCustomerSearch" class="form-control" placeholder="Search or select customer" autocomplete="off" required><input type="hidden" name="customer_id" id="bhCustomerId" value="<?= (int)$initial['customer_id'] ?>"><div class="bh-results" id="bhCustomerResults" hidden></div></div></div>
<div class="bh-field"><label for="bhIssue">Invoice date</label><input type="date" class="form-control" id="bhIssue" name="issue_on" value="<?= e((string)$initial['issue_on']) ?>" required></div>
<div class="bh-field"><label for="bhDue">Due date</label><input type="date" class="form-control" id="bhDue" name="due_on" value="<?= e((string)$initial['due_on']) ?>" required></div>
</div>
<div class="bh-terms"><span>Due in</span><input type="hidden" name="term" id="bhTerm" value="<?= e((string)$initial['term']) ?>"><?php foreach([0,5,7,15,30,60] as $n): ?><button type="button" class="bh-chip" data-term="<?= $n ?>"><?= $n?$n.'d':'Today' ?></button><?php endforeach; ?></div>
<div class="bh-items-head"><span>Item / description</span><span>Qty</span><span>Price (₦)</span><span>Amount</span><span></span></div>
<div id="bhLines"></div><button class="btn btn-sm bh-add" type="button" id="bhAddLine"><i class="bi bi-plus-lg"></i> Add item</button>
<details class="bh-options"><summary>Additional options <span class="small text-muted">Tax and notes</span></summary><div class="row g-2 mt-1"><div class="col-6"><label class="form-label" for="bhTax">Tax</label><select id="bhTax" name="tax_mode" class="form-select"><?php foreach(['none'=>'No tax','exclusive'=>'Add tax','inclusive'=>'Tax included'] as $k=>$v): ?><option value="<?= e($k) ?>" <?= $initial['tax_mode']===$k?'selected':'' ?>><?= e($v) ?></option><?php endforeach; ?></select></div><div class="col-6"><label class="form-label" for="bhRate">Tax rate (%)</label><input class="form-control" id="bhRate" name="tax_rate" inputmode="decimal" value="<?= e((string)$initial['tax_rate']) ?>"></div><div class="col-12"><label class="form-label" for="bhNotes">Notes</label><input class="form-control" id="bhNotes" name="notes" maxlength="1000" value="<?= e((string)$initial['notes']) ?>"></div></div></details>
<div class="bh-totals"><span>Subtotal <strong id="bhNet">₦0.00</strong></span><span>Tax <strong id="bhTaxTotal">₦0.00</strong></span></div>
<footer class="bh-editor-footer"><div><small>Total payable</small><strong id="bhTotal">₦0.00</strong></div><div class="bh-editor-actions"><button type="button" class="btn btn-outline-secondary" id="bhPreviewBtn"><i class="bi bi-eye"></i> Preview</button><button type="submit" class="btn bh-primary" id="bhSaveBtn">Save draft</button></div></footer>
<noscript><p class="alert alert-warning">JavaScript is required for the invoice editor.</p></noscript>
</form>
<dialog id="bhPreviewDialog" class="bh-preview-dialog" aria-labelledby="bhPreviewTitle"><div class="bh-preview-bar"><h2 id="bhPreviewTitle" class="h6 mb-0">Invoice preview</h2><div class="d-flex gap-2 align-items-center"><label for="bhPreviewTemplate" class="visually-hidden">Preview layout</label><select class="form-select form-select-sm" id="bhPreviewTemplate"><option value="professional">Professional</option><option value="merchandise">General merchandise</option><option value="minimal">Modern minimal</option></select><button type="button" class="btn btn-sm btn-outline-secondary" id="bhPreviewClose" aria-label="Close preview"><i class="bi bi-x-lg"></i></button></div></div><div class="bh-preview-scroll"><article id="bhPaper" class="bh-paper"></article></div><div class="bh-preview-bottom"><small>Draft preview · not an issued invoice</small><button type="button" class="btn bh-primary btn-sm" id="bhPreviewEdit">Continue editing</button></div></dialog>
<?php else: ?><section class="bh-panel">This feature is coming soon.</section><?php endif; ?>
<?php if(in_array($tab,['editor','customers'],true)): ?>
<dialog id="bhQuickDialog" class="bh-dialog"><form id="bhQuickForm" method="post"><div class="bh-inv-head"><h2 id="bhQuickTitle" class="h5 mb-0">Add customer</h2><button type="button" class="btn btn-sm btn-outline-secondary" id="bhQuickClose" aria-label="Close"><i class="bi bi-x-lg"></i></button></div><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" id="bhQuickAction"><input type="hidden" name="inline" value="1"><label for="bhQuickName">Name</label><input class="form-control" id="bhQuickName" name="name" maxlength="180" required><div id="bhQuickContacts"><label for="bhQuickPhone">Phone (optional)</label><input class="form-control" id="bhQuickPhone" name="phone" type="tel"><label for="bhQuickEmail">Email (optional)</label><input class="form-control" id="bhQuickEmail" name="email" type="email"></div><div id="bhQuickPrice" hidden><label for="bhQuickAmount">Unit price (₦)</label><input class="form-control" id="bhQuickAmount" name="price" inputmode="decimal"></div><p id="bhQuickError" class="text-danger small" role="alert"></p><button class="btn bh-primary w-100" type="submit">Save and select</button></form></dialog>
<script type="application/json" id="bhInvData"><?= json_encode(['customers'=>$customers,'items'=>$items,'initial'=>$initial??null,'brand'=>['name'=>$ws['name'],'color'=>$ws['accent_color'],'template'=>$ws['template']],'url'=>bh_inv_link($wid,$tab)],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
<script src="assets/js/bh-invoicing.js?v=2" defer></script>
<?php endif; ?>
<?php endif; ?>
</div>
