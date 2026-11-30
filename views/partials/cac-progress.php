<?php
$events=$cacProgress??[];
$latest=$events?end($events):[];
$lastCode=(string)($latest['code']??'');
$expected=(string)($latest['event_id']??'');
$paid=($job['payment_status_effective']??$job['payment_status']??'')==='paid';
$assigned=!empty($job['agent_id'])||!empty($job['managed_by_admin_id']);
$client=($user['role']??'')==='client';
$open=$paid&&!in_array($job['status'],['delivered','closed','cancelled'],true);
$staff=iw_cac_progress_staff($user,$job);
$options=iw_cac_progress_next($lastCode);
$templates=iw_cac_progress_templates();
$clientAction=$open&&$client&&in_array($lastCode,['name_rejected','cac_query'],true);
$isFinished=in_array($job['status'],['delivered','closed'],true);
$proofs=$staff?iw_cac_progress_proofs((int)$job['id']):[];
$existingFiles=array_column($files??[],'file_name','id');
?>
<section class="iw-cac-progress" id="registration-progress" aria-label="Registration progress">
 <header><div><span class="iw-cac-kicker">REGISTRATION TRACKER</span><h2>Your registration journey</h2><p>Follow each verified update. Your application details are already saved.</p></div><span class="iw-cac-status-pill" data-tone="<?= $job['status']==='cancelled'?'failed':($clientAction?'attention':(($lastCode==='documents_ready'||$isFinished)?'complete':($paid?'active':'pending'))) ?>"><?= e($job['status']==='cancelled'?'Cancelled':($isFinished?($job['status']==='closed'?'Complete':'Work completed · awaiting acceptance'):($clientAction?'Your response needed':($latest['title']??($assigned?'Assigned to team':($paid?'Payment confirmed':'Awaiting payment')))))) ?></span></header>
 <div class="iw-cac-steps">
 <?php foreach([['Application submitted',true],['Payment confirmed',$paid],['Team assigned',$assigned],['Name approved',in_array($lastCode,['name_approved','filing_submitted','cac_query','query_received','registered','documents_ready'],true)],['Registration approved',in_array($lastCode,['registered','documents_ready'],true)],['Documents ready',$lastCode==='documents_ready'],['Work completed',$isFinished]] as $i=>[$label,$done]): ?>
  <span class="<?= $done?'is-done':'' ?>"><i class="bi <?= $done?'bi-check-circle-fill':'bi-circle' ?>" aria-hidden="true"></i><?= e($label) ?></span>
 <?php endforeach; ?>
 </div>
 <?php if($clientAction): ?>
 <div class="iw-cac-query"><strong><i class="bi bi-exclamation-circle"></i> <?= e($latest['title']) ?></strong><p><?= e((string)$latest['note']) ?></p>
 <form method="post" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="cac_progress"><input type="hidden" name="expected_event" value="<?= e($expected) ?>"><input type="hidden" name="event_code" value="<?= $lastCode==='name_rejected'?'names_received':'query_received' ?>">
  <label for="cacQueryReply"><?= $lastCode==='name_rejected'?'Enter two alternative names, one on each line':'Your response to the clarification' ?></label><textarea id="cacQueryReply" class="form-control" name="event_note" rows="3" maxlength="1000" required></textarea>
  <button class="btn btn-primary mt-2"><i class="bi bi-send"></i> Send response</button>
 </form></div>
 <?php endif; ?>
 <div class="iw-cac-event-feed">
 <?php foreach(array_reverse($events) as $i=>$event): ?>
 <article class="iw-cac-event" data-tone="<?= e((string)$event['tone']) ?>">
 <span class="iw-cac-event-icon"><i class="bi <?= $event['tone']==='complete'?'bi-check-lg':($event['tone']==='attention'?'bi-exclamation-lg':'bi-clock') ?>" aria-hidden="true"></i></span>
 <div><small><?= e((string)$event['at']) ?><?= $i===0?' · Latest update':'' ?></small><h3><?= e((string)$event['title']) ?></h3><p><?= e((string)$event['message']) ?></p>
 <?php if(!empty($event['note'])): ?><p class="iw-cac-event-note"><?= e((string)$event['note']) ?></p><?php endif; ?>
 <?php if(!empty($event['proof_id'])&&isset($existingFiles[$event['proof_id']])): ?><a href="<?= e('preview.php?id='.(int)$event['proof_id']) ?>"><i class="bi bi-eye"></i> <?= e((string)$existingFiles[$event['proof_id']]) ?></a><?php endif; ?>
 </div></article>
 <?php endforeach; ?>
 <?php if($paid&&$assigned): ?><article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-person-check"></i></span><div><h3>Processing team assigned</h3><p>Your request is assigned to the <?= !empty($job['agent_id'])?'assigned staff member':'administrator' ?>.</p></div></article><?php endif; ?>
 <?php if($paid): ?><article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-check-lg"></i></span><div><h3>Payment confirmed</h3><p>Your payment is confirmed in the order record. No further registration form is required.</p></div></article><?php endif; ?>
 <article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-check-lg"></i></span><div><small><?= e((string)$job['created_at']) ?></small><h3>Application received</h3><p>Your registration information and documents were submitted through the guided application.</p></div></article>
 </div>
 <?php if($staff&&$options): ?>
 <details class="iw-cac-staff-actions" open><summary><i class="bi bi-plus-circle"></i> Publish registration update</summary>
 <p>Choose a verified milestone. Approval requires an official PDF or image uploaded under Documents. Use only the appropriate next step.</p>
 <?php foreach($options as $code): if(in_array($code,['names_received','query_received'],true))continue; [$label,$message,$tone]=$templates[$code]; $requiresProof=in_array($code,['name_approved','registered','documents_ready'],true); $requiresNote=in_array($code,['name_rejected','cac_query'],true); ?>
 <details class="iw-cac-action"><summary><?= e($label) ?><i class="bi bi-chevron-down"></i></summary>
 <form method="post" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>">
 <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="cac_progress"><input type="hidden" name="event_code" value="<?= e($code) ?>"><input type="hidden" name="expected_event" value="<?= e($expected) ?>">
 <p><?= e($message) ?></p>
 <?php if($requiresNote): ?><label>Suggested names or specific information needed<textarea class="form-control" name="event_note" rows="3" maxlength="1000" required></textarea></label><?php endif; ?>
 <?php if($requiresProof): ?><label>Official evidence<select name="proof_id" class="form-select" required><option value="">Select uploaded evidence</option><?php foreach($proofs as $proof): ?><option value="<?= (int)$proof['id'] ?>"><?= e((string)$proof['file_name']) ?></option><?php endforeach; ?></select></label><?php if(!$proofs): ?><p class="small text-danger" role="status">Upload an official PDF or image before you can submit this update. <a href="#iwJobFiles" data-iw-upload-proof>Upload documents</a></p><?php endif; ?><?php endif; ?>
 <button class="btn btn-primary mt-2"<?= $requiresProof&&!$proofs?' disabled':'' ?>><?= $code==='documents_ready'?'Deliver and notify customer':'Publish & notify customer' ?></button>
 </form></details>
 <?php endforeach; ?>
 </details>
 <?php elseif($staff&&!$options): ?><form method="post" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="update_status"><input type="hidden" name="status" value="delivered">
<p class="small">Registration documents were recorded before automatic delivery was introduced.</p><button class="btn btn-primary">Complete recorded delivery</button></form><?php endif; ?>
</section>
