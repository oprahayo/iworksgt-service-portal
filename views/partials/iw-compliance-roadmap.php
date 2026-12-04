<?php
require_once __DIR__.'/../../app/iw_compliance_roadmap.php';
$iwActivity=is_string($_GET['activity']??null)?$_GET['activity']:'';
$iwRows=iw_roadmap_rows($iwActivity);
?>
<section class="card p-3 mb-3 iw-roadmap" id="iwBusinessRoadmap" aria-labelledby="iwRoadmapTitle">
<style>
.iw-roadmap .iw-roadmap-form{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:8px;margin-bottom:8px}.iw-roadmap .iw-roadmap-form .form-label{margin-bottom:3px}.iw-roadmap .iw-roadmap-form .form-select{min-width:0;font-size:14px}.iw-roadmap-list{display:grid}.iw-roadmap-item{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 12px;align-items:center;padding:8px 0;border-top:1px solid #e6e9ed}.iw-roadmap-item strong{display:block;font-size:13px;line-height:1.35;overflow-wrap:anywhere}.iw-roadmap-meta{display:flex;flex-wrap:wrap;gap:3px 8px;align-items:center;font-size:11px;color:#5a6674}.iw-roadmap-status{font-weight:650;color:#89520d}.iw-roadmap-status.is-optional{color:#536477}.iw-roadmap-action{margin:0}.iw-roadmap-action .btn{font-size:12px;padding:5px 8px;min-height:36px;white-space:nowrap}.iw-roadmap-help{grid-column:1/-1;font-size:12px;color:#526170}.iw-roadmap-help summary{cursor:pointer;width:max-content;max-width:100%;font-size:11px}.iw-roadmap-help p{margin:4px 0}.iw-roadmap-empty{font-size:12px;margin:6px 0 0}@media(max-width:360px){.iw-roadmap-item{gap:4px 6px}.iw-roadmap-action .btn{font-size:11px;padding:5px 6px}.iw-roadmap-item strong{font-size:12px}.iw-roadmap .iw-roadmap-form{grid-template-columns:minmax(0,1fr) auto}.iw-roadmap .iw-roadmap-form .btn{font-size:12px}}
</style>
<h2 class="h6 mb-2" id="iwRoadmapTitle"><i class="bi bi-list-check" aria-hidden="true"></i> Business roadmap</h2>
<?php if(($company['jurisdiction']??'NG')!=='NG'): ?>
<p class="small text-muted mb-0">Jurisdiction-specific guidance is not available for this business yet.</p>
<?php else: ?>
<form method="get" action="business-hub.php#iwBusinessRoadmap" class="iw-roadmap-form">
<input type="hidden" name="id" value="<?= (int)$id ?>">
<div style="min-width:0"><label class="form-label small" for="iwActivity">Business activity</label>
<select id="iwActivity" class="form-select" name="activity" required><option value="">Choose activity</option><?php foreach(iw_roadmap_activities() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $iwActivity===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
<button class="btn btn-primary btn-sm">Show</button></form>
<?php if($iwRows): ?><p class="small text-muted mb-2">Required items depend on your activities and eligibility. Conditional items need confirmation.</p><?php endif; ?>
<div class="iw-roadmap-list">
<?php foreach($iwRows as $key=>$r): ?>
<div class="iw-roadmap-item" data-roadmap-item="<?= e($key) ?>">
<div><strong><?= e($r[0]) ?></strong><div class="iw-roadmap-meta"><span><?= e($r[1]) ?></span><span class="iw-roadmap-status <?= $key==='trademark'?'is-optional':'' ?>"><?= $key==='trademark'?'Optional':($key==='annual_returns'?'Required where applicable':'Conditional') ?></span></div></div>
<div class="iw-roadmap-action">
<?php if($r[5]==='assess'): ?><form method="post" action="business-hub.php?id=<?= (int)$id ?>" class="m-0"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="roadmap_request"><input type="hidden" name="activity" value="<?= e($iwActivity) ?>"><input type="hidden" name="requirement" value="<?= e($key) ?>"><button class="btn btn-outline-primary btn-sm" type="submit">Request assistance</button></form><?php elseif($r[3]): ?><a class="btn btn-outline-secondary btn-sm" href="<?= e($r[3]) ?>" target="_blank" rel="noopener noreferrer">Official portal</a><?php endif; ?>
</div>
<details class="iw-roadmap-help"><summary>Details</summary><p><?= e($r[2]) ?></p><?php if($r[3]): ?><a href="<?= e($r[3]) ?>" target="_blank" rel="noopener noreferrer">Official guidance <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a><?php endif; ?></details>
</div>
<?php endforeach; ?>
</div>
<?php if(!$iwRows): ?><p class="iw-roadmap-empty text-muted">Select an activity to display relevant requirements.</p><?php endif; ?>
<?php endif; ?>
</section>
