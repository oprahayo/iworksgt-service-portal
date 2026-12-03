#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
ROOT="$HOME/public_html/portal.iworksgt.com"
mkdir -p "$ROOT"/{app,assets/css,assets/js,views} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=8edb25d0021f4b83be6e87de83069b8eb3b10745
TARGET=b92d4d851fb3785244d73a04ded94d3edffd3a24
EARLIER=3470ecb413c08ed3f555297143d87e6b17ce2b00
for ref in "$BASE" "$TARGET" "$EARLIER"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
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
for ref in "$BASE" "$EARLIER"; do
 rm -f "$ROOT/assets/css/bh-color-palette.css"
 for f in views/business-invoicing.php assets/js/bh-template-picker.js; do git show "$ref:$f" > "$ROOT/$f"; done
 printf '\n<!-- existing local invoice customization -->\n' >> "$ROOT/views/business-invoicing.php"
 cp "$ROOT/views/business-invoicing.php" "$TEMP/before.php"
 bash scripts/deploy_bh_palette.sh --check
 cmp "$ROOT/views/business-invoicing.php" "$TEMP/before.php"
 [[ ! -e "$ROOT/assets/css/bh-color-palette.css" ]]
 bash scripts/deploy_bh_palette.sh --apply
 grep -Fq 'existing local invoice customization' "$ROOT/views/business-invoicing.php"
 grep -Fq 'bhColorHex' "$ROOT/views/business-invoicing.php"
 cmp "$ROOT/assets/js/bh-template-picker.js" <(git show "$TARGET:assets/js/bh-template-picker.js")
 cp "$ROOT/views/business-invoicing.php" "$TEMP/installed.php"
 bash scripts/deploy_bh_palette.sh --apply
 cmp "$ROOT/views/business-invoicing.php" "$TEMP/installed.php"
done
echo 'PASS: palette update on both sales layouts, read-only check, local customization and repeated installation'
