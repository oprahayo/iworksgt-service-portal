<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <h1 class="h4 mb-0">Notifications</h1>
  <div class="d-flex gap-2 flex-wrap">
    <button class="btn btn-sm btn-outline-secondary" id="iwBrowserAlerts" type="button" hidden><i class="bi bi-bell"></i> Enable browser alerts</button>
    <form method="post" action="<?= e(url('notifications')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form_action" value="read_all">
      <button class="btn btn-sm btn-outline-secondary" type="submit">Mark all as read</button>
    </form>
    <form method="post" action="<?= e(url('notifications')) ?>" onsubmit="return confirm('Clear all notifications?');">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form_action" value="clear_all">
      <button class="btn btn-sm btn-outline-danger" type="submit">Clear all</button>
    </form>
  </div>
</div>

<section id="iwMobilePush" data-csrf="<?= e(csrf_token()) ?>" data-user="<?= (int)(current_user()['id']??0) ?>" class="card p-3 mb-3" hidden>
  <h2 class="h6"><i class="bi bi-phone"></i> Phone notifications</h2>
  <p class="small text-muted" role="status" aria-live="polite">Checking availability.</p>
  <button type="button" class="btn btn-outline-primary btn-sm align-self-start" disabled>Enable phone alerts</button>
  <button type="button" data-push-test class="btn btn-outline-secondary btn-sm align-self-start mt-2" hidden>Send test notification</button>
</section>
<script src="/assets/js/mobile-push.js?v=2" defer></script>
<div class="card notification-center-card">
  <div class="card-body p-0">
    <?php foreach ($notifications as $notification): ?>
      <?php
        $isUnread = (int) ($notification['is_read'] ?? 0) === 0;
        $title = trim((string) ($notification['title'] ?? ''));
        $message = trim((string) ($notification['message'] ?? ''));
        if ($title === '') {
            $title = 'Notification';
        }
      ?>
      <div class="notification-row <?= $isUnread ? 'notification-unread' : '' ?>">
        <a class="notification-main-link" href="<?= e(url('notifications', ['open' => (int) $notification['id']])) ?>">
          <div class="notification-row-head">
            <strong class="notification-row-title"><?= e($title) ?></strong>
            <span class="notification-row-time"><?= e((string) ($notification['created_at'] ?? '')) ?></span>
          </div>
          <p class="notification-row-text mb-0"><?= e($message) ?></p>
        </a>
        <div class="notification-row-actions">
          <?php if ($isUnread): ?>
            <form method="post" action="<?= e(url('notifications')) ?>">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="form_action" value="read_one">
              <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
              <button class="btn btn-sm btn-light" type="submit" title="Mark as read">
                <i class="bi bi-check2"></i>
              </button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= e(url('notifications')) ?>" onsubmit="return confirm('Remove this notification?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_action" value="clear_one">
            <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit" title="Clear notification">
              <i class="bi bi-x-lg"></i>
            </button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (!$notifications): ?>
      <div class="p-4 text-center text-muted">No notifications yet.</div>
    <?php endif; ?>
  </div>
</div>

<p id="iwBrowserAlertsStatus" class="small text-muted" aria-live="polite"></p>
<script>
(function(){
 const button=document.getElementById('iwBrowserAlerts'),status=document.getElementById('iwBrowserAlertsStatus');
 if(!button||!('Notification' in window)||!window.isSecureContext)return;
 const key='iw-foreground-alerts-<?= (int)(current_user()['id']??0) ?>';
 function render(){try{button.hidden=false;button.textContent=Notification.permission==='granted'&&localStorage.getItem(key)==='1'?'Disable browser alerts':'Enable browser alerts';status.textContent='Browser alerts are available while this portal is open. Background phone alerts are not enabled.';}catch(_){button.hidden=true;}}
 button.addEventListener('click',async()=>{try{
  if(Notification.permission==='granted'&&localStorage.getItem(key)==='1'){localStorage.removeItem(key);render();return;}
  const permission=await Notification.requestPermission();if(permission==='granted'){localStorage.setItem(key,'1');render();}else status.textContent='Browser notifications were not enabled. You can still use the notification centre and email.';
 }catch(_){status.textContent='This browser does not support these alerts.';}});
 render();
})();
</script>