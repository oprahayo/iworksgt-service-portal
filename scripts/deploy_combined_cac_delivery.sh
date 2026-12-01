#!/usr/bin/env bash
# Scoped combined registration delivery and customer review moderation.
set -Eeuo pipefail
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=c8dea90e19f4dab6e9a0922cd33743bbce94177f
LEGACY_REVIEW_BASE=deec8e6e61eb053ee3e32ea274ee780a9681b1c7
RELEASE=cb0c103dea6cea8f6a88824a79067713dd1e2831
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PHP_BIN="${IWORKS_PHP_BIN:-php}"
if [[ -z "${IWORKS_PHP_BIN:-}" ]]; then
  for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
    if [[ -x "$candidate" ]] && "$candidate" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP_BIN="$candidate"; break; fi
  done
fi
for tool in curl git tar cmp readlink mktemp "$PHP_BIN"; do command -v "$tool" >/dev/null || { echo "Missing command: $tool"; exit 2; }; done
PUBLIC="$(readlink -f "$HOME/public_html")"
PORTAL="$(readlink -f "${2:-$HOME/public_html/portal.iworksgt.com}")"
case "$PORTAL" in "$PUBLIC"/*) ;; *) echo 'Invalid portal path'; exit 2;; esac
[[ -f "$PORTAL/app/config.php" && -f "$PORTAL/index.php" && -f "$PORTAL/app/bootstrap.php" ]] || { echo 'Configured portal not found'; exit 2; }
umask 077
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"
chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"
ACADEMY_LOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" 2>/dev/null || { echo 'Release lock already exists; inspect before retrying.'; exit 3; }
mkdir "$ACADEMY_LOCK" 2>/dev/null || { rmdir "$LOCK"; echo 'Another portal release is running; inspect the lock before retrying.'; exit 3; }
WORK=""
BACKUP=""
STARTED=0
PRESENT=()
ADDED=()
cleanup() {
  local code=$?
  trap - EXIT
  if [[ "$STARTED" == 1 ]]; then
    echo 'Release failed; restoring previous files.' >&2
    if [[ -s "$BACKUP/portal.tar.gz" ]]; then tar -C "$PORTAL" -xzf "$BACKUP/portal.tar.gz" || echo "RESTORE FAILED: $BACKUP" >&2; fi
    for f in "${ADDED[@]}"; do rm -f "$PORTAL/$f"; done
  fi
  [[ -z "$WORK" ]] || rm -rf "$WORK"
  rmdir "$ACADEMY_LOCK" "$LOCK" 2>/dev/null || true
  exit "$code"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
WORK="$(mktemp -d "$OPS/.review.XXXXXXXX")"
FILES=(app/cac_progress.php app/job_reviews.php app/domain.php views/partials/cac-progress.php views/job.php views/client-job.php index.php)
NEW=__no_new_files__
download() {
  local commit="$1" file="$2" dest="$3"
  mkdir -p "$(dirname "$dest")"
  curl -fsSL --retry 2 --connect-timeout 15 --max-time 90 "$REPO/$commit/$file" -o "$dest"
  [[ -s "$dest" ]]
}
echo "Preparing combined registration delivery release $RELEASE"
# Existing production may be on the previous delivery-review release.
REVIEW_BASE="$BASE"
if ! grep -Fq "function iw_job_review_request_state(" "$PORTAL/app/job_reviews.php"; then REVIEW_BASE="$LEGACY_REVIEW_BASE"; fi
for f in "${FILES[@]}"; do
  download "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")"
  if [[ "$f" != "$NEW" ]]; then
    file_base="$BASE"
    case "$f" in app/job_reviews.php|views/job.php|views/client-job.php) file_base="$REVIEW_BASE";; esac
    download "$file_base" "$f" "$WORK/base/$f"
    [[ -f "$PORTAL/$f" && ! -L "$PORTAL/$f" ]] || { echo "BLOCK missing or linked file: $f"; exit 3; }
    cp -p "$PORTAL/$f" "$WORK/base-live-$(echo "$f" | tr / _)"
    if cmp -s "$PORTAL/$f" "$WORK/release/$f"; then
      cp "$WORK/release/$f" "$WORK/stage/$f"
    elif cmp -s "$PORTAL/$f" "$WORK/base/$f"; then
      cp "$WORK/release/$f" "$WORK/stage/$f"
    else
      if ! git merge-file -p "$PORTAL/$f" "$WORK/base/$f" "$WORK/release/$f" > "$WORK/stage/$f"; then
        echo "BLOCK conflicting local changes: $f. Nothing installed."
        exit 3
      fi
      echo "Preserved nonconflicting local changes: $f"
    fi
    PRESENT+=("$f")
  else
    if [[ -e "$PORTAL/$f" || -L "$PORTAL/$f" ]]; then
      [[ ! -L "$PORTAL/$f" ]] && cmp -s "$PORTAL/$f" "$WORK/release/$f" || { echo "BLOCK existing custom file: $f"; exit 3; }
      PRESENT+=("$f")
      cp -p "$PORTAL/$f" "$WORK/base-live-$(echo "$f" | tr / _)"
    else
      ADDED+=("$f")
    fi
    cp "$WORK/release/$f" "$WORK/stage/$f"
  fi
  "$PHP_BIN" -l "$WORK/stage/$f" >/dev/null
done
grep -Fq "require_once __DIR__ . '/job_reviews.php'" "$PORTAL/app/bootstrap.php" || { echo 'BLOCK missing review bootstrap integration'; exit 3; }
# Verify merged source still has delivery proof, payment and authorization checks.
grep -Fq 'function iw_cac_delivery_minimum(' "$WORK/stage/app/cac_progress.php"
grep -Fq 'function iw_job_review_moderate(' "$WORK/stage/app/job_reviews.php"
grep -Fq 'Deliver documents &amp; close job' "$WORK/stage/views/partials/cac-progress.php"
grep -Fq 'Upload staff delivery proof in Documents' "$WORK/stage/app/domain.php"
grep -Fq 'moderate_order_review' "$WORK/stage/index.php"
grep -Fq 'iw_job_resume' "$PORTAL/app/order_intent.php"
download "$RELEASE" tests/job_review_workflow_test.php "$WORK/stage/tests/job_review_workflow_test.php"
"$PHP_BIN" "$WORK/stage/tests/job_review_workflow_test.php"
# The new feature needs transactional existing tables; do not create or alter any.
"$PHP_BIN" -r '
try {
  $cfg = require $argv[1];
  $d = $cfg["db"];
  $pdo = new PDO(sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4", $d["host"], $d["port"] ?? 3306, $d["name"]), $d["user"], $d["pass"], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  foreach (["jobs","job_files","cac_filing_applications","job_reviews","job_comments","notifications","notification_email_outbox"] as $table) {
    $q = $pdo->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $q->execute([$table]);
    if (strtolower((string)$q->fetchColumn()) !== "innodb") throw new RuntimeException("table");
  }
  $pdo->query("SELECT id,job_id,user_id,comment_type,comment,created_at FROM job_comments LIMIT 0");
  $pdo->query("SELECT id,user_id,title,target_url,created_at FROM notifications LIMIT 0");
  $pdo->query("SELECT id,kind,data_json,job_id,client_id FROM cac_filing_applications LIMIT 0");
  $pdo->query("SELECT id,job_id,user_id,file_path,mime_type FROM job_files LIMIT 0");
  echo "PASS transactional registration and review prerequisites\n";
} catch (Throwable $e) { fwrite(STDERR,"BLOCK registration or review database prerequisites not met. No changes made.\n"); exit(3); }
' "$PORTAL/app/config.php"
if [[ "$MODE" == --check ]]; then
  echo 'CHECK PASSED: no files or database records changed.'
  exit 0
fi
# Recheck files after staging, so a concurrent local edit is not overwritten.
for f in "${PRESENT[@]}"; do
  cmp -s "$PORTAL/$f" "$WORK/base-live-$(echo "$f" | tr / _)" || { echo "BLOCK concurrent edit: $f"; exit 3; }
done
for f in "${ADDED[@]}"; do
  [[ ! -e "$PORTAL/$f" && ! -L "$PORTAL/$f" ]] || { echo "BLOCK concurrently added file: $f"; exit 3; }
done
BACKUP="$(mktemp -d "$HOME/iworks-release-operations/review-backup-XXXXXXXX")"
tar -C "$PORTAL" -czf "$BACKUP/portal.tar.gz" "${PRESENT[@]}"
tar -tzf "$BACKUP/portal.tar.gz" >/dev/null
printf '%s\n' "${ADDED[@]}" > "$BACKUP/added-files.txt"
printf '%s\n' "$RELEASE" > "$BACKUP/release.txt"
STARTED=1
for f in "${FILES[@]}"; do
  mkdir -p "$PORTAL/$(dirname "$f")"
  target="$PORTAL/$f"
  tmp="$(mktemp "$(dirname "$target")/.iw-review.XXXXXXXX")"
  cat "$WORK/stage/$f" > "$tmp"
  chmod --reference="$target" "$tmp"
  mv -f "$tmp" "$target"
  cmp -s "$target" "$WORK/stage/$f"
  "$PHP_BIN" -l "$target" >/dev/null
  echo "Installed: $f"
done
for page in https://portal.iworksgt.com/ 'https://portal.iworksgt.com/index.php?page=login'; do
  status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "$page")"
  case "$status" in 200|301|302|303|307|308) echo "PASS HTTP $status $page";; *) echo "BLOCK HTTP $status $page"; exit 3;; esac
done
STARTED=0
echo "SUCCESS: combined registration delivery and review moderation deployed. File backup: $BACKUP"
echo 'No database migrations, credentials, historical records, uploads, invoices or mobile navigation were modified.'
echo 'Next: use a test paid company job to select three documents, close and verify notification and moderation.'
