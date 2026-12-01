<?php
/* Customer-specific, streamlined view of the existing operational job. */
$state = (string) ($job['status'] ?? 'pending');
$payment = (string) ($job['payment_status_effective'] ?? $job['payment_status'] ?? 'unpaid');
$uiState = iworks_client_state($payment, $state);
$isClosed = in_array($state, ['closed','cancelled'], true);
$canUpload = can_user_upload_files_to_job($user, $job);
$canManageFiles = can_user_manage_job_files($user, $job);
$clientThreadLocked = in_array($state, ['delivered','closed','cancelled'], true);
$clientCanRevise = can_client_request_job_revision($job);
?>
<div class="iw-client-heading iw-client-heading-row">
  <div>
    <a class="iw-client-back" href="<?= e(url('applications')) ?>"><i class="bi bi-arrow-left"></i> My services</a>
    <span class="iw-client-eyebrow">SERVICE TRACKING · <?= e((string) ($job['job_code'] ?? '')) ?></span>
    <h1><?= e((string) ($job['title'] ?: $job['service_name'] ?: 'Service request')) ?></h1>
    <p><?= e((string) ($job['service_name'] ?? 'Service')) ?> · Created <?= e((string) ($job['created_at'] ?? '')) ?></p>
  </div>
  <span class="iw-client-status" data-state="<?= e($uiState) ?>"><?= e(iworks_client_state_label($uiState)) ?></span>
</div>
<section class="iw-client-order-summary" aria-label="Order summary">
  <div><span>Service status</span><strong><?= e(ucwords(str_replace('_',' ',$state))) ?></strong></div>
  <div><span>Payment</span><strong><?= e(ucwords(str_replace('_',' ',$payment))) ?></strong></div>
  <div><span>Total amount</span><strong><?= e(money((float) ($job['amount'] ?? 0), (string) ($job['currency'] ?? default_currency()))) ?></strong></div>
  <?php if (!empty($invoice)): ?>
    <a class="iw-client-button iw-client-button-soft" href="<?= e('invoice.php?id=' . (int) $invoice['id']) ?>">
      <i class="bi bi-receipt"></i> <?= $payment==='paid' ? 'View invoice' : 'Review & pay' ?>
    </a>
  <?php endif; ?>
</section>
<?php if ($payment !== 'paid' && !empty($invoice) && $state !== 'cancelled'): ?>
  <div class="iw-client-next-step">
    <i class="bi bi-wallet2"></i>
    <div><strong>Next step: complete payment</strong><p>Your application is saved. Once payment is verified, our team can begin processing it.</p></div>
    <a class="iw-client-button" href="<?= e('invoice.php?id=' . (int) $invoice['id']) ?>">Pay invoice <i class="bi bi-arrow-right"></i></a>
  </div>
<?php elseif ($state === 'delivered'): ?>
  <div class="iw-client-next-step">
    <i class="bi bi-check-circle"></i>
    <div><strong>Service delivered</strong><p>Review the completed work and let us know if a revision is needed.</p></div>
  </div>
<?php endif; ?>

<?php if (!empty($cacLinked)): require __DIR__.'/partials/cac-progress.php'; else: require __DIR__.'/partials/service-progress.php'; endif; ?>
    <?php if (in_array($state,['delivered','closed'],true) && $payment==='paid'): ?>
      <section class="iw-client-detail-panel" id="iwOrderReview">
        <h2>Send feedback</h2>
        <?php if (!empty($clientOrderReview)): ?>
          <p>You rated this service <?= job_review_emoji((int)($clientOrderReview['rating'] ?? 0)) ?> <?= e(job_review_label((int)($clientOrderReview['rating'] ?? 0))) ?>.</p>
          <p><?= nl2br(e((string) ($clientOrderReview['feedback'] ?? ''))) ?></p>
        <?php else: ?>
          <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="submit_order_review">
            <input type="hidden" name="feedback_mode" value="quick">
<style>
.iw-quick-review .iw-review-three-options{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:.55rem!important}
.iw-quick-review .iw-mood{position:relative;display:flex!important;flex-direction:column;align-items:center;justify-content:center;gap:.5rem;min-width:0;min-height:92px;padding:.7rem .2rem!important;border:2px solid #dfe3e6!important;border-radius:12px;background:#fff!important;color:#6b7280!important;cursor:pointer;text-align:center;transition:border-color .15s,background-color .15s,color .15s}
.iw-quick-review .iw-mood input,.iw-quick-review .iw-reason input{position:absolute;opacity:0;width:1px;height:1px}
.iw-quick-review .iw-mood .bi{font-size:2rem;line-height:1}
.iw-quick-review .iw-mood[data-mood="1"]{--mood:#c2410c;--tint:#fff4ed}
.iw-quick-review .iw-mood[data-mood="3"]{--mood:#b45309;--tint:#fff7e6}
.iw-quick-review .iw-mood[data-mood="5"]{--mood:#087b52;--tint:#edf9f2}
.iw-quick-review .iw-mood:has(input:checked){color:var(--mood)!important;border-color:var(--mood)!important;background:var(--tint)!important}
.iw-quick-review .iw-mood:has(input:focus-visible),.iw-quick-review .iw-reason:has(input:focus-visible){outline:2px solid #f56613;outline-offset:3px}
.iw-quick-review .iw-reason-list{display:flex;flex-wrap:wrap;gap:.45rem;margin:.5rem 0 1rem}
.iw-quick-review .iw-reason{position:relative;display:inline-flex;align-items:center;padding:.5rem .85rem;border:1px solid #dfe3e6;border-radius:999px;background:#fff;color:#374151;cursor:pointer;font-size:.88rem;min-height:40px}
.iw-quick-review .iw-reason:has(input:checked){background:#f56613;border-color:#f56613;color:#fff}
.iw-quick-review .iw-reason:has(input:disabled){opacity:.5;cursor:default}
.iw-quick-review [hidden]{display:none!important}
.iw-quick-review textarea{width:100%;margin-bottom:.75rem}
@media(prefers-reduced-motion:reduce){.iw-quick-review .iw-mood{transition:none}}
</style>
<div class="iw-quick-review">
 <fieldset class="iw-review-rating-fieldset">
  <legend class="fw-semibold mb-2" data-iw-mood-question aria-live="polite">How satisfied are you with our service?</legend>
  <div class="iw-review-emoji-options iw-review-three-options" role="radiogroup" aria-label="Choose Sad, Neutral or Happy">
   <?php foreach ([1=>['emoji-frown','Sad'],3=>['emoji-neutral','Neutral'],5=>['emoji-smile','Happy']] as $rating=>$face): ?>
   <label class="iw-mood" data-mood="<?= $rating ?>"><input type="radio" name="rating" value="<?= $rating ?>" required><i class="bi bi-<?= e($face[0]) ?>" aria-hidden="true"></i><span><?= e($face[1]) ?></span></label>
   <?php endforeach; ?>
  </div>
 </fieldset>
 <div data-iw-reason-section class="mt-3" hidden>
  <div class="small fw-semibold" data-iw-reason-heading>Choose up to 3 reasons (optional)</div>
  <?php foreach([1,3,5] as $mood): ?>
  <div class="iw-reason-list" data-iw-reasons="<?= $mood ?>" hidden>
   <?php foreach(iw_job_review_reason_options($mood) as $reasonKey=>$reasonLabel): ?>
    <label class="iw-reason"><input type="checkbox" name="feedback_reasons[]" value="<?= e($reasonKey) ?>" disabled><span><?= e($reasonLabel) ?></span></label>
   <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <small class="text-muted d-block mb-2" data-iw-reason-count aria-live="polite">0 of 3 selected</small>
 </div>
 <label class="small fw-semibold d-block mt-3 mb-1">Additional feedback (optional)<textarea class="form-control iw-client-textarea mt-1" name="feedback" rows="3" maxlength="1100" placeholder="Anything else you would like to tell us?"></textarea></label>
 <button class="btn btn-primary iw-client-button w-100" type="submit">Send feedback</button>
 <small class="text-muted d-block mt-2">Your feedback helps us improve our services.</small>
</div>
<script>
(function(){
 var script=document.currentScript,root=script&&script.previousElementSibling;
 if(!root||!root.classList.contains('iw-quick-review'))return;
 var section=root.querySelector('[data-iw-reason-section]'),question=root.querySelector('[data-iw-mood-question]'),heading=root.querySelector('[data-iw-reason-heading]'),counter=root.querySelector('[data-iw-reason-count]'),groups=Array.from(root.querySelectorAll('[data-iw-reasons]'));
 var active=null;
 var prompts={'1':'Sorry about that. What went wrong?','3':'What could we have done better?','5':'Good to hear. What worked well?'};
 function count(){if(!active)return;var boxes=Array.from(active.querySelectorAll('input')),selected=boxes.filter(function(x){return x.checked;}).length;boxes.forEach(function(x){x.disabled=!x.checked&&selected>=3;});counter.textContent=selected+' of 3 selected';}
 function choose(){var chosen=root.querySelector('input[name="rating"]:checked');if(!chosen)return;question.textContent=prompts[chosen.value];heading.textContent=chosen.value==='5'?'What did you like? Pick up to 3.':'What could be improved? Pick up to 3.';section.hidden=false;groups.forEach(function(group){var visible=group.dataset.iwReasons===chosen.value;group.hidden=!visible;group.querySelectorAll('input').forEach(function(x){if(!visible)x.checked=false;x.disabled=!visible;});if(visible)active=group;});count();}
 root.addEventListener('change',function(e){if(e.target.name==='rating')choose();else if(e.target.name==='feedback_reasons[]')count();});choose();
})();
</script>
</form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
<div class="iw-client-detail-grid">
  <div class="iw-client-detail-main">
    <details class="iw-client-detail-panel iw-service-collapsible"><summary>Submitted service information</summary>
      <div class="iw-client-detail-panel-title"><h2>Service information</h2>
        <?php if (!empty($wizardTrademark)): ?>
          <a href="<?= e(url('trademark',['id'=>(int) $wizardTrademark['id'],'step'=>'payment'])) ?>">View trademark application <i class="bi bi-arrow-up-right"></i></a>
        <?php endif; ?>
      </div>
      <div class="iw-client-request-description"><?= nl2br(e((string) ($job['description'] ?: 'Details will appear here.'))) ?></div>
      <?php if (!empty($cacLinked)): ?>
        <a class="iw-client-button iw-client-button-soft mt-3" href="<?= e(url('cac_filing',['id'=>(int)$cacLinked['id']])) ?>"><i class="bi bi-file-earmark-check"></i> View CAC registration submission</a>
      <?php endif; ?>
    </details>

    <section class="iw-client-detail-panel">
      <div class="iw-client-detail-panel-title"><h2>Messages</h2><span class="iw-client-small-muted">Updates about this service</span></div>
      <?php if (!$comments): ?><p class="iw-client-small-muted">No messages yet. You can ask a question below.</p><?php endif; ?>
      <div class="iw-client-comment-feed">
        <?php foreach (array_reverse($comments) as $comment): $display=iw_service_comment_display($comment); ?>
          <article class="iw-client-comment iw-service-event" data-tone="<?= e($display['tone']) ?>">
            <div><strong><?= e((string) ($comment['full_name'] ?? 'iWorks team')) ?></strong><small><?= e((string) ($comment['created_at'] ?? '')) ?></small></div>
            <p><?= nl2br(e($display['body'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if (!$clientThreadLocked): ?>
        <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="form_action" value="add_comment">
          <label class="iw-client-field-label" for="clientJobMessage">Send a message</label>
          <textarea id="clientJobMessage" class="iw-client-textarea" name="comment" rows="3" placeholder="Ask a question or share an update" required></textarea>
          <button class="iw-client-button" type="submit"><i class="bi bi-send"></i> Send message</button>
        </form>
      <?php else: ?><p class="iw-client-small-muted">Messages are read-only for this delivered or closed service.</p><?php endif; ?>
    </section>

    <section class="iw-client-detail-panel" id="iwOrderFiles">
      <div class="iw-client-detail-panel-title"><h2>Files</h2><span class="iw-client-small-muted">Uploaded documents and deliverables</span></div>
      <div class="iw-client-form-list">
        <?php foreach ($files as $file): ?>
          <div class="iw-client-form-row">
            <div><strong><?= e((string) ($file['file_name'] ?? 'File')) ?></strong><small>Uploaded <?= e((string) ($file['created_at'] ?? '')) ?></small></div>
            <a class="iw-client-button iw-client-button-soft" href="<?= e('preview.php?id=' . (int) ($file['id'] ?? 0)) ?>" data-file-preview data-job-file-id="<?= (int)$file['id'] ?>" data-file-name="<?= e((string)$file['file_name']) ?>">Preview</a>
          </div>
        <?php endforeach; ?>
        <?php if (!$files): ?><p class="iw-client-small-muted">No files have been uploaded for this service.</p><?php endif; ?>
      </div>
      <?php if ($canUpload): ?>
        <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>" enctype="multipart/form-data" class="iw-client-file-upload">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="form_action" value="upload_file">
          <label class="iw-client-field-label" for="clientJobFile">Add documents</label>
          <input type="file" id="clientJobFile" name="attachment[]" multiple required>
          <button type="submit" class="iw-client-button iw-client-button-soft">Upload documents</button>
        </form>
      <?php endif; ?>
    </section>

    <?php if ($state === 'delivered'): ?>
      <section class="iw-client-detail-panel">
        <h2>Confirm delivery</h2>
        <div class="iw-client-delivery-actions">
          <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="accept_delivery">
            <button type="submit" class="iw-client-button">Accept delivery</button>
          </form>
          <?php if ($clientCanRevise): ?>
          <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="request_revision">
            <input class="iw-client-input" type="text" name="revision_note" placeholder="Describe the revision (optional)">
            <button class="iw-client-button iw-client-button-soft" type="submit">Request revision</button>
          </form>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>


  </div>

  <aside class="iw-client-detail-aside">
    <section class="iw-client-detail-panel iw-client-support-panel">
      <i class="bi bi-headset"></i>
      <h2>Need assistance?</h2>
      <p>Use Messages to contact our team about this specific service. Your history stays attached to the request.</p>
    </section>
  </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded',function(){
  var review=document.getElementById('iwOrderReview'), details=document.getElementById('iwReviewDetails');
  var query=new URLSearchParams(window.location.search);
  if(query.get('review')==='1'&&review)review.scrollIntoView({block:'start'});
  var id=query.get('preview_file');
  if(id&&/^\d+$/.test(id)){
    var link=document.querySelector('[data-job-file-id="'+id+'"]');
    if(link){link.scrollIntoView({block:'center'});link.click();}
  }
});
</script>
