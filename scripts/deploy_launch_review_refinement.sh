#!/usr/bin/env bash
# Scoped, source-only release; no customer record or schema mutations.
set -Eeuo pipefail
umask 077
SHA="${1:-}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ ]] || { echo 'BLOCK immutable SHA required'; exit 3; }
BASE=b86ed8f816d0518bcc7606af0f2d09f811d82310
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PUBLIC="$(readlink -f "$HOME/public_html")"
ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
[[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/index.php" ]]
# The established apex controller delegates to the portal code.
if ! grep -Fq 'portal.iworksgt.com/index.php' "$PUBLIC/index.php"; then
 echo 'BLOCK apex controller does not match established delegated setup; no files changed'; exit 3
fi
for cmd in curl diff patch tar mktemp cmp; do command -v "$cmd" >/dev/null; done
OPS="$HOME/iworks-release-operations"; mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.academy-release-lock"; mkdir "$LOCK" || { echo 'BLOCK another release running'; exit 3; }
WORK=""; BACKUP=""; STARTED=0
finish(){
 local rc=$?
 if [[ "$STARTED" == 1 ]]; then
  echo 'Restoring original Service delivery workspace source.'
  [[ ! -s "$WORK/existing" ]] || tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "WARNING restore manually: $BACKUP"
  while IFS= read -r f; do rm -f "$ROOT/$f"; done < "$WORK/added"
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$LOCK" || true
 return "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/service-delivery-stage-XXXXXXXX")"
BACKUP="$(mktemp -d "$OPS/service-delivery-backup-XXXXXXXX")"
PHP=php
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$candidate" ]] && "$candidate" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$candidate"; break; fi
done
echo '=== iWorks Business Launch and delivery review ==='
curl -fsSL --retry 2 "https://api.github.com/repos/oprahayo/iworksgt-service-portal/actions/runs?head_sha=$SHA&per_page=30" -o "$WORK/ci.json"
"$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);foreach($j["workflow_runs"]??[] as $r){if(($r["name"]??"")==="CI"&&($r["head_sha"]??"")===$argv[2]&&($r["conclusion"]??"")==="success")exit(0);}fwrite(STDERR,"BLOCK pinned CI has not passed\n");exit(3);' "$WORK/ci.json" "$SHA"
echo 'PASS pinned CI'
"$PHP" -r 'require $argv[1];db_one("SELECT id,client_id,kind,status,job_id,data_json,docs_json FROM cac_filing_applications LIMIT 1");db_one("SELECT id,job_id,mime_type FROM job_files LIMIT 1");db_one("SELECT id,target_url FROM notifications LIMIT 1");db_one("SELECT scope,subject_hash,window_started_at,attempts FROM auth_attempt_limits LIMIT 1");$column=db_one("SELECT CHARACTER_MAXIMUM_LENGTH AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=0x6a6f6273 AND COLUMN_NAME=0x6a6f625f636f6465");if((int)($column["n"]??0)<28)throw new RuntimeException("Job code storage too short");echo "PASS existing CAC, file, tracking and notification schema\n";echo "Email notification setting: ".(email_notifications_enabled()?"enabled":"disabled")."\n";' "$ROOT/app/bootstrap.php"
: > "$WORK/changes"; : > "$WORK/existing"; : > "$WORK/added"
for f in app/business_launch.php views/public-business-launch.php views/public-home-clean.php views/partials/public-header.php app/public_seo.php index.php app/job_reviews.php app/domain.php views/job.php views/partials/service-progress.php views/partials/cac-progress.php; do
 [[ ! -L "$ROOT/$f" && -d "$(dirname "$ROOT/$f")" ]]
 mkdir -p "$WORK/target/$(dirname "$f")" "$WORK/stage/$(dirname "$f")"
 curl -fsSL --retry 2 "$REPO/$SHA/$f" -o "$WORK/target/$f"
 if [[ -f "$ROOT/$f" ]] && cmp -s "$ROOT/$f" "$WORK/target/$f"; then continue; fi
 case "$f" in
  *)
   [[ -f "$ROOT/$f" ]]
   curl -fsSL --retry 2 "$REPO/$BASE/$f" -o "$WORK/base"
   if cmp -s "$ROOT/$f" "$WORK/base"; then cp "$WORK/target/$f" "$WORK/stage/$f"
   else
    # Preserve unrelated live edits: apply only exact-context changes to a private staged copy.
    cp "$ROOT/$f" "$WORK/stage/$f"
    code=0; diff -u --label "$f" --label "$f" "$WORK/base" "$WORK/target/$f" > "$WORK/change.diff" || code=$?
    [[ "$code" == 1 ]] || { echo "BLOCK invalid source diff $f"; exit 3; }
    patch --batch --forward --fuzz=0 "$WORK/stage/$f" "$WORK/change.diff" > "$WORK/patch.log" || { echo "BLOCK overlapping source changes $f; no files changed"; exit 3; }
    echo "PASS exact-context source merge: $f"
   fi
   echo "$f" >> "$WORK/existing";;
 esac
 case "$f" in *.php) "$PHP" -l "$WORK/stage/$f";; esac
 echo "$f" >> "$WORK/changes"
done
# Never run a full-site release or restore old Academy/payment files.
if [[ -s "$WORK/existing" ]]; then tar -czf "$BACKUP/source.tgz" -C "$ROOT" -T "$WORK/existing"; tar -tzf "$BACKUP/source.tgz" >/dev/null; fi
cp "$WORK/added" "$BACKUP/added.txt"; cp "$WORK/changes" "$BACKUP/changed.txt"
STARTED=1
while IFS= read -r f; do
 stage="$(mktemp "$(dirname "$ROOT/$f")/.service-delivery-XXXXXXXX")"
 cat "$WORK/stage/$f" > "$stage"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$stage"; else chmod 0644 "$stage"; fi
 mv -f "$stage" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
done < "$WORK/changes"

for page in blog services media cac_filing job notifications intake_submission; do
 status="$(curl -sS --max-time 30 -o "$WORK/response" -w '%{http_code}' "https://portal.iworksgt.com/index.php?page=$page&id=1")"
 case "$status" in 301|302|303|307|308|401|403) ;; *) echo "BLOCK unauthenticated route $page returned $status"; exit 3;; esac
done
status="$(curl -sS -L --max-time 35 -o "$WORK/home.html" -w '%{http_code}' 'https://iworksgt.com/')"
[[ "$status" == 200 ]] || { echo "BLOCK public website HTTP $status"; exit 3; }
grep -Fq 'iWorks Business Launch' "$WORK/home.html" || { echo 'BLOCK homepage product link missing'; exit 3; }
status="$(curl -sS -L --max-time 35 -o "$WORK/launch.html" -w '%{http_code}' 'https://iworksgt.com/services/business-launch')"
[[ "$status" == 200 ]] && grep -Fq 'business_launch_request' "$WORK/launch.html" && grep -Fq 'Global Business Launch' "$WORK/launch.html" || { echo 'BLOCK Business Launch product did not render'; exit 3; }
status="$(curl -sS -L --max-time 35 -o "$WORK/sitemap.xml" -w '%{http_code}' 'https://iworksgt.com/sitemap.xml')"
[[ "$status" == 200 ]] && grep -Fq '/services/business-launch' "$WORK/sitemap.xml" || { echo 'BLOCK Business Launch sitemap entry missing'; exit 3; }
STARTED=0
echo "PASS Business Launch pricing, calculator, SEO and delivery reviews installed. Private backup: $BACKUP"
echo 'Historical records preserved; existing invoices unchanged.'
