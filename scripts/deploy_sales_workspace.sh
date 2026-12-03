#!/usr/bin/env bash
# Sales register UI only; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=3470ecb413c08ed3f555297143d87e6b17ce2b00
PREVIOUS=93058cbfb627c8091187a208c7f12f8d06dfab18
RELEASE=5d910384e7f45615d2f4141563cbfb87df5ffdf5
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
NEW=(assets/css/bh-sales-register.css assets/js/bh-sales-register.js views/partials/bh-sales-register.php views/partials/sales-sidebar.php)
PATCHED=(views/partials/client-header.php views/business-invoicing.php views/business-invoice-paper.php)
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
WORK="$(mktemp -d "$OPS/.sales-layout.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks sales workspace layout: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  assets/css/bh-sales-register.css|assets/js/bh-sales-register.js|views/partials/bh-sales-register.php|views/partials/sales-sidebar.php)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     fetch "$PREVIOUS" "$f" "$WORK/base/$f"
     cmp -s "$ROOT/$f" "$WORK/base/$f" || { echo "BLOCK: existing custom file $f"; exit 3; }
   fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/partials/client-header.php)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   cat > "$WORK/patch-header.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 $file=$argv[1];$s=file_get_contents($file);
 if($s===false||substr_count($s,'</head>')!==1)throw new RuntimeException('Invalid header');
 $asset='<link rel="stylesheet" href="assets/css/bh-sales-register.css?v=2">';
 $old='<link rel="stylesheet" href="assets/css/bh-sales-register.css?v=1">';
 $s=str_replace($old,$asset,$s);
 if(!str_contains($s,$asset)){
  if(str_contains($s,'bh-sales-register.css'))throw new RuntimeException('Different sales stylesheet');
  $s=str_replace('</head>',"  ".$asset."\n</head>",$s);
 }
 $include="<?php require __DIR__.'/sales-sidebar.php'; ?>";
 if(substr_count($s,$include)>1)throw new RuntimeException('Duplicate sales navigation include');
 if(!str_contains($s,$include)){
  if(str_contains($s,'sales-sidebar.php'))throw new RuntimeException('Different sales navigation include');
  $pattern='~^([ \t]*)<a class="<\?= \$clientRoute === \x27dashboard\x27 \? \x27active\x27 : \x27\x27 \?>".*$~m';
  $s=preg_replace_callback($pattern,static fn($m)=>$m[1].$include."\n".$m[0],$s,-1,$n);
  if($n!==1)throw new RuntimeException('Expected unique customer dashboard link');
 }
 // Remove only the original Business Hub link, not any other customer routes.
 $pattern='~^[ \t]*<a class="<\?= \$clientRoute === \x27business_hub\x27(?: && !isset\(\$pilot,\$tab\))? \? \x27active\x27 : \x27\x27 \?>"\s+href="business-hub\.php"><i class="bi bi-buildings"></i> Business Hub</a>[ \t]*\r?\n~m';
 $s=preg_replace($pattern,'',$s,-1,$n);
 if($n>1||preg_match('~<a\b[^>]*href="business-hub\.php"[^>]*>[^<]*(?:<i[^>]*></i>)?\s*Business Hub</a>~i',$s))throw new RuntimeException('Unexpected duplicate Business Hub link');
 if(file_put_contents($file,$s)===false)throw new RuntimeException('Staging write failed');
 echo "PASS: sales navigation added; existing header metadata preserved\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: header: ".$e->getMessage()."\n");exit(3);}
PHP
   "$PHP" -d display_errors=stderr "$WORK/patch-header.php" "$WORK/stage/$f";;
  *)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     baseline="$BASE"
     if [[ "$f" == views/business-invoicing.php ]] && grep -Fq 'bh-sales-register.php' "$ROOT/$f"; then baseline="$PREVIOUS"; fi
     fetch "$baseline" "$f" "$WORK/base/$f"
     diff -u "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
     if cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
     elif patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then echo "Already updated: $f"
     else patch --force --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: source drift $f; production unchanged. Existing invoice template needs reconciliation."; exit 3; }; fi
     patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1 || { echo "BLOCK: staged patch verification failed $f"; exit 3; }
   fi;;
 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='sales layout integration checks'
grep -Fq 'sales-sidebar.php' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'bh-sales-register.css?v=2' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'class="iw-business-nav"' "$WORK/stage/views/partials/sales-sidebar.php"
grep -Fq 'bh-sales-register.php' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'bhPaymentActions' "$WORK/stage/views/business-invoice-paper.php"
echo 'PASS: integrated register, sales navigation and reminder link; no database changes'
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/sales-layout-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.sales-layout.XXXXXX")"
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
echo "SUCCESS: sales workspace grouped under Business Hub; customer data and pilot access unchanged. Backup: $BACKUP"
