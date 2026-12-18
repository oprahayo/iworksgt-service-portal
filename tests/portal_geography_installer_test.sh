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
# Reproduce the registration conflict against real historical source versions
# with local context changes directly adjacent to the country/state handler.
cat > "$TEMP/check-register.php" <<'PHP'
<?php
$before=file_get_contents($argv[1]); $after=file_get_contents($argv[2]);
$base=file_get_contents($argv[3]); $target=file_get_contents($argv[4]);
$block=static function(string $source, string $first): string {
 $start=strpos($source,$first);
 $end=strpos($source,"\n\n  var panel = document.querySelector('.iw-auth-register');",$start);
 if($start===false||$end===false) throw new RuntimeException('fixture controller not found');
 return substr($source,$start,$end-$start);
};
$old=$block($base,"  var country = document.getElementById('iwCountry');");
$new=$block($target,"  <?php require __DIR__ . '/partials/portal-region-control.js'; ?>");
if(str_contains($before,"\r\n")) {$old=str_replace("\n","\r\n",$old);$new=str_replace("\n","\r\n",$new);}
$expected=str_replace($old,$new,$before,$n);
if($n!==1||$after!==$expected) throw new RuntimeException('unrelated production registration bytes modified');
echo "PASS: exact region-only replacement; phone and authentication preserved byte-for-byte\n";
PHP
git show "$BASE:views/register.php" > "$TEMP/register-git-base.php"
git show "$RELEASE:views/register.php" > "$TEMP/register-git-target.php"
for ref in "$BASE" 47afac7ee72aff2da03591b5653056a544864a13 57e84d9f165c9a4c0479d8a75e171dba4cd398b3 748bb5986317179319d7c96f00341200c4633a11; do
 git show "$ref:views/register.php" > "$ROOT/views/register.php"
 sed -i "/var country = document.getElementById('iwCountry');/i\\  // Deployed phone logic metadata" "$ROOT/views/register.php"
 sed -i "/var panel = document.querySelector('.iw-auth-register');/i\\  // Deployed navigation metadata" "$ROOT/views/register.php"
 cp "$ROOT/views/register.php" "$TEMP/legacy-before.php"
 # The original installer would reject one or both adjacent hunk changes.
 bash scripts/deploy_portal_geography.sh --check "$RELEASE"
 cmp "$ROOT/views/register.php" "$TEMP/legacy-before.php"
 bash scripts/deploy_portal_geography.sh --apply "$RELEASE"
 php "$TEMP/check-register.php" "$TEMP/legacy-before.php" "$ROOT/views/register.php" "$TEMP/register-git-base.php" "$TEMP/register-git-target.php"
 cp "$ROOT/views/register.php" "$TEMP/legacy-after.php"
 bash scripts/deploy_portal_geography.sh --apply "$RELEASE"
 cmp "$ROOT/views/register.php" "$TEMP/legacy-after.php"
done
# Also support checkout/FTP newline variations without changing other bytes.
sed 's/$/\r/' "$TEMP/register-git-base.php" > "$ROOT/views/register.php"
cp "$ROOT/views/register.php" "$TEMP/crlf-before.php"
bash scripts/deploy_portal_geography.sh --apply "$RELEASE"
php "$TEMP/check-register.php" "$TEMP/crlf-before.php" "$ROOT/views/register.php" "$TEMP/register-git-base.php" "$TEMP/register-git-target.php"
# Unknown changes inside the region controller, unlike neighboring changes, must block.
sed "s/placeholder.textContent = 'Select state or region';/placeholder.textContent = 'Custom local region logic';/" "$TEMP/register-git-base.php" > "$ROOT/views/register.php"
cp "$ROOT/views/register.php" "$TEMP/unknown-controller.php"
if bash scripts/deploy_portal_geography.sh --apply "$RELEASE"; then echo 'FAIL: unknown region controller accepted';exit 1;fi
cmp "$ROOT/views/register.php" "$TEMP/unknown-controller.php"
printf '<?php /* incompatible customization */\n' > "$ROOT/views/register.php"
cp "$ROOT/views/register.php" "$TEMP/conflict.php"
if bash scripts/deploy_portal_geography.sh --apply "$RELEASE"; then echo 'FAIL: conflict accepted';exit 1;fi
cmp "$ROOT/views/register.php" "$TEMP/conflict.php"
cp "$ROOT/views/users.php" "$TEMP/users-good.php"
printf '<?php /* incompatible user customizations */\n' > "$ROOT/views/users.php"
if bash scripts/deploy_portal_geography.sh --check "$RELEASE" > "$TEMP/conflicts.log" 2>&1; then echo 'FAIL: conflicts accepted';exit 1;fi
grep -Fq 'BLOCK: conflicting file: views/register.php' "$TEMP/conflicts.log"
grep -Fq 'BLOCK: conflicting file: views/users.php' "$TEMP/conflicts.log"
cmp "$ROOT/views/register.php" "$TEMP/conflict.php"
grep -Fq 'incompatible user customizations' "$ROOT/views/users.php"
echo 'PASS: geography staging, preservation, rollback, historical registration reconciliation, repeat install and conflict rejection' 
