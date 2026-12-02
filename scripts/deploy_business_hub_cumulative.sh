#!/usr/bin/env bash
# Cumulative Business Hub + invoicing release; no live billing or payment activation.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=bea8a53acda253c67d6d4c49fbad72ef0ad8a110
FOUNDATION=41e4ab5370d40ee58d1e7a7e803ea7c2d90408ab
PREVIOUS=a0d2323e66226f9a2d43014786e728020a0f2909
LEGACY_RELEASE=b6629ce8b5b95bd4b191b82f6aacb244b52e2cd0
TAX_PROFILE_RELEASE=d5d226550946a1b2d69a758c0ff7378b0e6480e0
ITEM_TAX_RELEASE=b01da3d1aad1802fbc45ebe283848ed70d7fcb63
CUSTOMIZATION_RELEASE=b118197176fdafdb93c2bd5f3496706fa046888e
STATEMENTS_RELEASE=4d19b3e86cd629f808bf589e2ff3b4310f39a8de
TEMPLATE_RELEASE=dc7b8f9501a58b655dfa0195fec92fdf099cdc52
RELEASE=985813b0ed6ce8f6ac3244925433e03bed5d0bda
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PUBLIC="$(readlink -f "$HOME/public_html")"
ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
[[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root not found'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
  if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")&&extension_loaded("fileinfo")?0:1);'; then PHP="$p"; break; fi
done
for tool in curl patch diff tar cmp mktemp "$PHP"; do command -v "$tool" >/dev/null; done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200&&extension_loaded("pdo_mysql")&&extension_loaded("mbstring")&&extension_loaded("fileinfo")?0:1);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" 2>/dev/null || { echo 'BLOCK: existing portal release lock'; exit 3; }
if ! mkdir "$ALOCK" 2>/dev/null; then rmdir "$LOCK"; echo 'BLOCK: existing Academy release lock'; exit 3; fi
WORK=""; BACKUP=""; STARTED=0
NEW=(assets/js/bh-setup.js assets/js/bh-template-picker.js app/bh_statements.php views/business-statements.php business-statement-export.php scripts/render_bh_statement.py app/business_hub.php app/bh_invoicing.php app/bh_invoice_exports.php business-hub.php business-invoicing.php business-invoice-export.php business-invoice-receipt.php business-invoice-share.php views/business-hub.php views/business-invoicing.php views/business-invoice-paper.php views/business-estimate-paper.php views/business-invoice-recipient.php assets/css/bh-invoicing.css assets/js/bh-invoicing.js assets/js/bh-invoice-insights.js assets/js/bh-invoice-payments.js assets/js/bh-invoice-recipient.js assets/js/bh-invoice-share-owner.js assets/js/bh-estimate-final.js assets/js/bh-tax-profiles.js scripts/render_bh_invoice.py scripts/run_bh_recurring.php)
PATCHED=(app/file_access.php views/client-dashboard.php views/partials/client-header.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
  local rc=$?
  trap - EXIT
  if (( rc != 0 && STARTED == 1 )); then
    echo 'ROLLBACK: restoring portal files; any additive Business Hub and invoicing tables are retained.'
    if [[ -n "$BACKUP" && -s "$BACKUP/portal.tar.gz" ]]; then
      if ! tar -xzf "$BACKUP/portal.tar.gz" -C "$ROOT"; then echo "BLOCK: manual file restore required from $BACKUP"; fi
    fi
    for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f" || true; done
  fi
  [[ -z "$WORK" ]] || rm -rf -- "$WORK"
  rmdir "$ALOCK" "$LOCK" || true
  exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.business-hub-stage.XXXXXXXX")"
mkdir -p "$WORK"/{stage,release,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 "$REPO/$1/$2" -o "$3"; }
for f in "${FILES[@]}"; do
  dir="$(dirname "$f")"
  expected="$ROOT"; if [[ "$dir" != . ]]; then expected="$ROOT/$dir"; fi
  [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" && -d "$expected" ]] || { echo "BLOCK: unsafe or missing parent path $f"; exit 3; }
  pin="$RELEASE"
  case "$f" in app/business_hub.php|app/file_access.php|views/client-dashboard.php|views/partials/client-header.php) pin="$FOUNDATION";; esac
  fetch "$pin" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
  if [[ -f "$ROOT/$f" ]]; then
    PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"
  elif [[ -e "$ROOT/$f" ]]; then echo "BLOCK: unexpected file type $f"; exit 3
  else ABSENT+=("$f"); fi
done
for f in "${NEW[@]}"; do
  if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/release/$f"; then
    # Only exact known previous versions may be replaced. Unknown local edits block.
    known=0
    for prior in "$FOUNDATION" "$PREVIOUS" "$LEGACY_RELEASE" "$TAX_PROFILE_RELEASE" "$ITEM_TAX_RELEASE" "$CUSTOMIZATION_RELEASE" "$STATEMENTS_RELEASE" "$TEMPLATE_RELEASE"; do
      if fetch "$prior" "$f" "$WORK/base/$f" 2>/dev/null && cmp -s "$ROOT/$f" "$WORK/base/$f"; then known=1; break; fi
    done
    [[ "$known" == 1 ]] || { echo "BLOCK: existing file differs from approved releases: $f"; exit 3; }
  fi
  cp "$WORK/release/$f" "$WORK/stage/$f"
done
for f in "${PATCHED[@]}"; do
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing live file $f"; exit 3; }
  # Compact-home is already installed on production. Preserve it exactly,
  # including welcome and launch sidebar; add only missing Business Hub access.
  if [[ "$f" == views/client-dashboard.php ]] && grep -Fq 'iw-launch-layout iw-client-launch' "$ROOT/$f"; then
    cp "$ROOT/$f" "$WORK/stage/$f"
    if ! grep -Fq 'href="business-hub.php"' "$WORK/stage/$f"; then
      "$PHP" -r '
        $path=$argv[1];$text=file_get_contents($path);
        $anchor="<div class=\"iw-launch-layout iw-client-launch\">";
        if(substr_count($text,$anchor)!==1)exit(3);
        $card=<<<"CARD"
<div class="card p-2 mb-3"><div class="d-flex align-items-center justify-content-between flex-wrap gap-2"><div><strong><i class="bi bi-buildings"></i> My businesses</strong><p class="small text-muted mb-0">Manage company records, documents and invoicing.</p></div><a href="business-hub.php" class="iw-client-subtle-link">Business Hub <i class="bi bi-arrow-right"></i></a></div></div>
CARD;
        $next=str_replace($anchor,$card."\n".$anchor,$text);
        if(file_put_contents($path,$next)!==strlen($next))exit(3);
      ' "$WORK/stage/$f"
    fi
    echo 'PASS: existing compact homepage retained'
    continue
  fi
  fetch "$BASE" "$f" "$WORK/base/$f"
  if cmp -s "$ROOT/$f" "$WORK/release/$f"; then cp "$ROOT/$f" "$WORK/stage/$f"
  else
    cp "$ROOT/$f" "$WORK/stage/$f"
    diff -u "$WORK/base/$f" "$WORK/release/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
    # Already applied patches, partial matches and drift in the edited region
    # fail closed rather than changing unrelated source.
    if patch --batch --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then
      echo "PASS: existing foundation patch $f"
    else
      patch --batch --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || {
        echo "BLOCK: incompatible live source $f (no production files changed)"; exit 3;
      }
    fi
  fi
done
for f in "${FILES[@]}"; do
  case "$f" in *.php) "$PHP" -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
fetch "$RELEASE" tests/bh_invoicing_test.php "$WORK/stage/tests/bh_invoicing_test.php"
"$PHP" "$WORK/stage/tests/bh_invoicing_test.php"
fetch "$RELEASE" tests/bh_statements_test.php "$WORK/stage/tests/bh_statements_test.php"
"$PHP" "$WORK/stage/tests/bh_statements_test.php"
# Renderer prerequisites are checked without installing or upgrading Academy dependencies.
PYTHON="$HOME/.iworks-academy-renderer/bin/python"
FONTS="$HOME/.local/share/fonts/iworks-academy"
if [[ -x "$PYTHON" && -r "$FONTS/Lato-Regular.ttf" && -r "$FONTS/Lato-Bold.ttf" ]] && "$PYTHON" -I -c 'import PIL, reportlab' && "$PYTHON" -I -c 'import ast,sys; ast.parse(open(sys.argv[1],encoding="utf-8").read())' "$WORK/stage/scripts/render_bh_invoice.py"; then
  echo 'PASS: existing PDF and PNG renderer prerequisites'
else
  echo 'NOTICE: renderer prerequisites not verified; direct downloads may be unavailable until configured.'
fi
if ! "$PHP" -r 'exit(extension_loaded("gd")?0:1);'; then echo 'NOTICE: CLI GD missing; logo upload requires GD in web PHP.'; fi
grep -Fq 'business_document_id' "$WORK/stage/app/file_access.php"
grep -Fq 'business-hub.php' "$WORK/stage/views/client-dashboard.php"
grep -Fq 'business-hub.php' "$WORK/stage/views/partials/client-header.php"
fetch "$FOUNDATION" tests/business_hub_status_test.php "$WORK/stage/tests/business_hub_status_test.php"
"$PHP" "$WORK/stage/tests/business_hub_status_test.php"
fetch "$FOUNDATION" tests/business_hub_storage_test.php "$WORK/stage/tests/business_hub_storage_test.php"
"$PHP" "$WORK/stage/tests/business_hub_storage_test.php"
"$PHP" -r 'require $argv[1]; if(!is_configured()||!function_exists("schema_table_exists")||!function_exists("iworks_schema_mutation_allowed")||!function_exists("require_roles")||!function_exists("require_csrf")) exit(3); db_one("SELECT id FROM users LIMIT 1"); echo "PASS: existing portal dependencies\n";' "$ROOT/app/bootstrap.php"
# Do not change files while the private invoicing pilot is enabled.
"$PHP" -r '
require $argv[1]."/app/bootstrap.php";
$cfg=app_config()["business_hub_invoicing"]??[];
if(($cfg["pilot_enabled"]??false)===true){fwrite(STDERR,"BLOCK: disable active invoice pilot before updating.\n");exit(3);}
if(is_file($argv[1]."/app/business_hub.php")){
 require $argv[1]."/app/business_hub.php";
 try{$dir=iw_bh_storage(false);}catch(Throwable $e){$dir=null;}
 if($dir&&file_exists($dir."/invoice-pilot.json")){fwrite(STDERR,"BLOCK: disable existing private pilot first.\n");exit(3);}
}' "$ROOT"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no portal files or database records changed.'; exit 0; fi
for tool in mysqldump gzip openssl sha256sum; do command -v "$tool" >/dev/null; done
BACKUP="$(mktemp -d "$OPS/business-hub-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -C "$ROOT" -czf "$BACKUP/portal.tar.gz" "${PRESENT[@]}"
tar -tzf "$BACKUP/portal.tar.gz" >/dev/null
printf '%s\n' "${ABSENT[@]}" > "$BACKUP/added-files.txt"
printf '%s\n' "$RELEASE" > "$BACKUP/release.txt"
fetch "$FOUNDATION" scripts/cpanel_finalize_db.php "$WORK/cpanel_finalize_db.php"
"$PHP" "$WORK/cpanel_finalize_db.php" client-options "$ROOT" "$WORK/mysql.cnf" "$WORK/db-name"
DB="$(cat "$WORK/db-name")"
mysqldump --defaults-extra-file="$WORK/mysql.cnf" --single-transaction --quick --skip-lock-tables --no-tablespaces --routines --events --triggers "$DB" | gzip -6 > "$WORK/database.sql.gz"
gzip -t "$WORK/database.sql.gz"
KEYDIR="$HOME/iworks-release-keys"; mkdir -p "$KEYDIR"; chmod 0700 "$KEYDIR"
KEY="$KEYDIR/mysql-backup.passphrase"
if [[ ! -e "$KEY" ]]; then openssl rand -hex 48 > "$KEY"; chmod 0600 "$KEY"; fi
[[ -f "$KEY" && -s "$KEY" && ! -L "$KEY" ]]
openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass "file:$KEY" -in "$WORK/database.sql.gz" -out "$BACKUP/database.sql.gz.enc"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:$KEY" -in "$BACKUP/database.sql.gz.enc" | gzip -t
sha256sum "$BACKUP/database.sql.gz.enc" > "$BACKUP/database.sql.gz.enc.sha256"
rm -f "$WORK/database.sql.gz" "$WORK/mysql.cnf"
echo "PASS: encrypted database backup: $BACKUP"
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]] || { echo "BLOCK: concurrent addition $f"; exit 3; }; done
install_file(){
  local f="$1" tmp
  tmp="$(mktemp "$(dirname "$ROOT/$f")/.iw-bh.XXXXXXXX")"
  cat "$WORK/stage/$f" > "$tmp"
  if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$tmp"; else chmod 0644 "$tmp"; fi
  mv -f "$tmp" "$ROOT/$f"
  cmp -s "$ROOT/$f" "$WORK/stage/$f"
  if [[ "$f" == *.php ]]; then "$PHP" -l "$ROOT/$f" >/dev/null; fi
  echo "Installed: $f"
}
STARTED=1
install_file app/business_hub.php
"$PHP" -r '
$phase="bootstrap";
try {
    define("IWORKS_SCHEMA_MIGRATION",true);
    require $argv[1]."/app/bootstrap.php";
    require $argv[1]."/app/business_hub.php";
    $phase="private storage";
    iw_bh_storage(true);
    echo "PASS: private storage outside web root\n";
    $phase="additive schema";
    iw_bh_schema();
    if(!iw_bh_schema_ready()) throw new RuntimeException("Business Hub tables not ready.");
    echo "PASS: additive Business Hub schema\n";
    $phase="invoice schema";
    require $argv[2];
    bh_inv_schema();
    if(!bh_inv_ready())throw new RuntimeException("Invoice schema incomplete.");
    foreach(["bh_inv_workspaces","bh_inv_customers","bh_inv_items","bh_inv_drafts","bh_inv_issued","bh_inv_brand_assets","bh_inv_shares","bh_inv_payments","bh_inv_schedules","bh_inv_occurrences","bh_inv_item_details","bh_inv_estimates","bh_inv_estimate_issued","bh_inv_tax_profiles"] as $t){
        $r=db_one("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table",["table"=>$t]);
        if(strtolower((string)($r["ENGINE"]??""))!=="innodb")throw new RuntimeException("Invoice table engine invalid.");
    }
    echo "PASS: additive invoicing and estimate schema\n";
} catch(Throwable $e) {
    $allowed=["Private storage unavailable.","Private storage needs configuration.","Invalid private storage configuration.","Private storage must be outside the website.","Private storage permissions unavailable.","Controlled migration required.","Business Hub tables not ready."];
    $detail=in_array($e->getMessage(),$allowed,true)?$e->getMessage():get_class($e);
    if($e instanceof PDOException && preg_match("/^[A-Z0-9]{5}$/D",(string)$e->getCode())) $detail.=" SQLSTATE ".$e->getCode();
    fwrite(STDERR,"BLOCK: Business Hub ".$phase." — ".$detail."\n");
    exit(3);
}' "$ROOT" "$WORK/stage/app/bh_invoicing.php"
for f in "${FILES[@]}"; do
  [[ "$f" == app/business_hub.php ]] && continue
  install_file "$f"
done
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/index.php?page=login')"
case "$status" in 200|301|302|303|307|308) echo "PASS login HTTP $status";; *) echo "BLOCK login HTTP $status"; exit 3;; esac
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/business-hub.php')"
case "$status" in 302|303|401|403) echo "PASS unauthenticated Business Hub HTTP $status";; *) echo "BLOCK unauthenticated Business Hub HTTP $status"; exit 3;; esac
for path in business-invoicing.php business-invoice-export.php business-invoice-receipt.php business-statement-export.php; do
  status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$path")"
  case "$status" in 302|303|401|403) echo "PASS protected $path HTTP $status";; *) echo "BLOCK $path HTTP $status"; exit 3;; esac
done
# Ensure public recipient endpoint cannot disclose a document for an invalid token.
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' -X POST --data 'token=invalid' 'https://portal.iworksgt.com/business-invoice-share.php')"
[[ "$status" == 404 ]] || { echo "BLOCK invalid share token HTTP $status"; exit 3; }
STARTED=0
echo "SUCCESS: cumulative Business Hub + invoicing rollout installed; pilot OFF. Backup: $BACKUP"
echo 'No live subscription charges, payment collection or recurring cron activated.'
echo 'Activate a single test customer separately only after reviewing installation output.'
