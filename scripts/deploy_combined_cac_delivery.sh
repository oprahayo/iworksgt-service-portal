#!/usr/bin/env bash
# Scoped combined registration delivery and customer review moderation.
set -Eeuo pipefail
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=c8dea90e19f4dab6e9a0922cd33743bbce94177f
LEGACY_REVIEW_BASE=deec8e6e61eb053ee3e32ea274ee780a9681b1c7
MERGE_HELPER=58614e3fbba122502acd2a86fb2943cba6838d5f
REVIEW_REFS=("$BASE" 8a4ad8c78e718704fb1a5366f271c7caa5a14ed1 cb0c103dea6cea8f6a88824a79067713dd1e2831 9ff87ed8eb760dd11f5acb318d5c0391dc762e48 "$LEGACY_REVIEW_BASE" 8ca5743af403fa5c25503aa19349d99027ae1160 7e4b3e00d08ce5d12b224108bfbeee06cd431333)
PREVIOUS_COMBINED=cb0c103dea6cea8f6a88824a79067713dd1e2831
THREE_CHOICE_BASE=8a4ad8c78e718704fb1a5366f271c7caa5a14ed1
CAC_LIVE_BASE=dc835f5e0db8b3bc0cd996a78155e9b0e82414e6
RELEASE=dd11e32d8c61737531b7b46e88cb7f359b4be52f
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PHP_BIN="${IWORKS_PHP_BIN:-php}"
if [[ -z "${IWORKS_PHP_BIN:-}" ]]; then
  for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
    if [[ -x "$candidate" ]] && "$candidate" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP_BIN="$candidate"; break; fi
  done
fi
for tool in curl git tar cmp readlink mktemp diff patch "$PHP_BIN"; do command -v "$tool" >/dev/null || { echo "Missing command: $tool"; exit 2; }; done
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
# Select baselines independently: a previous scoped installation may have
# upgraded only some review functions or views, while retaining local edits.
download "$MERGE_HELPER" scripts/merge_delivery_review_functions.php "$WORK/merge.php"
# Region helper is shipped in this installer; use its pinned source revision below.
"$PHP_BIN" -l "$WORK/merge.php" >/dev/null
cat > "$WORK/merge-view.php" <<'IW_VIEW_HELPER'
<?php
declare(strict_types=1);
/** Replace the recognized review region only, never the surrounding job workspace. */
function iw_release_job_review_region(string $source): array {
    $staff='<?php if(iw_job_review_can_request($user,$job)):';
    $client='<?php if ($isClientOwner && $jobStatus === \'closed\'): ?>';
    $clientDelivered='<?php if ($isClientOwner && in_array($jobStatus,[\'delivered\',\'closed\'],true) && $jobPaymentStatus===\'paid\'): ?>';
    $end='<div class="row g-3 mb-3 iw-job-metrics"';
    $starts=[];
    foreach([$staff,$client,$clientDelivered] as $marker){
        $n=substr_count($source,$marker);
        if($n>1)throw new RuntimeException('Ambiguous review region.');
        if($n===1)$starts[]=strpos($source,$marker);
    }
    if(!$starts||substr_count($source,$end)!==1)throw new RuntimeException('Review region boundaries not recognized.');
    $a=min($starts);$b=strpos($source,$end);
    if($b<=$a)throw new RuntimeException('Invalid review boundaries.');
    $region=substr($source,$a,$b-$a);
    if(substr_count($region,'name="form_action" value="submit_order_review"')!==1)throw new RuntimeException('Review form not uniquely identified.');
    return [substr($source,0,$a),$region,substr($source,$b)];
}
function iw_release_review_region_normalize(string $region):string {
    return preg_replace('/[ \t]+$/m','',str_replace("\r\n","\n",$region));
}
function iw_release_merge_job_review_region(string $live,string $target,array $historical):string {
    [$prefix,$region,$suffix]=iw_release_job_review_region($live);
    [$targetPrefix,$targetRegion,$targetSuffix]=iw_release_job_review_region($target);
    if(!$historical)throw new RuntimeException('Missing canonical source.');
    [$canonicalPrefix,,$canonicalSuffix]=iw_release_job_review_region($historical[0]);
    if($canonicalPrefix!==$targetPrefix||$canonicalSuffix!==$targetSuffix)throw new RuntimeException('Release contains changes outside review region.');
    if($region===$targetRegion)return $live;
    $recognized=false;
    foreach($historical as $source){
        try{[,$old,]=iw_release_job_review_region($source);}catch(RuntimeException $e){continue;}
        if(iw_release_review_region_normalize($old)===iw_release_review_region_normalize($region)){$recognized=true;break;}
    }
    if(!$recognized)throw new RuntimeException('Unknown local review markup; source reconciliation required.');
    return $prefix.$targetRegion.$suffix;
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        if($argc<5)throw new RuntimeException('Missing inputs.');
        $read=static function(string $p):string{$s=file_get_contents($p);if($s===false||$s==='')throw new RuntimeException('Missing source.');return $s;};
        $merged=iw_release_merge_job_review_region($read($argv[1]),$read($argv[2]),array_map($read,array_slice($argv,4)));
        if(file_put_contents($argv[3],$merged)===false)throw new RuntimeException('Could not write staged view.');
        echo "PASS exact recognized review section; all surrounding job markup preserved.\n";
    }catch(Throwable $e){fwrite(STDERR,"BLOCK: ".$e->getMessage()."\n");exit(3);}
}
IW_VIEW_HELPER
"$PHP_BIN" -l "$WORK/merge-view.php" >/dev/null
BLOCKED=()
merge_exact_context() {
  local f="$1" baseline="$2" target="$3" staged="$4"
  if git merge-file -p "$PORTAL/$f" "$baseline" "$target" > "$staged"; then return 0; fi
  local code=0
  diff -u --label "$f" --label "$f" "$baseline" "$target" > "$WORK/change.diff" || code=$?
  [[ "$code" == 1 ]] || return 1
  cp -p "$PORTAL/$f" "$staged"
  patch --batch --forward --fuzz=0 --reject-file=- "$staged" "$WORK/change.diff" > "$WORK/patch.log" 2>&1
}
for f in "${FILES[@]}"; do
  download "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")"
  [[ -f "$PORTAL/$f" && ! -L "$PORTAL/$f" ]] || { echo "BLOCK missing or linked file: $f"; exit 3; }
  cp -p "$PORTAL/$f" "$WORK/base-live-$(echo "$f" | tr / _)"
  if cmp -s "$PORTAL/$f" "$WORK/release/$f"; then
    cp "$WORK/release/$f" "$WORK/stage/$f"
  elif [[ "$f" == app/job_reviews.php ]]; then
    known=()
    for ref in "${REVIEW_REFS[@]}"; do
      download "$ref" "$f" "$WORK/known/$ref/$f"
      known+=("$WORK/known/$ref/$f")
    done
    "$PHP_BIN" "$WORK/merge.php" "$PORTAL/$f" "$WORK/release/$f" "$WORK/stage/$f" "${known[@]}" || {
      echo "BLOCK review compatibility requires manual reconciliation. Live source blob: $(git hash-object "$PORTAL/$f"). Nothing installed."; BLOCKED+=("$f"); continue;
    }
  else
    file_base="$BASE"
    # Identify the legacy view by its existing review markup, independently
    # of whether the review library itself was partially upgraded.
    if [[ "$f" == views/job.php ]] && grep -Fq '$reviewInvites=' "$PORTAL/$f" && ! grep -Fq 'id="iwStaffReview"' "$PORTAL/$f"; then
      file_base="$LEGACY_REVIEW_BASE"
    elif [[ "$f" == views/client-job.php ]] && grep -Fq "if (\$state === 'closed'):" "$PORTAL/$f" && ! grep -Fq "in_array(\$state,['delivered','closed'],true) && \$payment==='paid'" "$PORTAL/$f"; then
      file_base="$LEGACY_REVIEW_BASE"
    fi
    # The reported CAC conflict was positively identified by Git blob
    # 1e35b4d2dcbd4fa67cd8a873915080afde386eb1 at CAC_LIVE_BASE.
    # Choose exact historical matches before attempting any textual merge.
    candidates=("$file_base" "$THREE_CHOICE_BASE" "$PREVIOUS_COMBINED" "$BASE" "$LEGACY_REVIEW_BASE")
    case "$f" in
      views/partials/cac-progress.php|app/cac_progress.php|app/domain.php|index.php|views/job.php|views/client-job.php)
        candidates+=("$CAC_LIVE_BASE" e32000e4ba6cbaa7fab2bfca85d7be29af83173e 7e4b3e00d08ce5d12b224108bfbeee06cd431333);;
    esac
    for candidate in "${candidates[@]}"; do
      download "$candidate" "$f" "$WORK/known/$candidate/$f"
      if cmp -s "$PORTAL/$f" "$WORK/known/$candidate/$f"; then
        file_base="$candidate"
        echo "Matched exact installed revision: $f ($candidate)"
        break
      fi
    done
    download "$file_base" "$f" "$WORK/base/$f"
    if cmp -s "$PORTAL/$f" "$WORK/base/$f"; then
      cp "$WORK/release/$f" "$WORK/stage/$f"
    elif merge_exact_context "$f" "$WORK/base/$f" "$WORK/release/$f" "$WORK/stage/$f"; then
      echo "Preserved nonconflicting local changes: $f"
    elif [[ "$f" == views/job.php ]]; then
      known=()
      for ref in "$BASE" "$THREE_CHOICE_BASE" "$PREVIOUS_COMBINED" "$LEGACY_REVIEW_BASE" "$CAC_LIVE_BASE" e32000e4ba6cbaa7fab2bfca85d7be29af83173e 7e4b3e00d08ce5d12b224108bfbeee06cd431333; do
        download "$ref" "$f" "$WORK/known/$ref/$f"
        known+=("$WORK/known/$ref/$f")
      done
      if ! "$PHP_BIN" "$WORK/merge-view.php" "$PORTAL/$f" "$WORK/release/$f" "$WORK/stage/$f" "${known[@]}"; then
        echo "BLOCK conflicting local changes: $f. Live source blob: $(git hash-object "$PORTAL/$f"). Nothing installed."
        BLOCKED+=("$f"); continue
      fi
    else
      echo "BLOCK conflicting local changes: $f. Live source blob: $(git hash-object "$PORTAL/$f"). Nothing installed."
      BLOCKED+=("$f"); continue
    fi
  fi
  PRESENT+=("$f")
  if ! "$PHP_BIN" -l "$WORK/stage/$f" >/dev/null; then BLOCKED+=("$f"); continue; fi
  echo "PASS staged: $f"
done
if ((${#BLOCKED[@]})); then
  echo "BLOCK all incompatible files: ${BLOCKED[*]}. Nothing installed."
  echo "Current source fingerprints (no customer data or credentials):"
  for f in "${FILES[@]}"; do printf "%s " "$f"; git hash-object "$PORTAL/$f"; done
  exit 3
fi
grep -Fq "require_once __DIR__ . '/job_reviews.php'" "$PORTAL/app/bootstrap.php" || { echo 'BLOCK missing review bootstrap integration'; exit 3; }
# Verify merged source still has delivery proof, payment and authorization checks.
grep -Fq 'function iw_cac_delivery_minimum(' "$WORK/stage/app/cac_progress.php"
grep -Fq 'function iw_job_review_moderate(' "$WORK/stage/app/job_reviews.php"
grep -Fq 'Deliver documents &amp; close job' "$WORK/stage/views/partials/cac-progress.php"
grep -Fq 'Upload staff delivery proof in Documents' "$WORK/stage/app/domain.php"
grep -Fq 'moderate_order_review' "$WORK/stage/index.php"
grep -Fq 'request_order_review' "$WORK/stage/index.php"
grep -Fq 'iw_job_review_request($jobId,$changedBy)' "$WORK/stage/app/domain.php"
grep -Fq 'iw_job_delivery_notification($job)' "$WORK/stage/app/domain.php"
grep -Fq 'Copy review link' "$WORK/stage/views/job.php"
grep -Fq 'Deliver documents &amp; close job' "$WORK/stage/views/partials/cac-progress.php"
grep -Fq 'iw_job_resume' "$PORTAL/app/order_intent.php"
grep -Fq 'function iw_job_review_quick_feedback(' "$WORK/stage/app/job_reviews.php"
grep -Fq 'iw_job_review_quick_feedback(' "$WORK/stage/index.php"
grep -Fq 'feedback_reasons[]' "$WORK/stage/views/job.php"
grep -Fq 'feedback_reasons[]' "$WORK/stage/views/client-job.php"
if grep -Fq 'name="publish_consent"' "$WORK/stage/views/job.php" "$WORK/stage/views/client-job.php"; then echo 'BLOCK stale publication checkbox'; exit 3; fi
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
