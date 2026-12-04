#!/usr/bin/env bash
# Product home only; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=9bb2c7d4a9e4e31383c984c0f2abd005b75e8ef7
PREVIOUS=5f09977eb245a815fb415edad5fbe71c1eacccd2
EARLY=9ccd20b11fce65f46164f96c58ab07b9c9278653
PRIOR=b9ed3e5ab9415d095c9e7ebe7c0ec69379279da0
RELEASE=a2af5054f071353c32f5f01a77699760d0eb6b75
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root missing'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$p"; break; fi
done
"$PHP" -r 'if(PHP_VERSION_ID<80200||!extension_loaded("pdo_mysql")||!extension_loaded("mbstring"))exit(3);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0; PHASE=startup
NEW=(app/iw_compliance_roadmap.php views/partials/iw-compliance-roadmap.php assets/css/iw-product-shell.css views/partials/suite-products.php assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php)
PATCHED=(business-hub.php views/client-dashboard.php views/partials/client-header.php views/partials/suite-launcher.php views/partials/suite-app-tile.php views/partials/portal-account-menu.php assets/js/suite-launcher.js views/business-invoicing.php views/business-hub.php views/client-billing.php views/client-applications.php views/client-cac-pathway.php views/client-service-checkout.php index.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
 rc=$?
 trap - EXIT
 if (( rc!=0 )); then echo "BLOCK: $PHASE (exit $rc)" >&2; fi
 if (( STARTED==1 && rc!=0 )); then
   tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "Manual restore required: $BACKUP"
   for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f"; done
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$ALOCK" "$LOCK" || true
 exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.iw-product-suite.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks product suite: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  app/iw_compliance_roadmap.php|views/partials/iw-compliance-roadmap.php|assets/css/iw-product-shell.css)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: unrecognized existing $f";exit 3;fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/partials/suite-products.php)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     fetch "$PRIOR" "$f" "$WORK/base/$f"
     cmp -s "$ROOT/$f" "$WORK/base/$f" || { echo "BLOCK: unrecognized product catalogue $f";exit 3; }
   fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  assets/css/iw-workspace-home.css|views/partials/iw-workspace-home.php)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     matched=0
     for baseline in "$PRIOR" "$BASE" "$PREVIOUS"; do
       fetch "$baseline" "$f" "$WORK/base/$f"
       if cmp -s "$ROOT/$f" "$WORK/base/$f"; then matched=1;break;fi
     done
     (( matched==1 )) || { echo "BLOCK: unrecognized workspace file $f";exit 3; }
   fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/partials/client-header.php)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   cat > "$WORK/header.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 [$unused,$file,$target]=$argv;
 $s=file_get_contents($file);$t=file_get_contents($target);
 if($s===false||$t===false||substr_count($s,'</head>')!==1)throw new RuntimeException('Invalid customer header');
 if(!str_contains($s,'$iwProductShell = true;')){
  $anchor='$clientLogo = logo_path();';
  if(substr_count($s,$anchor)!==1)throw new RuntimeException('Expected unique customer header anchor');
  $s=str_replace($anchor,$anchor."\n".'$iwProductShell = true;',$s);
 }
 if(!str_contains($s,'iw-client-page iw-product-shell ')){
  if(substr_count($s,'portal-authenticated iw-client-page ')!==1)throw new RuntimeException('Expected customer body class');
  $s=str_replace('portal-authenticated iw-client-page ','portal-authenticated iw-client-page iw-product-shell ',$s);
 }
 $pattern='~<div class="portal-layout iw-client-layout">[\s\S]*?(?=    <main class="portal-content iw-client-content" id="main-content">)~';
 if(preg_match_all($pattern,$s,$old)!==1||preg_match_all($pattern,$t,$new)!==1)throw new RuntimeException('Expected unique customer shell');
 if(!str_contains($old[0][0],'suite-launcher.php')||!str_contains($old[0][0],'portal-account-menu.php'))throw new RuntimeException('Existing app controls missing');
 $s=str_replace($old[0][0],$new[0][0],$s);
 $s=preg_replace('~(assets/js/suite-launcher\.js)(?:\?v=[0-9]+)?~','$1?v=5',$s,-1,$n);
 if($n!==1)throw new RuntimeException('Expected one launcher asset');
 $asset='<link rel="stylesheet" href="assets/css/iw-product-shell.css?v=2">';
 if(!str_contains($s,$asset)){
  if(str_contains($s,'iw-product-shell.css'))throw new RuntimeException('Conflicting product stylesheet');
  $s=str_replace('</head>',"  ".$asset."\n</head>",$s);
 }
 if(file_put_contents($file,$s)===false)throw new RuntimeException('Staging write failed');
 echo "PASS: replaced customer navigation only; existing header metadata retained\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: header: ".$e->getMessage()."\n");exit(3);}
PHP
   "$PHP" -d display_errors=stderr "$WORK/header.php" "$WORK/stage/$f" "$WORK/target/$f";;
  *)
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing existing $f";exit 3; }
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     matched=0
     for baseline in "$PRIOR" "$BASE" "$PREVIOUS" "$EARLY"; do
       fetch "$baseline" "$f" "$WORK/base/$f"
       if cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f";matched=1;break;fi
     done
     if (( matched==0 )); then
       case "$f" in
         business-hub.php|views/client-dashboard.php|views/partials/suite-launcher.php|views/client-applications.php|views/client-cac-pathway.php|views/client-service-checkout.php|index.php)
           # The POS workspace installer allowed exact scoped reconciliation of these files.
           # Use its pinned output as the baseline, retaining unrelated production edits.
           fetch "$BASE" "$f" "$WORK/base/$f"
           # Preserve the independently deployed Business Launch sidebar layout.
           # Reconstruct the two known dashboard variants before scoped reconciliation.
           if [[ "$f" == views/client-dashboard.php ]] && grep -Fq 'iw-launch-layout iw-client-launch' "$WORK/stage/$f"; then
             [[ -f "$ROOT/views/partials/business-launch-side.php" ]] || { echo 'BLOCK: Business Launch sidebar partial missing'; exit 3; }
             fetch "$PRIOR" "$f" "$WORK/prior/$f"
             cat > "$WORK/launch-variant.php" <<'PHP'
<?php
declare(strict_types=1);
try {
 [$unused,$live,$base,$target,$prior]=$argv;
 $s=file_get_contents($live);
 $opening='<div class="iw-launch-layout iw-client-launch">'."\n".'<div class="iw-launch-main">'."\n";
 $closing="</div>\n".'<?php require __DIR__ . \'/partials/business-launch-side.php\'; ?>'."\n</div>\n";
 if($s===false||substr_count($s,$opening)!==1||substr_count($s,$closing)!==1||strpos($s,$opening)>=strpos($s,$closing))throw new RuntimeException('Unexpected Business Launch wrapper');
 foreach([$base,$target,$prior] as $path){
  $v=file_get_contents($path);
  if($v===false||substr_count($v,"\n<script>\n")!==1)throw new RuntimeException('Unexpected dashboard script anchor');
  $v=preg_replace('~^<div style="[^\r\n]*<strong>iWorks Business Launch</strong>[^\r\n]*</div>\r?\n~m',$opening,$v,-1,$n);
  if($v===null||$n!==1)throw new RuntimeException('Expected unique repository launch banner');
  $v=str_replace("\n<script>\n","\n".$closing."<script>\n",$v);
  if(file_put_contents($path,$v)===false)throw new RuntimeException('Could not stage launch variant');
 }
 echo "PASS: preserved Business Launch sidebar layout\n";
} catch(Throwable $e){fwrite(STDERR,"BLOCK: launch layout: ".$e->getMessage()."\n");exit(3);}
PHP
             "$PHP" -d display_errors=stderr "$WORK/launch-variant.php" "$WORK/stage/$f" "$WORK/base/$f" "$WORK/target/$f" "$WORK/prior/$f"
             if cmp -s "$WORK/stage/$f" "$WORK/prior/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"; fi
           fi
           # Prefer a complete match to a verified variant over heuristic hunk detection.
           if cmp -s "$WORK/stage/$f" "$WORK/base/$f"; then
             cp "$WORK/target/$f" "$WORK/stage/$f"
           elif ! cmp -s "$WORK/stage/$f" "$WORK/target/$f"; then
    cat > "$WORK/reconcile.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 [$unused,$file,$beforeFile,$afterFile,$diffFile]=$argv;
 $s=file_get_contents($file);$before=file_get_contents($beforeFile);$after=file_get_contents($afterFile);
 $diff=file($diffFile,FILE_IGNORE_NEW_LINES);
 if($s===false||$before===false||$after===false||$diff===false)throw new RuntimeException('Unreadable sources');
 $old=[];$new=[];$active=false;$changes=[];
 $flush=static function()use(&$changes,&$old,&$new){if($old||$new)$changes[]=[$old,$new];$old=[];$new=[];};
 foreach($diff as $line){
  if(str_starts_with($line,'@@ ')){$flush();$active=true;continue;}
  if(!$active)continue;
  if(str_starts_with($line,'-'))$old[]=substr($line,1);
  elseif(str_starts_with($line,'+'))$new[]=substr($line,1);
  elseif(str_starts_with($line,' ')){$old[]=substr($line,1);$new[]=substr($line,1);}
  elseif(str_starts_with($line,'\\'))continue;
  else throw new RuntimeException('Invalid diff');
 }
 $flush();
 foreach($changes as [$o,$n]){
  if(!$o||!$n)throw new RuntimeException('Unanchored edit');
  $from=implode("\n",$o)."\n";$to=implode("\n",$n)."\n";
  if(substr_count($s,$to)===1)continue;
  if(substr_count($s,$from)!==1)throw new RuntimeException('Expected unique old or new block: '.substr(trim($from),0,100));
  $s=str_replace($from,$to,$s);
 }
 if(file_put_contents($file,$s)===false)throw new RuntimeException('Staging write failed');
 echo "PASS: exact scoped reconciliation; unrelated edits retained\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: workspace source conflict: ".$e->getMessage()."\n");exit(3);}
PHP
    # One line of context protects pure insertions; exact matching rejects unrelated drift.
    diff -U1 "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.diff" || [[ $? == 1 ]]
    "$PHP" -d display_errors=stderr "$WORK/reconcile.php" "$WORK/stage/$f" "$WORK/base/$f" "$WORK/target/$f" "$WORK/change.diff"
           fi
           ;;
         *) echo "BLOCK: unrecognized source $f; production unchanged";exit 3;;
       esac
     fi
   fi;;

 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='product suite integration'
grep -Fq 'iw-workspace-home.php' "$WORK/stage/views/client-dashboard.php"
grep -Fq 'suite-products.php' "$WORK/stage/views/partials/suite-launcher.php"
grep -Fq 'iw-product-shell.css?v=2' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'iwAppSplash' "$WORK/stage/views/partials/client-header.php"
! grep -Fq 'id="portalSidebar"' "$WORK/stage/views/partials/client-header.php" || exit 3
grep -Fq 'data-iw-invoice-navigation' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'iw-compliance-roadmap.php' "$WORK/stage/views/business-hub.php"
grep -Fq 'iw_roadmap_request' "$WORK/stage/business-hub.php"
grep -Fq 'My Businesses' "$WORK/stage/views/partials/suite-products.php"
echo 'PASS: product shell, local invoice navigation and splash; no database changes'
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/iw-product-suite-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.iw-product-suite.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE='HTTP protection'
for f in business-hub.php business-invoicing.php admin-business-hub.php; do
 status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$f")"
 case "$status" in 302|303|401|403) echo "PASS: protected $f HTTP $status";; *) echo "BLOCK: $f HTTP $status"; exit 3;; esac
done
STARTED=0
echo "SUCCESS: iWorks product suite installed; customer data and pilot access unchanged. Backup: $BACKUP"
