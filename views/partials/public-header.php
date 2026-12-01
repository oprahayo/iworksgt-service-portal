<?php
$logo = logo_path();
$favicon = favicon_path();
$seoDescriptionText = seo_description();
$seoTagsText = seo_tags();
$pageSeo = is_array($pageSeo ?? null) ? $pageSeo : [];
$publicHeaderConfig = is_array($publicHeaderConfig ?? null) ? $publicHeaderConfig : get_public_header_config();
$publicServiceCategories = is_array($publicServiceCategories ?? null) ? $publicServiceCategories : list_public_service_categories();
$metaTitle = trim((string) ($pageSeo['metaTitle'] ?? ''));
$metaDescription = trim((string) ($pageSeo['metaDescription'] ?? ''));
$pageOgImage = normalize_public_asset_path((string) ($pageSeo['ogImage'] ?? ''));
$officialShareImage = public_absolute_url('assets/branding/iworks-social-share.png') . '?v=20261116-iworks-official-share1';
$publicTitle = $title ?: app_name();
if ($metaTitle !== '') {
    $publicTitle = $metaTitle;
}
if ($metaDescription === '') {
    $metaDescription = $seoDescriptionText;
}
$seoPageType = (string) ($publicPageSlug ?? $page ?? 'home');
// Public pages must never inherit the outdated CMS-uploaded logo as their
// social preview. Only editorial articles and individual case studies retain
// their own intentionally supplied artwork; every other page uses the current
// approved iWORKS logo in a social-media-ready 1200×630 PNG.
$hasEditorialShareImage = in_array($seoPageType, ['blog_post','case_study'], true)
    && $pageOgImage !== '';
$ogImage = $hasEditorialShareImage ? $pageOgImage : $officialShareImage;
$ogImageIsBrandCard = !$hasEditorialShareImage;
if ($seoPageType === 'service' && is_array($service ?? null)) {
    $metaDescription = iworks_seo_excerpt((string) ($service['short_description'] ?? $service['description'] ?? ''));
} elseif ($seoPageType === 'blog_post' && is_array($blogPost ?? null)) {
    $metaDescription = iworks_seo_excerpt((string) ($blogPost['excerpt'] ?? ''));
} else {
    $metaDescription = iworks_seo_excerpt($metaDescription);
}
if ($metaDescription === '') {
    $metaDescription = 'Business registration, licensing, compliance, web development and digital services from iWORKS GLOBAL LTD.';
}
// Prefer focused, truthful search snippets over generated titles and short
// placeholders. Respect explicit CMS-authored SEO fields on ordinary pages.
$searchProfile = $seoPageType === 'service' && is_array($service ?? null)
    ? iworks_search_service_meta($service)
    : iworks_search_page_meta($seoPageType);
if ($searchProfile !== []) {
    if ($seoPageType === 'service') {
        $generatedTitle = trim((string) ($service['name'] ?? '')) . ' - ' . brand_name();
        if ($metaTitle === '' || $metaTitle === $generatedTitle) {
            $publicTitle = (string) $searchProfile['title'];
        }
        $metaDescription = (string) $searchProfile['description'];
    } else {
        if ($metaTitle === '') { $publicTitle = (string) $searchProfile['title']; }
        if (trim((string) ($pageSeo['metaDescription'] ?? '')) === '') {
            $metaDescription = (string) $searchProfile['description'];
        }
    }
}
$seoIndexable = http_response_code() !== 404 && !in_array($seoPageType, ['track'], true);
$seoCanonicalUrl = $seoIndexable ? iworks_seo_canonical($seoPageType, $_GET) : '';
$seoRecord = $seoPageType === 'service'
    ? (is_array($service ?? null) ? $service : [])
    : ($seoPageType === 'blog_post' ? (is_array($blogPost ?? null) ? $blogPost : [])
      : ($seoPageType === 'case_study' ? (is_array($caseRecord ?? null) ? $caseRecord : []) : []));
$seoJsonLd = $seoIndexable
    ? iworks_seo_jsonld($seoPageType, $seoRecord, $seoCanonicalUrl, $metaDescription)
    : '';
$seoBreadcrumb = $seoIndexable ? iworks_seo_breadcrumb_jsonld($seoPageType, $seoRecord, $seoCanonicalUrl) : '';
$seoOgImage = $ogImage; // Already a fully qualified public-origin URL.
$bodyClass = 'portal-guest page-public' . ((string) ($publicPageSlug ?? $page ?? '') === 'home' ? ' page-public-home' : '') . ((string) ($publicPageSlug ?? $page ?? '') === 'services' ? ' page-public-services' : '') . ((string) ($publicPageSlug ?? $page ?? '') === 'blog_post' ? ' page-public-article' : '');
$headerAnnouncement = trim((string) ($publicHeaderConfig['announcement'] ?? ''));
$aboutLabel = trim((string) ($publicHeaderConfig['aboutLabel'] ?? 'About'));
$aboutHref = normalize_public_href(trim((string) ($publicHeaderConfig['aboutHref'] ?? public_url('about'))), public_url('about'));
$managementLabel = trim((string) ($publicHeaderConfig['managementLabel'] ?? 'Management'));
$managementHref = normalize_public_href(trim((string) ($publicHeaderConfig['managementHref'] ?? public_url('management'))), public_url('management'));
$useCasesLabel = trim((string) ($publicHeaderConfig['useCasesLabel'] ?? 'Case Studies'));
$useCasesHref = normalize_public_href(trim((string) ($publicHeaderConfig['useCasesHref'] ?? public_url('case-studies'))), public_url('case-studies'));
$blogLabel = trim((string) ($publicHeaderConfig['blogLabel'] ?? 'Blog'));
$blogHref = normalize_public_href(trim((string) ($publicHeaderConfig['blogHref'] ?? public_url('blog'))), public_url('blog'));
$contactLabel = trim((string) ($publicHeaderConfig['contactLabel'] ?? 'Contact Us'));
$contactHref = normalize_public_href(trim((string) ($publicHeaderConfig['contactHref'] ?? public_url('contact'))), public_url('contact'));
$signInLabel = trim((string) ($publicHeaderConfig['signInLabel'] ?? 'Sign In'));
$ctaLabel = trim((string) ($publicHeaderConfig['ctaLabel'] ?? 'Talk to our experts'));
$ctaHref = normalize_public_href(trim((string) ($publicHeaderConfig['ctaHref'] ?? public_url('services'))), public_url('services'));
// Short, unambiguous default CTA. Customized CMS labels remain respected.
if (strcasecmp($ctaLabel, 'Talk to our experts') === 0) {
    $ctaLabel = 'Get started';
    $ctaHref = public_url('services');
}
$isGuestOnboardingCta = strcasecmp($ctaLabel, 'Get started') === 0;
$currentPublicSlug = trim((string) ($publicPageSlug ?? ($page ?? 'home')));
$isAboutActive = $currentPublicSlug === 'about';
$isManagementActive = $currentPublicSlug === 'management';
$isUseCasesActive = in_array($currentPublicSlug, ['case-studies', 'case_study'], true);
$isSolutionsActive = $currentPublicSlug === 'solutions';
$isResourcesActive = in_array($currentPublicSlug, ['track', 'blog', 'blog_post'], true);
$isServicesActive = in_array($currentPublicSlug, ['services', 'service'], true);
$isBlogActive = in_array($currentPublicSlug, ['blog', 'blog_post'], true);
$isContactActive = $currentPublicSlug === 'contact';
$isTrackActive = $currentPublicSlug === 'track';
$isLaunchHome = $currentPublicSlug === 'home';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1<?= $isLaunchHome ? ', viewport-fit=cover' : '' ?>">
  <title><?= e($publicTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>">
  <?php if (!$seoIndexable): ?>
    <meta name="robots" content="noindex,follow">
  <?php endif; ?>
  <?php if ($seoCanonicalUrl !== ''): ?>
    <link rel="canonical" href="<?= e($seoCanonicalUrl) ?>">
  <?php endif; ?>
  <?php if ($seoTagsText !== ''): ?>
    <meta name="keywords" content="<?= e($seoTagsText) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="<?= e($isLaunchHome ? '#fff5eb' : brand_primary_color()) ?>">
  <meta property="og:title" content="<?= e($publicTitle) ?>">
  <meta property="og:description" content="<?= e($metaDescription) ?>">
  <meta property="og:type" content="<?= $seoPageType === 'blog_post' ? 'article' : 'website' ?>">
  <?php if ($seoCanonicalUrl !== ''): ?><meta property="og:url" content="<?= e($seoCanonicalUrl) ?>"><?php endif; ?>
  <meta property="og:site_name" content="iWORKS GLOBAL">
  <?php if ($seoOgImage !== ''): ?>
    <meta property="og:image" content="<?= e($seoOgImage) ?>">
    <meta property="og:image:secure_url" content="<?= e($seoOgImage) ?>">
    <?php if ($ogImageIsBrandCard): ?>
      <meta property="og:image:type" content="image/png">
      <meta property="og:image:width" content="1200">
      <meta property="og:image:height" content="630">
      <meta property="og:image:alt" content="iWORKS GLOBAL — business registration, websites and compliance">
    <?php endif; ?>
  <?php endif; ?>
  <meta name="twitter:card" content="<?= $seoOgImage !== '' ? 'summary_large_image' : 'summary' ?>">
  <?php if ($seoOgImage !== ''): ?><meta name="twitter:image" content="<?= e($seoOgImage) ?>"><?php endif; ?>
  <meta name="twitter:title" content="<?= e($publicTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDescription) ?>">
  <?php if ($seoJsonLd !== ''): ?><script type="application/ld+json"><?= $seoJsonLd ?></script><?php endif; ?>
  <?php if ($seoBreadcrumb !== ''): ?><script type="application/ld+json"><?= $seoBreadcrumb ?></script><?php endif; ?>
  <?php require __DIR__ . '/favicon-head.php'; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/app.css')) ?>">
  <!-- Minimal public inner-page styles are applied after the shared site styles. -->
  <link rel="preconnect" href="https://images.unsplash.com" crossorigin>
  <link rel="dns-prefetch" href="//images.unsplash.com">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-unified.css')) ?>">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-clean.css')) ?>?v=20261115-brand-grayscale1">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-polish.css')) ?>">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/reviews.css')) ?>">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/ux-finish.css')) ?>?v=20261112b">
  <!-- Shared auth inputs rendered directly in dialog, no nested page -->
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/auth-clean.css')) ?>?v=20261112b">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-layout-fixes.css')) ?>?v=20261114-refine1">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/auth-compact.css')) ?>?v=20261112c">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-inner-clean.css')) ?>">
  <?php if (in_array($seoPageType, ['privacy','terms','cookies','register-company-nigeria-from-abroad','us-llc-formation-from-nigeria'], true)):
    $iwLegalStyle = __DIR__ . '/../../assets/css/public-legal-international.css';
    if (is_file($iwLegalStyle) && is_readable($iwLegalStyle)): ?>
      <style id="iw-legal-international-css"><?= (string) file_get_contents($iwLegalStyle) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-legal-international.css')) ?>?v=20261114-legal1">
    <?php endif;
  endif; ?>
  <?php if ($currentPublicSlug === 'services'): ?><link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/services-list.css')) ?>?v=20261112c"><?php endif; ?>
  <?php if ($currentPublicSlug === 'service' && isset($service) && in_array((string)($service['slug'] ?? ''), ['scuml-document-support'], true)): ?>
    <?php $iwScumlCss = dirname(__DIR__, 2) . '/assets/css/scuml-service.css'; ?>
    <?php if (is_readable($iwScumlCss)): ?>
      <style id="iw-scuml-service-css"><?= (string)file_get_contents($iwScumlCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/scuml-service.css')) ?>?v=20261116">
    <?php endif; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-mobile-audit.css')) ?>?v=20261112launch1">
  <?php
  // The public site delegates to the portal PHP app, but on some cPanel
  // setups static assets aren't mapped to the same root. Inline this small
  // critical widget stylesheet so chat/popup styling never depends on the
  // apex-domain asset mirroring configuration.
  $iwAssistCssPath = __DIR__ . '/../../assets/css/public-assistance.css';
  if (is_file($iwAssistCssPath) && is_readable($iwAssistCssPath)): ?>
    <style id="iw-assist-critical-css"><?= (string) file_get_contents($iwAssistCssPath) ?></style>
  <?php else: ?>
    <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-assistance.css')) ?>?v=20261115-quickchat1">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-navigation-cta.css')) ?>?v=20261113a">
  <script>
  // Public website now uses one consistent light theme; ignore older saved
  // dark-mode choices from visitors' previous sessions.
  document.documentElement.dataset.iwTheme='light';
  document.documentElement.dataset.iwThemeMode='light';
  </script>
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/editorial-brand.css')) ?>?v=20261114-refine1">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/public-editorial-refinement.css')) ?>?v=20261113-live1">
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/brand-color-pass.css')) ?>?v=20261113-live1">
  <?php $iwLaunchPolishCss = __DIR__.'/../../assets/css/site-launch-polish.css'; ?>
  <?php if (is_file($iwLaunchPolishCss) && is_readable($iwLaunchPolishCss)): ?>
    <style id="iw-site-launch-polish"><?= (string)file_get_contents($iwLaunchPolishCss) ?></style>
  <?php else: ?>
    <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/site-launch-polish.css')) ?>?v=20261115-visual-finish1">
  <?php endif; ?>
  <?php if (in_array($currentPublicSlug, ['blog', 'blog_post'], true)): ?>
    <?php
      // Serve the journal styling directly when split cPanel document roots
      // cannot expose /portal/assets on the apex domain.
      $iwJournalCss = __DIR__ . '/../../assets/css/blog-journal.css';
    ?>
    <?php if (is_file($iwJournalCss) && is_readable($iwJournalCss)): ?>
      <style id="iw-journal-css"><?= (string) file_get_contents($iwJournalCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/blog-journal.css')) ?>?v=20261113-journal1">
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($currentPublicSlug === 'blog_post'): ?>
    <?php
      // Critical article typography is available on the split-root public
      // domain even when /assets/ does not resolve there. Load AFTER journal CSS.
      $iwReadingCss = __DIR__ . '/../../assets/css/blog-reading.css';
    ?>
    <?php if (is_file($iwReadingCss) && is_readable($iwReadingCss)): ?>
      <style id="iw-reading-critical-css"><?= (string) file_get_contents($iwReadingCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/blog-reading.css')) ?>?v=20261113-reading2">
    <?php endif; ?>
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/iworks-responsive-logo.css')) ?>?v=20261113-logo1">

  <?php if ($currentPublicSlug === 'service'): ?>
    <?php
      // Split-root cPanel can serve the public site through the portal PHP
      // tree without sharing the apex /assets mapping. Inline this scoped
      // stylesheet AFTER the other public styles, with an asset fallback.
      $iwProductCss = __DIR__ . '/../../assets/css/product-detail.css';
    ?>
    <?php if (is_file($iwProductCss) && is_readable($iwProductCss)): ?>
      <style id="iw-product-detail-css"><?= (string) file_get_contents($iwProductCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/product-detail.css')) ?>?v=20261113-product1">
    <?php endif; ?>
  <?php endif; ?>
  <?php if (in_array($currentPublicSlug, ['home','case-studies','case_study'], true)): ?>
    <?php
    // Dedicated portfolio styles render from the PHP root even when cPanel's
    // public apex has no direct /assets/ mapping. They are loaded after all
    // generic editorial styles and never affect unrelated portal pages.
    $iwWorkCss = __DIR__.'/../../assets/css/portfolio-work.css';
    ?>
    <?php if (is_file($iwWorkCss) && is_readable($iwWorkCss)): ?>
      <style id="iw-portfolio-work-css"><?= (string)file_get_contents($iwWorkCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/portfolio-work.css')) ?>?v=20261115-center-focus1">
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($currentPublicSlug === 'solutions'):
    // Split apex/portal roots: inline the product landing stylesheet when present.
    $iwSolutionsCss = __DIR__.'/../../assets/css/solutions.css';
    if (is_file($iwSolutionsCss) && is_readable($iwSolutionsCss)): ?>
      <style id="iw-solutions-critical-css"><?= (string)file_get_contents($iwSolutionsCss) ?></style>
    <?php else: ?>
      <link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/solutions.css')) ?>?v=20261115-gansell-brand3">
    <?php endif;
  endif; ?>
  <?php if(in_array($currentPublicSlug,['home','track'],true)):
    $iwTrackCss=__DIR__.'/../../assets/css/tracking-form.css';
    if(is_file($iwTrackCss)&&is_readable($iwTrackCss)): ?>
    <style id="iw-tracking-form-css"><?= (string)file_get_contents($iwTrackCss) ?></style>
    <?php else: ?><link rel="stylesheet" href="<?= e(public_absolute_url('assets/css/tracking-form.css')) ?>?v=20261130a"><?php endif;
  endif; ?>
  <style>
    :root {
      --brand-primary: <?= e(brand_primary_color()) ?>;
      --brand-primary-dark: <?= e(brand_primary_dark_color()) ?>;
      --brand-accent: <?= e(brand_accent_color()) ?>;
    }
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
  </style>
  <?php if ($isLaunchHome): ?>
  <style id="iw-home-edge-to-edge">
    /* Keep the hero canvas behind the status bar; only content is inset. */
    @media (max-width:1199.98px) {
      body.page-public-home .public-navbar {
        padding-top: env(safe-area-inset-top, 0px);
        padding-left: env(safe-area-inset-left, 0px);
        padding-right: env(safe-area-inset-right, 0px);
      }
      body.page-public-home .iw-clean-home .iw-clean-hero {
        padding-top: env(safe-area-inset-top, 0px);
      }
      body.page-public-home .iw-clean-home .iw-clean-hero-inner,
      body.page-public-home .iw-home-brand-ribbon {
        padding-left: max(20px, env(safe-area-inset-left, 0px));
        padding-right: max(20px, env(safe-area-inset-right, 0px));
      }
      body.page-public-home .public-navbar .navbar-collapse {
        max-height: calc(100dvh - 65px - env(safe-area-inset-top, 0px));
      }
      body.page-public-home {
        padding-bottom: env(safe-area-inset-bottom, 0px);
      }
      body.page-public-home .iw-assist-launcher {
        bottom: calc(clamp(18px, 3vw, 34px) + env(safe-area-inset-bottom, 0px));
      }
      body.page-public-home .iw-assist-nudge {
        bottom: calc(104px + env(safe-area-inset-bottom, 0px));
      }
      body.page-public-home .iw-assist-chat {
        bottom: calc(clamp(89px, 8vw, 106px) + env(safe-area-inset-bottom, 0px));
        max-height: calc(100dvh - 112px - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
      }
      body.page-public-home .iw-assist-unread-count {
        bottom: calc(clamp(73px, 7.2vw, 93px) + env(safe-area-inset-bottom, 0px));
      }
      body.page-public-home .iw-assist-book {
        padding-top: env(safe-area-inset-top, 0px);
        padding-bottom: env(safe-area-inset-bottom, 0px);
      }
    }
  </style>
  <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
  <?php if ($headerAnnouncement !== '' && !$isLaunchHome): ?>
    <div class="public-announcement-bar">
      <div class="container public-container">
        <span><?= e($headerAnnouncement) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <header class="public-navbar sticky-top">
    <div class="container public-container">
      <nav class="navbar navbar-expand-xl public-nav-shell" aria-label="Main navigation">
        <a class="navbar-brand d-flex align-items-center public-brand" href="<?= e(public_url('home')) ?>" aria-label="<?= e(brand_name()) ?> home">
          <picture class="iw-brand-picture">
            <source media="(max-width:1199.98px)" srcset="<?= e(public_absolute_url('assets/branding/iworks-compact.svg')) ?>?v=20261113-logo1">
            <img src="<?= e(public_absolute_url('assets/branding/iworks-desktop.svg')) ?>?v=20261113-logo1" alt="<?= e(brand_name()) ?>" class="public-logo iw-desktop-logo" width="224" height="21" decoding="async">
          </picture>
        </a>
        <div class="public-nav-actions d-xl-none">
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>
        </div>
        <div class="collapse navbar-collapse" id="publicNav">
          <div class="iw-mobile-menu d-xl-none" aria-label="Mobile navigation">
            <details class="iw-mobile-menu-group">
              <summary>What we do <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
              <div class="iw-mobile-menu-sub">
                <a href="<?= e(public_url('service',['slug'=>'business-launch'])) ?>">Business Launch packages</a>
                <a href="<?= e(public_url('services')) ?>">All services</a>
                <a href="<?= e(public_url('services', ['category' => 'business-registration'])) ?>">Business registration &amp; compliance</a>
                <a href="<?= e(public_url('services', ['category' => 'trademark'])) ?>">Trademarks</a>
                <a href="<?= e(public_url('services', ['category' => 'growth'])) ?>">Websites, hosting &amp; digital growth</a>
              </div>
            </details>
<details class="iw-mobile-menu-group">
              <summary>Resources <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
              <div class="iw-mobile-menu-sub">
                <a href="<?= e(public_url('track')) ?>">Track an order</a>
                <a href="<?= e(public_url('blog')) ?>">Insights &amp; guides</a>
              </div>
            </details>
            <details class="iw-mobile-menu-group">
              <summary>About <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
              <div class="iw-mobile-menu-sub">
                <a href="<?= e(public_url('about')) ?>">Our company</a>
                <a href="<?= e($useCasesHref) ?>"<?= $isUseCasesActive ? ' aria-current="page"' : '' ?>>Case Studies</a>
                <a href="<?= e(public_url('contact')) ?>">Contact</a>
              </div>
            </details>
            <div class="iw-mobile-menu-bottom">
              <a class="iw-mobile-menu-signin iw-public-auth-status" data-iw-auth="login" data-iw-auth-status href="<?= e(portal_url('login')) ?>">Sign in</a>
              <div class="iw-mobile-menu-cta-row">
                <a class="iw-mobile-menu-start" data-iw-guest-cta href="<?= e(public_url('services')) ?>">Get started <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                <button type="button" class="iw-mobile-menu-book" data-assist-book-open aria-label="Request a consultation"><i class="bi bi-calendar3" aria-hidden="true"></i><span>Request consultation</span></button>
              </div>
            </div>
          </div>
          <ul class="navbar-nav ms-xl-auto me-xl-3 align-items-xl-center public-nav-center">
            <li class="nav-item"><a class="nav-link<?= $isServicesActive ? ' active' : '' ?>" href="<?= e(public_url('services')) ?>"<?= $isServicesActive ? ' aria-current="page"' : '' ?>>Services</a></li>
            <li class="nav-item"><a class="nav-link" href="<?= e(public_url('service',['slug'=>'business-launch'])) ?>">Packages</a></li>
<li class="nav-item dropdown iw-public-resources-dropdown">
              <button type="button" class="nav-link dropdown-toggle<?= $isResourcesActive ? ' active' : '' ?>"
                      data-bs-toggle="dropdown" aria-expanded="false" aria-label="Resources menu">Resources <i class="bi bi-chevron-down iw-nav-chevron" aria-hidden="true"></i></button>
              <ul class="dropdown-menu iw-public-resources-menu">
                <li><a class="dropdown-item<?= $isTrackActive ? ' active' : '' ?>" href="<?= e(public_url('track')) ?>"<?= $isTrackActive ? ' aria-current="page"' : '' ?>>Track order</a></li>
                <li><a class="dropdown-item<?= $isBlogActive ? ' active' : '' ?>" href="<?= e(public_url('blog')) ?>"<?= $isBlogActive ? ' aria-current="page"' : '' ?>>Insights</a></li>
              </ul>
            </li>
            <?php if ($aboutLabel !== ''): ?>
              <li class="nav-item dropdown iw-public-about-dropdown">
                <button type="button" class="nav-link dropdown-toggle<?= ($isAboutActive || $isUseCasesActive) ? ' active' : '' ?>"
                        data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e($aboutLabel) ?> menu">
                  <?= e($aboutLabel) ?> <i class="bi bi-chevron-down iw-nav-chevron" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu iw-public-about-menu">
                  <li><a class="dropdown-item<?= $isAboutActive ? ' active' : '' ?>" href="<?= e($aboutHref) ?>"<?= $isAboutActive ? ' aria-current="page"' : '' ?>>About iWORKS</a></li>
                  <li><a class="dropdown-item<?= $isUseCasesActive ? ' active' : '' ?>" href="<?= e($useCasesHref) ?>"<?= $isUseCasesActive ? ' aria-current="page"' : '' ?>>Case Studies</a></li>
                </ul>
              </li>
            <?php endif; ?>
            <?php if ($contactLabel !== ''): ?><li class="nav-item"><a class="nav-link<?= $isContactActive ? ' active' : '' ?>" href="<?= e($contactHref) ?>"<?= $isContactActive ? ' aria-current="page"' : '' ?>><?= e($contactLabel) ?></a></li><?php endif; ?>
          </ul>
          <div class="public-header-cta-group">
            <a class="public-signin-link iw-public-auth-status" href="<?= e(portal_url('login')) ?>" data-iw-auth="login" data-iw-auth-status title="Sign in" aria-label="Sign in to your iWorks account"><span><?= e($signInLabel?:'Sign In') ?></span></a>
            <a class="btn btn-primary btn-sm public-header-main-cta"<?= $isGuestOnboardingCta ? ' data-iw-guest-cta' : '' ?> href="<?= e($ctaHref) ?>"><?= e($ctaLabel) ?></a>
          </div>
        </div>
      </nav>
    </div>
  </header>

