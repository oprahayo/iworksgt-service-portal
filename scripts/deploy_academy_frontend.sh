#!/usr/bin/env bash
# Course-only publication; never overwrites portal PHP, CSS, JS, or payment configuration.
set -Eeuo pipefail
umask 077
SHA="${1:-}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ ]] || { echo 'BLOCK immutable release SHA required'; exit 3; }
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PUBLIC="$(readlink -f "$HOME/public_html")"
ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
[[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" ]] || { echo 'BLOCK unexpected portal root'; exit 3; }
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" 2>/dev/null || { echo 'BLOCK another Academy release running'; exit 3; }
WORK=""
finish(){ local rc=$?; [[ -z "$WORK" ]] || rm -rf -- "$WORK"; rmdir "$LOCK" || true; return "$rc"; }
trap finish EXIT
WORK="$(mktemp -d "$OPS/.academy-course-stage.XXXXXXXX")"
PHP=php
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$candidate" ]] && "$candidate" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$candidate"; break; fi
done
echo "Using PHP CLI: $PHP"
echo '=== Frontend course-only release: no portal source files will be replaced ==='
# Validate the immutable course payload and database schema before backup.
for f in seed_academy_frontend.php cpanel_finalize_db.php; do
 mkdir -p "$WORK/target/scripts"
 curl -fsSL --retry 2 "$REPO/$SHA/scripts/$f" -o "$WORK/target/scripts/$f"
 "$PHP" -l "$WORK/target/scripts/$f"
done
"$PHP" "$WORK/target/scripts/seed_academy_frontend.php" --check
"$PHP" -r 'require $argv[1];db_one("SELECT id,duration_minutes FROM academy_assessments LIMIT 1");db_one("SELECT course_id FROM academy_learning_courses LIMIT 1");db_one("SELECT id,body FROM academy_lessons LIMIT 1");db_one("SELECT id,course_id FROM academy_modules LIMIT 1");echo "PASS existing Academy schema\n";' "$ROOT/app/bootstrap.php"
BACKUP="$(mktemp -d "$OPS/frontend-course-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
for tool in mysqldump gzip openssl sha256sum; do command -v "$tool" >/dev/null; done
"$PHP" "$WORK/target/scripts/cpanel_finalize_db.php" client-options "$ROOT" "$WORK/mysql.cnf" "$WORK/db-name"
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
echo "PASS encrypted database backup: $BACKUP"

"$PHP" "$WORK/target/scripts/seed_academy_frontend.php" "$ROOT" --backup-confirmed
echo 'PASS Frontend course-only release complete. No portal source, payment or student records replaced.'
