#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,scripts,assets/css,assets/js,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php" "$ROOT/app/iw_compliance_roadmap.php"
printf 'My Businesses\n' > "$ROOT/views/partials/suite-products.php"
BASE=7ef389858e4251259ff1ed875ff93812d7e7b789
INTERMEDIATE=eab88fe80cc5331c6fef9e8e05669bfc5cd451fd
TARGET=9feb2d12c7d4b43cc1fe1096ea8de7de56712fcb
files=(app/bh_invoicing.php scripts/render_bh_invoice.py assets/css/bh-invoicing.css business-invoice-share.php views/partials/iw-compliance-roadmap.php views/business-hub.php views/business-invoicing.php views/partials/client-header.php assets/js/suite-launcher.js views/public-service-detail.php views/public-home-clean.php)
for f in "${files[@]}"; do git show "$BASE:$f" > "$ROOT/$f"; done
# The previous installer intentionally preserved production-specific header metadata.
sed -i 's|portal.webmanifest?v=2|portal.webmanifest|' "$ROOT/views/partials/client-header.php"
printf '\n<!-- local custom header -->\n' >> "$ROOT/views/partials/client-header.php"
printf '\n<!-- local public home edit -->\n' >> "$ROOT/views/public-home-clean.php"
cp "$ROOT/views/public-home-clean.php" "$TEMP/before.php"
cat > "$TEMP/bin/curl" <<'MOCK'
#!/usr/bin/env bash
set -eu
url="";out=""
while (($#)); do case "$1" in -o) out="$2";shift 2;; https://*) url="$1";shift;; *) shift;; esac; done
case "$url" in
 https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/*)
  suffix="${url#https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/}";ref="${suffix%%/*}";file="${suffix#*/}";git -C "$IW_FIXTURE_REPO" show "$ref:$file" > "$out";;
 https://portal.iworksgt.com/*) printf 302;;
 https://iworksgt.com/) printf '%s' "${IW_TEST_HTTP:-200}";;
 *) exit 3;;
esac
MOCK
chmod +x "$TEMP/bin/curl"
export PATH="$TEMP/bin:$PATH"
bash scripts/deploy_iworks_invoice_refinement.sh --check
cmp "$ROOT/views/public-home-clean.php" "$TEMP/before.php"
[[ ! -e "$ROOT/assets/css/iw-branding-refinement.css" ]]
if IW_TEST_HTTP=500 bash scripts/deploy_iworks_invoice_refinement.sh --apply; then echo 'FAIL: HTTP failure not rejected';exit 1;fi
cmp "$ROOT/views/public-home-clean.php" "$TEMP/before.php"
[[ ! -e "$ROOT/assets/css/iw-branding-refinement.css" ]]
bash scripts/deploy_iworks_invoice_refinement.sh --apply
grep -Fq 'local custom header' "$ROOT/views/partials/client-header.php"
grep -Fq 'local public home edit' "$ROOT/views/public-home-clean.php"
grep -Fq 'portal.webmanifest"' "$ROOT/views/partials/client-header.php"
for f in "${files[@]}" assets/css/iw-branding-refinement.css; do
 case "$f" in views/partials/client-header.php|views/public-home-clean.php) continue;; esac
 cmp "$ROOT/$f" <(git show "$TARGET:$f")
done
cp "$ROOT/views/public-home-clean.php" "$TEMP/installed.php"
bash scripts/deploy_iworks_invoice_refinement.sh --apply
cmp "$ROOT/views/public-home-clean.php" "$TEMP/installed.php"
# Upgrade from the previously deployed UI refinement (with preserved header).
git show "$INTERMEDIATE:views/business-invoicing.php" > "$ROOT/views/business-invoicing.php"
printf '\n<!-- local invoice view metadata -->\n' >> "$ROOT/views/business-invoicing.php"
bash scripts/deploy_iworks_invoice_refinement.sh --apply
grep -Fq 'local invoice view metadata' "$ROOT/views/business-invoicing.php"
grep -Fq 'bh_inv_template_choices' "$ROOT/views/business-invoicing.php"
printf '<?php /* conflicting live source */\n' > "$ROOT/views/business-invoicing.php"
cp "$ROOT/views/business-invoicing.php" "$TEMP/conflict.php"
if bash scripts/deploy_iworks_invoice_refinement.sh --apply; then echo 'FAIL: conflicting source accepted';exit 1;fi
cmp "$ROOT/views/business-invoicing.php" "$TEMP/conflict.php"
echo 'PASS: scoped UI upgrade, local metadata, rollback, repeat install and conflict protection'
