#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,assets/css,assets/js,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=3470ecb413c08ed3f555297143d87e6b17ce2b00
PREVIOUS=93058cbfb627c8091187a208c7f12f8d06dfab18
RELEASE=5d910384e7f45615d2f4141563cbfb87df5ffdf5
for ref in "$BASE" "$PREVIOUS" "$RELEASE"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
for f in views/partials/client-header.php views/business-invoicing.php views/business-invoice-paper.php; do git show "$BASE:$f" > "$ROOT/$f"; done
sed -i 's|portal.webmanifest?v=2|portal.webmanifest|' "$ROOT/views/partials/client-header.php"
printf '\n<!-- existing local header customization -->\n' >> "$ROOT/views/partials/client-header.php"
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
bash scripts/deploy_sales_workspace.sh --check
[[ ! -e "$ROOT/assets/css/bh-sales-register.css" ]]
cmp "$ROOT/views/partials/client-header.php" "$TEMP/before.php"
bash scripts/deploy_sales_workspace.sh --apply
grep -Fq 'existing local header customization' "$ROOT/views/partials/client-header.php"
grep -Fq 'portal.webmanifest"' "$ROOT/views/partials/client-header.php"
grep -Fq 'sales-sidebar.php' "$ROOT/views/partials/client-header.php"
for f in assets/css/bh-sales-register.css assets/js/bh-sales-register.js views/partials/bh-sales-register.php views/partials/sales-sidebar.php views/business-invoicing.php views/business-invoice-paper.php; do cmp "$ROOT/$f" <(git show "$RELEASE:$f"); done
cp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
bash scripts/deploy_sales_workspace.sh --apply
cmp "$ROOT/views/partials/client-header.php" "$TEMP/installed.php"
# Reproduce an already-installed sales release and upgrade it without reinstalling.
for f in assets/css/bh-sales-register.css assets/js/bh-sales-register.js views/partials/bh-sales-register.php views/partials/sales-sidebar.php views/business-invoicing.php views/business-invoice-paper.php views/partials/client-header.php; do git show "$PREVIOUS:$f" > "$ROOT/$f"; done
printf '\n<!-- existing local header customization -->\n' >> "$ROOT/views/partials/client-header.php"
bash scripts/deploy_sales_workspace.sh --check
bash scripts/deploy_sales_workspace.sh --apply
grep -Fq 'existing local header customization' "$ROOT/views/partials/client-header.php"
! grep -Fq '> Business Hub</a>' "$ROOT/views/partials/client-header.php"
grep -Fq 'class="iw-business-nav"' "$ROOT/views/partials/sales-sidebar.php"
[[ $(grep -c 'sales-sidebar.php' "$ROOT/views/partials/client-header.php") == 1 ]]
grep -Fq 'bh-sales-register.css?v=2' "$ROOT/views/partials/client-header.php"
echo 'PASS: clean install, previous sales upgrade, header preservation and repeat deployment'
