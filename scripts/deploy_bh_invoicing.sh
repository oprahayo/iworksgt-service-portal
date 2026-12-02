#!/usr/bin/env bash
# Scoped invoicing pilot. No subscription activation or online payment collection.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
case "$MODE" in --check|--apply|--enable-pilot|--disable-pilot);; *) echo 'Use --check, --apply, --enable-pilot or --disable-pilot'; exit 2;; esac
RELEASE=a0d2323e66226f9a2d43014786e728020a0f2909
FOUNDATION=41e4ab5370d40ee58d1e7a7e803ea7c2d90408ab
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PUBLIC="$(readlink -f "$HOME/public_html")"
ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
[[ -n "$PUBLIC" && "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root not found'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
  if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$p"; break; fi
done
for tool in curl patch diff tar cmp mktemp readlink "$PHP"; do command -v "$tool" >/dev/null || { echo "BLOCK: missing $tool"; exit 3; }; done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200&&PHP_INT_SIZE>=8&&extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" 2>/dev/null || { echo 'BLOCK: existing portal release lock'; exit 3; }
if ! mkdir "$ALOCK" 2>/dev/null; then rmdir "$LOCK"; echo 'BLOCK: existing Academy release lock'; exit 3; fi
WORK=""; BACKUP=""; STARTED=0
NEW=(app/bh_invoicing.php business-invoicing.php views/business-invoicing.php views/business-invoice-paper.php assets/css/bh-invoicing.css assets/js/bh-invoicing.js)
PATCHED=(views/business-hub.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
  local rc=$?
  trap - EXIT
  if (( rc != 0 && STARTED == 1 )); then
    echo 'ROLLBACK: restoring portal files; any additive invoice tables are retained.'
    if [[ -n "$BACKUP" && -s "$BACKUP/portal.tar.gz" ]]; then
      if ! tar -xzf "$BACKUP/portal.tar.gz" -C "$ROOT"; then echo "BLOCK: manual restore required from $BACKUP"; fi
    fi
    for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f" || true; done
  fi
  [[ -z "$WORK" ]] || rm -rf -- "$WORK"
  rmdir "$ALOCK" "$LOCK" || true
  exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.invoicing-stage.XXXXXXXX")"
mkdir -p "$WORK"/{stage,release,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 "$REPO/$1/$2" -o "$3"; }
[[ -f "$ROOT/app/business_hub.php" && -f "$ROOT/business-hub.php" && -f "$ROOT/views/business-hub.php" ]] || { echo 'BLOCK: install Business Hub foundation v2 first'; exit 3; }
fetch "$FOUNDATION" app/business_hub.php "$WORK/stage/app/business_hub.php"
cmp -s "$ROOT/app/business_hub.php" "$WORK/stage/app/business_hub.php" || { echo 'BLOCK: live Business Hub foundation differs from v2'; exit 3; }
"$PHP" -r '
try {
 require $argv[1]."/app/bootstrap.php";require $argv[1]."/app/business_hub.php";
 if(!is_configured()||!iw_bh_schema_ready())throw new RuntimeException("foundation");
 iw_bh_storage(false);
 echo "PASS: Business Hub foundation and private storage\n";
} catch(Throwable $e){fwrite(STDERR,"BLOCK: Business Hub foundation v2 not ready (".get_class($e).")\n");exit(3);}
' "$ROOT"
for f in "${FILES[@]}"; do
  dir="$(dirname "$f")"
  [[ ! -L "$ROOT/$f" && "$(readlink -f "$ROOT/$dir")" == "$(if [[ "$dir" == . ]]; then printf '%s' "$ROOT"; else printf '%s/%s' "$ROOT" "$dir"; fi)" ]] || { echo "BLOCK: unsafe file path $f"; exit 3; }
  fetch "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$dir" "$WORK/original/$dir"
  if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"
  elif [[ -e "$ROOT/$f" ]]; then echo "BLOCK: unexpected file type $f"; exit 3
  else ABSENT+=("$f"); fi
done
for f in "${NEW[@]}"; do
  if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/release/$f"; then
    echo "BLOCK: existing invoicing file differs: $f"; exit 3
  fi
  cp "$WORK/release/$f" "$WORK/stage/$f"
done
for f in "${PATCHED[@]}"; do
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing $f"; exit 3; }
  fetch "$FOUNDATION" "$f" "$WORK/base/$f"
  if cmp -s "$ROOT/$f" "$WORK/release/$f"; then cp "$ROOT/$f" "$WORK/stage/$f"
  else
    cp "$ROOT/$f" "$WORK/stage/$f"
    diff -u "$WORK/base/$f" "$WORK/release/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
    patch --batch --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: incompatible live source $f"; exit 3; }
  fi
done
for f in "${FILES[@]}"; do if [[ "$f" == *.php ]]; then "$PHP" -l "$WORK/stage/$f"; fi; done
fetch "$RELEASE" tests/bh_invoicing_test.php "$WORK/stage/tests/bh_invoicing_test.php"
"$PHP" "$WORK/stage/tests/bh_invoicing_test.php"
if command -v node >/dev/null; then node --check "$WORK/stage/assets/js/bh-invoicing.js"; else echo 'NOTICE: Node.js unavailable; JavaScript syntax must be verified by CI.'; fi
fetch "$RELEASE" scripts/bh_invoicing_pilot_control.php "$WORK/pilot-control.php"
"$PHP" -l "$WORK/pilot-control.php"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no portal files or database records changed.'; exit 0; fi
if [[ "$MODE" == --enable-pilot || "$MODE" == --disable-pilot ]]; then
  for f in "${FILES[@]}"; do [[ -f "$ROOT/$f" ]] && cmp -s "$ROOT/$f" "$WORK/stage/$f" || { echo "BLOCK: deploy pinned release first: $f"; exit 3; }; done
  if [[ "$MODE" == --disable-pilot ]]; then "$PHP" "$WORK/pilot-control.php" "$ROOT" --disable
  else "$PHP" "$WORK/pilot-control.php" "$ROOT"; fi
  exit
fi
# A dark release must not silently activate or modify a previously active pilot.
"$PHP" -r '
require $argv[1]."/app/bootstrap.php";require $argv[1]."/app/business_hub.php";
$cfg=app_config()["business_hub_invoicing"]??[];
if(($cfg["pilot_enabled"]??false)===true || file_exists(iw_bh_storage(false)."/invoice-pilot.json")){
 fwrite(STDERR,"BLOCK: disable existing private pilot before applying this release.\n");exit(3);
}' "$ROOT"
for tool in mysqldump gzip openssl sha256sum; do command -v "$tool" >/dev/null || { echo "BLOCK: missing backup tool $tool"; exit 3; }; done
BACKUP="$(mktemp -d "$OPS/invoicing-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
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
# Create only additive invoicing tables using staged source. No existing records changed.
"$PHP" -r '
try {
 define("IWORKS_SCHEMA_MIGRATION",true);require $argv[1]."/app/bootstrap.php";require $argv[1]."/app/business_hub.php";require $argv[2];
 bh_inv_schema();if(!bh_inv_ready())throw new RuntimeException("schema");
 foreach(["bh_inv_workspaces","bh_inv_customers","bh_inv_items","bh_inv_drafts","bh_inv_issued"] as $t){
   $r=db_one("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table",["table"=>$t]);
   if(strtolower((string)($r["ENGINE"]??""))!=="innodb")throw new RuntimeException("engine");
 }
 echo "PASS: additive invoicing schema and transactional tables\n";
} catch(Throwable $e){$detail=get_class($e);if($e instanceof PDOException&&preg_match("/^[A-Z0-9]{5}$/D",(string)$e->getCode()))$detail.=" SQLSTATE ".$e->getCode();fwrite(STDERR,"BLOCK: invoice schema ".$detail."\n");exit(3);}
' "$ROOT" "$WORK/stage/app/bh_invoicing.php"
STARTED=1
for f in "${FILES[@]}"; do
  tmp="$(mktemp "$(dirname "$ROOT/$f")/.iw-inv.XXXXXXXX")"
  cat "$WORK/stage/$f" > "$tmp"
  if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$tmp"; else chmod 0644 "$tmp"; fi
  mv -f "$tmp" "$ROOT/$f"
  cmp -s "$ROOT/$f" "$WORK/stage/$f"
  echo "Installed: $f"
done
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/index.php?page=login')"
case "$status" in 200|301|302|303|307|308) echo "PASS login HTTP $status";; *) echo "BLOCK login HTTP $status"; exit 3;; esac
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/business-invoicing.php')"
case "$status" in 302|303|401|403) echo "PASS unauthenticated invoicing HTTP $status";; *) echo "BLOCK unauthenticated invoicing HTTP $status"; exit 3;; esac
STARTED=0
echo "SUCCESS: invoicing code installed with pilot OFF. Backup: $BACKUP"
echo 'No subscriptions or online payments activated. Pilot activation requires an explicit test customer and verification of automated tests.'
