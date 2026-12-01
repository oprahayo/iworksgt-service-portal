#!/usr/bin/env bash
# Business Hub Sprint 1 only. No overwrite of unrelated portal updates.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=bea8a53acda253c67d6d4c49fbad72ef0ad8a110
RELEASE=41e4ab5370d40ee58d1e7a7e803ea7c2d90408ab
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
NEW=(app/business_hub.php business-hub.php views/business-hub.php)
PATCHED=(app/file_access.php views/client-dashboard.php views/partials/client-header.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
  local rc=$?
  trap - EXIT
  if (( rc != 0 && STARTED == 1 )); then
    echo 'ROLLBACK: restoring portal files; any additive Business Hub tables are retained.'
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
  [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$ROOT/$(dirname "$f")" ]] || {
    # Root-level business-hub.php has dirname ".".
    [[ "$f" == business-hub.php && ! -L "$ROOT/$f" ]] || { echo "BLOCK: unsafe file path $f"; exit 3; }
  }
  fetch "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
  if [[ -f "$ROOT/$f" ]]; then
    PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"
  elif [[ -e "$ROOT/$f" ]]; then echo "BLOCK: unexpected file type $f"; exit 3
  else ABSENT+=("$f"); fi
done
for f in "${NEW[@]}"; do
  if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/release/$f"; then
    echo "BLOCK: existing Business Hub file differs: $f"; exit 3
  fi
  cp "$WORK/release/$f" "$WORK/stage/$f"
done
for f in "${PATCHED[@]}"; do
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing live file $f"; exit 3; }
  fetch "$BASE" "$f" "$WORK/base/$f"
  if cmp -s "$ROOT/$f" "$WORK/release/$f"; then cp "$ROOT/$f" "$WORK/stage/$f"
  else
    cp "$ROOT/$f" "$WORK/stage/$f"
    diff -u "$WORK/base/$f" "$WORK/release/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
    # Already applied patches, partial matches and drift in the edited region
    # fail closed rather than changing unrelated source.
    patch --batch --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || {
      echo "BLOCK: incompatible live source $f (no production files changed)"; exit 3;
    }
  fi
done
for f in "${FILES[@]}"; do "$PHP" -l "$WORK/stage/$f"; done
grep -Fq 'business_document_id' "$WORK/stage/app/file_access.php"
grep -Fq 'business-hub.php' "$WORK/stage/views/client-dashboard.php"
grep -Fq 'business-hub.php' "$WORK/stage/views/partials/client-header.php"
fetch "$RELEASE" tests/business_hub_status_test.php "$WORK/stage/tests/business_hub_status_test.php"
"$PHP" "$WORK/stage/tests/business_hub_status_test.php"
fetch "$RELEASE" tests/business_hub_storage_test.php "$WORK/stage/tests/business_hub_storage_test.php"
"$PHP" "$WORK/stage/tests/business_hub_storage_test.php"
"$PHP" -r 'require $argv[1]; if(!is_configured()||!function_exists("schema_table_exists")||!function_exists("iworks_schema_mutation_allowed")||!function_exists("require_roles")||!function_exists("require_csrf")) exit(3); db_one("SELECT id FROM users LIMIT 1"); echo "PASS: existing portal dependencies\n";' "$ROOT/app/bootstrap.php"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no portal files or database records changed.'; exit 0; fi
for tool in mysqldump gzip openssl sha256sum; do command -v "$tool" >/dev/null; done
BACKUP="$(mktemp -d "$OPS/business-hub-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -C "$ROOT" -czf "$BACKUP/portal.tar.gz" "${PRESENT[@]}"
tar -tzf "$BACKUP/portal.tar.gz" >/dev/null
printf '%s\n' "${ABSENT[@]}" > "$BACKUP/added-files.txt"
printf '%s\n' "$RELEASE" > "$BACKUP/release.txt"
fetch "$RELEASE" scripts/cpanel_finalize_db.php "$WORK/cpanel_finalize_db.php"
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
  "$PHP" -l "$ROOT/$f" >/dev/null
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
    echo "PASS: additive schema\n";
} catch(Throwable $e) {
    $allowed=["Private storage unavailable.","Private storage needs configuration.","Invalid private storage configuration.","Private storage must be outside the website.","Private storage permissions unavailable.","Controlled migration required.","Business Hub tables not ready."];
    $detail=in_array($e->getMessage(),$allowed,true)?$e->getMessage():get_class($e);
    if($e instanceof PDOException && preg_match("/^[A-Z0-9]{5}$/D",(string)$e->getCode())) $detail.=" SQLSTATE ".$e->getCode();
    fwrite(STDERR,"BLOCK: Business Hub ".$phase." — ".$detail."\n");
    exit(3);
}' "$ROOT"
install_file app/file_access.php
install_file views/business-hub.php
install_file business-hub.php
install_file views/client-dashboard.php
install_file views/partials/client-header.php
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/index.php?page=login')"
case "$status" in 200|301|302|303|307|308) echo "PASS login HTTP $status";; *) echo "BLOCK login HTTP $status"; exit 3;; esac
status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' 'https://portal.iworksgt.com/business-hub.php')"
case "$status" in 302|303|401|403) echo "PASS unauthenticated Business Hub HTTP $status";; *) echo "BLOCK unauthenticated Business Hub HTTP $status"; exit 3;; esac
STARTED=0
echo "SUCCESS: Business Hub Sprint 1 deployed. Backup: $BACKUP"
echo 'No existing company, payment, invoice, or student records changed. Verify logged-in customer onboarding and document previews before proceeding.'
