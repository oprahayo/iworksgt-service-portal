#!/usr/bin/env bash
# Independent template-only patch. Never changes auth handlers or DB.
set -Eeuo pipefail
umask 077
SHA="${1:-}"
RUN="${2:-}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ && "$RUN" =~ ^[0-9]+$ ]] || { echo 'BLOCK immutable SHA and CI run required'; exit 3; }
BASE=fc0a48feaf52e9500eaf69993ef06a214ae822d1
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$HOME/public_html/portal.iworksgt.com"
FILE="$ROOT/views/otp.php"
[[ -f "$ROOT/app/config.php" && -f "$FILE" && ! -L "$FILE" ]] || { echo 'BLOCK portal OTP template missing'; exit 3; }
OPS="$HOME/iworks-release-operations"; mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.academy-release-lock"; mkdir "$LOCK" || { echo 'BLOCK another release running'; exit 3; }
WORK=""; BACKUP=""; STAGE=""; STARTED=0
finish(){
 local rc=$?
 if [[ "$STARTED" == 1 ]]; then cp -p "$BACKUP/otp.php" "$FILE" || echo "WARNING restore manually from $BACKUP"; fi
 [[ -z "$STAGE" ]] || rm -f "$STAGE"
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$LOCK" || true
 return "$rc"
}
trap finish EXIT
trap 'echo "BLOCK installer failed at line $LINENO"' ERR
WORK="$(mktemp -d "$OPS/otp-layout-stage-XXXXXXXX")"
PHP=php
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$candidate" ]]; then PHP="$candidate"; break; fi
done
echo '=== iWorks compact email verification ==='
curl -fsSL --retry 2 -H 'Cache-Control: no-cache' "https://api.github.com/repos/oprahayo/iworksgt-service-portal/actions/runs/$RUN?fresh=$(date +%s)" -o "$WORK/ci.json"
"$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);if(($j["name"]??"")==="CI"&&($j["head_sha"]??"")===$argv[2]&&($j["conclusion"]??"")==="success")exit(0);fwrite(STDERR,"BLOCK pinned CI: ".($j["status"]??"unknown")." / ".($j["conclusion"]??"pending")."\n");exit(3);' "$WORK/ci.json" "$SHA"
echo 'PASS pinned CI'
curl -fsSL --retry 2 "$REPO/$SHA/views/otp.php" -o "$WORK/target.php"
"$PHP" -l "$WORK/target.php"
if cmp -s "$FILE" "$WORK/target.php"; then echo 'PASS compact OTP already installed'; exit 0; fi
curl -fsSL --retry 2 "$REPO/$BASE/views/otp.php" -o "$WORK/base.php"
if ! cmp -s "$FILE" "$WORK/base.php"; then echo 'BLOCK OTP template differs from expected base; no files changed'; exit 3; fi
BACKUP="$(mktemp -d "$OPS/otp-layout-backup-XXXXXXXX")"
cp -p "$FILE" "$BACKUP/otp.php"
STAGE="$(mktemp "$ROOT/views/.otp-layout-XXXXXXXX")"
cat "$WORK/target.php" > "$STAGE"; chmod --reference="$FILE" "$STAGE"
STARTED=1
mv -f "$STAGE" "$FILE"; STAGE=""
cmp -s "$FILE" "$WORK/target.php"
"$PHP" -l "$FILE"
STARTED=0
echo "PASS compact OTP installed. Private backup: $BACKUP"
echo 'Authentication, expiry, CSRF, trusted-device and resend rules unchanged.'
