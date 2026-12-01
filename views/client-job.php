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
        <h2>How satisfied were you?</h2>
        <?php if (!empty($clientOrderReview)): ?>
          <p>You rated this service <?= job_review_emoji((int)($clientOrderReview['rating'] ?? 0)) ?> <?= e(job_review_label((int)($clientOrderReview['rating'] ?? 0))) ?>.</p>
          <p><?= nl2br(e((string) ($clientOrderReview['feedback'] ?? ''))) ?></p>
        <?php else: ?>
          <form method="post" action="<?= e(url('job',['id'=>(int) $job['id']])) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="submit_order_review">
            <fieldset class="iw-review-rating-fieldset">
              <legend class="iw-client-field-label">How was your experience?</legend>
              <div class="iw-review-emoji-options" role="radiogroup" aria-label="Choose a satisfaction emoji">
                <?php foreach ([1=>['😠','Very unhappy'],2=>['🙁','Unhappy'],3=>['😐','Okay'],4=>['🙂','Happy'],5=>['😍','Excellent']] as $rating => $face): ?>
                  <label class="iw-review-emoji-choice">
                    <input type="radio" name="rating" value="<?= $rating ?>" required aria-label="<?= e($face[1]) ?>">
                    <span class="iw-review-emoji-face" aria-hidden="true"><?= $face[0] ?></span>
                    <span class="iw-review-emoji-caption"><?= e($face[1]) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <div id="iwReviewDetails">
            <label class="iw-client-field-label" for="clientFeedback">Tell us about your experience (optional)</label>
            <p class="iw-client-small-muted">Think about the communication, turnaround, document access, or what we could improve with <?= e((string)$job['service_name']) ?>.</p>
            <textarea class="iw-client-textarea" name="feedback" id="clientFeedback" rows="3" maxlength="1400" placeholder="What went well? What could be better?"></textarea>
            <label class="iw-client-consent"><input type="checkbox" name="publish_consent" value="1"> Allow iWorks to publish my feedback with an abbreviated name after admin approval</label>
            <button class="iw-client-button" type="submit">Submit feedback</button>
            </div>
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
  if(review&&details){
    var choices=review.querySelectorAll('input[name="rating"]');
    var reveal=function(){details.hidden=!review.querySelector('input[name="rating"]:checked');};
    choices.forEach(function(choice){choice.addEventListener('change',reveal);});reveal();
  }
  var query=new URLSearchParams(window.location.search);
  if(query.get('review')==='1'&&review)review.scrollIntoView({block:'start'});
  var id=query.get('preview_file');
  if(id&&/^\d+$/.test(id)){
    var link=document.querySelector('[data-job-file-id="'+id+'"]');
    if(link){link.scrollIntoView({block:'center'});link.click();}
  }
});
</script>
