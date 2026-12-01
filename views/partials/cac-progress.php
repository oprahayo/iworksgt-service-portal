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
$minimum=iw_cac_delivery_minimum((string)($cacLinked['kind']??''));
$nameProofs=[];
foreach($events as $event)if(($event['code']??'')==='name_approved')$nameProofs=array_merge($nameProofs,iw_cac_event_file_ids($event));
$deliveryProofs=array_values(array_filter($proofs,static fn(array $f):bool=>!in_array((int)$f['id'],$nameProofs,true)));
$displayEvents=$events;
if($lastCode==='documents_ready'){
    // Preserve stored historical events but show their final result once.
    $displayEvents=array_values(array_filter($events,static fn(array $e):bool=>($e['code']??'')!=='registered'));
    if($displayEvents){
        $lastIndex=count($displayEvents)-1;
        $displayEvents[$lastIndex]['title']=$templates['documents_ready'][0];$displayEvents[$lastIndex]['message']=$templates['documents_ready'][1];
        // Retain links to historical approved evidence in the single visual milestone.
        if(empty($displayEvents[$lastIndex]['combined_delivery'])){
            $historicalIds=iw_cac_event_file_ids($displayEvents[$lastIndex]);
            foreach($events as $event)if(($event['code']??'')==='registered')$historicalIds=array_merge($historicalIds,iw_cac_event_file_ids($event));
            $displayEvents[$lastIndex]['proof_ids']=array_values(array_unique($historicalIds));
        }
    }
}
?>
<section class="iw-cac-progress" id="registration-progress" aria-label="Registration progress">
 <header><div><span class="iw-cac-kicker">REGISTRATION TRACKER</span><h2>Your registration journey</h2><p>Follow each verified update. Your application details are already saved.</p></div><span class="iw-cac-status-pill" data-tone="<?= $job['status']==='cancelled'?'failed':($clientAction?'attention':(($lastCode==='documents_ready'||$isFinished)?'complete':($paid?'active':'pending'))) ?>"><?= e($job['status']==='cancelled'?'Cancelled':($isFinished?($job['status']==='closed'?'Complete':'Work completed · awaiting acceptance'):($clientAction?'Your response needed':($latest['title']??($assigned?'Assigned to team':($paid?'Payment confirmed':'Awaiting payment')))))) ?></span></header>
 <div class="iw-cac-steps">
 <?php foreach([['Application submitted',true],['Payment confirmed',$paid],['Team assigned',$assigned],['Name approved',in_array($lastCode,['name_approved','filing_submitted','cac_query','query_received','registered','documents_ready'],true)],['Registration approved & documents delivered',$lastCode==='documents_ready'||$isFinished]] as $i=>[$label,$done]): ?>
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
 <?php if($staff&&$options): ?>
 <div class="iw-cac-staff-actions mt-3"><h3 class="h6"><i class="bi bi-plus-circle"></i> Next registration action</h3>
 <?php foreach($options as $code): if(in_array($code,['names_received','query_received'],true))continue; [$label,$message,$tone]=$templates[$code]; $isFinal=$code==='documents_ready'; $requiresProof=$code==='name_approved'; $requiresNote=in_array($code,['name_rejected','cac_query'],true); ?>
 <details class="iw-cac-action" <?= count($options)===1?'open':'' ?>><summary><?= e($isFinal?'Registration approved — deliver documents':$label) ?><i class="bi bi-chevron-down"></i></summary>
 <form method="post" enctype="multipart/form-data" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>" <?= $isFinal?'id="iwCacDeliveryForm"':'' ?>>
 <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="cac_progress"><input type="hidden" name="event_code" value="<?= e($code) ?>"><input type="hidden" name="expected_event" value="<?= e($expected) ?>">
 <?php if($isFinal): ?>
 <p>Select the final CAC documents already uploaded, or add new files below. <?= $minimum===3?'Company registrations require at least three distinct official documents.':'At least one official registration document is required.' ?> This action delivers the documents, closes the job and invites the customer to review the service.</p>
 <?php if($deliveryProofs): ?><fieldset class="mb-3"><legend class="h6">Select uploaded documents</legend>
 <?php foreach($deliveryProofs as $proof): ?><label class="d-flex align-items-start gap-2 py-2"><input class="form-check-input flex-shrink-0" type="checkbox" name="proof_ids[]" value="<?= (int)$proof['id'] ?>"><span class="text-break"><?= e((string)$proof['file_name']) ?></span></label><?php endforeach; ?></fieldset><?php endif; ?>
 <label for="iwCacDeliveryFiles" class="d-block border rounded p-3 text-center" id="iwCacDropZone"><i class="bi bi-cloud-arrow-up d-block fs-3"></i><strong>Drag and drop documents or browse</strong><small class="d-block text-muted">PDF, PNG or JPEG · select multiple files</small></label>
 <input id="iwCacDeliveryFiles" class="form-control mt-2" type="file" name="delivery_documents[]" accept="application/pdf,image/png,image/jpeg" multiple>
 <p class="small text-muted mt-2" id="iwCacSelected" role="status" aria-live="polite">Choose at least <?= $minimum ?> document(s).</p>
 <button class="btn btn-success w-100 mt-2" type="submit"><i class="bi bi-check2-circle"></i> Deliver documents &amp; close job</button>
 <script>
 (function(){
 var form=document.getElementById('iwCacDeliveryForm'),input=document.getElementById('iwCacDeliveryFiles'),zone=document.getElementById('iwCacDropZone'),count=document.getElementById('iwCacSelected');if(!form||!input||!zone||!count)return;
 var refresh=function(){var n=form.querySelectorAll('input[name="proof_ids[]"]:checked').length+input.files.length;count.textContent=n+' selected · minimum <?= $minimum ?>';};form.addEventListener('change',refresh);
 zone.addEventListener('dragover',function(e){e.preventDefault();zone.classList.add('border-primary');});zone.addEventListener('dragleave',function(){zone.classList.remove('border-primary');});zone.addEventListener('drop',function(e){e.preventDefault();zone.classList.remove('border-primary');try{var merged=new DataTransfer();Array.from(input.files).concat(Array.from(e.dataTransfer.files)).forEach(function(f){merged.items.add(f);});input.files=merged.files;refresh();}catch(err){count.textContent='Use the browse button to select documents.';}});
 form.addEventListener('submit',function(e){if(form.querySelectorAll('input[name="proof_ids[]"]:checked').length+input.files.length<<?= $minimum ?>){e.preventDefault();count.textContent='Select at least <?= $minimum ?> final document(s).';return;}form.querySelector('button[type="submit"]').disabled=true;});refresh();
 })();
 </script>
 <?php else: ?>
 <p><?= e($message) ?></p>
 <?php if($requiresNote): ?><label>Suggested names or specific information needed<textarea class="form-control" name="event_note" rows="3" maxlength="1000" required></textarea></label><?php endif; ?>
 <?php if($requiresProof): ?><label>Official evidence<select name="proof_id" class="form-select" required><option value="">Select uploaded evidence</option><?php foreach($proofs as $proof): ?><option value="<?= (int)$proof['id'] ?>"><?= e((string)$proof['file_name']) ?></option><?php endforeach; ?></select></label><?php if(!$proofs): ?><p class="small text-danger" role="status">Upload an official PDF or image before you can submit this update. <a href="#iwJobFiles" data-iw-upload-proof>Upload documents</a></p><?php endif; ?><?php endif; ?>
 <button class="btn btn-primary mt-2"<?= $requiresProof&&!$proofs?' disabled':'' ?>>Publish &amp; notify customer</button>
 <?php endif; ?>
 </form></details>
 <?php endforeach; ?>
 </div>
 <?php elseif($staff&&!$options): ?><form method="post" action="<?= e(url('job',['id'=>(int)$job['id']])) ?>">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="update_status"><input type="hidden" name="status" value="delivered">
<p class="small">Registration documents were recorded before automatic delivery was introduced.</p><button class="btn btn-primary">Complete recorded delivery</button></form><?php endif; ?>
 <div class="iw-cac-event-feed">
 <?php foreach(array_reverse($displayEvents) as $i=>$event): ?>
 <article class="iw-cac-event" data-tone="<?= e((string)$event['tone']) ?>">
 <span class="iw-cac-event-icon"><i class="bi <?= $event['tone']==='complete'?'bi-check-lg':($event['tone']==='attention'?'bi-exclamation-lg':'bi-clock') ?>" aria-hidden="true"></i></span>
 <div><small><?= e((string)$event['at']) ?><?= $i===0?' · Latest update':'' ?></small><h3><?= e((string)$event['title']) ?></h3><p><?= e((string)$event['message']) ?></p>
 <?php if(!empty($event['note'])): ?><p class="iw-cac-event-note"><?= e((string)$event['note']) ?></p><?php endif; ?>
 <?php foreach(iw_cac_event_file_ids($event) as $fileId): if(!isset($existingFiles[$fileId]))continue; ?>
 <div class="d-flex flex-wrap gap-2 align-items-center mt-2"><span class="text-break"><i class="bi bi-file-earmark-pdf"></i> <?= e((string)$existingFiles[$fileId]) ?></span>
 <a href="<?= e('preview.php?id='.$fileId) ?>" data-file-preview data-file-name="<?= e((string)$existingFiles[$fileId]) ?>"><i class="bi bi-eye"></i> Preview</a>
 <a href="<?= e('download.php?id='.$fileId) ?>"><i class="bi bi-download"></i> Download</a></div>
 <?php endforeach; ?>
 </div></article>
 <?php endforeach; ?>
 <?php if($paid&&$assigned): ?><article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-person-check"></i></span><div><h3>Processing team assigned</h3><p>Your request is assigned to the <?= !empty($job['agent_id'])?'assigned staff member':'administrator' ?>.</p></div></article><?php endif; ?>
 <?php if($paid): ?><article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-check-lg"></i></span><div><h3>Payment confirmed</h3><p>Your payment is confirmed in the order record. No further registration form is required.</p></div></article><?php endif; ?>
 <article class="iw-cac-event" data-tone="complete"><span class="iw-cac-event-icon"><i class="bi bi-check-lg"></i></span><div><small><?= e((string)$job['created_at']) ?></small><h3>Application received</h3><p>Your registration information and documents were submitted through the guided application.</p></div></article>
 </div>
</section>
