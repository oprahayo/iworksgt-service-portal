<?php
$paid=($job['payment_status_effective']??$job['payment_status']??'')==='paid';$assigned=!empty($job['agent_id'])||!empty($job['managed_by_admin_id']);$state=(string)$job['status'];
$labels=['pending'=>'Awaiting staff processing','in_progress'=>'Processing','waiting_client'=>'Your response needed','revision_requested'=>'Revision in progress','delivered'=>'Work completed · awaiting acceptance','closed'=>'Complete','cancelled'=>'Cancelled'];
$latest=null;foreach(array_reverse($comments??[]) as $c){$p=iw_service_comment_display($c);if($p['title']!==''){$latest=$p;break;}}
?>
<section class="iw-cac-progress iw-service-progress" aria-label="Service progress">
<header><div><span class="iw-cac-kicker">SERVICE TRACKER</span><h2><?= e($paid?($labels[$state]??'Processing'):'Awaiting payment') ?></h2><p>Follow your service from submitted details to delivery.</p></div><span class="iw-cac-status-pill" data-tone="<?= in_array($state,['closed','delivered'],true)?'complete':($state==='waiting_client'||($latest['tone']??'')==='attention'?'attention':'active') ?>"><?= e($paid?'Payment confirmed':'Payment pending') ?></span></header>
<div class="iw-cac-steps"><?php foreach([['Details submitted',true],['Payment confirmed',$paid],['Staff assigned',$assigned],['Processing',in_array($state,['in_progress','waiting_client','revision_requested','delivered','closed'],true)],['Delivered',in_array($state,['delivered','closed'],true)],['Work completed',in_array($state,['delivered','closed'],true)]] as [$label,$done]): ?><span class="<?= $done?'is-done':'' ?>"><i class="bi <?= $done?'bi-check-circle-fill':'bi-circle' ?>"></i><?= e($label) ?></span><?php endforeach; ?></div>
<?php if($latest): ?><article class="iw-cac-event mt-2" data-tone="<?= e($latest['tone']) ?>"><span class="iw-cac-event-icon"><i class="bi bi-info-circle"></i></span><div><small>Latest service update</small><p><?= e($latest['body']) ?></p></div></article><?php endif; ?>
<?php if(iw_service_progress_staff($user,$job)): ?>
<details class="iw-cac-staff-actions"><summary><i class="bi bi-send"></i> Update customer</summary>
<form method="post" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>" class="iw-service-update-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="service_progress">
<label>Progress update<select name="event_code" class="form-select" required><option value="">Choose an update</option><?php foreach(iw_service_progress_templates() as $code=>[$label]): ?><option value="<?= e($code) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
<label>Details<textarea name="event_note" class="form-control" rows="2" maxlength="1000" placeholder="Explain what the customer needs to know. Required when asking for a response."></textarea></label>
<label data-iw-proof-field>Supporting document<select name="proof_id" class="form-select"><option value="">Select uploaded proof</option><?php foreach($files??[] as $file): if(!in_array($file['uploader_role']??'',['admin','agent'],true))continue; ?><option value="<?= (int)$file['id'] ?>"><?= e((string)$file['file_name']) ?></option><?php endforeach; ?></select></label>
<p data-iw-proof-help class="small text-muted">Approval and delivery require proof uploaded by staff. <a href="#iwJobFiles" data-iw-upload-proof>Upload documents</a></p>
<button class="btn btn-primary mt-2" data-iw-publish>Publish and notify customer</button>
</form></details>
<script>
(function(){
 const form=document.querySelector('.iw-service-update-form');if(!form)return;
 const event=form.querySelector('[name=event_code]'),proof=form.querySelector('[name=proof_id]'),help=form.querySelector('[data-iw-proof-help]'),button=form.querySelector('[data-iw-publish]');
 function sync(){const required=['approved','ready'].includes(event.value);proof.required=required;
 const missing=required&&proof.options.length<2;
 help.classList.toggle('text-danger',missing);help.classList.toggle('text-muted',!missing);
 help.firstChild.textContent=missing?'Upload proof before submitting this update. ':'Approval and delivery require proof uploaded by staff. ';
 button.disabled=missing;button.textContent=event.value==='ready'?'Deliver and notify customer':'Publish and notify customer';}
 event.addEventListener('change',sync);sync();
})();
</script>
<?php endif; ?></section>
