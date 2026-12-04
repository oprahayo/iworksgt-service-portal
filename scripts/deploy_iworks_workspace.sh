#!/usr/bin/env bash
# Product home only; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=9ccd20b11fce65f46164f96c58ab07b9c9278653
PREVIOUS=7dbbd928d59e9458c2db717ee7e6fa14612eb628
RELEASE=670ca6e9ab600453325d3d01c9f056cd86f54113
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
NEW=(assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php)
PATCHED=(views/client-dashboard.php views/partials/client-header.php views/partials/suite-launcher.php views/partials/mobile-suite-nav.php views/client-applications.php views/client-cac-pathway.php views/client-service-checkout.php index.php)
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
WORK="$(mktemp -d "$OPS/.iw-workspace.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks product workspace: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  assets/css/iw-workspace-home.css|views/partials/iw-workspace-home.php)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     fetch "$PREVIOUS" "$f" "$WORK/base/$f"
     cmp -s "$ROOT/$f" "$WORK/base/$f" || { echo "BLOCK: existing custom workspace file $f"; exit 3; }
   fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  *)
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing existing $f";exit 3; }
   fetch "$BASE" "$f" "$WORK/base/$f"
   cp "$ROOT/$f" "$WORK/stage/$f"
   if cmp -s "$ROOT/$f" "$WORK/target/$f"; then :
   elif cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
   else
    # Merge only exact changed lines from the known previous release. No fuzzy matching.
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
   fi;;

 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='workspace integration'
grep -Fq 'iw-workspace-home.php' "$WORK/stage/views/client-dashboard.php"
grep -Fq 'iw-workspace-home.css' "$WORK/stage/views/partials/iw-workspace-home.php"
grep -Fq 'sales-sidebar.php' "$WORK/stage/views/partials/client-header.php"
[[ -f "$ROOT/views/partials/sales-sidebar.php" ]] || { echo 'BLOCK: install grouped Business Hub navigation first'; exit 3; }
grep -Fq 'iWorks services' "$WORK/stage/views/partials/suite-launcher.php"
echo 'PASS: product home and separate service catalogue; no database changes'
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/iw-workspace-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.iw-workspace.XXXXXX")"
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
echo "SUCCESS: iWorks POS-style home installed; customer data and pilot access unchanged. Backup: $BACKUP"
