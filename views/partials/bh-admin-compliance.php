<?php
$bhYear=(int)date('Y');$bhStates=iw_bh_compliance_states();
$bhRows=$compliance['rows'];$bhToday=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
$bhStatuses=['unverified'=>'Not confirmed','overdue'=>'Overdue','due_soon'=>'Due within 60 days','upcoming'=>'Upcoming','processing'=>'In progress','filed'=>'Filed','exempt'=>'Exempt'];
?>
<style>
.bhv-year-row{border-top:1px solid #e5e7eb;padding:10px 0}.bhv-year-row summary{display:flex;align-items:center;justify-content:space-between;gap:8px;cursor:pointer;list-style:none}.bhv-year-row summary::-webkit-details-marker{display:none}.bhv-year-row summary i{transition:transform .15s}.bhv-year-row[open] summary i{transform:rotate(180deg)}.bhv-year-row .form-label{font-size:12px;margin-bottom:3px}.bhv-year-row .form-control,.bhv-year-row .form-select{font-size:13px}.bhv-year-form{margin-top:9px}.bhv-history-confirm{background:#f8f9fa;color:#202935;border-radius:8px;padding:10px;margin-top:12px}.bhv-year-state{font-size:12px;font-weight:600}.bhv-year-state[data-state=overdue]{color:#a61b1b}.bhv-year-state[data-state=due_soon]{color:#966108}.bhv-year-state[data-state=filed]{color:#177344}
</style>
<section class="bhv-panel" id="annual-returns">
<div class="d-flex align-items-center justify-content-between gap-2"><h2><i class="bi bi-calendar-check"></i> Annual returns</h2><span class="small text-muted"><?= count($bhRows) ?> recorded years</span></div>
<?php if($company['review_state']!=='verified'): ?><p class="small text-muted mb-0">Verify business identity before recording confirmed filing information.</p>
<?php else: ?>
<p class="small text-muted">Confirm each applicable year against the actual registry records. No deadlines are assumed from the registration date.</p>
<?php foreach(array_merge($bhRows,[null]) as $record):
$oid=(int)($record['id']??0);$state=$record?iw_bh_obligation_state($record,$bhToday):'unverified';
$selectedEvidence=0;foreach($compliance['evidence'] as $ev)if($oid&&(int)$ev['obligation_id']===$oid){$selectedEvidence=(int)$ev['id'];break;}
?>
<details class="bhv-year-row">
<summary><span><strong><?= $record?(int)$record['filing_year']:'Add filing year' ?></strong><?php if($record): ?><small class="d-block text-muted"><?= $record['verified_at']&&$record['due_on']?'Due '.e($record['due_on']):'Deadline not confirmed' ?></small><?php endif; ?></span><span class="d-flex align-items-center gap-2"><?php if($record): ?><span class="bhv-year-state" data-state="<?= e($state) ?>"><?= e($bhStatuses[$state]??'Not confirmed') ?></span><?php endif; ?><i class="bi <?= $record?'bi-chevron-down':'bi-plus-lg' ?>"></i></span></summary>
<form method="post" class="row g-2 bhv-year-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="compliance_year"><input type="hidden" name="revision" value="<?= e($compliance['revision']) ?>">
<?php if($record): ?><input type="hidden" name="filing_year" value="<?= (int)$record['filing_year'] ?>"><?php else: ?><div class="col-6"><label class="form-label">Filing year<input class="form-control" type="number" name="filing_year" min="<?= (int)substr($company['registered_on'],0,4) ?>" max="<?= $bhYear+1 ?>" value="<?= $bhYear ?>" required></label></div><?php endif; ?>
<div class="col-6"><label class="form-label w-100">Status<select class="form-select" name="state"><?php foreach($bhStates as $key=>$name): ?><option value="<?= e($key) ?>" <?= ($record['state']??'unknown')===$key?'selected':'' ?>><?= e($name) ?></option><?php endforeach; ?></select></label></div>
<div class="col-6"><label class="form-label w-100">Confirmed deadline<input class="form-control" type="date" name="due_on" value="<?= e($record['due_on']??'') ?>"></label></div>
<div class="col-12"><label class="form-label w-100">Source / explanation<input class="form-control" name="source" required maxlength="180" value="<?= e($record['deadline_source']??'') ?>" placeholder="Registry record or applicable rule checked"></label></div>
<details class="col-12" <?= ($record['state']??'')==='filed'?'open':'' ?>><summary class="small fw-semibold">Filing evidence (for Filed status)</summary>
<div class="row g-2 mt-1"><div class="col-6"><label class="form-label w-100">Filing date<input class="form-control" type="date" name="filed_on" max="<?= e($bhToday) ?>" value="<?= e(substr((string)($record['filed_at']??''),0,10)) ?>"></label></div>
<div class="col-12"><label class="form-label w-100">Supporting annual-return document<select class="form-select" name="evidence_id"><option value="0">Select evidence</option><?php foreach($compliance['evidence'] as $ev): if($ev['obligation_id']!==null&&(int)$ev['obligation_id']!==$oid)continue; ?><option value="<?= (int)$ev['id'] ?>" <?= $selectedEvidence===(int)$ev['id']?'selected':'' ?>><?= e($ev['original_name']) ?></option><?php endforeach; ?></select></label></div>
<?php if($selectedEvidence): ?><div class="col-12"><a class="small" href="preview.php?business_document_id=<?= $selectedEvidence ?>" data-file-preview>Preview linked evidence</a></div><?php endif; ?></div>
</details>
<div class="col-12"><label class="form-check small"><input class="form-check-input" type="checkbox" name="confirmed" value="1"> I checked this filing status and applicable evidence.</label></div>
<div class="col-12"><button class="btn btn-primary btn-sm">Save filing year</button></div>
</form>
</details>
<?php endforeach; ?>
<div class="bhv-history-confirm">
<?php if(!empty($company['history_verified_at'])): ?><strong class="small"><i class="bi bi-check-circle"></i> Filing history reviewed</strong><small class="d-block"><?= e($company['history_verified_at']) ?></small><?php else: ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="compliance_history"><input type="hidden" name="revision" value="<?= e($compliance['revision']) ?>"><label class="form-check small mb-2"><input class="form-check-input" type="checkbox" name="confirmed" value="1" required> All applicable filing years and deadlines have been reviewed.</label><button class="btn btn-outline-secondary btn-sm">Confirm filing history</button></form>
<?php endif; ?></div>
<?php endif; ?>
<details class="mt-3"><summary class="small fw-semibold">Filing activity (<?= count($compliance['history']) ?>)</summary><ul class="bhv-timeline mb-0 mt-2"><?php foreach($compliance['history'] as $ev): ?><li><?= e($ev['detail']) ?><small class="d-block text-muted"><?= e($ev['created_at']) ?> · Account #<?= (int)$ev['actor_id'] ?></small></li><?php endforeach; ?></ul></details>
</section>
