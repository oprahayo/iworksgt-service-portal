<?php
$user = current_user();
if (($user['role'] ?? '') === 'author') {
    require __DIR__ . '/author-dashboard.php';
    return;
}
$heroKicker = 'Workspace';
$heroMessage = 'Book services, track progress, and keep delivery fully remote.';

if (($user['role'] ?? '') === 'agent') {
    $heroKicker = 'Staff workspace';
    $heroMessage = 'Pick up paid services, update customers and deliver completed work.';
}

if (in_array((string) ($user['role'] ?? ''), ['admin', 'finance', 'super_admin'], true)) {
    $heroKicker = 'Service workspace';
    $heroMessage = 'Assign paid orders, follow progress and help customers.';
}

if (($user['role'] ?? '') === 'super_admin') {
    $heroKicker = 'Super Admin Hub';
    $heroMessage = 'Manage registrations, customer services, editorial content and platform operations.';
}
?>
<?php if (!empty($blockingAnnouncement)): ?>
<div class="announcement-lock">
  <div class="announcement-card">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
      <h2 class="h5 mb-0"><?= e($blockingAnnouncement['title']) ?></h2>
      <span class="badge text-bg-warning">Announcement</span>
    </div>
    <div class="announcement-body mb-3">
      <?php if (!empty($blockingAnnouncement['message_html'])): ?>
        <?= (string) $blockingAnnouncement['message_html'] ?>
      <?php else: ?>
        <?= nl2br(e((string) ($blockingAnnouncement['message'] ?? ''))) ?>
      <?php endif; ?>
    </div>
    <?php if (!empty($blockingAnnouncement['attachment_path'])): ?>
      <div class="mb-3">
        <a class="btn btn-sm btn-outline-primary" href="download.php?announcement_id=<?= (int) $blockingAnnouncement['id'] ?>">Download attachment</a>
      </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('dashboard')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form_action" value="acknowledge_announcement">
      <input type="hidden" name="announcement_id" value="<?= (int) $blockingAnnouncement['id'] ?>">
      <button class="btn btn-primary" type="submit">Read and close</button>
    </form>
  </div>
</div>
<script>document.body.classList.add('announcement-open');</script>
<?php endif; ?>

<div class="dashboard-page iw-service-dashboard">
  <header class="iw-ops-page-head">
    <div><span class="iw-ops-eyebrow"><?= e($heroKicker) ?></span><h1>Hello, <?= e($user['full_name']) ?></h1><p><?= e($heroMessage) ?></p></div>
    <a class="btn btn-primary" href="<?= e(url('jobs',['payment_status'=>'paid'])) ?>"><i class="bi bi-briefcase"></i> Open service orders</a>
  </header>
  <nav class="iw-ops-dashboard-links" aria-label="Common workspace actions">
    <?php if(has_role(['admin','finance'])): ?>
    <a href="<?= e(url('services')) ?>"><i class="bi bi-grid"></i> Services &amp; prices</a>
    <a href="<?= e(url('payments')) ?>"><i class="bi bi-credit-card"></i> Payments</a>
    <?php endif; ?>
    <?php if(has_role(['admin'])): ?><a href="<?= e(url('users')) ?>"><i class="bi bi-people"></i> Customers &amp; staff</a><?php endif; ?>
    <?php if(has_role(['admin','agent'])): ?><a href="<?= e(url('messages')) ?>"><i class="bi bi-chat-left-text"></i> Messages</a><?php endif; ?>
  </nav>
  <div class="row g-3 mb-4">
    <?php foreach($stats as $label=>$value): if(in_array($label,['earned_total','available_balance'],true))continue; ?>
    <div class="col-6 col-lg-4"><div class="card metric"><div class="card-body"><small class="kicker"><?= e(['job_pool'=>'Service pool','my_jobs'=>'My active services','jobs_open'=>'Active paid orders','agents'=>'Staff','clients'=>'Customers'][$label]??ucwords(str_replace('_',' ',$label))) ?></small><h5><?= (int)$value ?></h5></div></div></div>
    <?php endforeach; ?>
  </div>
  <section class="card mb-4" aria-labelledby="iwPaidOrdersTitle">
    <div class="card-body d-flex justify-content-between align-items-center"><h2 class="h5 mb-0" id="iwPaidOrdersTitle">Recent paid orders</h2><a href="<?= e(url('jobs',['payment_status'=>'paid'])) ?>">View all</a></div>
    <div class="iw-service-order-list">
    <?php foreach($dashboardOrders??[] as $order): ?>
      <a class="iw-service-order-row" href="<?= e(url('job',['id'=>(int)$order['id']])) ?>">
        <span><strong><?= e($order['service_name']) ?></strong><small><?= e($order['client_name'].' · '.$order['job_code']) ?></small></span>
        <span><small><?= e($order['managed_by_admin_name']??$order['agent_name']??'Awaiting assignment') ?></small><?= status_badge($order['status']) ?><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
      </a>
    <?php endforeach; ?>
    <?php if(empty($dashboardOrders)): ?><p class="text-muted px-3 pb-3">Paid service orders will appear here.</p><?php endif; ?>
    </div>
  </section>
  <?php if(has_role(['admin','finance'])): ?>
  <details class="card mb-3 iw-service-collapsible" <?= $user['role']==='finance'?'open':'' ?>><summary><i class="bi bi-receipt"></i> Payment overview</summary><div class="card-body"><?php require __DIR__.'/partials/transaction-overview.php'; ?></div></details>
  <?php endif; ?>
  <?php if($user['role']==='agent'&&!empty($agentSummary)): ?>
  <details class="card mb-3 iw-service-collapsible"><summary>Existing earnings</summary><div class="card-body"><p>View your recorded earnings and withdrawal history.</p><a class="btn btn-outline-secondary" href="<?= e(url('withdrawals')) ?>">Open earnings</a></div></details>
  <?php endif; ?>
</div>
