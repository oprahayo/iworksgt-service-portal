<?php
/** Minimal customer-only shell; administrative portal keeps its existing UI. */
$clientRoute = (string) ($_GET['page'] ?? 'dashboard');
$clientLogo = logo_path();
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
  <script src="assets/js/suite-launcher.js?v=3" defer></script>
  <script src="assets/js/suite-install.js?v=2" defer></script>
  <link rel="stylesheet" href="assets/css/bh-sales-register.css?v=2">
  <?php if($clientRoute==='job'): ?><link rel="stylesheet" href="assets/css/job-workspace.css?v=20261130b"><?php endif; ?>
</head>
<body class="portal-authenticated iw-client-page <?= e($pageBodyClass ?? '') ?>">
<div class="portal-layout iw-client-layout">
  <aside class="portal-sidebar iw-client-sidebar" id="portalSidebar" aria-label="Customer navigation">
    <div class="iw-client-side-brand">
      <a href="<?= e(url('dashboard')) ?>" aria-label="iWorks customer home">
        <img class="iw-client-logo iw-compact-logo" src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1" alt="" width="49" height="28" decoding="async">
        <span class="iw-compact-wordmark">iWORKS<small>GLOBAL</small></span>
      </a>
      <button class="iw-client-nav-close" id="sidebarCloseBtn" aria-label="Close menu" type="button"><i class="bi bi-x-lg"></i></button>
    </div>
    <nav class="iw-client-menu" aria-label="Customer navigation">
      <a class="<?= $clientRoute === 'dashboard' && ($_GET['section']??'')!=='services' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>"><i class="bi bi-house-door"></i> Home</a>
      <?php require __DIR__.'/sales-sidebar.php'; ?>
      <a class="<?= $clientRoute === 'dashboard' && ($_GET['section']??'')==='services' ? 'active' : '' ?>" href="<?= e(url('dashboard',['section'=>'services'])) ?>"><i class="bi bi-grid"></i> iWorks services</a>
      <a class="<?= in_array($clientRoute, ['applications','trademark','job','jobs'], true) ? 'active' : '' ?>" href="<?= e(url('applications')) ?>"><i class="bi bi-folder2-open"></i> My orders</a>
      <a class="<?= in_array($clientRoute, ['invoices','card_vault'], true) ? 'active' : '' ?>" href="<?= e(url('invoices')) ?>"><i class="bi bi-receipt"></i> iWorks billing</a>
      <a class="<?= $clientRoute === 'profile' ? 'active' : '' ?>" href="<?= e(url('profile')) ?>"><i class="bi bi-person"></i> Profile</a>
    </nav>
    <div class="iw-client-side-foot">
      <a href="<?= e(url('support')) ?>"><i class="bi bi-question-circle"></i> Help & support</a>
      <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a>
    </div>
  </aside>
  <div class="sidebar-overlay" id="sidebarOverlay"></div>
  <div class="portal-main iw-client-main">
    <header class="portal-topbar iw-client-topbar">
      <div class="iw-client-topbar-left">
        <button type="button" id="sidebarOpenBtn" aria-label="Open customer menu" aria-controls="portalSidebar" aria-expanded="false" class="iw-client-menu-btn"><i class="bi bi-list"></i></button>
        <a class="iw-client-top-home" href="<?= e(public_url('home')) ?>" aria-label="View website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>Main website</span></a>
      </div>
      <div class="iw-client-topbar-right">
        <a class="iw-client-notification" id="topbarNotificationBtn" href="<?= e(url('notifications')) ?>" aria-label="Notifications">
          <i class="bi bi-bell" aria-hidden="true"></i><span id="topbarUnreadBadge" class="badge rounded-pill text-bg-danger <?= ($unreadCount??0)>0?'':'d-none' ?>" data-unread="<?= (int)($unreadCount??0) ?>" data-latest="<?= (int)($latestNotificationId??0) ?>"><?= (int)($unreadCount??0) ?></span>
        </a>
        <?php require __DIR__.'/suite-launcher.php'; ?>
        <?php require __DIR__.'/portal-account-menu.php'; ?>
      </div>
    </header>
    <?php require __DIR__ . '/mobile-suite-nav.php'; ?>
    <main class="portal-content iw-client-content" id="main-content">
      <?php if ($msg = flash('success')): ?><div class="alert alert-success" role="status"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($msg = flash('error')): ?><div class="alert alert-danger" role="alert"><?= e($msg) ?></div><?php endif; ?>
