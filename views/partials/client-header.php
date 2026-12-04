<?php
/** Minimal customer-only shell; administrative portal keeps its existing UI. */
$clientRoute = (string) ($_GET['page'] ?? 'dashboard');
$clientLogo = logo_path();
$iwProductShell = true;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($title ?: 'iWorks — Client Workspace') ?></title>
  <?php require __DIR__ . '/favicon-head.php'; ?>
  <meta name="theme-color" content="#ffffff">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <link rel="manifest" href="/portal.webmanifest?v=2">
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/branding/iworks-app-180.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
  <link rel="stylesheet" href="assets/css/client-portal.css?v=20261112d">
  <link rel="stylesheet" href="assets/css/emoji-rating.css?v=20261113-live1">
  <link rel="stylesheet" href="assets/css/cac-registration.css?v=20261130-service2">
  <link rel="stylesheet" href="assets/css/brand-color-pass.css?v=20261113-live1">
  <?php if ($clientRoute === 'jobs'): ?>
    <link rel="stylesheet" href="assets/css/customer-focused-checkout.css?v=20261113-catalog2">
  <?php endif; ?>
  <link rel="stylesheet" href="assets/css/iworks-responsive-logo.css?v=20261113-logo1">
  <style id="iwPortalMobileLayout"><?php if(is_readable(__DIR__.'/../../assets/css/portal-mobile-workspace.css')) readfile(__DIR__.'/../../assets/css/portal-mobile-workspace.css'); ?></style>
  <link rel="stylesheet" href="assets/css/suite-launcher.css?v=1">
  <link rel="stylesheet" href="assets/css/mobile-suite.css?v=1">
  <?php require __DIR__ . '/portal-transition-head.php'; ?>
  <link rel="stylesheet" href="assets/css/suite-phone.css?v=1">
  <script src="assets/js/suite-launcher.js?v=6" defer></script>
  <script src="assets/js/suite-install.js?v=2" defer></script>
  <link rel="stylesheet" href="assets/css/bh-sales-register.css?v=2">
  <link rel="stylesheet" href="assets/css/iw-product-shell.css?v=2">
  <?php if($clientRoute==='job'): ?><link rel="stylesheet" href="assets/css/job-workspace.css?v=20261130b"><?php endif; ?>
</head>
<body class="portal-authenticated iw-client-page iw-product-shell <?= e($pageBodyClass ?? '') ?>">
<div class="portal-layout iw-client-layout">
  <div class="portal-main iw-client-main">
    <header class="portal-topbar iw-client-topbar">
      <div class="iw-client-topbar-left"><?php require __DIR__.'/suite-launcher.php'; ?></div>
      <a class="iw-product-home" href="<?= e(url('dashboard')) ?>" aria-label="iWorks home"><img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1" alt="" width="42" height="28"><span>iWorks</span></a>
      <div class="iw-client-topbar-right">
        <a class="iw-client-notification" id="topbarNotificationBtn" href="<?= e(url('notifications')) ?>" aria-label="Notifications">
          <i class="bi bi-bell" aria-hidden="true"></i><span id="topbarUnreadBadge" class="badge rounded-pill text-bg-danger <?= ($unreadCount??0)>0?'':'d-none' ?>" data-unread="<?= (int)($unreadCount??0) ?>" data-latest="<?= (int)($latestNotificationId??0) ?>"><?= (int)($unreadCount??0) ?></span>
        </a>
        <?php require __DIR__.'/portal-account-menu.php'; ?>
      </div>
    </header>
    <?php $iwSplashApp=match(true){basename((string)($_SERVER['SCRIPT_NAME']??''))==='business-invoicing.php'=>'invoice',$clientRoute==='business_hub'=>'hub',$clientRoute==='dashboard'=>($_GET['section']??'')==='services'?'new':'home',default=>''}; ?>
    <div class="iw-app-splash" id="iwAppSplash" data-app="<?= e($iwSplashApp) ?>" data-scope="<?= (int)($user['id']??0) ?>" hidden aria-hidden="true"><img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>" alt="" width="90" height="62"><span>iWorks</span></div>
    <main class="portal-content iw-client-content" id="main-content">
      <?php if ($msg = flash('success')): ?><div class="alert alert-success" role="status"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert alert-danger" role="alert"><?= e($msg) ?></div><?php endif; ?>
