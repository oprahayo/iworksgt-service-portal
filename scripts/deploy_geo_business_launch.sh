#!/usr/bin/env bash
# Scoped launch/geo release; never changes issued invoices or live tariff data.
set -Eeuo pipefail
umask 077
MODE="${1:---apply}"
[[ "$MODE" == --apply || "$MODE" == --check ]] || exit 2
BASE=68e7f454a07a6a6e43cefd8f209b685a49a01850
RELEASE=e0e2b68e2fb6a792971c4b4babbb30e1be0f18d2
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ -f "$ROOT/app/config.php" && -f "$ROOT/index.php" && "$ROOT" == "$HOME/public_html/"* ]] || { echo 'BLOCK: portal root missing'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("zlib")?0:1);'; then PHP="$p"; break; fi
done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200&&extension_loaded("zlib")?0:1);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: release already running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0
GEO="$HOME/.iworks-ip-country"
PATCHED=(app/helpers.php app/customer_service_policy.php index.php views/public-service-detail.php views/partials/business-launch-side.php views/partials/public-footer.php views/partials/footer.php)
FILES=(app/regional_pricing.php app/business_launch.php views/public-business-launch.php views/public-home-clean.php "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
 rc=$?
 trap - EXIT
 if (( STARTED==1 && rc!=0 )); then
  echo 'ROLLBACK: restoring launch files'
  tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "Manual restore: $BACKUP"
  for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f"; done
  for f in ng4.bin ng16.bin; do
   if [[ -f "$BACKUP/$f" ]]; then cp -p "$BACKUP/$f" "$GEO/$f"; else rm -f -- "$GEO/$f"; fi
  done
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$ALOCK" "$LOCK" || true
 exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.geo-launch.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original,geo}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
cat > "$WORK/patch-launch.php" <<'PHP_PATCH'
<?php
$s=file_get_contents($argv[1]);
$replace=function($old,$new)use(&$s){
 if(substr_count($s,$new)===1)return;
 if(substr_count($s,$old)!==1)throw new RuntimeException('Business Launch source differs; no files changed.');
 $s=str_replace($old,$new,$s);
};
$replace("declare(strict_types=1);","declare(strict_types=1);\nrequire_once __DIR__.'/regional_pricing.php';");
$old='function iw_business_launch_amount';
$new=<<<'CODE'
function iw_business_launch_market():string {
    $user=function_exists('current_user')?current_user():null;
    return iw_pricing_market(is_array($user)?$user:null);
}
function iw_business_launch_amount
CODE;
$replace($old,$new);
$replace('$currency=$residence===\'nigeria\'?\'NGN\':\'USD\';','$currency=iw_business_launch_market();');
if(file_put_contents($argv[2],$s)!==strlen($s))exit(3);
PHP_PATCH
for f in "${FILES[@]}"; do
 [[ ! -L "$ROOT/$f" && -d "$(dirname "$ROOT/$f")" ]] || { echo "BLOCK: invalid file $f"; exit 3; }
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  app/regional_pricing.php)
   if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo 'BLOCK: unknown regional pricing implementation'; exit 3; fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/public-home-clean.php)
   fetch "$RELEASE" scripts/remove_duplicate_launch_ad.php "$WORK/remove-ad.php"
   "$PHP" "$WORK/remove-ad.php" "$ROOT/$f" "$WORK/stage/$f";;
  views/public-business-launch.php)
   grep -Fq 'business_launch_request' "$ROOT/$f"
   grep -Fq 'iw_business_launch_plans' "$ROOT/$f"
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  app/business_launch.php)
   "$PHP" "$WORK/patch-launch.php" "$ROOT/$f" "$WORK/stage/$f";;
  *)
   [[ -f "$ROOT/$f" ]]
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
    fetch "$BASE" "$f" "$WORK/base/$f"
    diff -u "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
    if patch --batch --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then :
    else patch --batch --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: source drift $f; production unchanged"; exit 3; }; fi
   fi;;
 esac
 "$PHP" -l "$WORK/stage/$f"
done
"$PHP" -r 'require $argv[1];echo json_encode(iw_business_launch_plans(),JSON_THROW_ON_ERROR);' "$ROOT/app/business_launch.php" > "$WORK/old-plans.json"
"$PHP" -r 'require $argv[1];echo json_encode(iw_business_launch_plans(),JSON_THROW_ON_ERROR);' "$WORK/stage/app/business_launch.php" > "$WORK/new-plans.json"
cmp "$WORK/old-plans.json" "$WORK/new-plans.json"
echo 'PASS: existing package prices and scopes preserved'
# DB-IP Lite December 2026: offline country ranges only, no visitor data transmitted.
curl -fsSL --retry 2 --max-time 180 https://download.db-ip.com/free/dbip-country-lite-2026-12.csv.gz -o "$WORK/country.csv.gz"
gzip -t "$WORK/country.csv.gz"
EXPECTED=54e57bdfda449e0be2dc91c3331e1a6aa6f5d7ac
if [[ "$(sha1sum "$WORK/country.csv.gz" | cut -d' ' -f1)" != "$EXPECTED" ]]; then
 [[ "$(gzip -dc "$WORK/country.csv.gz" | sha1sum | cut -d' ' -f1)" == "$EXPECTED" ]] || { echo 'BLOCK: IP data checksum mismatch'; exit 3; }
fi
fetch "$RELEASE" scripts/import_nigeria_ip_ranges.php "$WORK/import.php"
"$PHP" "$WORK/import.php" "$WORK/country.csv.gz" "$WORK/geo"
for f in ng4.bin ng16.bin; do [[ -s "$WORK/geo/$f" ]]; done
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
[[ ! -L "$GEO" ]]; mkdir -p "$GEO"; chmod 0700 "$GEO"
for f in ng4.bin ng16.bin; do [[ ! -L "$GEO/$f" ]]; done
BACKUP="$(mktemp -d "$OPS/geo-launch-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in ng4.bin ng16.bin; do if [[ -f "$GEO/$f" ]]; then cp -p "$GEO/$f" "$BACKUP/$f"; fi; done
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in ng4.bin ng16.bin; do
 temp="$(mktemp "$GEO/.range.XXXXXX")"; cat "$WORK/geo/$f" > "$temp"; chmod 0600 "$temp"; mv -f "$temp" "$GEO/$f"
done
for f in "${FILES[@]}"; do
 temp="$(mktemp "$(dirname "$ROOT/$f")/.geo-launch.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
curl -fsSL --max-time 35 -H "Cache-Control: no-cache" -D "$WORK/headers" "https://iworksgt.com/services/business-launch?release=$RELEASE" -o "$WORK/live.html"
grep -Fq 'id="iwCompareTitle"' "$WORK/live.html"
grep -Fq 'id="launch-request"' "$WORK/live.html"
grep -Fq 'data-selected-items' "$WORK/live.html"
curl -fsSL --max-time 35 -H 'Cache-Control: no-cache' "https://iworksgt.com/?release=$RELEASE" -o "$WORK/home.html"
[[ "$(grep -o 'class="iw-launch-side"' "$WORK/home.html" | wc -l)" == 1 ]] || { echo 'BLOCK: homepage sidebar missing or duplicated'; exit 3; }
if grep -Fq 'Starting a business? Get registration, branding and digital setup in one package.' "$WORK/home.html"; then echo 'BLOCK: duplicate legacy advert remains on homepage'; exit 3; fi
grep -qi '^cache-control:.*no-store' "$WORK/headers"
STARTED=0
echo "SUCCESS: regional pricing and Business Launch comparison installed. Backup: $BACKUP"
echo 'Live Nigerian and international network checks remain required; issued invoices unchanged.'
