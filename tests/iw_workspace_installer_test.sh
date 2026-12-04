#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,assets/css,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=9ccd20b11fce65f46164f96c58ab07b9c9278653
PREVIOUS=7dbbd928d59e9458c2db717ee7e6fa14612eb628
TARGET=670ca6e9ab600453325d3d01c9f056cd86f54113
for ref in "$BASE" "$PREVIOUS" "$TARGET"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
files=(views/client-dashboard.php views/partials/client-header.php views/partials/suite-launcher.php views/partials/mobile-suite-nav.php views/client-applications.php views/client-cac-pathway.php views/client-service-checkout.php index.php)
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
for f in "${files[@]}" assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do
 [[ "$f" == views/partials/client-header.php ]] || cmp "$ROOT/$f" <(git show "$TARGET:$f")
done
cp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
bash scripts/deploy_iworks_workspace.sh --apply
cmp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
for f in assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do git show "$PREVIOUS:$f" > "$ROOT/$f"; done
bash scripts/deploy_iworks_workspace.sh --check
bash scripts/deploy_iworks_workspace.sh --apply
for f in assets/css/iw-workspace-home.css views/partials/iw-workspace-home.php; do cmp "$ROOT/$f" <(git show "$TARGET:$f"); done
echo 'PASS: fresh install, upgrade from previous workspace, header preservation and repeated installation'
