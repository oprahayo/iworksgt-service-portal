<?php
declare(strict_types=1);
// Apply the approved UI changes without requiring unrelated neighbouring lines.
require_once __DIR__.'/patch_mobile_auth_layout.php';
function iw_portal_mobile_header_patch(string $source): string {
    // Older production shells may not have received the standalone auth layout.
    // The existing authentication patch accepts exact old or already-updated anchors.
    if(!str_contains($source,'id="iwGuestAccountLayout"')) {
        $source=iw_auth_layout_patch($source,'header');
    }
    $pairs=json_decode(<<<'MOBILE_PAIRS'
[
  [
    "  <?php if (!$user && in_array($currentPage, ['login', 'register', 'forgot_password'], true)): ?>",
    "  <?php if (!$user && in_array($currentPage, ['login', 'register', 'forgot_password', 'otp'], true)): ?>"
  ],
  [
    "  <?php if ($iwGuestAccountPage): ?>\n  <style id=\"iwGuestAccountLayout\"><?php readfile(__DIR__.'/../../assets/css/auth-standalone.css'); ?></style>\n  <?php endif; ?>\n",
    "  <?php if ($user): ?><style id=\"iwPortalMobileLayout\"><?php if(is_readable(__DIR__.'/../../assets/css/portal-mobile-workspace.css')) readfile(__DIR__.'/../../assets/css/portal-mobile-workspace.css'); ?></style><?php endif; ?>\n  <?php if ($iwGuestAccountPage): ?><meta name=\"robots\" content=\"noindex,nofollow\"><?php endif; ?>\n  <?php if ($iwGuestAccountPage): ?>\n  <style id=\"iwGuestAccountLayout\"><?php readfile(__DIR__.'/../../assets/css/auth-standalone.css'); ?></style>\n  <?php endif; ?>\n"
  ],
  [
    "  <aside class=\"portal-sidebar\" id=\"portalSidebar\">",
    "  <aside class=\"portal-sidebar\" id=\"portalSidebar\" aria-label=\"Portal navigation\">"
  ],
  [
    "    <header class=\"portal-topbar\">\n      <div class=\"d-flex align-items-center gap-2\">",
    "    <header class=\"portal-topbar\">\n      <div class=\"iw-portal-topbar-leading d-flex align-items-center gap-2\">"
  ],
  [
    "        <button class=\"btn btn-sm btn-outline-secondary d-lg-none\" type=\"button\" id=\"sidebarOpenBtn\" aria-label=\"Open menu\">",
    "        <button class=\"btn btn-sm btn-outline-secondary d-lg-none\" type=\"button\" id=\"sidebarOpenBtn\" aria-label=\"Open menu\" aria-controls=\"portalSidebar\" aria-expanded=\"false\">"
  ],
  [
    "      <div class=\"d-flex align-items-center gap-2 flex-wrap justify-content-end\">\n        <?php if (($user['role']??'') !== 'student'): ?>",
    "      <div class=\"iw-portal-topbar-actions\">\n        <?php if (($user['role']??'') !== 'student'): ?>"
  ],
  [
    "        <a class=\"btn btn-sm btn-outline-secondary iw-ops-preview-link\" href=\"<?= e(public_url($publicPreviewPage)) ?>\" title=\"Open corresponding public website page in this tab\"><i class=\"bi bi-box-arrow-up-right\" aria-hidden=\"true\"></i><span class=\"d-none d-md-inline\">View website</span></a>",
    "        <a class=\"btn btn-sm btn-outline-secondary iw-ops-preview-link\" href=\"<?= e(public_url($publicPreviewPage)) ?>\" title=\"Open corresponding public website page in this tab\" aria-label=\"View website\"><i class=\"bi bi-box-arrow-up-right\" aria-hidden=\"true\"></i><span class=\"d-none d-md-inline\">View website</span></a>"
  ],
  [
    "        <a class=\"btn btn-sm btn-outline-secondary position-relative\" id=\"topbarNotificationBtn\" href=\"<?= e(url('notifications')) ?>\" title=\"Notifications\">",
    "        <a class=\"btn btn-sm btn-outline-secondary position-relative\" id=\"topbarNotificationBtn\" href=\"<?= e(url('notifications')) ?>\" title=\"Notifications\" aria-label=\"Notifications\">"
  ],
  [
    "        <a class=\"btn btn-sm btn-outline-secondary\" href=\"<?= e(($user['role']??'')==='student'?'/academy.php?action=profile':url('profile')) ?>\"><?= e($user['full_name']) ?></a>\n        <a class=\"btn btn-sm btn-primary\" href=\"logout.php\">Logout</a>",
    "        <?php require __DIR__.'/portal-account-menu.php'; ?>"
  ]
]
MOBILE_PAIRS
,true,512,JSON_THROW_ON_ERROR);
    foreach($pairs as $i=>[$before,$after]){
        if(substr_count($source,$after)===1)continue;
        if(substr_count($source,$before)!==1||substr_count($source,$after)!==0)throw new RuntimeException('Unrecognised or ambiguous mobile header anchor '.($i+1));
        $source=str_replace($before,$after,$source);
    }
    return $source;
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    if(PHP_SAPI!=='cli'||count($argv)!==3)exit(2);
    try{$source=file_get_contents($argv[1]);if($source===false)throw new RuntimeException('Cannot read live header');$result=iw_portal_mobile_header_patch($source);if(file_put_contents($argv[2],$result)===false)throw new RuntimeException('Cannot write stage');}
    catch(Throwable $e){fwrite(STDERR,"BLOCK ".$e->getMessage()."\n");exit(3);}
}
