#!/usr/bin/env bash
# Targeted follow-up to the tested Workspace foundation; no database changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=7ef389858e4251259ff1ed875ff93812d7e7b789
INTERMEDIATE=eab88fe80cc5331c6fef9e8e05669bfc5cd451fd
RELEASE=9feb2d12c7d4b43cc1fe1096ea8de7de56712fcb
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" && -f "$ROOT/app/iw_compliance_roadmap.php" ]] || { echo 'BLOCK: install Workspace foundation first'; exit 3; }
grep -Fq 'My Businesses' "$ROOT/views/partials/suite-products.php" || { echo 'BLOCK: Workspace foundation not detected'; exit 3; }
for cmd in curl diff patch tar mktemp cmp; do command -v "$cmd" >/dev/null; done
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(PHP_VERSION_ID>=80200?0:1);'; then PHP="$p"; break; fi
done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200?0:1);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0; PHASE=startup
FILES=(app/bh_invoicing.php scripts/render_bh_invoice.py assets/css/bh-invoicing.css business-invoice-share.php views/partials/iw-compliance-roadmap.php views/business-hub.php views/business-invoicing.php views/partials/client-header.php assets/js/suite-launcher.js assets/css/iw-branding-refinement.css views/public-service-detail.php views/public-home-clean.php)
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
WORK="$(mktemp -d "$OPS/.iw-ui-refinement.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks UI refinement: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"
 expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$ROOT/$parent")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$parent" "$WORK/original/$parent"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 if [[ "$f" == assets/css/iw-branding-refinement.css ]]; then
  if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: unexpected existing stylesheet"; exit 3; fi
  cp "$WORK/target/$f" "$WORK/stage/$f"
 elif [[ "$f" == views/partials/client-header.php ]]; then
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing customer header"; exit 3; }
  cp "$ROOT/$f" "$WORK/stage/$f"
  cat > "$WORK/header-ui.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 $file=$argv[1];$s=file_get_contents($file);
 if($s===false)throw new RuntimeException('Cannot read staged header');
 $old=<<<'OLD_SPLASH'
    <?php if($clientRoute==='dashboard'&&($_GET['section']??'')!=='services'): ?>
    <div class="iw-app-splash" id="iwAppSplash" hidden aria-hidden="true"><img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>" alt="" width="90" height="62"><span>iWorks</span></div>
    <?php endif; ?>
OLD_SPLASH;
 $new=<<<'NEW_SPLASH'
    <?php $iwSplashApp=match(true){basename((string)($_SERVER['SCRIPT_NAME']??''))==='business-invoicing.php'=>'invoice',$clientRoute==='business_hub'=>'hub',$clientRoute==='dashboard'=>($_GET['section']??'')==='services'?'new':'home',default=>''}; ?>
    <div class="iw-app-splash" id="iwAppSplash" data-app="<?= e($iwSplashApp) ?>" data-scope="<?= (int)($user['id']??0) ?>" hidden aria-hidden="true"><img src="<?= e(portal_absolute_url('assets/branding/iworks-compact.svg')) ?>" alt="" width="90" height="62"><span>iWorks</span></div>
NEW_SPLASH;
 // Match the exact feature, independently of neighboring production metadata.
 if(substr_count($s,'id="iwAppSplash"')!==1)throw new RuntimeException('Expected exactly one splash element');
 if(substr_count($s,$new)===1 && substr_count($s,$old)===0){ /* already upgraded */ }
 elseif(substr_count($s,$old)===1 && substr_count($s,$new)===0){$s=str_replace($old,$new,$s);}
 else throw new RuntimeException('Unknown splash markup; refusing to overwrite');
 $pattern='~(<script\b[^>]*\bsrc=["\x27]assets/js/suite-launcher\.js)(?:\?v=[0-9]+)?(["\x27][^>]*>)~';
 if(substr_count($s,'assets/js/suite-launcher.js')!==1)throw new RuntimeException('Expected one launcher asset');
 $s=preg_replace($pattern,'$1?v=6$2',$s,-1,$n);
 if($s===null||$n!==1)throw new RuntimeException('Unrecognized launcher asset');
 if(file_put_contents($file,$s)===false)throw new RuntimeException('Staging write failed');
 echo "PASS: exact splash and launcher upgrade; other header content preserved\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: header: ".$e->getMessage()."\n");exit(3);}
PHP
  "$PHP" -d display_errors=stderr "$WORK/header-ui.php" "$WORK/stage/$f"
 else
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing $f"; exit 3; }
  fetch "$BASE" "$f" "$WORK/base/$f"
  cp "$ROOT/$f" "$WORK/stage/$f"
  if cmp -s "$ROOT/$f" "$WORK/target/$f"; then :
  elif cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
  else
   fetch "$INTERMEDIATE" "$f" "$WORK/intermediate/$f"
   if cmp -s "$ROOT/$f" "$WORK/intermediate/$f"; then
    cp "$WORK/target/$f" "$WORK/stage/$f"
   else
   # Only exact context changes. Do not overwrite locally deployed public or header features.
   code=0; diff -u --label "$f" --label "$f" "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.diff" || code=$?
   [[ "$code" == 1 ]] || { echo "BLOCK: no patch for $f"; exit 3; }
   if patch --force --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then
    patch --force --fuzz=0 "$WORK/stage/$f" "$WORK/change.diff" >/dev/null
    echo "PASS: exact scoped update; preserved local changes"
   elif patch --force --reverse --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then
    echo "PASS: scoped update already present"
   else
    # If UI refinement is already installed with local edits, try its exact delta.
    code=0; diff -u --label "$f" --label "$f" "$WORK/intermediate/$f" "$WORK/target/$f" > "$WORK/change.diff" || code=$?
    [[ "$code" == 1 ]] || { echo "BLOCK: overlapping production changes in $f"; exit 3; }
    if patch --force --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then
     patch --force --fuzz=0 "$WORK/stage/$f" "$WORK/change.diff" >/dev/null
    elif patch --force --reverse --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then :
    else echo "BLOCK: overlapping production changes in $f; production unchanged"; exit 3; fi
   fi
   fi
  fi
 fi
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; *.py) if command -v python3 >/dev/null; then python3 -m py_compile "$WORK/stage/$f"; fi;; esac
done
PHASE=integration
grep -Fq 'iw-roadmap-item' "$WORK/stage/views/partials/iw-compliance-roadmap.php"
grep -Fq 'iw-branding-layout' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'suite-launcher.js?v=6' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'data-app=' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'iw-related-track' "$WORK/stage/views/public-service-detail.php"
grep -Fq 'Business management' "$WORK/stage/views/public-home-clean.php"
grep -Fq 'bh_inv_refined_templates' "$WORK/stage/app/bh_invoicing.php"
grep -Fq 'professional-v2' "$WORK/stage/scripts/render_bh_invoice.py"
grep -Fq 'bh_inv_template_choices' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'bh-invoicing.css?v=16' "$WORK/stage/business-invoice-share.php"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/iw-ui-refinement-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.iw-ui.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE='HTTP verification'
for f in business-hub.php business-invoicing.php; do
 status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$f")"
 case "$status" in 302|303|401|403) echo "PASS protected $f HTTP $status";; *) echo "BLOCK: $f HTTP $status"; exit 3;; esac
done
status="$(curl -LsS --max-time 30 -o /dev/null -w '%{http_code}' 'https://iworksgt.com/')"
[[ "$status" == 200 ]] || { echo "BLOCK public home HTTP $status";exit 3; }
STARTED=0
echo "SUCCESS: iWorks UI and invoice template refinement installed. Backup: $BACKUP"
