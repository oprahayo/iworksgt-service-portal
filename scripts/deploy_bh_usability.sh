#!/usr/bin/env bash
# Incremental release for the already installed pilot. Never edit its allowlist.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
SCOPE="${2:---all}"
[[ "$SCOPE" == --all || "$SCOPE" == --hub || "$SCOPE" == --catalogue ]] || { echo 'BLOCK: choose --all, --hub or --catalogue'; exit 2; }
echo "Starting iWorks refinement $MODE $SCOPE"
PHASE=startup
trap 'rc=$?; echo "BLOCK: $PHASE (line $LINENO, exit $rc)" >&2' ERR
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo "BLOCK: choose --check or --apply"; exit 2; }
BASE=985813b0ed6ce8f6ac3244925433e03bed5d0bda
RELEASE=2f9b7e3458e894522c0781d1fc1716c37d45c85d
GEO_BASE=0888c5f183fc5849d3cafe0abdd9bf0aeb33d9d7
CATALOGUE=b0da6ceda74599321d65a09d01991a6538c70fc3
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" && -f "$ROOT/app/bh_invoicing.php" ]] || { echo 'BLOCK: portal root missing'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$p"; break; fi
done
PHASE='PHP runtime'; echo 'Checking PHP runtime';
"$PHP" -r 'echo PHP_VERSION,"\n"; if(PHP_VERSION_ID<80200||!extension_loaded("pdo_mysql")||!extension_loaded("mbstring")){fwrite(STDERR,"BLOCK: PHP 8.2+, pdo_mysql and mbstring required\n");exit(3);}'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0
BH=(app/bh_invoicing.php business-invoicing.php views/business-invoicing.php views/business-invoice-paper.php views/business-estimate-paper.php views/business-invoice-recipient.php business-invoice-share.php views/business-hub.php assets/js/bh-invoicing.js assets/js/bh-template-picker.js assets/css/bh-invoicing.css scripts/render_bh_invoice.py)
CAT=(views/client-dashboard.php views/public-service-detail.php views/public-services-refined.php views/partials/business-launch-side.php)
if [[ "$SCOPE" == --hub ]]; then CAT=(); elif [[ "$SCOPE" == --catalogue ]]; then BH=(); fi
FILES=("${BH[@]}" "${CAT[@]}")
finish(){
 rc=$?
 trap - EXIT ERR
 if (( rc!=0 )); then echo "BLOCK: $PHASE (exit $rc)" >&2; fi
 if (( STARTED==1 && rc!=0 )); then echo 'ROLLBACK: restoring portal files; additive address column retained'; tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "Manual restore: $BACKUP"; fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$ALOCK" "$LOCK" || true
 exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.bh-refine.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original,tests}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
PHASE='regional pricing prerequisites'
if (( ${#CAT[@]} )); then
  if [[ ! -f "$ROOT/app/regional_pricing.php" ]] || ! grep -Fq 'iw_pricing_market' "$ROOT/app/customer_service_policy.php" || ! grep -Fq 'iw_pricing_market' "$ROOT/app/helpers.php"; then
    echo 'NOTICE: regional pricing integration not fully detected; catalogue changes deferred. Use the existing regional pricing release before applying catalogue changes.'
    if [[ "$SCOPE" == --catalogue ]]; then exit 3; fi
    CAT=(); FILES=("${BH[@]}")
  else echo 'PASS: regional pricing integration detected'; fi
fi
stage(){
 local f="$1" old="$2" target="$3"
 PHASE="stage $f"; echo "Checking: $f"
 local parent="$(dirname "$f")"; local expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ -f "$ROOT/$f" && ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || { echo "BLOCK: invalid path $f"; exit 3; }
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 cp -p "$ROOT/$f" "$WORK/original/$f"
 fetch "$target" "$f" "$WORK/target/$f"
 cp "$ROOT/$f" "$WORK/stage/$f"
 if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
   fetch "$old" "$f" "$WORK/base/$f"
   diff -u "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
   if [[ -s "$WORK/change.patch" ]]; then
     if cmp -s "$ROOT/$f" "$WORK/base/$f"; then
       cp "$WORK/target/$f" "$WORK/stage/$f"
     elif patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then
       echo "Already updated: $f"
     else
       patch --force --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: source drift $f; production unchanged"; exit 3; }
     fi
     patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1 || { echo "BLOCK: staged patch verification failed $f"; exit 3; }
   fi
 fi
 case "$f" in *.php) "$PHP" -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
}
for f in "${BH[@]}"; do stage "$f" "$BASE" "$RELEASE"; done
for f in "${CAT[@]}"; do stage "$f" "$GEO_BASE" "$CATALOGUE"; done
# Standalone unit tests and real renderer syntax before any database mutation.
if (( ${#BH[@]} )); then
PHASE="invoice unit checks"
cp "$ROOT/app/business_hub.php" "$WORK/stage/app/business_hub.php"
fetch "$RELEASE" tests/bh_invoicing_test.php "$WORK/stage/tests/bh_invoicing_test.php"
"$PHP" -d display_errors=stderr -d log_errors=0 -d error_reporting=32767 "$WORK/stage/tests/bh_invoicing_test.php"
PHASE="renderer syntax check"
PYTHON="$HOME/.iworks-academy-renderer/bin/python"
"$PYTHON" -I -c 'import ast,sys; ast.parse(open(sys.argv[1],encoding="utf-8").read())' "$WORK/stage/scripts/render_bh_invoice.py"
PHASE="existing schema check"
"$PHP" -r 'require $argv[1]."/app/bootstrap.php"; require $argv[1]."/app/business_hub.php"; require $argv[1]."/app/bh_invoicing.php"; if(!iw_bh_schema_ready()||!bh_inv_ready())exit(3); echo "PASS: existing Business Hub schema\n";' "$ROOT"
fi
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE="backup"; BACKUP="$(mktemp -d "$OPS/bh-refine-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${FILES[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${FILES[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
# Only additive address migration, no modification of existing invoice or customer data.
if (( ${#BH[@]} )); then
PHASE="billing address migration"
"$PHP" -r '
define("IWORKS_SCHEMA_MIGRATION",true);
require $argv[1]."/app/bootstrap.php";
require $argv[1]."/app/business_hub.php";
require $argv[2];
if(!bh_inv_address_column_exists())db_execute("ALTER TABLE bh_inv_customers ADD COLUMN billing_address VARCHAR(500) NOT NULL DEFAULT \x27\x27");
if(!bh_inv_ready())exit(3);
echo "PASS: billing address column ready\n";
' "$ROOT" "$WORK/stage/app/bh_invoicing.php"
fi
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.bh-refine.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"; chmod --reference="$ROOT/$f" "$temp"; mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE="HTTP protection checks"
for f in business-invoicing.php business-hub.php business-invoice-export.php business-statement-export.php; do
 status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$f")"
 case "$status" in 302|303|401|403) echo "PASS protected $f HTTP $status";; *) echo "BLOCK $f HTTP $status"; exit 3;; esac
done
STARTED=0
echo "SUCCESS: ${#FILES[@]} refinement files installed. Pilot access unchanged. Backup: $BACKUP"
if (( ${#CAT[@]} == 0 )) && [[ "$SCOPE" != --hub ]]; then echo "NOTICE: catalogue pricing update deferred."; fi
