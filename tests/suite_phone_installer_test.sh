#!/usr/bin/env bash
# Exercise the exact production installer in a disposable HOME using committed source snapshots.
set -Eeuo pipefail
REPO="$(pwd)"
export IW_FIXTURE_REPO="$REPO"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,assets/css,assets/js,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=4c909476d5c277cdf9de9bf61110ba7b9519c6f9
OLD=cc9c95451ca6c14d9f02fe67ced1c263c2a61c08
TARGET=ecd885957bbbd39efe29b8182483a30f4ae3fe69
for ref in "$BASE" "$OLD" "$TARGET"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
files=(assets/css/suite-motion.css views/partials/portal-transition-head.php views/partials/client-header.php views/partials/suite-launcher.php assets/js/suite-launcher.js views/business-invoicing.php)
for f in "${files[@]}" views/partials/mobile-suite-nav.php assets/css/mobile-suite.css portal.webmanifest portal-sw.js; do
 mkdir -p "$ROOT/$(dirname "$f")"
 git show "$BASE:$f" > "$ROOT/$f"
done
git show "$OLD:assets/css/suite-motion.css" > "$ROOT/assets/css/suite-motion.css"
deps=(views/partials/mobile-suite-nav.php assets/css/mobile-suite.css portal.webmanifest portal-sw.js)
for dep in "${deps[@]}"; do rm "$ROOT/$dep"; done
# Simulate a live header with missing PWA tags and nearby branding metadata.
sed -i '/rel="manifest"/d; /rel="apple-touch-icon"/d; s/initial-scale=1/initial-scale=1.0/; /name="robots"/a\  <meta name="theme-color" content="#EA580C">' "$ROOT/views/partials/client-header.php"
printf '\n<?php /* local custom marker */ ?>\n' >> "$ROOT/views/partials/client-header.php"
cat > "$TEMP/bin/curl" <<'MOCK'
#!/usr/bin/env bash
set -eu
url="";out=""
while (($#)); do
 case "$1" in
 -o) out="$2";shift 2;;
 https://*) url="$1";shift;;
 *) shift;;
 esac
done
case "$url" in
 https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/*)
   suffix="${url#https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/}"
   ref="${suffix%%/*}";file="${suffix#*/}"
   git -C "$IW_FIXTURE_REPO" show "$ref:$file" > "$out";;
 https://portal.iworksgt.com/*) printf 302;;
 *) exit 3;;
esac
MOCK
chmod +x "$TEMP/bin/curl"
export PATH="$TEMP/bin:$PATH"
bash scripts/deploy_suite_phone.sh --check
[[ ! -e "$ROOT/assets/css/suite-phone.css" ]]
for dep in "${deps[@]}"; do [[ ! -e "$ROOT/$dep" ]]; done
bash scripts/deploy_suite_phone.sh --apply
for dep in "${deps[@]}"; do cmp "$ROOT/$dep" <(git show "$TARGET:$dep"); done
echo 'PASS: missing dependencies restored and dry run remained read-only'
printf '\n/* existing mobile customization */\n' >> "$ROOT/assets/css/mobile-suite.css"
cp "$ROOT/assets/css/mobile-suite.css" "$TEMP/existing-mobile.css"
cmp "$ROOT/assets/css/suite-motion.css" <(git show "$TARGET:assets/css/suite-motion.css")
grep -Fq 'local custom marker' "$ROOT/views/partials/client-header.php"
grep -Fq 'initial-scale=1.0, viewport-fit=cover' "$ROOT/views/partials/client-header.php"
grep -Fq 'name="theme-color" content="#EA580C"' "$ROOT/views/partials/client-header.php"
grep -Fq 'href="/portal.webmanifest"' "$ROOT/views/partials/client-header.php"
[[ $(grep -c 'name="theme-color"' "$ROOT/views/partials/client-header.php") == 1 ]]
for f in "${files[@]}" assets/css/suite-phone.css assets/js/suite-install.js; do
 [[ "$f" == views/partials/client-header.php ]] || cmp "$ROOT/$f" <(git show "$TARGET:$f")
done
cp "$ROOT/views/partials/client-header.php" "$TEMP/installed-header.php"
bash scripts/deploy_suite_phone.sh --check
bash scripts/deploy_suite_phone.sh --apply
cmp "$ROOT/views/partials/client-header.php" "$TEMP/installed-header.php"
cmp "$ROOT/assets/css/mobile-suite.css" "$TEMP/existing-mobile.css"
printf '\n/* unrelated custom stylesheet */\n' >> "$ROOT/assets/css/suite-phone.css"
cp "$ROOT/assets/css/suite-phone.css" "$TEMP/custom.css"
if bash scripts/deploy_suite_phone.sh --apply; then echo 'FAIL: custom conflict accepted';exit 1;fi
cmp "$ROOT/assets/css/suite-phone.css" "$TEMP/custom.css"
echo 'PASS: original motion upgrade, dry-run, local edit preservation, idempotent install and conflicting new file rejection'
