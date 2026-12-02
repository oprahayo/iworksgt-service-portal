#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=5b82406237a9e6150243f96c8ee7429fcb2abd82
RELEASE=e550240f4f2be97743884e3d5d861a878fd90218
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
PUBLIC="$(readlink -f "$HOME/public_html")"
ROOT="$(readlink -f "$PUBLIC/portal.iworksgt.com")"
[[ "$ROOT" == "$PUBLIC/"* && -f "$ROOT/app/config.php" && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root not found'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
  if [[ -x "$p" ]]; then PHP="$p"; break; fi
done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200?0:1);'
for tool in curl patch diff tar cmp mktemp; do command -v "$tool" >/dev/null; done
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" 2>/dev/null || { echo 'BLOCK: active portal release lock'; exit 3; }
if ! mkdir "$ALOCK" 2>/dev/null; then rmdir "$LOCK"; echo 'BLOCK: active Academy release lock'; exit 3; fi
WORK=""; BACKUP=""; STARTED=0
NEW=(app/registration_phone_codes.json app/registration_phone.php)
PATCHED=(views/register.php index.php)
FILES=("${NEW[@]}" "${PATCHED[@]}")
PRESENT=(); ABSENT=()
finish(){
  local rc=$?
  trap - EXIT
  if (( rc != 0 && STARTED == 1 )); then
    echo 'ROLLBACK: restoring registration files.'
    if ! tar -xzf "$BACKUP/portal.tar.gz" -C "$ROOT"; then echo "BLOCK: manual restore required from $BACKUP"; fi
    for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f" || true; done
  fi
  [[ -z "$WORK" ]] || rm -rf -- "$WORK"
  rmdir "$ALOCK" "$LOCK" || true
  exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.registration-phone-stage.XXXXXXXX")"
mkdir -p "$WORK"/{stage,release,base}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 "$REPO/$1/$2" -o "$3"; }
for f in "${FILES[@]}"; do
  dir="$(dirname "$f")"; expected="$ROOT"; [[ "$dir" == . ]] || expected="$ROOT/$dir"
  [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" && -d "$expected" ]] || { echo "BLOCK: unsafe path $f"; exit 3; }
  fetch "$RELEASE" "$f" "$WORK/release/$f"
  mkdir -p "$WORK/stage/$(dirname "$f")"
  if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); elif [[ -e "$ROOT/$f" ]]; then echo "BLOCK: unsafe file $f"; exit 3; else ABSENT+=("$f"); fi
done
for f in "${NEW[@]}"; do
  if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/release/$f"; then
    echo "BLOCK: unknown existing registration helper $f"; exit 3
  fi
  cp "$WORK/release/$f" "$WORK/stage/$f"
done
for f in "${PATCHED[@]}"; do
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing live file $f"; exit 3; }
  cp "$ROOT/$f" "$WORK/stage/$f"
  fetch "$BASE" "$f" "$WORK/base/$f"
  if cmp -s "$ROOT/$f" "$WORK/release/$f"; then continue; fi
  diff -u "$WORK/base/$f" "$WORK/release/$f" > "$WORK/change.patch" || [[ $? == 1 ]]
  if patch --batch --reverse --dry-run --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" >/dev/null 2>&1; then
    echo "PASS: patch already present $f"
  else
    patch --batch --forward --fuzz=0 "$WORK/stage/$f" < "$WORK/change.patch" || { echo "BLOCK: incompatible live registration source $f"; exit 3; }
  fi
done
for f in "${FILES[@]}"; do
  case "$f" in *.php) "$PHP" -l "$WORK/stage/$f";; esac
done
fetch "$RELEASE" tests/registration_phone_test.php "$WORK/stage/tests/registration_phone_test.php"
"$PHP" "$WORK/stage/tests/registration_phone_test.php"
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no portal files or database changed.'; exit 0; fi
BACKUP="$(mktemp -d "$OPS/registration-phone-backup.XXXXXXXX")"
tar -czf "$BACKUP/portal.tar.gz" -C "$ROOT" "${PRESENT[@]}"
STARTED=1
for f in "${FILES[@]}"; do
  tmp="$(mktemp "$ROOT/$(dirname "$f")/.registration-phone.XXXXXXXX")"
  cp "$WORK/stage/$f" "$tmp"
  if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$tmp"; else chmod 0644 "$tmp"; fi
  mv -f "$tmp" "$ROOT/$f"
  echo "Installed: $f"
done
curl -fsSL --max-time 25 'https://portal.iworksgt.com/index.php?page=register' -o "$WORK/register.html"
grep -q 'name="phone_region"' "$WORK/register.html" || { echo 'BLOCK: registration phone selector not visible'; exit 3; }
grep -q 'name="csrf_token"' "$WORK/register.html" || { echo 'BLOCK: registration CSRF field not visible'; exit 3; }
STARTED=0
echo "SUCCESS: international registration phone selector installed. Backup: $BACKUP"
echo 'No database migration, billing change or existing customer record modification.'
