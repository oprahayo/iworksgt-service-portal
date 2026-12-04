#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,assets/css,assets/js,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=9bb2c7d4a9e4e31383c984c0f2abd005b75e8ef7
PREVIOUS=5f09977eb245a815fb415edad5fbe71c1eacccd2
PRIOR=b9ed3e5ab9415d095c9e7ebe7c0ec69379279da0
TARGET=a2af5054f071353c32f5f01a77699760d0eb6b75
for ref in "$BASE" "$PREVIOUS" "$PRIOR" "$TARGET"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
files=(business-hub.php views/client-dashboard.php views/partials/client-header.php views/partials/suite-launcher.php views/partials/suite-app-tile.php views/partials/portal-account-menu.php assets/js/suite-launcher.js views/business-invoicing.php views/business-hub.php views/client-billing.php views/client-applications.php views/client-cac-pathway.php views/client-service-checkout.php index.php)
for f in "${files[@]}" views/partials/sales-sidebar.php; do git show "$BASE:$f" > "$ROOT/$f"; done
sed -i 's|portal.webmanifest?v=2|portal.webmanifest|' "$ROOT/views/partials/client-header.php"
printf '\n<!-- local custom header -->\n' >> "$ROOT/views/partials/client-header.php"
cp "$ROOT/views/partials/client-header.php" "$TEMP/before.php"
cat > "$TEMP/bin/curl" <<'MOCK'
#!/usr/bin/env bash
set -eu
url="";out=""
while (($#)); do case "$1" in -o) out="$2";shift 2;; https://*) url="$1";shift;; *) shift;; esac; done
case "$url" in
 https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/*)
  suffix="${url#https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/}";ref="${suffix%%/*}";file="${suffix#*/}";git -C "$IW_FIXTURE_REPO" show "$ref:$file" > "$out";;
 https://portal.iworksgt.com/*) printf 302;;
 *) exit 3;;
esac
MOCK
chmod +x "$TEMP/bin/curl"
export PATH="$TEMP/bin:$PATH"
bash scripts/deploy_iworks_workspace.sh --check
[[ ! -e "$ROOT/assets/css/iw-workspace-home.css" ]]
cmp "$ROOT/views/partials/client-header.php" "$TEMP/before.php"
bash scripts/deploy_iworks_workspace.sh --apply
grep -Fq 'local custom header' "$ROOT/views/partials/client-header.php"
grep -Fq 'portal.webmanifest"' "$ROOT/views/partials/client-header.php"
for f in "${files[@]}" app/iw_compliance_roadmap.php views/partials/iw-compliance-roadmap.php assets/css/iw-product-shell.css views/partials/suite-products.php assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do
 [[ "$f" == views/partials/client-header.php ]] || cmp "$ROOT/$f" <(git show "$TARGET:$f")
done
cp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
for f in assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do git show "$PREVIOUS:$f" > "$ROOT/$f"; done
bash scripts/deploy_iworks_workspace.sh --check
bash scripts/deploy_iworks_workspace.sh --apply
for f in assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do cmp "$ROOT/$f" <(git show "$TARGET:$f"); done
! grep -Fq 'id="portalSidebar"' "$ROOT/views/partials/client-header.php"
grep -Fq 'iwAppSplash' "$ROOT/views/partials/client-header.php"
# Simulate a prior POS installation that preserved an unrelated local dashboard edit.
git show "$BASE:views/client-dashboard.php" > "$ROOT/views/client-dashboard.php"
printf '\n<!-- local dashboard customization -->\n' >> "$ROOT/views/client-dashboard.php"
cp "$ROOT/views/client-dashboard.php" "$TEMP/local-dashboard.php"
bash scripts/deploy_iworks_workspace.sh --check
cmp "$ROOT/views/client-dashboard.php" "$TEMP/local-dashboard.php"
bash scripts/deploy_iworks_workspace.sh --apply
{ git show "$TARGET:views/client-dashboard.php"; printf '\n<!-- local dashboard customization -->\n'; } > "$TEMP/expected-dashboard.php"
cmp "$ROOT/views/client-dashboard.php" "$TEMP/expected-dashboard.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/client-dashboard.php" "$TEMP/expected-dashboard.php"
# Reproduce the production Business Launch sidebar delta shown by the operator.
make_launch_variant(){
 awk '/^<div style=.*<strong>iWorks Business Launch<\/strong>/ {
 print "<div class=\"iw-launch-layout iw-client-launch\">"
 print "<div class=\"iw-launch-main\">"; next
 }
 /^<script>$/ {
 print "</div>"
 print "<?php require __DIR__ . \047/partials/business-launch-side.php\047; ?>"
 print "</div>"
 }
 {print}' 
}
printf '<?php /* fixture launch sidebar */ ?>\n' > "$ROOT/views/partials/business-launch-side.php"
git show "$BASE:views/client-dashboard.php" | make_launch_variant > "$ROOT/views/client-dashboard.php"
git show "$TARGET:views/client-dashboard.php" | make_launch_variant > "$TEMP/expected-launch-dashboard.php"
cp "$ROOT/views/client-dashboard.php" "$TEMP/launch-before.php"
bash scripts/deploy_iworks_workspace.sh --check
cmp "$ROOT/views/client-dashboard.php" "$TEMP/launch-before.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/client-dashboard.php" "$TEMP/expected-launch-dashboard.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/client-dashboard.php" "$TEMP/expected-launch-dashboard.php"
# Upgrade an already installed previous product release with its production sidebar.
for f in "${files[@]}" assets/css/iw-product-shell.css views/partials/suite-products.php assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do
 [[ "$f" == views/partials/client-header.php ]] || git show "$PRIOR:$f" > "$ROOT/$f"
done
git show "$PRIOR:views/client-dashboard.php" | make_launch_variant > "$ROOT/views/client-dashboard.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/client-dashboard.php" "$TEMP/expected-launch-dashboard.php"
grep -Fq 'My Businesses' "$ROOT/views/partials/suite-products.php"
grep -Fq 'iw_roadmap_request' "$ROOT/business-hub.php"
echo 'PASS: existing Business Launch sidebar preserved through upgrade and repeat deployment'
# Reject an unrecognized dashboard without the expected anchors.
printf '<?php /* conflicting local dashboard */\n' > "$ROOT/views/client-dashboard.php"
cp "$ROOT/views/client-dashboard.php" "$TEMP/conflict.php"
if bash scripts/deploy_iworks_workspace.sh --apply; then echo 'FAIL: conflicting dashboard accepted'; exit 1; fi
cmp "$ROOT/views/client-dashboard.php" "$TEMP/conflict.php"
echo 'PASS: localized dashboard upgrade, repeat deployment and fail-closed conflict handling'
echo 'PASS: product suite installation, header metadata preservation and repeat deployment'
