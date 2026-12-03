<?php
/** @var string $title */
$user = null;
try {
    $user = current_user();
} catch (Throwable $e) {
    $user = null;
}
// The controller resolves root and pretty-path login without a page query.
$currentPage = $_GET['page'] ?? 'dashboard';
if (!$user && isset($page) && is_string($page) && in_array($page,['login','register','forgot_password','otp','reset_password'],true)) {
    $currentPage = $page;
}
$iwGuestAccountPage = !$user && in_array($currentPage,['login','register','forgot_password','otp','reset_password'],true);
$logo = logo_path();
$favicon = favicon_path();
$seoDescriptionText = seo_description();
$seoTagsText = seo_tags();
$unreadCount = 0;
$latestNotificationId = 0;
$pageHeading = trim(str_replace(' - ' . app_name(), '', $title ?: ''));
if ($pageHeading === '') {
    $pageHeading = app_name();
}
$portalHint = null;
$pageBodyClass = 'page-' . preg_replace('/[^a-z0-9_-]+/i', '-', strtolower((string) $currentPage));
$bodyClass = trim(($user ? 'portal-authenticated' : 'portal-guest') . ' ' . $pageBodyClass);

if ($user) {
    try {
        $notificationState = notification_realtime_state((int) $user['id']);
        $unreadCount = (int) ($notificationState['unread_count'] ?? 0);
        $latestNotificationId = (int) ($notificationState['latest_id'] ?? 0);
    } catch (Throwable $e) {
        $unreadCount = 0;
        $latestNotificationId = 0;
    }

    try {
        $portalHint = portal_next_step_hint($user, (string) $currentPage);
    } catch (Throwable $e) {
        $portalHint = null;
    }
}

// Customer accounts use the dedicated application workspace. The operational
// admin/finance/agent layout below remains untouched.
if ($user && (string) ($user['role'] ?? '') === 'client') {
    require __DIR__ . '/client-header.php';
    return;
}

$sidebarItems = [];
if ($user && (string)($user['role'] ?? '') === 'student') {
    $sidebarItems = [
        ['page'=>'academy','label'=>'Dashboard','icon'=>'bi-speedometer2','url'=>'/academy.php?action=dashboard'],
        ['page'=>'academy_courses','label'=>'My Courses','icon'=>'bi-book','url'=>'/academy.php?action=courses'],
        ['page'=>'academy_certificates','label'=>'My Certificates','icon'=>'bi-award','url'=>'/academy.php?action=certificates'],
    ];
} elseif ($user && (string)($user['role'] ?? '') === 'author') {
    $sidebarItems = [
        ['page'=>'dashboard','label'=>'Dashboard','icon'=>'bi-speedometer2','url'=>url('dashboard')],
        ['page'=>'blog','label'=>'Insights','icon'=>'bi-journal-richtext','url'=>url('blog')],
    ];
} elseif ($user) {
    $sidebarItems[] = [
        'page' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => 'bi-speedometer2',
        'url' => url('dashboard'),
    ];
    $sidebarItems[] = [
        'page' => 'jobs',
        'label' => 'Service orders',
        'icon' => 'bi-briefcase',
        'url' => url('jobs'),
    ];
    if (has_role(['client', 'admin', 'finance'])) {
        $sidebarItems[] = [
            'page' => 'invoices',
            'label' => 'Invoices',
            'icon' => 'bi-receipt',
            'url' => url('invoices'),
        ];
    }

    if (has_role(['client', 'finance'])) {
        $sidebarItems[] = [
            'page' => 'support',
            'label' => 'Support',
            'icon' => 'bi-life-preserver',
            'url' => url('support'),
        ];
    }

    if (has_role(['agent', 'admin', 'finance'])) {
        $sidebarItems[] = [
            'page' => 'withdrawals',
            'label' => 'Withdrawals',
            'icon' => 'bi-wallet2',
            'url' => url('withdrawals'),
        ];
    }

    if (has_role(['admin', 'agent'])) {
        $sidebarItems[] = [
            'page' => 'community',
            'label' => 'Community',
            'icon' => 'bi-people-fill',
            'url' => url('community'),
        ];
    }

    if (has_role(['admin', 'agent'])) {
        $sidebarItems[] = [
            'page' => 'website_inbox',
            'label' => 'Communications',
            'icon' => 'bi-inboxes',
            'url' => url('website_inbox'),
        ];
        $sidebarItems[] = [
            'page' => 'blog',
            'label' => 'Insights',
            'icon' => 'bi-journal-richtext',
            'url' => url('blog'),
        ];
    }

    if (has_role(['admin', 'finance'])) {
        $sidebarItems[] = [
            'page' => 'services',
            'label' => 'Services',
            'icon' => 'bi-grid',
            'url' => url('services'),
        ];
        $sidebarItems[] = [
            'page' => 'payments',
            'label' => 'Payments',
            'icon' => 'bi-credit-card',
            'url' => url('payments'),
        ];
        $sidebarItems[] = [
            'page' => 'payouts',
            'label' => 'Payouts',
            'icon' => 'bi-cash-coin',
            'url' => url('payouts'),
        ];
        $sidebarItems[] = [
            'page' => 'exports',
            'label' => 'Export',
            'icon' => 'bi-download',
            'url' => url('exports'),
        ];
    }

    if (has_role(['admin'])) {
        $sidebarItems[] = ['page'=>'business_hub_admin','label'=>'Business Hub','icon'=>'bi-buildings','url'=>'/admin-business-hub.php'];
        $sidebarItems[] = ['page'=>'academy','label'=>'Academy','icon'=>'bi-mortarboard','url'=>'/academy.php?action=admin'];
        $sidebarItems[] = [
            'page' => 'users',
            'label' => 'Users',
            'icon' => 'bi-person-lines-fill',
            'url' => url('users'),
        ];
        $sidebarItems[] = [
            'page' => 'media',
            'label' => 'Media',
            'icon' => 'bi-images',
            'url' => url('media'),
        ];
        $sidebarItems[] = [
            'page' => 'editorial_showcase',
            'label' => 'Stories & Feedback',
            'icon' => 'bi-collection',
            'url' => url('editorial_showcase'),
        ];
        $sidebarItems[] = [
            'page' => 'frontend',
            'label' => 'Website',
            'icon' => 'bi-window-stack',
            'url' => url('frontend'),
        ];
        $sidebarItems[] = [
            'page' => 'settings',
            'label' => 'Settings',
            'icon' => 'bi-gear',
            'url' => url('settings'),
        ];
    }
}
if ($user && (string)($user['role'] ?? '') === 'admin') {
    $sidebarItems[] = ['page'=>'system_health','label'=>'System health','icon'=>'bi-heart-pulse','url'=>url('system_health')];
}
$sidebarPriority = [
    'dashboard'=>0, 'jobs'=>10, 'support'=>20, 'website_inbox'=>25, 'live_inbox'=>25, 'messages'=>30, 'community'=>40,
    'services'=>50, 'forms'=>60,
    'blog'=>70, 'editorial_showcase'=>80, 'frontend'=>90, 'media'=>100,
    'invoices'=>110, 'payments'=>120, 'payouts'=>130, 'withdrawals'=>140,
    'users'=>150, 'business_hub_admin'=>155, 'settings'=>160, 'system_health'=>170, 'exports'=>180,
];
usort($sidebarItems, static function(array $a, array $b) use ($sidebarPriority):int {
    return ($sidebarPriority[$a['page']] ?? 999) <=> ($sidebarPriority[$b['page']] ?? 999);
});
$publicPreviewRoutes = ['blog'=>'blog','services'=>'services','frontend'=>'home','editorial_showcase'=>'case-studies'];
$publicPreviewPage = $publicPreviewRoutes[$currentPage] ?? 'home';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <?php if (!empty($academyGuestRegistration)): ?><base href="<?= e(portal_absolute_url('')) ?>"><?php endif; ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?: app_name()) ?></title>
  <meta name="description" content="<?= e($seoDescriptionText) ?>">
  <?php if ($seoTagsText !== ''): ?>
    <meta name="keywords" content="<?= e($seoTagsText) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="<?= e(brand_primary_color()) ?>">
  <meta property="og:title" content="<?= e($title ?: app_name()) ?>">
  <meta property="og:description" content="<?= e($seoDescriptionText) ?>">
  <?php require __DIR__ . '/favicon-head.php'; ?>
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <script src="/assets/js/suite-install.js?v=2" defer></script>
  <link rel="manifest" href="/portal.webmanifest?v=2">
  <link rel="apple-touch-icon" sizes="180x180" href="/assets/branding/iworks-app-180.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <?php if ($iwGuestAccountPage): ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <?php else: ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
  <?php endif; ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/intl-tel-input@23.6.0/build/css/intlTelInput.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
  <link rel="stylesheet" href="assets/css/reviews.css">
  <link rel="stylesheet" href="assets/css/emoji-rating.css?v=20261113-live1">
  <link rel="stylesheet" href="assets/css/cac-registration.css?v=20261130-service2">
  <link rel="stylesheet" href="assets/css/brand-color-pass.css?v=20261113-live1">
  <link rel="stylesheet" href="assets/css/site-launch-polish.css?v=20261113-launch2">
  <?php if ($currentPage === 'jobs'): ?><link rel="stylesheet" href="assets/css/customer-focused-checkout.css?v=20261113-catalog1"><?php endif; ?>
  <?php if ($currentPage === 'live_inbox'): ?><link rel="stylesheet" href="assets/css/live-inbox.css?v=20261114-visit1"><?php endif; ?>
  <?php if ($currentPage === 'dashboard' && $user && in_array((string)($user['role'] ?? ''),['admin','finance'],true)): ?><link rel="stylesheet" href="assets/css/dashboard-transactions.css?v=20261116-transactions1"><?php endif; ?>
  <?php if ($user && in_array((string)($user['role'] ?? ''),['admin','agent','finance','author'],true)): ?><link rel="stylesheet" href="assets/css/media-admin.css?v=20261130-media1"><?php endif; ?>
  <?php if ($currentPage === 'blog'): ?><link rel="stylesheet" href="assets/css/insights-admin.css?v=20261130a"><?php endif; ?>
  <?php if ($currentPage === 'services' && $user && in_array((string)($user['role'] ?? ''),['admin','finance'],true)): ?><link rel="stylesheet" href="assets/css/service-admin.css?v=20261130-catalogue1"><?php endif; ?>
  <?php if ($currentPage === 'payments' && $user && in_array((string)($user['role'] ?? ''),['admin','finance'],true)): ?><link rel="stylesheet" href="assets/css/payment-review-mobile.css?v=20261116-payment2"><?php endif; ?>
  <link rel="stylesheet" href="assets/css/admin-editorial.css?v=20261112a">
  <?php if (in_array($currentPage,['website_inbox','live_inbox','messages','support','frontend'],true)): ?><link rel="stylesheet" href="assets/css/communications-workspace.css?v=20261127-1"><?php endif; ?>
  <?php if ($user && (string)($user['role'] ?? '') !== 'client'): ?><link rel="stylesheet" href="assets/css/admin-workspace-refresh.css?v=20261113a"><?php endif; ?>
  <?php if ($user && $currentPage === 'job'): ?><link rel="stylesheet" href="assets/css/job-workspace.css?v=20261113b"><?php endif; ?>
  <?php if (!$user && in_array($currentPage, ['login', 'register', 'forgot_password', 'otp'], true)): ?>
    <link rel="stylesheet" href="/assets/css/auth-clean.css?v=20261128-auth2">
    <link rel="stylesheet" href="/assets/css/auth-compact.css?v=20261128-auth2">
  <?php endif; ?>
  <link rel="stylesheet" href="assets/css/iworks-responsive-logo.css?v=20261113-logo1">
  <?php if (($user['role']??'')==='student' || in_array($currentPage, ['academy','academy_courses','academy_certificates','academy_profile'], true)): ?><link rel="stylesheet" href="/assets/css/academy.css?v=17"><?php endif; ?>
  <?php require __DIR__ . '/portal-transition-head.php'; ?>
  <style>
    :root {
      --brand-primary: <?= e(brand_primary_color()) ?>;
      --brand-primary-dark: <?= e(brand_primary_dark_color()) ?>;
      --brand-accent: <?= e(brand_accent_color()) ?>;
    }
    body { font-family: <?= $iwGuestAccountPage ? "'Inter'" : "'Outfit'" ?>, sans-serif; }
  </style>
  <?php if ($user): ?><style id="iwPortalMobileLayout"><?php if(is_readable(__DIR__.'/../../assets/css/portal-mobile-workspace.css')) readfile(__DIR__.'/../../assets/css/portal-mobile-workspace.css'); ?></style><?php endif; ?>
  <?php if ($iwGuestAccountPage): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
  <?php if ($iwGuestAccountPage): ?>
  <style id="iwGuestAccountLayout"><?php readfile(__DIR__.'/../../assets/css/auth-standalone.css'); ?></style>
  <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php require __DIR__ . '/portal-transition-overlay.php'; ?>
<?php if ($user): ?>
<div class="portal-layout">
  <aside class="portal-sidebar" id="portalSidebar" aria-label="Portal navigation">
    <div class="sidebar-head">
      <a class="sidebar-brand fw-bold" href="<?= e(url('dashboard')) ?>" aria-label="<?= e(brand_name()) ?> dashboard">
        <span class="sidebar-brand-full iw-brand-sidebar-lockup">
          <img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1" alt="" class="brand-logo iw-compact-logo" width="49" height="28" decoding="async">
          <span class="iw-compact-wordmark">iWORKS<small>GLOBAL</small></span>
        </span>
        <span class="sidebar-brand-mini" aria-hidden="true">
          <img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1" alt="" class="sidebar-favicon-logo iw-sidebar-mini-icon" width="30" height="20" decoding="async">
        </span>
      </a>
      <span class="iw-ops-sidebar-role"><?= e((($user['role']??'')==='agent'?'Staff':ucfirst((string)($user['role'] ?? 'team')))) ?> workspace</span>
      <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarCloseBtn" aria-label="Close menu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <nav class="sidebar-nav">
      <?php
        $portalGroups = [
          'dashboard'=>'OVERVIEW','academy'=>'ACADEMY','academy_courses'=>'ACADEMY','academy_certificates'=>'ACADEMY','academy_profile'=>'ACADEMY',
          'jobs'=>'SERVICE DELIVERY','support'=>'SERVICE DELIVERY',
          'website_inbox'=>'COMMUNICATION','messages'=>'COMMUNICATION','live_inbox'=>'COMMUNICATION','community'=>'COMMUNICATION',
          'services'=>'SERVICE CATALOGUE','forms'=>'SERVICE CATALOGUE',
          'blog'=>'WEBSITE CONTENT','editorial_showcase'=>'WEBSITE CONTENT','frontend'=>'WEBSITE CONTENT','media'=>'WEBSITE CONTENT',
          'invoices'=>'FINANCE','payments'=>'FINANCE','payouts'=>'FINANCE','withdrawals'=>'FINANCE',
          'users'=>'TEAM & SETTINGS','settings'=>'TEAM & SETTINGS','system_health'=>'TEAM & SETTINGS',
          'exports'=>'REPORTS',
        ];
        $lastGroup='';
      ?>
      <?php foreach ($sidebarItems as $item): ?>
        <?php $group=$portalGroups[$item['page']]??'ADMINISTRATION';
          if ($group!==$lastGroup): ?><span class="iw-admin-nav-label"><?= e($group) ?></span><?php $lastGroup=$group; endif; ?>
        <a class="sidebar-link <?= ($currentPage === $item['page'] || ($item['page']==='website_inbox' && in_array($currentPage,['live_inbox','messages','support'],true))) ? 'active' : '' ?>" href="<?= e($item['url']) ?>" title="<?= e($item['label']) ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span class="sidebar-label"><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
      <a class="sidebar-link iw-ops-site-link" href="<?= e(public_url('home')) ?>" title="View public website in this tab">
        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
        <span class="sidebar-label">View website</span>
      </a>
      <?php if (($user['role']??'') !== 'student'): ?>
      <a class="sidebar-link <?= $currentPage === 'profile' ? 'active' : '' ?>" href="<?= e(url('profile')) ?>" title="My Profile">
        <i class="bi bi-person-circle"></i>
        <span class="sidebar-label">My Profile</span>
      </a>
      <?php endif; ?>
      <a class="sidebar-link" href="logout.php" title="Logout">
        <i class="bi bi-box-arrow-right"></i>
        <span class="sidebar-label">Logout</span>
      </a>
    </div>
  </aside>

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <div class="portal-main">
    <?php if (($user['role']??'')==='student'): require __DIR__.'/academy-student-topbar.php'; else: ?>
    <header class="portal-topbar">
      <div class="iw-portal-topbar-leading d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarOpenBtn" aria-label="Open menu" aria-controls="portalSidebar" aria-expanded="false">
          <i class="bi bi-list"></i>
        </button>
        <button class="btn btn-sm btn-outline-secondary d-none d-lg-inline-flex" type="button" id="sidebarCollapseBtn" aria-label="Toggle sidebar">
          <i class="bi bi-layout-sidebar-inset"></i>
        </button>
        <div class="topbar-title"><?= e($pageHeading) ?></div>
      </div>

      <div class="iw-portal-topbar-actions">
        <?php if (($user['role']??'') !== 'student'): ?>
        <a class="btn btn-sm btn-outline-secondary iw-ops-preview-link" href="<?= e(public_url($publicPreviewPage)) ?>" title="Open corresponding public website page in this tab" aria-label="View website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span class="d-none d-md-inline">View website</span></a>
        <?php endif; ?>
        <a class="btn btn-sm btn-outline-secondary position-relative" id="topbarNotificationBtn" href="<?= e(url('notifications')) ?>" title="Notifications" aria-label="Notifications">
          <i class="bi bi-bell"></i>
          <span
            id="topbarUnreadBadge"
            class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger <?= $unreadCount > 0 ? '' : 'd-none' ?>"
            data-unread="<?= (int) $unreadCount ?>"
            data-latest="<?= (int) $latestNotificationId ?>"
          >
            <?= (int) $unreadCount ?>
          </span>
        </a>
        <?php require __DIR__.'/portal-account-menu.php'; ?>
      </div>
    </header>
    <?php endif; ?>

    <main class="portal-content">
      <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if ($msg = flash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if (is_array($portalHint) && $currentPage === 'dashboard'): ?>
        <div class="alert alert-info d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-2" role="alert">
          <div>
            <strong><?= e((string) ($portalHint['title'] ?? 'Guide')) ?>:</strong>
            <?= e((string) ($portalHint['message'] ?? '')) ?>
          </div>
          <?php if (!empty($portalHint['url'])): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e((string) $portalHint['url']) ?>"><?= e((string) ($portalHint['button'] ?? 'Open')) ?></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
<?php else: ?>
<?php if ($currentPage === 'login'): ?>
<main class="auth-main">
  <div class="auth-main-inner container">
<?php else: ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top<?= $iwGuestAccountPage?' iw-guest-account-nav':'' ?>">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= e(public_url('home')) ?>">
      <picture class="iw-auth-brand-picture">
        <source media="(max-width:575.98px)" srcset="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1">
        <img src="<?= e(portal_absolute_url('assets/branding/iworks-desktop.svg')) ?>?v=20261113-logo1" alt="<?= e(brand_name()) ?>" class="brand-logo" width="204" height="19" decoding="async">
      </picture>
    </a>

    <div class="d-flex align-items-center gap-2">
      <?php if ($currentPage !== 'login'): ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('login')) ?>">Login</a>
      <?php endif; ?>
      <?php if ($currentPage !== 'register'): ?>
        <a class="btn btn-sm btn-primary" href="<?= e(url('register')) ?>">Create account</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php endif; ?>
  <?php if ($msg = flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= e($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <?php if ($msg = flash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= e($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
<?php endif; ?>
