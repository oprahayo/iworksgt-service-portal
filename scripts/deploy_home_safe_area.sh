#!/usr/bin/env bash
# Scoped homepage safe-area upgrade. No database or portal workflow changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
PUBLIC="$(readlink -f "$HOME/public_html")"
FILE="views/partials/public-header.php"
[[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/$FILE" && ! -L "$ROOT/$FILE" ]] || { echo 'BLOCK configured portal not found'; exit 3; }
grep -Fq 'portal.iworksgt.com/index.php' "$PUBLIC/index.php" || { echo 'BLOCK apex does not delegate to portal'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do if [[ -x "$p" ]]; then PHP="$p"; break; fi; done
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK another release is running'; exit 3; }
mkdir "$ALOCK" || { rmdir "$LOCK"; echo 'BLOCK another portal release is running'; exit 3; }
WORK=""; BACKUP=""; STARTED=0
cleanup() {
  local rc=$?
  trap - EXIT
  if [[ "$STARTED" == 1 ]]; then
    echo 'Rolling back public header update.' >&2
    stage="$(mktemp "$(dirname "$ROOT/$FILE")/.iw-restore.XXXXXXXX")"
    cp -p "$BACKUP/public-header.php" "$stage" && mv -f "$stage" "$ROOT/$FILE" || echo "RESTORE FAILED: $BACKUP" >&2
  fi
  [[ -z "$WORK" ]] || rm -rf "$WORK"
  rmdir "$ALOCK" "$LOCK" 2>/dev/null || true
  exit "$rc"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
WORK="$(mktemp -d "$OPS/.safe-area.XXXXXXXX")"
cat > "$WORK/patch.php" <<'IWORKS_SAFE_AREA_PHP'
<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || count($argv)!==3) exit(2);
$source=file_get_contents($argv[1]);
if ($source===false) exit(3);
function swap_once(string $source,string $old,string $new):string {
    if(substr_count($source,$old)!==1) throw new RuntimeException('Unexpected public header anchor; no live files changed.');
    return str_replace($old,$new,$source);
}
try {
    if(!str_contains($source,'$isLaunchHome =') || !str_contains($source,'public-navbar sticky-top')) throw new RuntimeException('Unsupported public header.');
    $oldViewport=<<<'OLD_VIEWPORT'
<meta name="viewport" content="width=device-width, initial-scale=1">
OLD_VIEWPORT;
    $newViewport=<<<'NEW_VIEWPORT'
<meta name="viewport" content="width=device-width, initial-scale=1<?= $isLaunchHome ? ', viewport-fit=cover' : '' ?>">
NEW_VIEWPORT;
    $oldTheme=<<<'OLD_THEME'
<meta name="theme-color" content="<?= e(brand_primary_color()) ?>">
OLD_THEME;
    $newTheme=<<<'NEW_THEME'
<meta name="theme-color" content="<?= e($isLaunchHome ? '#fff5eb' : brand_primary_color()) ?>">
NEW_THEME;
    $style=<<<'EDGE_CSS'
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
EDGE_CSS;
    if(str_contains($source,'id="iw-home-edge-to-edge"')) {
        if(substr_count($source,$newViewport)!==1 || substr_count($source,$newTheme)!==1 || substr_count($source,$style)!==1) throw new RuntimeException('Existing edge-to-edge patch differs; inspect first.');
    } else {
        $source=swap_once($source,$oldViewport,$newViewport);
        $source=swap_once($source,$oldTheme,$newTheme);
        $source=swap_once($source,'</head>',$style."\n</head>");
    }
    if(file_put_contents($argv[2],$source)===false) throw new RuntimeException('Cannot write staged template.');
    echo "PASS precise public-header safe-area patch\n";
} catch(Throwable $e) { fwrite(STDERR,"BLOCK: ".$e->getMessage()."\n"); exit(3); }
IWORKS_SAFE_AREA_PHP
cp -p "$ROOT/$FILE" "$WORK/original.php"
"$PHP" -l "$WORK/patch.php"
"$PHP" "$WORK/patch.php" "$WORK/original.php" "$WORK/staged.php"
"$PHP" -l "$WORK/staged.php"
"$PHP" "$WORK/patch.php" "$WORK/staged.php" "$WORK/repeat.php"
cmp -s "$WORK/staged.php" "$WORK/repeat.php" || { echo 'BLOCK patch not idempotent'; exit 3; }
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no website files changed.'; exit 0; fi
if cmp -s "$WORK/original.php" "$WORK/staged.php"; then echo 'ALREADY INSTALLED: no file changes needed.'; exit 0; fi
cmp -s "$ROOT/$FILE" "$WORK/original.php" || { echo 'BLOCK concurrent header edit'; exit 3; }
BACKUP="$(mktemp -d "$OPS/home-safe-area-backup-XXXXXXXX")"
cp -p "$ROOT/$FILE" "$BACKUP/public-header.php"
cmp -s "$BACKUP/public-header.php" "$WORK/original.php"
STARTED=1
stage="$(mktemp "$(dirname "$ROOT/$FILE")/.iw-safe-area.XXXXXXXX")"
cat "$WORK/staged.php" > "$stage"
chmod --reference="$ROOT/$FILE" "$stage"
mv -f "$stage" "$ROOT/$FILE"
"$PHP" -l "$ROOT/$FILE"
curl -fsSL --retry 1 --max-time 30 -H 'Cache-Control: no-cache' "https://iworksgt.com/?iw-safe-area-check=$(date +%s)" -o "$WORK/home.html"
grep -Fq 'viewport-fit=cover' "$WORK/home.html"
grep -Fq 'id="iw-home-edge-to-edge"' "$WORK/home.html"
STARTED=0
echo "SUCCESS: iWorks homepage edge-to-edge safe area installed. Backup: $BACKUP"
echo 'No service portal, database, content or navigation files were changed except the public header template.'
