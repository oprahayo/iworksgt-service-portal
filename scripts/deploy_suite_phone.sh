#!/usr/bin/env bash
# Lightweight suite launcher; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=4c909476d5c277cdf9de9bf61110ba7b9519c6f9
OLD_MOTION=cc9c95451ca6c14d9f02fe67ced1c263c2a61c08
RELEASE=ecd885957bbbd39efe29b8182483a30f4ae3fe69
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root missing'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$p"; break; fi
done
"$PHP" -r 'if(PHP_VERSION_ID<80200||!extension_loaded("pdo_mysql")||!extension_loaded("mbstring"))exit(3);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0; PHASE=startup
NEW=(assets/css/suite-phone.css assets/js/suite-install.js)
PATCHED=(assets/css/suite-motion.css views/partials/portal-transition-head.php views/partials/client-header.php views/partials/suite-launcher.php assets/js/suite-launcher.js views/business-invoicing.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
 rc=$?
 trap - EXIT
 if (( rc!=0 )); then echo "BLOCK: $PHASE (exit $rc)" >&2; fi
 if (( STARTED==1 && rc!=0 )); then
   tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "Manual restore required: $BACKUP"
   for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f"; done
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$ALOCK" "$LOCK" || true
 exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.suite-phone.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks phone-first app and invoicing repair: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  assets/css/suite-phone.css|assets/js/suite-install.js)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: existing custom file $f"; exit 3; fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  *)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then
     baseline="$BASE"; [[ "$f" != assets/css/suite-motion.css ]] || baseline="$OLD_MOTION"
     fetch "$baseline" "$f" "$WORK/base/$f"
     diff -u "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
     if cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
     elif patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then echo "Already updated: $f"
     else patch --force --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: source drift $f; production unchanged. Install preceding mobile refinement first."; exit 3; }; fi
     patch --force --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1 || { echo "BLOCK: staged patch verification failed $f"; exit 3; }
   fi;;
 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='mobile app integration checks'
[[ -f "$ROOT/views/partials/mobile-suite-nav.php" && -f "$ROOT/assets/css/mobile-suite.css" && -f "$ROOT/portal.webmanifest" && -f "$ROOT/portal-sw.js" ]] || { echo 'BLOCK: install preceding mobile update first'; exit 3; }
grep -Fq 'mobile-suite-nav.php' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-phone.css?v=1' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-install.js?v=1' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-motion.css?v=2' "$WORK/stage/views/partials/portal-transition-head.php"
grep -Fq 'iwInstallApp' "$WORK/stage/views/partials/suite-launcher.php"
! grep -Fq 'view-transition-name:iw-workspace' "$WORK/stage/assets/css/suite-motion.css" || { echo 'BLOCK: obsolete animation layer remains'; exit 3; }
echo 'PASS: phone shell and existing app manifest; no database changes'
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/suite-phone-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.suite-phone.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE='HTTP protection'
for f in business-hub.php business-invoicing.php admin-business-hub.php; do
 status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$f")"
 case "$status" in 302|303|401|403) echo "PASS: protected $f HTTP $status";; *) echo "BLOCK: $f HTTP $status"; exit 3;; esac
done
STARTED=0
echo "SUCCESS: phone-first app and invoicing repair installed; customer data and pilot access unchanged. Backup: $BACKUP"
