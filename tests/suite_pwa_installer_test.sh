#!/usr/bin/env bash
set -Eeuo pipefail
export IW_FIXTURE_REPO="$(pwd)"
TEMP="$(mktemp -d)"
trap 'rm -rf "$TEMP"' EXIT
export HOME="$TEMP/home"
export IW_FIXTURE_ROOT="$HOME/public_html/portal.iworksgt.com"
ROOT="$IW_FIXTURE_ROOT"
mkdir -p "$ROOT"/{app,assets/branding,assets/js,views/partials} "$TEMP/bin"
touch "$ROOT/app/bootstrap.php"
BASE=3af54f991a8ff8ddbae0ff73c9bff6a3667e198c
RELEASE=6a0babecd791701ecdcfa220fcad531250b462e2
for ref in "$BASE" "$RELEASE"; do git cat-file -e "$ref^{commit}" || git fetch --no-tags --depth=1 origin "$ref"; done
for f in portal.webmanifest portal-sw.js assets/js/suite-install.js views/partials/client-header.php views/partials/header.php .htaccess; do git show "$BASE:$f" > "$ROOT/$f"; done
sed -i '/rel="manifest"/d; /rel="apple-touch-icon"/d' "$ROOT/views/partials/client-header.php"
printf '\n<!-- local custom header -->\n' >> "$ROOT/views/partials/client-header.php"
printf '\n# custom Apache setting retained\n' >> "$ROOT/.htaccess"
cp "$ROOT/.htaccess" "$TEMP/original.htaccess"
cat > "$TEMP/bin/curl" <<'MOCK'
#!/usr/bin/env bash
set -eu
url="";out=""
while (($#)); do case "$1" in -o) out="$2";shift 2;; https://*) url="$1";shift;; *) shift;; esac; done
case "$url" in
 https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/*)
  suffix="${url#https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal/}";ref="${suffix%%/*}";file="${suffix#*/}";git -C "$IW_FIXTURE_REPO" show "$ref:$file" > "$out";;
 https://portal.iworksgt.com/*)
  f="${url#https://portal.iworksgt.com/}";f="${f%%\?*}"
  case "$f" in
   *.php) printf 302;;
   *) cat "$IW_FIXTURE_ROOT/$f" > "$out"
      if [[ "${IW_BREAK_ASSET:-}" == "$f" ]]; then printf '200 text/html';exit 0;fi
      case "$f" in *.webmanifest) printf '200 application/manifest+json';; *.png) printf '200 image/png';; *.js) printf '200 application/javascript';; *) exit 2;; esac;;
  esac;;
 *) exit 3;;
esac
MOCK
chmod +x "$TEMP/bin/curl"
export PATH="$TEMP/bin:$PATH"
bash scripts/deploy_suite_pwa.sh --check
[[ ! -e "$ROOT/assets/branding/iworks-app-192.png" ]]
cmp "$ROOT/.htaccess" "$TEMP/original.htaccess"
# Inject a bad MIME type after writes to exercise rollback.
export IW_BREAK_ASSET=portal.webmanifest
if bash scripts/deploy_suite_pwa.sh --apply; then echo 'FAIL: HTML manifest accepted';exit 1;fi
unset IW_BREAK_ASSET
cmp "$ROOT/.htaccess" "$TEMP/original.htaccess"
[[ ! -e "$ROOT/assets/branding/iworks-app-192.png" ]]
cmp "$ROOT/portal.webmanifest" <(git show "$BASE:portal.webmanifest")
# Successful and repeatable update.
bash scripts/deploy_suite_pwa.sh --apply
grep -Fq 'local custom header' "$ROOT/views/partials/client-header.php"
grep -Fq '# custom Apache setting retained' "$ROOT/.htaccess"
grep -Fq 'portal.webmanifest?v=2' "$ROOT/views/partials/client-header.php"
grep -Fq 'portal.webmanifest?v=2' "$ROOT/views/partials/header.php"
cp "$ROOT/.htaccess" "$TEMP/installed.htaccess"
cp "$ROOT/views/partials/client-header.php" "$TEMP/installed-header.php"
bash scripts/deploy_suite_pwa.sh --apply
cmp "$ROOT/.htaccess" "$TEMP/installed.htaccess"
cmp "$ROOT/views/partials/client-header.php" "$TEMP/installed-header.php"
echo 'PASS: app upgrade, public MIME verification, rollback, custom header preservation and repeat deployment'
