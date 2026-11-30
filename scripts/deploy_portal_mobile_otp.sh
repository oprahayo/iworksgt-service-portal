#!/usr/bin/env bash
# Combined scoped OTP and portal mobile UI release, no data/schema changes.
set -Eeuo pipefail
umask 077
SHA="${1:-}"; RUN="${2:-}"
[[ "$SHA" =~ ^[a-f0-9]{40}$ && "$RUN" =~ ^[0-9]+$ ]] || { echo "BLOCK immutable SHA and CI run required"; exit 3; }
BASE=fc0a48feaf52e9500eaf69993ef06a214ae822d1
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ -f "$ROOT/app/config.php" && -f "$ROOT/index.php" ]] || { echo "BLOCK portal root not found"; exit 3; }
OPS="$HOME/iworks-release-operations"; mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.academy-release-lock"; mkdir "$LOCK" || { echo "BLOCK another release running"; exit 3; }
WORK=""; BACKUP=""; STARTED=0
finish(){
 local rc=$?
 if [[ "$STARTED" == 1 ]]; then
  echo "Restoring original templates and styles."
  [[ ! -s "$WORK/existing" ]] || tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "WARNING restore manually from $BACKUP"
  while IFS= read -r f; do rm -f "$ROOT/$f"; done < "$WORK/added"
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"; rmdir "$LOCK" || true; return "$rc"
}
trap finish EXIT
trap 'echo "BLOCK installer failed at line $LINENO"' ERR
WORK="$(mktemp -d "$OPS/portal-mobile-stage-XXXXXXXX")"
PHP=php
for candidate in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do if [[ -x "$candidate" ]]; then PHP="$candidate"; break; fi; done
echo "=== iWorks compact OTP and mobile workspace ==="
curl -fsSL --retry 2 -H "Cache-Control: no-cache" "https://api.github.com/repos/oprahayo/iworksgt-service-portal/actions/runs/$RUN?fresh=$(date +%s)" -o "$WORK/ci.json"
"$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);if(($j["name"]??"")==="CI"&&($j["head_sha"]??"")===$argv[2]&&($j["conclusion"]??"")==="success")exit(0);fwrite(STDERR,"BLOCK pinned CI: ".($j["status"]??"unknown")." / ".($j["conclusion"]??"pending")."\n");exit(3);' "$WORK/ci.json" "$SHA"
echo "PASS pinned CI"
mkdir -p "$WORK/helpers"
for helper in patch_mobile_auth_layout.php patch_portal_mobile_header.php; do
 curl -fsSL --retry 2 "$REPO/$SHA/scripts/$helper" -o "$WORK/helpers/$helper"
 "$PHP" -l "$WORK/helpers/$helper"
done
: > "$WORK/existing"; : > "$WORK/added"; : > "$WORK/changes"
for f in assets/css/auth-standalone.css assets/css/portal-mobile-workspace.css views/partials/portal-account-menu.php views/otp.php views/partials/header.php views/partials/client-header.php views/partials/footer.php views/job.php; do
 echo "Checking $f"
 [[ ! -L "$ROOT/$f" && -d "$(dirname "$ROOT/$f")" ]] || { echo "BLOCK unexpected path $f"; exit 3; }
 mkdir -p "$WORK/target/$(dirname "$f")" "$WORK/stage/$(dirname "$f")"
 curl -fsSL --retry 2 "$REPO/$SHA/$f" -o "$WORK/target/$f"
 if [[ -f "$ROOT/$f" ]] && cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "PASS already current $f"; continue; fi
 case "$f" in
  assets/css/auth-standalone.css|assets/css/portal-mobile-workspace.css|views/partials/portal-account-menu.php)
   [[ ! -e "$ROOT/$f" ]] || { echo "BLOCK unexpected custom file $f"; exit 3; }
   cp "$WORK/target/$f" "$WORK/stage/$f"; echo "$f" >> "$WORK/added";;
  views/partials/header.php)
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK missing live header"; exit 3; }
   "$PHP" "$WORK/helpers/patch_portal_mobile_header.php" "$ROOT/$f" "$WORK/stage/$f"
   echo "PASS precise header anchor merge"
   echo "$f" >> "$WORK/existing";;
  *)
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK missing live template $f"; exit 3; }
   curl -fsSL --retry 2 "$REPO/$BASE/$f" -o "$WORK/base"
   if cmp -s "$ROOT/$f" "$WORK/base"; then cp "$WORK/target/$f" "$WORK/stage/$f"
   else
    cp "$ROOT/$f" "$WORK/stage/$f"
    if [[ "$f" == views/partials/footer.php ]]; then
      "$PHP" "$WORK/helpers/patch_mobile_auth_layout.php" footer "$ROOT/$f" "$WORK/stage/$f"
    fi
    code=0; diff -u --label "$f" --label "$f" "$WORK/base" "$WORK/target/$f" > "$WORK/change.diff" || code=$?
    [[ "$code" == 1 ]] || { echo "BLOCK invalid source diff $f"; exit 3; }
    patch --batch --forward --fuzz=0 "$WORK/stage/$f" "$WORK/change.diff" > "$WORK/patch.log" || { echo "BLOCK overlapping live changes $f; no files changed"; cat "$WORK/patch.log"; exit 3; }
    echo "PASS exact-context source merge: $f"
   fi
   echo "$f" >> "$WORK/existing";;
 esac
 case "$f" in *.php) "$PHP" -l "$WORK/stage/$f";; esac
 echo "$f" >> "$WORK/changes"
done
BACKUP="$(mktemp -d "$OPS/portal-mobile-backup-XXXXXXXX")"
if [[ -s "$WORK/existing" ]]; then tar -czf "$BACKUP/source.tgz" -C "$ROOT" -T "$WORK/existing"; tar -tzf "$BACKUP/source.tgz" >/dev/null; fi
cp "$WORK/added" "$BACKUP/added.txt"; cp "$WORK/changes" "$BACKUP/changed.txt"
STARTED=1
while IFS= read -r f; do
 stage="$(mktemp "$(dirname "$ROOT/$f")/.portal-mobile-XXXXXXXX")"
 cat "$WORK/stage/$f" > "$stage"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$stage"; else chmod 0644 "$stage"; fi
 mv -f "$stage" "$ROOT/$f"; cmp -s "$ROOT/$f" "$WORK/stage/$f"
done < "$WORK/changes"
for page in login register; do
 curl -fsSL --max-time 35 "https://portal.iworksgt.com/index.php?page=$page" -o "$WORK/auth.html"
 grep -Fq "name=\"csrf_token\"" "$WORK/auth.html" || { echo "BLOCK $page authentication form missing"; exit 3; }
 grep -Fq 'id="iwGuestAccountLayout"' "$WORK/auth.html" || { echo "BLOCK $page critical auth CSS missing"; exit 3; }
done
for page in job profile notifications otp; do
 status="$(curl -sS --max-time 35 -o "$WORK/response" -w "%{http_code}" "https://portal.iworksgt.com/index.php?page=$page&id=1")"
 case "$status" in 301|302|303|307|308|401|403) ;; *) echo "BLOCK unauthenticated route $page returned $status"; exit 3;; esac
done
STARTED=0
echo "PASS compact OTP, mobile sidebar, account dropdown, job files and preview installed. Private backup: $BACKUP"
echo "Authentication, permissions, customer records and invoices unchanged."
