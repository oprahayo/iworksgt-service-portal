<?php
require_once __DIR__.'/../../app/iw_compliance_roadmap.php';
$iwActivity=is_string($_GET['activity']??null)?$_GET['activity']:'';
$iwRows=iw_roadmap_rows($iwActivity);
?>
<section class="card p-3 mb-3" id="iwBusinessRoadmap" aria-labelledby="iwRoadmapTitle">
<h2 class="h6" id="iwRoadmapTitle"><i class="bi bi-list-check" aria-hidden="true"></i> Business roadmap</h2>
<?php if(($company['jurisdiction']??'NG')!=='NG'): ?>
<p class="small text-muted mb-0">Jurisdiction-specific guidance is not available for this business yet.</p>
<?php else: ?>
<p class="small text-muted">Choose your actual business activity for relevant Nigerian compliance assessments. Suggestions are not confirmed obligations or a legal compliance certificate.</p>
<form method="get" action="business-hub.php#iwBusinessRoadmap" class="d-flex flex-wrap gap-2 align-items-end mb-3">
<input type="hidden" name="id" value="<?= (int)$id ?>">
<div class="flex-grow-1" style="min-width:0"><label class="form-label small" for="iwActivity">Business activity</label>
<select id="iwActivity" class="form-select" name="activity" required><option value="">Choose activity</option><?php foreach(iw_roadmap_activities() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $iwActivity===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<button class="btn btn-primary btn-sm">Show roadmap</button></form>
<?php foreach($iwRows as $key=>$r): ?>
<div class="border-top py-3" data-roadmap-item="<?= e($key) ?>">
<strong class="d-block text-break"><?= e($r[0]) ?></strong><small class="text-muted d-block"><?= e($r[1]) ?> · <?= $key==='trademark'?'Optional recommendation':'Assessment required' ?></small>
<p class="small mt-1 mb-2"><?= e($r[2]) ?></p>
<div class="d-flex flex-wrap align-items-center gap-2">
<?php if($r[3]): ?><a class="small" href="<?= e($r[3]) ?>" target="_blank" rel="noopener noreferrer">Official guidance <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if($r[5]==='assess'): ?><form method="post" action="business-hub.php?id=<?= (int)$id ?>" class="m-0"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="roadmap_request"><input type="hidden" name="activity" value="<?= e($iwActivity) ?>"><input type="hidden" name="requirement" value="<?= e($key) ?>"><button class="btn btn-outline-primary btn-sm" type="submit">Request assistance</button></form><?php else: ?><span class="small text-muted">Official self-service only</span><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php if(!$iwRows): ?><p class="small mb-0">Select an activity to display relevant assessments.</p><?php endif; ?>
<?php endif; ?>
</section>
