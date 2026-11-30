<?php
$reviewState = $staffReviewState;
$receivedReview = $reviewState['review'];
$lastRequest = $reviewState['last'];
$reviewLink = portal_absolute_url(job_review_request_url((int) $job['id']));
?>
<section class="card mb-3" id="staff-customer-feedback" aria-labelledby="staff-customer-feedback-title">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-2">
      <h2 class="h6 mb-0" id="staff-customer-feedback-title"><i class="bi bi-star" aria-hidden="true"></i> Customer feedback</h2>
      <span class="badge <?= $receivedReview ? 'bg-success' : 'bg-secondary' ?>"><?= $receivedReview ? 'Review received' : ($lastRequest ? 'Awaiting review' : 'No review yet') ?></span>
    </div>
    <?php if ($receivedReview): ?>
      <p class="mb-1 fw-semibold"><?= e(job_review_label((int) $receivedReview['rating'])) ?> · <?= job_review_five_point_score((int) $receivedReview['rating']) ?>/5</p>
      <?php if (trim((string) ($receivedReview['feedback'] ?? '')) !== ''): ?>
        <p class="mb-1 text-break"><?= nl2br(e((string) $receivedReview['feedback'])) ?></p>
      <?php endif; ?>
      <small class="text-muted"><?= !empty($receivedReview['is_public']) ? 'Customer consented to public feedback.' : 'Private customer feedback.' ?> · <?= e((string) $receivedReview['created_at']) ?></small>
    <?php else: ?>
      <div class="small text-muted mb-2">
        <?php if ($lastRequest): ?>
          Last recorded request: <?= e((string) $lastRequest['created_at']) ?>
          · <?= $lastRequest['comment'] === JOB_REVIEW_AUTO_LOG ? 'Automatic' : e((string) ($lastRequest['actor_name'] ?: 'Service team')) ?>.
        <?php else: ?>
          No recorded review request.
        <?php endif; ?>
        <?php if ($reviewState['legacy_closure']): ?>
          <div>An earlier closure invitation may have been sent; historical delivery cannot be verified.</div>
        <?php endif; ?>
        <div><?= (int) $reviewState['count'] ?> / <?= JOB_REVIEW_REQUEST_LIMIT ?> invitation slots used (including initial invitation).</div>
      </div>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <form method="post" action="<?= e(url('job', ['id' => (int) $job['id']])) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="form_action" value="request_customer_review">
          <button type="submit" class="btn btn-sm btn-primary" <?= $reviewState['reason'] !== '' ? 'disabled' : '' ?>>
            <i class="bi bi-send" aria-hidden="true"></i> <?= $lastRequest ? 'Send review reminder' : 'Request customer review' ?>
          </button>
        </form>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="copy-customer-review-link" data-review-link="<?= e($reviewLink) ?>"><i class="bi bi-link-45deg" aria-hidden="true"></i> Copy review link</button>
      </div>
      <?php if ($reviewState['reason'] !== ''): ?><p class="small text-muted mt-2 mb-0"><?= e($reviewState['reason']) ?></p><?php endif; ?>
      <small class="d-block text-muted mt-2">The customer must sign in to their own account. Sharing a link does not send an in-portal request or count as one.</small>
      <div class="small mt-1" id="copy-review-link-status" role="status" aria-live="polite"></div>
      <script>
      (function () {
        var button = document.getElementById('copy-customer-review-link');
        var status = document.getElementById('copy-review-link-status');
        if (!button || !status) return;
        button.addEventListener('click', async function () {
          var link = button.getAttribute('data-review-link');
          try {
            await navigator.clipboard.writeText(link);
            status.textContent = 'Review link copied.';
          } catch (error) {
            var field = document.createElement('input');
            field.type = 'text';
            field.readOnly = true;
            field.className = 'form-control form-control-sm mt-2';
            field.value = link;
            status.textContent = 'Select and copy this link:';
            status.appendChild(field);
            field.focus();
            field.select();
          }
        });
      })();
      </script>
    <?php endif; ?>
  </div>
</section>
