<?php
declare(strict_types=1);
/**
 * Non-destructive overlay for the compact launch / onboarding release.
 * Run via PHP CLI. No credentials, payment settings or DB records are changed.
 * Use --check first. --apply creates an out-of-webroot backup and refuses
 * ambiguous source anchors rather than overwriting a newer release.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$opts = getopt('', ['check','apply','portal:','public:','backup-dir:']);
if (!isset($opts['portal']) || (isset($opts['check']) && isset($opts['apply']))) {
    fwrite(STDERR,"Usage: php update-compact-home.php --check|--apply --portal=/absolute/portal/root [--public=/absolute/public/root] [--backup-dir=/absolute/private/backup]\n"); exit(2);
}
$apply = isset($opts['apply']);
$partials = [
    'views/partials/business-launch-side.php' => '<?php
/** Shared Business Launch promotion. Prices and scope come from the existing package page. */
require_once __DIR__ . \'/../../app/business_launch.php\';
$iwStarterPlan = iw_business_launch_plans()[\'starter\'];
?>
<aside class="iw-launch-side" aria-label="iWorks Business Launch">
  <div class="iw-launch-badge"><span class="iw-launch-symbol"><i class="bi bi-rocket-takeoff" aria-hidden="true"></i></span><span>BUSINESS LAUNCH</span></div>
  <h2>Start your business with iWorks.</h2>
  <p>Get registration, branding and digital setup in one package, with options for founders at home and abroad.</p>
  <ul>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Business registration support</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Branding &amp; identity options</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Website &amp; digital setup options</span></li>
    <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Guided compliance &amp; remote support</span></li>
  </ul>
  <div class="iw-launch-price"><small>Packages from</small><strong><?= e(iw_business_launch_amount($iwStarterPlan[\'NGN\'], \'NGN\')) ?> <span>/ <?= e(iw_business_launch_amount($iwStarterPlan[\'USD\'], \'USD\')) ?></span></strong><small>Professional fees; scope varies by package.</small></div>
  <a class="iw-launch-cta" href="<?= e(public_url(\'service\', [\'slug\'=>\'business-launch\'])) ?>">Explore launch packages <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</aside>
',
    'views/partials/compact-home-styles.php' => '<style>
/* Scoped customer and public home density; do not affect checkout or admin. */
.iw-launch-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(245px,310px);gap:20px;align-items:start}
.iw-launch-main{min-width:0}
.iw-launch-side{box-sizing:border-box;min-width:0;display:flex;flex-direction:column;gap:12px;padding:22px;border:1px solid #f0d7c6;border-radius:12px;background:linear-gradient(155deg,#fff3e9,#fffdf9);color:#29231f;text-align:left}
.iw-launch-side .iw-launch-badge{display:flex;align-items:center;gap:9px;color:#8f3c10;font-size:10px;font-weight:750;letter-spacing:.08em}
.iw-launch-symbol{display:grid;place-items:center;width:37px;height:37px;background:#ffe5d0;border-radius:9px;color:#ad4610;font-size:20px}
.iw-launch-side h2{font-size:clamp(20px,2vw,25px)!important;line-height:1.2!important;letter-spacing:-.025em;margin:0!important;color:#29231f}
.iw-launch-side p{font-size:13px!important;line-height:1.55!important;color:#66574e;margin:0!important}
.iw-launch-side ul{list-style:none;padding:0;margin:3px 0;display:grid;gap:9px}
.iw-launch-side li{display:flex;align-items:baseline;gap:8px;font-size:13px;line-height:1.4}
.iw-launch-side li i{color:#a74412;flex:none}
.iw-launch-price{display:grid;gap:2px;margin-top:3px}
.iw-launch-price small{font-size:11px;color:#66574e}
.iw-launch-price strong{font-size:24px;line-height:1.2;letter-spacing:-.025em}
.iw-launch-price strong span{font-size:16px;font-weight:600}
.iw-launch-cta{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;background:#b94a0b;color:#fff!important;padding:10px 12px;border-radius:7px;font-size:13px;font-weight:700;text-decoration:none!important;text-align:center}
.iw-launch-cta:hover{background:#983b08}
.iw-launch-cta:focus-visible,.iw-launch-layout a:focus-visible,.iw-welcome button:focus-visible{outline:3px solid #a74412;outline-offset:3px}
.iw-clean-home .iw-clean-services{padding-block:30px!important}
.iw-clean-home .iw-launch-main .iw-clean-service-grid{display:grid!important;grid-template-columns:1fr!important;gap:9px!important}
.iw-clean-home .iw-launch-main .iw-clean-service{min-height:0!important;padding:12px!important;gap:3px 12px!important;display:grid!important;grid-template-columns:34px minmax(0,1fr);align-content:center!important;align-items:center!important;text-align:left!important}
.iw-clean-home .iw-launch-main .iw-clean-service-icon{grid-row:1/4;grid-column:1;align-self:start;width:34px!important;height:34px!important;min-height:34px!important;font-size:17px!important;margin:0!important}
.iw-clean-home .iw-launch-main .iw-clean-service h3{grid-column:2;font-size:16px!important;margin:0!important;line-height:1.3}
.iw-clean-home .iw-launch-main .iw-clean-service p{grid-column:2;font-size:12px!important;margin:0!important;line-height:1.45}
.iw-clean-home .iw-launch-main .iw-clean-service>span:last-child{grid-column:2;font-size:12px!important;margin-top:auto!important}
.iw-client-launch .iw-client-catalog-tools{margin:0 0 12px!important;display:flex;gap:8px;flex-wrap:wrap}
.iw-client-launch .iw-client-catalog-search{flex:1 1 160px;min-width:0}
.iw-client-launch .iw-client-catalog-filter{flex:0 1 170px;min-width:0}
.iw-client-launch .iw-client-catalog-filter select,.iw-client-launch .iw-client-catalog-search input{max-width:100%;min-width:0}
.iw-client-launch .iw-client-catalog{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:9px!important}
.iw-client-launch .iw-client-catalog-item{display:grid!important;grid-template-columns:30px minmax(0,1fr);align-content:start;column-gap:8px!important;row-gap:5px!important;padding:11px!important;min-width:0;min-height:0!important;height:auto!important;box-sizing:border-box}
.iw-client-launch .iw-client-catalog-item[hidden],.iw-client-launch #clientServiceEmpty[hidden]{display:none!important}
.iw-client-launch .iw-client-service-icon{grid-row:1/3;grid-column:1;width:30px!important;height:30px!important;font-size:16px!important;margin:0!important;display:grid;place-items:center}
.iw-client-launch .iw-client-service-category{grid-column:2;font-size:10px!important;line-height:1.2;margin:0!important}
.iw-client-launch .iw-client-catalog-item h3{grid-column:2;font-size:14px!important;line-height:1.3;margin:0!important;overflow-wrap:anywhere}
.iw-client-launch .iw-client-catalog-item p{grid-column:1/-1;font-size:12px!important;line-height:1.4;margin:0!important;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.iw-client-launch .iw-client-service-bottom{grid-column:1/-1;display:flex!important;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:4px!important;margin:0!important;padding-top:5px!important}
.iw-client-launch .iw-client-catalog-price{font-size:12px!important;overflow-wrap:anywhere}
.iw-client-launch .iw-client-catalog-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.iw-client-launch .iw-client-catalog-actions a{font-size:12px!important;min-height:44px;display:inline-flex;align-items:center;padding:4px 6px!important}
.iw-client-launch .iw-client-recent{margin-top:20px!important}
.iw-welcome{display:flex;align-items:center;gap:12px;padding:14px 16px;margin:0 0 16px;background:#fff8f1;border:1px solid #f0d7c6;border-radius:10px;color:#29231f}
.iw-welcome>i{font-size:24px;color:#a74412;flex:none}
.iw-welcome strong{display:block;font-size:16px}
.iw-welcome p{font-size:13px;margin:4px 0 0}
.iw-welcome button{margin-left:auto;background:transparent;border:0;color:#66574e;min-width:44px;min-height:44px}
.iw-confetti{position:fixed;inset:0;z-index:2000;pointer-events:none;overflow:hidden}
.iw-confetti i{position:absolute;top:-24px;left:var(--x);width:var(--w);height:var(--h);background:var(--c);border-radius:1px;animation:iw-launch-fall var(--t) var(--d) ease-in forwards}
@keyframes iw-launch-fall{0%{transform:translate3d(0,-25px,0) rotate(0deg);opacity:1}85%{opacity:1}100%{transform:translate3d(var(--dx),105vh,0) rotate(var(--r));opacity:0}}
@media(prefers-reduced-motion:reduce){.iw-confetti{display:none!important}.iw-confetti i{animation:none!important}}
@media(max-width:1100px){.iw-launch-layout{grid-template-columns:minmax(0,1fr) minmax(225px,270px);gap:14px}.iw-launch-side{padding:16px}}
@media(max-width:900px){.iw-launch-layout{grid-template-columns:minmax(0,1fr)}.iw-launch-side{gap:8px;padding:14px}.iw-launch-side ul{grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}.iw-launch-side li{font-size:12px}.iw-launch-price strong{font-size:20px}.iw-client-launch .iw-launch-side{grid-row:1}.iw-client-launch .iw-launch-side ul{display:none}.iw-client-launch .iw-launch-side p{max-width:65ch}.iw-client-launch .iw-launch-side .iw-launch-badge{display:none}}
@media(max-width:480px){.iw-clean-home .iw-launch-main .iw-clean-service-grid{grid-template-columns:1fr!important}.iw-client-launch .iw-client-catalog{grid-template-columns:1fr!important}.iw-client-launch .iw-client-catalog-item{padding:10px!important}.iw-client-launch .iw-client-catalog-item p{-webkit-line-clamp:1}.iw-client-launch .iw-client-service-bottom{justify-content:space-between}.iw-client-launch .iw-client-catalog-tools{gap:6px}.iw-client-launch .iw-client-catalog-filter{flex:1 1 130px}.iw-client-launch .iw-client-catalog-actions a{min-height:44px}}
</style>
',
    'views/partials/client-first-welcome.php' => '<?php
// Only a server-issued marker for this authenticated customer can show this.
$iwWelcomeUser = current_user();
$iwWelcome = ($iwWelcomeUser[\'role\'] ?? \'\') === \'client\'
    && !empty($iwWelcomeUser[\'email_verified_at\'])
    && (int) ($_SESSION[\'iw_new_client_welcome\'] ?? 0) > 0
    && (int) $_SESSION[\'iw_new_client_welcome\'] === (int) $iwWelcomeUser[\'id\'];
if ($iwWelcome):
    unset($_SESSION[\'iw_new_client_welcome\']);
?>
<div class="iw-welcome" id="iwFirstWelcome" role="status">
  <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
  <div><strong>Welcome to iWorks<?= !empty($iwWelcomeUser[\'first_name\']) ? \', \'.e((string)$iwWelcomeUser[\'first_name\']) : \'\' ?>!</strong><p>Your account is ready. Choose a service below to get started.</p></div>
  <button type="button" aria-label="Dismiss welcome" id="iwDismissWelcome"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
</div>
<script>
(function(){
  const welcome=document.getElementById(\'iwFirstWelcome\');
  const dismiss=document.getElementById(\'iwDismissWelcome\');
  if(!welcome||!dismiss)return;
  let confetti=null;
  function clear(){if(confetti){confetti.remove();confetti=null;}}
  dismiss.addEventListener(\'click\',function(){clear();welcome.remove();});
  if(window.matchMedia(\'(prefers-reduced-motion: reduce)\').matches)return;
  const colors=[\'#f58220\',\'#ffb56b\',\'#d34e0b\',\'#ffc857\',\'#27313c\',\'#fce0bd\'];
  confetti=document.createElement(\'div\');confetti.className=\'iw-confetti\';confetti.setAttribute(\'aria-hidden\',\'true\');
  const count=window.innerWidth<600?42:72;
  for(let n=0;n<count;n++){
    const bit=document.createElement(\'i\');
    const props={\'--x\':Math.random()*100+\'%\',\'--w\':(4+Math.random()*5)+\'px\',\'--h\':(10+Math.random()*12)+\'px\',\'--c\':colors[n%colors.length],\'--t\':(1.6+Math.random()*.9)+\'s\',\'--d\':Math.random()*.3+\'s\',\'--dx\':(Math.random()*150-75)+\'px\',\'--r\':(360+Math.random()*540)+\'deg\'};
    Object.keys(props).forEach(key=>bit.style.setProperty(key,props[key]));
    confetti.appendChild(bit);
  }
  document.body.appendChild(confetti);
  window.setTimeout(clear,3000);
})();
</script>
<?php endif; ?>
'
];
function rootPath(string $root): string {
    $root = realpath($root);
    if ($root === false || !is_dir($root) || !is_file($root.'/index.php') || !is_dir($root.'/views/partials')) {
        throw new RuntimeException('Invalid iWorks application root.');
    }
    return $root;
}
function replaceOne(string $s,string $old,string $new,string $label): string {
    if (substr_count($s,$new) === 1) return $s;
    if (substr_count($s,$old) !== 1) throw new RuntimeException('Cannot safely locate '.$label.'; newer source requires reconciliation.');
    return str_replace($old,$new,$s);
}
function removeBanner(string $s,string $pattern,string $replacement,string $fallback,string $label): string {
    if (substr_count($s,$replacement) === 1) return $s;
    $n = preg_match_all($pattern,$s,$matches);
    if ($n === 1) return replaceOne($s,$matches[0][0],$replacement,$label);
    if ($n === 0 && $fallback !== '') return replaceOne($s,$fallback,$replacement."\n".$fallback,$label);
    throw new RuntimeException('Cannot safely locate '.$label.'.');
}
function patchPublic(string $s): string {
    $include = "  <?php require __DIR__ . '/partials/compact-home-styles.php'; ?>";
    $s = removeBanner($s,'~^.*aria-labelledby="iwHomeLaunchTitle".*$~m',$include,
        '  <section class="iw-clean-section iw-clean-services" aria-labelledby="iw-clean-services-title">','public launch promotion');
    $s = replaceOne($s,'      <div class="iw-clean-service-grid">',"      <div class=\"iw-launch-layout\">\n      <div class=\"iw-launch-main\">\n      <div class=\"iw-clean-service-grid\">",'public services grid');
    $old = '      <a class="iw-clean-all-services" href="<?= e(public_url(\'services\')) ?>">View all services <i class="bi bi-arrow-right" aria-hidden="true"></i></a>';
    return replaceOne($s,$old,$old."\n      </div>\n      <?php require __DIR__ . '/partials/business-launch-side.php'; ?>\n      </div>",'public services link');
}
function patchClient(string $s): string {
    $s = removeBanner($s,'~^.*Starting a business\? Get registration, branding and digital setup in one package\..*$~m',
        "<div class=\"iw-launch-layout iw-client-launch\">\n<div class=\"iw-launch-main\">",
        '<div class="iw-client-catalog-tools">','client launch promotion');
    $s = replaceOne($s,'<div class="iw-client-heading">',"<?php require __DIR__ . '/partials/compact-home-styles.php'; ?>\n<?php require __DIR__ . '/partials/client-first-welcome.php'; ?>\n<div class=\"iw-client-heading\">",'client heading');
    return replaceOne($s,"</section>\n<script>","</section>\n</div>\n<?php require __DIR__ . '/partials/business-launch-side.php'; ?>\n</div>\n<script>",'client catalogue ending');
}
function patchIndex(string $s): string {
    $old = <<<'BEFORE_OTP'
                        if ((string) $pendingOtp['purpose'] === 'verify_email' && !is_email_verified($otpUser)) {
                            mark_email_verified((int) $otpUser['id']);
                        }
BEFORE_OTP;
    $marker = <<<'AFTER_OTP'
                        $firstClientVerification = (string) $pendingOtp['purpose'] === 'verify_email'
                            && !is_email_verified($otpUser) && ($otpUser['role'] ?? '') === 'client';
AFTER_OTP;
    $s = replaceOne($s,$old,$marker."\n".$old,'initial email verification');
    $old = '                        login_user((int) $otpUser[\'id\']);';
    $new = <<<'AFTER_LOGIN'
                        login_user((int) $otpUser['id']);
                        if ($firstClientVerification) {
                            $_SESSION['iw_new_client_welcome'] = (int) $otpUser['id'];
                        }
AFTER_LOGIN;
    return replaceOne($s,$old,$new,'verified customer sign-in');
}
function patchAuth(string $s): string {
    $old = <<<'BEFORE_GOOGLE'
    if (!$created) {
        throw new RuntimeException('Unable to create account from Google profile.');
    }

    return $created;
BEFORE_GOOGLE;
    $new = <<<'AFTER_GOOGLE'
    if (!$created) {
        throw new RuntimeException('Unable to create account from Google profile.');
    }
    if (!$academy && ($created['role'] ?? '') === 'client') {
        $_SESSION['iw_new_client_welcome'] = (int) $created['id'];
    }

    return $created;
AFTER_GOOGLE;
    return replaceOne($s,$old,$new,'new Google customer');
}
function lintPhp(string $content,string $path): void {
    $tmp = tempnam(sys_get_temp_dir(),'iw-lint-');
    if ($tmp === false) throw new RuntimeException('Could not create lint file.');
    try {
        if (file_put_contents($tmp,$content) !== strlen($content)) throw new RuntimeException('Cannot write lint file.');
        if (!function_exists('exec')) throw new RuntimeException('PHP exec is required for syntax verification.');
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1',$out,$status);
        if ($status !== 0) throw new RuntimeException('PHP lint failed for '.$path.': '.implode("\n",$out));
    } finally { @unlink($tmp); }
}
function atomicWrite(string $path,string $content,int $mode): void {
    $tmp = tempnam(dirname($path),'.iw-');
    if ($tmp === false) throw new RuntimeException('Cannot create temporary file for '.$path);
    try {
        if (file_put_contents($tmp,$content) !== strlen($content) || !chmod($tmp,$mode) || !rename($tmp,$path)) {
            throw new RuntimeException('Cannot write '.$path);
        }
    } finally { if (is_file($tmp)) @unlink($tmp); }
}
try {
    $portal = rootPath((string)$opts['portal']);
    $public = rootPath((string)($opts['public'] ?? $portal));
    foreach (array_unique([$portal,$public]) as $root) {
        if (!is_file($root.'/app/business_launch.php')) throw new RuntimeException('Business Launch baseline is missing in '.$root.'. Install the approved package release first.');
    }
    $plan = [];
    $add = static function(string $root,string $relative,?callable $patch,?string $newContent = null) use (&$plan): void {
        $path = $root.'/'.$relative;
        if (is_link($path)) throw new RuntimeException('Refusing to overwrite symbolic link '.$path);
        $old = is_file($path) ? file_get_contents($path) : null;
        if ($old === false) throw new RuntimeException('Cannot read '.$path);
        if ($patch !== null && $old === null) throw new RuntimeException('Required existing file missing: '.$path);
        if ($patch === null && $old !== null && $old !== $newContent) throw new RuntimeException('A different version of '.$path.' already exists. Reconcile manually.');
        $new = $patch !== null ? $patch($old) : $newContent;
        if ($patch !== null && $patch($new) !== $new) throw new RuntimeException('Patch is not idempotent: '.$path);
        if (isset($plan[$path]) && $plan[$path]['new'] !== $new) throw new RuntimeException('Conflicting patch for '.$path);
        $plan[$path] = ['old'=>$old,'new'=>$new,'mode'=>$old === null ? 0644 : (fileperms($path)&0777)];
        lintPhp($new,$path);
    };
    $add($public,'views/public-home-clean.php','patchPublic');
    $add($portal,'views/client-dashboard.php','patchClient');
    $add($portal,'index.php','patchIndex');
    $add($portal,'app/auth.php','patchAuth');
    foreach (array_unique([$portal,$public]) as $root) {
        foreach ($partials as $path=>$content) {
            if ($root !== $portal && str_ends_with($path,'client-first-welcome.php')) continue;
            $add($root,$path,null,$content);
        }
    }
    $changed = array_filter($plan,static fn(array $p):bool=>$p['old'] !== $p['new']);
    foreach ($plan as $path=>$p) echo ($p['old'] === $p['new'] ? 'UNCHANGED ' : 'READY     ').$path."\n";
    echo "PHP syntax and idempotence checks passed for ".count($plan)." files.\n";
    if (!$apply || !$changed) { echo $apply ? "Already installed.\n" : "Check only: no application files changed.\n"; exit(0); }
    $backupBase = (string)($opts['backup-dir'] ?? (rtrim((string)getenv('HOME'),'/').'/.iworks-backups'));
    if ($backupBase === '' || $backupBase[0] !== '/') throw new RuntimeException('Provide an absolute private backup directory.');
    if (!is_dir($backupBase) && !mkdir($backupBase,0700,true)) throw new RuntimeException('Cannot create backup directory.');
    $backupBase = realpath($backupBase);
    foreach ([$portal,$public] as $root) {
        if ($backupBase === $root || str_starts_with($backupBase,$root.'/')) throw new RuntimeException('Backups must be outside application roots.');
    }
    $backup = $backupBase.'/compact-home-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4));
    if (!mkdir($backup,0700)) throw new RuntimeException('Cannot create private backup.');
    $manifest = [];
    foreach ($changed as $path=>$p) {
        $current = is_file($path) ? file_get_contents($path) : null;
        if ($current !== $p['old']) throw new RuntimeException('Source changed during preflight: '.$path);
        $name = hash('sha256',$path).'.bak';
        if ($p['old'] !== null && file_put_contents($backup.'/'.$name,$p['old']) !== strlen($p['old'])) throw new RuntimeException('Backup failed.');
        $manifest[]=['path'=>$path,'backup'=>$p['old']===null?null:$name,'mode'=>$p['mode']];
    }
    if (!file_put_contents($backup.'/manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))) throw new RuntimeException('Backup manifest failed.');
    $written=[];
    try {
        // Install dependencies before the templates that require them.
        uksort($changed,static fn(string $a,string $b):int => (int)!str_contains($a,'/views/partials/') <=> (int)!str_contains($b,'/views/partials/'));
        foreach ($changed as $path=>$p) {
            atomicWrite($path,$p['new'],$p['mode']);$written[]=$path;
        }
    } catch (Throwable $e) {
        foreach (array_reverse($written) as $path) {
            $p=$changed[$path];
            if ($p['old']===null) @unlink($path); else atomicWrite($path,$p['old'],$p['mode']);
        }
        throw $e;
    }
    echo "Applied ".count($written)." targeted files. Private backup: ".$backup."\n";
    echo "Live browser and first-registration verification still required.\n";
} catch (Throwable $e) {
    fwrite(STDERR,"BLOCKED: ".$e->getMessage()."\n"); exit(1);
}
