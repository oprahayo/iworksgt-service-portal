#!/usr/bin/env bash
# Enhance the existing deployed delivery-review workflow, leaving domain and login intact.
set -Eeuo pipefail
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=deec8e6e61eb053ee3e32ea274ee780a9681b1c7
RELEASE=9ff87ed8eb760dd11f5acb318d5c0391dc762e48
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
FILES=(app/job_reviews.php views/job.php views/client-job.php)
NEW=__no_new_files__
download() {
  local commit="$1" file="$2" dest="$3"
  mkdir -p "$(dirname "$dest")"
  curl -fsSL --retry 2 --connect-timeout 15 --max-time 90 "$REPO/$commit/$file" -o "$dest"
  [[ -s "$dest" ]]
}
echo "Preparing review release $RELEASE"
for f in "${FILES[@]}"; do
  download "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")"
  if [[ "$f" != "$NEW" ]]; then
    download "$BASE" "$f" "$WORK/base/$f"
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
# These are the already-deployed service-delivery hooks; do not overwrite them.
grep -Fq 'iw_job_review_request($jobId,$actorId)' "$PORTAL/app/domain.php" || { echo 'BLOCK automatic closure review hook missing'; exit 3; }
grep -Fq 'iw_job_review_request($jobId,$changedBy)' "$PORTAL/app/domain.php" || { echo 'BLOCK service delivery review hook missing'; exit 3; }
grep -Fq "request_order_review" "$PORTAL/index.php" || { echo 'BLOCK existing review action missing'; exit 3; }
grep -Fq 'iw_job_review_request($jobId,(int)$user' "$PORTAL/index.php" || { echo 'BLOCK review request action incompatible'; exit 3; }
grep -Fq "iw_job_resume" "$PORTAL/app/order_intent.php" || { echo 'BLOCK secure login resume missing'; exit 3; }
grep -Fq 'function iw_job_review_request_state(' "$WORK/stage/app/job_reviews.php"
grep -Fq 'Copy review link' "$WORK/stage/views/job.php"
download "$RELEASE" tests/job_review_workflow_test.php "$WORK/stage/tests/job_review_workflow_test.php"
"$PHP_BIN" "$WORK/stage/tests/job_review_workflow_test.php"
# The new feature needs transactional existing tables; do not create or alter any.
"$PHP_BIN" -r '
try {
  $cfg = require $argv[1];
  $d = $cfg["db"];
  $pdo = new PDO(sprintf("mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4", $d["host"], $d["port"] ?? 3306, $d["name"]), $d["user"], $d["pass"], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
  foreach (["jobs","job_reviews","job_comments","notifications","notification_email_outbox"] as $table) {
    $q = $pdo->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $q->execute([$table]);
    if (strtolower((string)$q->fetchColumn()) !== "innodb") throw new RuntimeException("table");
  }
  $pdo->query("SELECT id,job_id,user_id,comment_type,comment,created_at FROM job_comments LIMIT 0");
  $pdo->query("SELECT id,user_id,title,target_url,created_at FROM notifications LIMIT 0");
  echo "PASS transactional review prerequisites\n";
} catch (Throwable $e) { fwrite(STDERR,"BLOCK review database prerequisites not met. No changes made.\n"); exit(3); }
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
echo "SUCCESS: customer review requests deployed. File backup: $BACKUP"
echo 'No database migrations, credentials, uploads, delivery proof, domain.php, index.php or mobile navigation were modified.'
echo 'Next: sign in as admin and verify the customer feedback panel on a closed job.'
