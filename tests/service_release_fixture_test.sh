#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
RELEASE_SCRIPT="$PWD/scripts/deploy_service_delivery.sh"
source "$RELEASE_SCRIPT"
TEST_AREA="$(mktemp -d)"
trap 'rm -rf "$TEST_AREA"' EXIT

# The cumulative package must pin exactly the source that CI is testing.
count=0
while IFS='|' read -r f new expected versions; do
 [[ "$f" =~ ^(app/|views/|assets/|index\.php$|preview\.php$) ]]
 [[ "$f" != app/config.php && "$f" != *'..'* ]]
 [[ "$(service_blob_hash "$f")" == "$expected" ]]
 [[ "$expected" == "$(git hash-object "$f")" ]]
 count=$((count+1))
done < <(service_release_manifest)
[[ "$count" -ge 54 ]]
for required in app/business_launch.php views/public-business-launch.php app/service_delivery.php assets/css/service-admin.css assets/css/media-admin.css assets/css/insights-admin.css assets/css/tracking-form.css; do
 service_release_manifest | cut -d '|' -f1 | grep -Fxq "$required"
done

printf 'header\nold delivery behavior\nfooter\n' > "$TEST_AREA/base"
printf 'header\nnew delivery behavior\nfooter\n' > "$TEST_AREA/target"
cp "$TEST_AREA/base" "$TEST_AREA/live"
service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/target" "$TEST_AREA/staged"
cmp -s "$TEST_AREA/staged" "$TEST_AREA/target"
cmp -s "$TEST_AREA/live" "$TEST_AREA/base"

printf 'custom setting\nheader\nold delivery behavior\nfooter\n' > "$TEST_AREA/live"
service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/target" "$TEST_AREA/staged"
grep -Fxq 'custom setting' "$TEST_AREA/staged"
grep -Fxq 'new delivery behavior' "$TEST_AREA/staged"

# Re-running an installed update preserves unrelated live customisation.
cp "$TEST_AREA/staged" "$TEST_AREA/live"
service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/target" "$TEST_AREA/staged"
cmp -s "$TEST_AREA/live" "$TEST_AREA/staged"

printf 'header\nconflicting custom behavior\nfooter\n' > "$TEST_AREA/live"
cp "$TEST_AREA/live" "$TEST_AREA/before"
if service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/target" "$TEST_AREA/staged"; then
 echo 'FAIL overlapping changes were accepted'; exit 1
fi
cmp -s "$TEST_AREA/live" "$TEST_AREA/before"
if service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/target" "$TEST_AREA/target" "$TEST_AREA/staged"; then
 echo 'FAIL an empty diff accepted unknown source'; exit 1
fi

# A later baseline must not silently skip an earlier update in a custom file.
printf 'header\nfirst update\nfooter\n' > "$TEST_AREA/intermediate"
cp "$TEST_AREA/base" "$TEST_AREA/live"
if service_contains_prior_changes "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/intermediate" "$TEST_AREA/prior.diff"; then
 echo 'FAIL missing earlier update accepted'; exit 1
fi
printf 'custom setting\nheader\nfirst update\nfooter\n' > "$TEST_AREA/live"
service_contains_prior_changes "$TEST_AREA/live" "$TEST_AREA/base" "$TEST_AREA/intermediate" "$TEST_AREA/prior.diff"
service_stage_from_base "$TEST_AREA/live" "$TEST_AREA/intermediate" "$TEST_AREA/target" "$TEST_AREA/staged"
grep -Fxq 'custom setting' "$TEST_AREA/staged"
grep -Fxq 'new delivery behavior' "$TEST_AREA/staged"

# Exercise the real rollback handler after a simulated interrupted installation.
mkdir -p "$TEST_AREA/root/app" "$TEST_AREA/work" "$TEST_AREA/backup" "$TEST_AREA/lock"
printf 'original source\n' > "$TEST_AREA/root/app/existing.php"
printf 'app/existing.php\n' > "$TEST_AREA/work/existing"
printf 'app/added.php\n' > "$TEST_AREA/work/added"
tar -czf "$TEST_AREA/backup/source.tgz" -C "$TEST_AREA/root" -T "$TEST_AREA/work/existing"
printf 'replacement source\n' > "$TEST_AREA/root/app/existing.php"
printf 'new source\n' > "$TEST_AREA/root/app/added.php"
if bash -c 'source "$1"; ROOT="$2/root"; WORK="$2/work"; BACKUP="$2/backup"; LOCK="$2/lock"; STARTED=1; trap service_release_finish EXIT; false' fixture "$RELEASE_SCRIPT" "$TEST_AREA"; then
 echo 'FAIL interruption returned success'; exit 1
fi
grep -Fxq 'original source' "$TEST_AREA/root/app/existing.php"
[[ ! -e "$TEST_AREA/root/app/added.php" && ! -e "$TEST_AREA/work" && ! -e "$TEST_AREA/lock" ]]
echo "PASS $count pinned sources, exact merges, repeat installs, conflict rejection and rollback."
