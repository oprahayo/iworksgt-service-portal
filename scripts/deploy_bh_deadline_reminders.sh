#!/usr/bin/env bash
# Lightweight suite launcher; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=8aa526afc5baa7e298ecf015b9b3405e1242d77a
RELEASE=11d7ad4c70705a9bdaf0d2bfdd3869846d1f4ba0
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
NEW=(app/bh_deadline_reminders.php scripts/run_bh_deadline_reminders.php)
PATCHED=()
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
WORK="$(mktemp -d "$OPS/.bh-reminders.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks confirmed annual-return reminders: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  app/bh_deadline_reminders.php|scripts/run_bh_deadline_reminders.php)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: existing custom file $f"; exit 3; fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  *)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     fetch "$BASE" "$f" "$WORK/base/$f"
     diff -u "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
     if cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
     elif patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then echo "Already updated: $f"
     else patch --force --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: source drift $f; production unchanged. Install preceding mobile refinement first."; exit 3; }; fi
     patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1 || { echo "BLOCK: staged patch verification failed $f"; exit 3; }
   fi;;
 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='reminder schema and read-only preview'
[[ -f "$ROOT/app/bh_compliance.php" && -f "$ROOT/app/bh_verification.php" ]] || { echo 'BLOCK: install verification and compliance releases first'; exit 3; }
"$PHP" -d display_errors=stderr -d log_errors=0 -r '
require $argv[1]."/app/bootstrap.php";
require $argv[1]."/app/business_hub.php";
require $argv[2];
if(!iw_bh_schema_ready()||!function_exists("create_notification"))throw new RuntimeException("Business Hub or notification service missing");
db_one("SELECT id,user_id,title,message,target_url,is_read,created_at FROM notifications LIMIT 1");
$today=(new DateTimeImmutable("today",new DateTimeZone("Africa/Lagos")))->format("Y-m-d");
echo "PASS: read-only reminder preview ".json_encode(iw_bh_reminders_run($today,false),JSON_THROW_ON_ERROR)."\n";' "$ROOT" "$WORK/stage/app/bh_deadline_reminders.php"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/bh-reminders-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
if ((${#PRESENT[@]})); then tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"; else tar -czf "$BACKUP/source.tgz" --files-from /dev/null; fi
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.bh-reminders.XXXXXX")"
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
echo "SUCCESS: reminder files installed (no schedule enabled); customer data and pilot access unchanged. Backup: $BACKUP"
