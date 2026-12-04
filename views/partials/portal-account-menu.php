<?php
$accountMenuName=trim((string)($user['full_name']??'Account'));
if($accountMenuName==='')$accountMenuName='Account';
?>
<details class="iw-portal-account" data-iw-account-menu>
  <summary class="iw-portal-account-trigger" aria-label="Account menu"><i class="bi bi-person-circle" aria-hidden="true"></i><span class="iw-portal-account-name"><?= e($accountMenuName) ?></span><i class="bi bi-chevron-down iw-portal-account-chevron" aria-hidden="true"></i></summary>
  <div class="iw-portal-account-dropdown">
    <strong class="iw-portal-account-fullname"><?= e($accountMenuName) ?></strong>
    <a href="<?= e(url('profile')) ?>"><i class="bi bi-person" aria-hidden="true"></i> My profile</a>
    <?php if(!empty($iwProductShell)): ?>
    <a href="<?= e(url('invoices')) ?>"><i class="bi bi-wallet" aria-hidden="true"></i> iWorks billing</a>
    <a href="<?= e(url('support')) ?>"><i class="bi bi-question-circle" aria-hidden="true"></i> Help &amp; support</a>
    <?php endif; ?>
    <a href="<?= e(public_url('home')) ?>"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View website</a>
    <a href="logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Sign out</a>
  </div>
</details>
