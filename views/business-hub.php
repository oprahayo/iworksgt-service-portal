<?php
$labels=['unverified'=>'Awaiting verification','up_to_date'=>'Up to date','upcoming'=>'Upcoming','due_soon'=>'Due within 60 days','overdue'=>'Overdue','processing'=>'Filing in progress','filed'=>'Filed','exempt'=>'Exempt'];
$tones=['unverified'=>'secondary','up_to_date'=>'success','upcoming'=>'success','due_soon'=>'warning','overdue'=>'danger','processing'=>'primary','filed'=>'success','exempt'=>'secondary'];
$types=['business_name'=>'Business name','limited_company'=>'Limited company','incorporated_trustees'=>'Incorporated trustees','other'=>'Other registered entity'];
?>
<div class="iw-client-heading"><div><span class="iw-client-eyebrow">MY BUSINESSES</span>
<h1><?= e($company ? $company['name'] : 'Business Hub') ?></h1>
<p><?= $company ? 'Company documents and annual returns.' : 'Manage your registered businesses in one place.' ?></p></div>
<?php if($company): ?><a href="business-hub.php" class="iw-client-subtle-link"><i class="bi bi-arrow-left"></i> All businesses</a><?php endif; ?></div>
<?php if (!$company): ?>
<section class="card p-3 mb-3">
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap"><h2 class="h6 mb-0">My businesses</h2><button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bhAdd" aria-expanded="false" aria-controls="bhAdd"><i class="bi bi-plus-lg"></i> Add business</button></div>
<div class="collapse <?= !$companies?'show':'' ?>" id="bhAdd"><form method="post" class="row g-2 mt-2">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="add_company">
<div class="col-12"><label class="form-label" for="bhName">Registered name</label><input id="bhName" name="name" class="form-control" maxlength="200" required></div>
<div class="col-md-6"><label class="form-label" for="bhType">Business type</label><select id="bhType" name="entity_type" class="form-select" required><?php foreach($types as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="bhReg">Registration number</label><input id="bhReg" name="registration_number" class="form-control" maxlength="40" required></div>
<div class="col-md-6"><label class="form-label" for="bhDate">Registration date</label><input id="bhDate" name="registered_on" type="date" max="<?= e($today) ?>" class="form-control" required></div>
<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="authority" value="1" required> I am authorized to manage this business.</label></div>
<div class="col-12"><button class="btn btn-primary">Save business</button></div></form></div>
<?php foreach($companies as $item): $state=iw_bh_portfolio_state($item,iw_bh_obligations($user,(int)$item['id']),$today); ?>
<a class="iw-client-draft-line mt-2" href="business-hub.php?id=<?= (int)$item['id'] ?>"><span><strong><?= e($item['name']) ?></strong><small><?= e($item['registration_number']) ?> · <?= e($types[$item['entity_type']] ?? 'Registered business') ?></small></span><span class="badge text-bg-<?= e($tones[$state]) ?>"><?= e($labels[$state]) ?></span><i class="bi bi-arrow-right"></i></a>
<?php endforeach; ?>
</section>
<section class="card p-3"><div class="d-flex gap-2 align-items-center flex-wrap"><i class="bi bi-receipt fs-4"></i><div class="flex-grow-1"><h2 class="h6 mb-1">Business invoicing</h2><p class="small text-muted mb-0"><?= $invoicingEnabled?'Invoices, estimates, customers and statements.':'Create customized invoices for your own customers when access is enabled.' ?></p></div><a class="btn btn-sm <?= $invoicingEnabled?'btn-primary':'btn-outline-secondary' ?>" href="business-invoicing.php"><?= $invoicingEnabled?($invoiceWorkspaces?'Open invoicing':'Set up invoicing'):'Explore invoicing' ?> <i class="bi bi-arrow-right"></i></a></div></section>
<?php else: $state=iw_bh_portfolio_state($company,$obligations,$today); ?>
<?php if($invoicingEnabled): $linked=null;foreach($invoiceWorkspaces as $candidate)if((int)$candidate['company_id']===$id){$linked=$candidate;break;} ?><div class="card p-3 mb-3 d-flex flex-row flex-wrap align-items-center justify-content-between gap-2"><div><strong>Business invoicing</strong><p class="small text-muted mb-0">Manage sales documents for this business.</p></div><?php if($linked): ?><a class="btn btn-primary btn-sm" href="business-invoicing.php?workspace=<?= (int)$linked['id'] ?>">Open invoicing</a><?php else: ?><a class="btn btn-primary btn-sm" href="business-invoicing.php?setup=1&amp;company=<?= (int)$id ?>">Set up invoicing</a><?php endif; ?></div><?php endif; ?>
<section class="card p-3 mb-3"><div class="d-flex align-items-center justify-content-between flex-wrap gap-2"><strong><?= e($company['registration_number']) ?></strong><span class="badge text-bg-<?= e($tones[$state]) ?>"><?= e($labels[$state]) ?></span></div>
<p class="small text-muted mb-0"><?= e($types[$company['entity_type']] ?? 'Registered business') ?> · Registered <?= e($company['registered_on']) ?></p>
<?php if($state==='unverified'): ?><p class="small mb-0 mt-2">Your filing history must be verified before compliance can be confirmed.</p><?php endif; ?></section>
<section class="card p-3 mb-3"><h2 class="h6">Annual returns</h2>
<?php if(!$obligations): ?><p class="small text-muted mb-0">No verified filing records yet.</p><?php endif; ?>
<?php foreach($obligations as $row): $s=iw_bh_obligation_state($row,$today); ?>
<div class="d-flex justify-content-between align-items-center py-2 border-bottom gap-2"><div><strong><?= (int)$row['filing_year'] ?></strong><div class="small text-muted"><?= $row['due_on'] ? 'Due '.e($row['due_on']) : 'Deadline not confirmed' ?></div></div><span class="badge text-bg-<?= e($tones[$s]) ?>"><?= e($labels[$s]) ?></span></div>
<?php endforeach; ?>
<p class="small text-muted mt-2 mb-0">Online filing checkout will be enabled in the next release.</p></section>
<section class="card p-3 mb-3"><h2 class="h6">Company documents</h2>
<form method="post" enctype="multipart/form-data" class="row g-2 mb-3">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="upload_document">
<div class="col-md-5"><label class="form-label" for="bhDocKind">Document type</label><select id="bhDocKind" name="kind" class="form-select"><?php foreach(iw_bh_document_kinds() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
<div class="col-md-7"><label class="form-label" for="bhDocument">PDF, PNG or JPEG (max 10 MB)</label><input id="bhDocument" name="document" type="file" accept=".pdf,.png,.jpg,.jpeg" required class="form-control"></div>
<div class="col-12"><button class="btn btn-primary btn-sm"><i class="bi bi-upload"></i> Upload document</button></div></form>
<?php foreach($documents as $doc): ?><div class="d-flex align-items-center justify-content-between gap-2 py-2 border-top"><div class="text-break"><strong class="small"><?= e($doc['original_name']) ?></strong><div class="small text-muted"><?= e(iw_bh_document_kinds()[$doc['kind']] ?? 'Document') ?></div></div><a class="btn btn-outline-secondary btn-sm" href="preview.php?business_document_id=<?= (int)$doc['id'] ?>" data-file-preview data-file-name="<?= e($doc['original_name']) ?>"><i class="bi bi-eye"></i> Preview</a></div><?php endforeach; ?>
<?php if(!$documents): ?><p class="small text-muted mb-0">No documents uploaded yet.</p><?php endif; ?>
</section>
<?php endif; ?>
