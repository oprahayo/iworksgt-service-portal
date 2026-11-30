#!/usr/bin/env bash
# Scoped, source-only release; no customer record or schema mutations.
set -Eeuo pipefail
umask 077
SHA="${1:-}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ ]] || { echo 'BLOCK immutable SHA required'; exit 3; }
BASE=d05a0956ea9f541b059fd4da425cbd1c4b85e1fd
PILOT=d3f698826fff1b5b668c85874c30a15ac3b196b8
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
WORK=""; BACKUP=""; STARTED=0; CRON_CHANGED=0
finish(){
 local rc=$?
 if [[ "$STARTED" == 1 ]]; then
  echo 'Restoring original Mobile push pilot source.'
  if [[ "$CRON_CHANGED" == 1 ]]; then crontab "$BACKUP/crontab.before" || echo "WARNING cron restore required: $BACKUP/crontab.before"; fi
  [[ ! -s "$WORK/existing" ]] || tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "WARNING restore manually: $BACKUP"
  while IFS= read -r f; do rm -f "$ROOT/$f"; done < "$WORK/added"
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$LOCK" || true
 return "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/mobile-push-stage-XXXXXXXX")"
BACKUP="$(mktemp -d "$OPS/mobile-push-backup-XXXXXXXX")"
PHP=php
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$candidate" ]] && "$candidate" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$candidate"; break; fi
done
echo '=== iWorks Mobile push pilot ==='
curl -fsSL --retry 2 "https://api.github.com/repos/oprahayo/iworksgt-service-portal/actions/runs?head_sha=$SHA&per_page=30" -o "$WORK/ci.json"
"$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);foreach($j["workflow_runs"]??[] as $r){if(($r["name"]??"")==="CI"&&($r["head_sha"]??"")===$argv[2]&&($r["conclusion"]??"")==="success")exit(0);}fwrite(STDERR,"BLOCK pinned CI has not passed\n");exit(3);' "$WORK/ci.json" "$SHA"
echo 'PASS pinned CI'
"$PHP" -r 'require $argv[1];if(setting("mobile_push_customer_enabled","0")==="1"){fwrite(STDERR,"BLOCK customer push is already enabled; do not reinstall pilot\n");exit(3);}' "$ROOT/app/bootstrap.php"
"$PHP" -r 'require $argv[1];db_one("SELECT id,client_id,kind,status,job_id,data_json,docs_json FROM cac_filing_applications LIMIT 1");db_one("SELECT id,job_id,mime_type FROM job_files LIMIT 1");db_one("SELECT id,target_url FROM notifications LIMIT 1");echo "PASS existing CAC, file and notification schema\n";echo "Email notification setting: ".(email_notifications_enabled()?"enabled":"disabled")."\n";' "$ROOT/app/bootstrap.php"
: > "$WORK/changes"; : > "$WORK/existing"; : > "$WORK/added"
for f in app/mobile_push.php push-subscription.php portal-sw.js portal.webmanifest assets/js/mobile-push.js scripts/migrate_mobile_push.php scripts/cron_mobile_push.php scripts/mobile_push_preflight.php app/auth.php app/domain.php views/partials/header.php views/partials/client-header.php views/notifications.php; do
 [[ ! -L "$ROOT/$f" && -d "$(dirname "$ROOT/$f")" ]]
 mkdir -p "$WORK/target/$(dirname "$f")" "$WORK/stage/$(dirname "$f")"
 curl -fsSL --retry 2 "$REPO/$SHA/$f" -o "$WORK/target/$f"
 if [[ -f "$ROOT/$f" ]] && cmp -s "$ROOT/$f" "$WORK/target/$f"; then continue; fi
 case "$f" in
  app/mobile_push.php|push-subscription.php|portal-sw.js|portal.webmanifest|assets/js/mobile-push.js|scripts/migrate_mobile_push.php|scripts/cron_mobile_push.php|scripts/mobile_push_preflight.php)
   if [[ -e "$ROOT/$f" ]]; then
    curl -fsSL --retry 2 "$REPO/$PILOT/$f" -o "$WORK/base"
    cmp -s "$ROOT/$f" "$WORK/base" || { echo "BLOCK existing custom file $f"; exit 3; }
    echo "$f" >> "$WORK/existing"
   else
    echo "$f" >> "$WORK/added"
   fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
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
# Dependencies are isolated from the portal. Never replace existing VAPID keys.
PRIVATE="$HOME/iworks-web-push"
[[ ! -L "$PRIVATE" ]]
mkdir -p "$PRIVATE"; chmod 0700 "$PRIVATE"
COMPOSER="$(command -v composer || true)"
if [[ -z "$COMPOSER" && -f /opt/cpanel/composer/bin/composer ]]; then COMPOSER=/opt/cpanel/composer/bin/composer; fi
[[ -n "$COMPOSER" ]] || { echo 'BLOCK Composer is unavailable; no portal source changed'; exit 3; }
[[ -f "$COMPOSER" ]] || { echo 'BLOCK Composer executable not found'; exit 3; }
"$PHP" "$COMPOSER" --version | grep -i "Composer version"
if [[ ! -f "$PRIVATE/composer.json" ]]; then
 printf '%s\n' '{"require":{"minishlink/web-push":"11.0.0","guzzlehttp/guzzle":"^7.9"},"config":{"allow-plugins":false,"sort-packages":true}}' > "$PRIVATE/composer.json"
fi
"$PHP" "$COMPOSER" --working-dir="$PRIVATE" install --no-dev --no-interaction --prefer-dist --no-scripts --no-plugins
"$PHP" "$COMPOSER" --working-dir="$PRIVATE" audit --no-interaction
"$PHP" "$COMPOSER" --working-dir="$PRIVATE" check-platform-reqs --no-dev
mkdir -p "$WORK/transport-test/tests" "$WORK/transport-test/app"
curl -fsSL --retry 2 "$REPO/$SHA/tests/mobile_push_transport_test.php" -o "$WORK/transport-test/tests/mobile_push_transport_test.php"
curl -fsSL --retry 2 "$REPO/$SHA/app/mobile_push.php" -o "$WORK/transport-test/app/mobile_push.php"
"$PHP" "$WORK/transport-test/tests/mobile_push_transport_test.php" "$PRIVATE/vendor/autoload.php"
command -v crontab >/dev/null || { echo 'BLOCK cron unavailable'; exit 3; }
STARTED=1
while IFS= read -r f; do
 stage="$(mktemp "$(dirname "$ROOT/$f")/.mobile-push-XXXXXXXX")"
 cat "$WORK/stage/$f" > "$stage"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$stage"; else chmod 0644 "$stage"; fi
 mv -f "$stage" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
done < "$WORK/changes"

for page in cac_filing job notifications intake_submission; do
 status="$(curl -sS --max-time 30 -o "$WORK/response" -w '%{http_code}' "https://portal.iworksgt.com/index.php?page=$page&id=1")"
 case "$status" in 301|302|303|307|308|401|403) ;; *) echo "BLOCK unauthenticated route $page returned $status"; exit 3;; esac
done
status="$(curl -sS -L --max-time 35 -o "$WORK/home.html" -w '%{http_code}' 'https://iworksgt.com/')"
[[ "$status" == 200 ]] || { echo "BLOCK public website HTTP $status"; exit 3; }
# Check static worker and authenticated endpoint before enabling any device.
for file in portal-sw.js portal.webmanifest; do
 curl -fsSL --max-time 25 "https://portal.iworksgt.com/$file" -o "$WORK/live"
 cmp -s "$WORK/live" "$ROOT/$file"
done
code="$(curl -sS --max-time 25 -o "$WORK/anonymous" -w '%{http_code}' 'https://portal.iworksgt.com/push-subscription.php')"
[[ "$code" == 401 ]]
"$PHP" "$ROOT/scripts/migrate_mobile_push.php" --apply
"$PHP" "$ROOT/scripts/mobile_push_preflight.php"
# Preserve all existing cron entries, adding only one private worker.
if ! crontab -l > "$WORK/crontab" 2>"$WORK/cron-error"; then
 grep -qi 'no crontab' "$WORK/cron-error" || { echo 'BLOCK could not read crontab'; exit 3; }
 : > "$WORK/crontab"
fi
cp "$WORK/crontab" "$BACKUP/crontab.before"
if ! grep -Fq '/scripts/cron_mobile_push.php' "$WORK/crontab"; then
 printf '\n* * * * * %s %s/scripts/cron_mobile_push.php >> %s/worker.log 2>&1\n' "$PHP" "$ROOT" "$PRIVATE" >> "$WORK/crontab"
 crontab "$WORK/crontab"
 CRON_CHANGED=1
fi
# Admin-only pilot; never enable public subscriptions until physical-device test.
"$PHP" -r 'require $argv[1];db()->beginTransaction();set_setting("mobile_push_customer_enabled","0");set_setting("mobile_push_enabled","1");db()->commit();echo "PASS administrator pilot enabled\n";' "$ROOT/app/bootstrap.php"
STARTED=0
echo "PASS Mobile push pilot installed. Private backup: $BACKUP"
echo 'Customer subscriptions remain disabled. Admin can opt in and send a test from Notifications. No live customer messages sent by installer.'
