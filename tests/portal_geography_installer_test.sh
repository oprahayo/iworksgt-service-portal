#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=093655fffb9d78c925d451a4e0c9f44de30c155e
RELEASE="$(git rev-parse HEAD)"
FILES=(app/helpers.php views/register.php views/users.php views/profile.php views/client-profile.php)
for f in "${FILES[@]}"; do git show "$BASE:$f" > "$ROOT/$f"; done
printf '\n// Local deployment metadata\n' >> "$ROOT/app/helpers.php"
cp "$ROOT/app/helpers.php" "$TEMP/before.php"
cat > "$TEMP/bin/curl" <<'MOCK'
#!/usr/bin/env bash
set -eu
url="";out=""
while (($#)); do case "$1" in -o) out="$2";shift 2;; https://*) url="$1";shift;; *) shift;; esac; done
case "$url" in
 https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/*)
  suffix="${url#https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/}";ref="${suffix%%/*}";file="${suffix#*/}";git -C "$IW_FIXTURE_REPO" show "$ref:$file" > "$out";;
 https://portal.iworksgt.com/*)
  if [[ "${IW_TEST_HTTP:-200}" == 200 ]];then printf 'iwBindRegion( Catalonia Texas\n' > "$out";else exit 22;fi;;
 *) exit 3;;
esac
MOCK
chmod +x "$TEMP/bin/curl"
export PATH="$TEMP/bin:$PATH"
bash scripts/deploy_portal_geography.sh --check "$RELEASE"
cmp "$ROOT/app/helpers.php" "$TEMP/before.php"
[[ ! -e "$ROOT/app/portal-geography.json" ]]
if IW_TEST_HTTP=500 bash scripts/deploy_portal_geography.sh --apply "$RELEASE"; then echo 'FAIL: rollback not triggered'; exit 1; fi
cmp "$ROOT/app/helpers.php" "$TEMP/before.php"
[[ ! -e "$ROOT/app/portal-geography.json" && ! -e "$ROOT/views/partials/portal-region-control.js" ]]
bash scripts/deploy_portal_geography.sh --apply "$RELEASE"
grep -Fq 'Local deployment metadata' "$ROOT/app/helpers.php"
cp "$ROOT/app/helpers.php" "$TEMP/installed.php"
for f in views/register.php views/users.php views/profile.php views/client-profile.php app/portal-geography.json views/partials/portal-region-control.js;do cmp "$ROOT/$f" <(git show "$RELEASE:$f");done
bash scripts/deploy_portal_geography.sh --apply "$RELEASE"
cmp "$ROOT/app/helpers.php" "$TEMP/installed.php"
printf '<?php /* incompatible customization */\n' > "$ROOT/views/register.php"
cp "$ROOT/views/register.php" "$TEMP/conflict.php"
if bash scripts/deploy_portal_geography.sh --apply "$RELEASE"; then echo 'FAIL: conflict accepted';exit 1;fi
cmp "$ROOT/views/register.php" "$TEMP/conflict.php"
echo 'PASS: geography staging, preservation, rollback, repeat install and conflict rejection'
