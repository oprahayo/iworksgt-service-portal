#!/usr/bin/env bash
# Install only the international address catalogue and dependent form controls.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
RELEASE="${2:-}"
[[ "$MODE" == --check || "$MODE" == --apply ]] && [[ "$RELEASE" =~ ^[0-9a-f]{40}$ ]] || { echo 'Usage: deploy_portal_geography.sh --check|--apply COMMIT_SHA'; exit 2; }
BASE=093655fffb9d78c925d451a4e0c9f44de30c155e
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root not found'; exit 3; }
for cmd in curl diff patch tar mktemp cmp sha256sum; do command -v "$cmd" >/dev/null; done
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(PHP_VERSION_ID>=80200?0:1);'; then PHP="$p"; break; fi
done
"$PHP" -r 'exit(PHP_VERSION_ID>=80200?0:1);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0; PHASE=startup
FILES=(app/portal-geography.json views/partials/portal-region-control.js app/helpers.php views/register.php views/users.php views/profile.php views/client-profile.php)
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
WORK="$(mktemp -d "$OPS/.geo.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 90 "$REPO/$1/$2" -o "$3"; }
# The script itself is downloaded from an immutable commit. These checksums
# ensure it can only install its paired, previously reviewed application files.
cat > "$WORK/hashes" <<'HASHES'
aa86d035cc7c64f6077d33486444017b01dad08dd4bf725af3598b38fd05b230  app/portal-geography.json
4e23d557388034299a5a2f6c0d73e307b2859ba4babd6004e6f8ef0d75924598  views/partials/portal-region-control.js
c39cbc1249619fe8ca9520db8da05dad9e2bca5518a77c4935cfc144b3b299f3  app/helpers.php
a7c287f2a7730e5c1e749cbd68727e80eec0aa1de42fd4434265e74489cadbbb  views/register.php
42a6c041e9ba0b3252bd10f3192760e292f1b739defda604c7f6c0f8c3705d3b  views/users.php
0cb79ab46d97386a9cd6ac2a72592335b7fa7931c8ffc53dbb18164a921b4be0  views/profile.php
26d47de6b1b44308d9a52e97e1f269098defb2acad280be499359cd96a577ffe  views/client-profile.php
HASHES
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$ROOT/$parent")" == "$ROOT/$parent" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$parent" "$WORK/original/$parent"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
done
PHASE=checksums
(cd "$WORK/target"; sha256sum --strict -c "$WORK/hashes")
# Registration has shipped with several different phone-widget layouts.
# Reconcile the exact region controller only, never its neighboring scripts.
cat > "$WORK/register-region.php" <<'PHP'
<?php
declare(strict_types=1);
function fail(string $why): never {
    fwrite(STDERR, "BLOCK: registration region: ".$why."\n");
    exit(3);
}
function getSource(string $path): string {
    $data = file_get_contents($path);
    if ($data === false) fail('cannot read staged source');
    return $data;
}
function block(string $source, string $start, string $end): string {
    if (substr_count($source, $start) !== 1) fail('unexpected pinned block start');
    $first = strpos($source, $start);
    $last = strpos($source, $end, $first);
    if ($last === false) fail('unexpected pinned block end');
    return substr($source, $first, $last - $first);
}
$base = getSource($argv[1]);
$target = getSource($argv[2]);
$live = getSource($argv[3]);
$end = "\n\n  var panel = document.querySelector('.iw-auth-register');";
$old = block($base, "  var country = document.getElementById('iwCountry');", $end);
$new = block($target, "  <?php require __DIR__ . '/partials/portal-region-control.js'; ?>", $end);
if (!str_contains($old, 'function setStates()') ||
    !str_contains($new, "iwBindRegion(document.getElementById('iwCountry'), document.getElementById('iwState'), countries);")) {
    fail('unrecognized pinned controller');
}
// Require the same country/state controls AND the catalogue declaration.
// Only the exact old region controller (including its change handler) is replaced.
foreach (['id="iwCountry"', 'id="iwState"', 'name="state_region"', 'name="country"',
          'var countries = <?= json_encode($stateMap,'] as $required) {
    if (substr_count($live, $required) !== 1) fail('missing or ambiguous form anchor: '.$required);
}
$oldCRLF = str_replace("\n", "\r\n", $old);
$newCRLF = str_replace("\n", "\r\n", $new);
$matches = substr_count($live, $old) + substr_count($live, $oldCRLF);
$installed = substr_count($live, $new) + substr_count($live, $newCRLF);
if ($matches === 1 && $installed === 0 &&
    substr_count($live, 'function setStates()') === 1 &&
    substr_count($live, 'portal-region-control.js') === 0) {
    $replacement = str_replace([$old, $oldCRLF], [$new, $newCRLF], $live, $count);
    if ($count !== 1) fail('ambiguous replacement');
    if (file_put_contents($argv[3], $replacement) === false) fail('staging write failed');
    echo "PASS: exact registration region upgrade; surrounding phone/auth/UI source preserved\n";
} elseif ($matches === 0 && $installed === 1 &&
           substr_count($live, 'function setStates()') === 0 &&
           substr_count($live, 'portal-region-control.js') === 1) {
    echo "PASS: exact registration region upgrade already present\n";
} else {
    fail('unknown or duplicate region controller; refusing to overwrite live customization');
}
PHP
CONFLICTS=()
for f in "${FILES[@]}"; do
 PHASE="reconcile $f"
 if [[ "$f" == app/portal-geography.json || "$f" == views/partials/portal-region-control.js ]]; then
  if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: unexpected existing $f"; exit 3; fi
  cp "$WORK/target/$f" "$WORK/stage/$f"
 else
  [[ -f "$ROOT/$f" ]] || { echo "BLOCK: missing $f"; exit 3; }
  cp "$ROOT/$f" "$WORK/stage/$f"
  fetch "$BASE" "$f" "$WORK/base/$f"
  if cmp -s "$ROOT/$f" "$WORK/target/$f"; then :
  elif [[ "$f" == views/register.php ]]; then
   # Deliberately independent of the adjacent phone selector and step-navigation markup.
   if ! "$PHP" -d display_errors=stderr "$WORK/register-region.php" "$WORK/base/$f" "$WORK/target/$f" "$WORK/stage/$f"; then
    CONFLICTS+=("$f"); sha256sum "$ROOT/$f"; continue
   fi
  elif cmp -s "$ROOT/$f" "$WORK/base/$f"; then cp "$WORK/target/$f" "$WORK/stage/$f"
  else
   code=0; diff -u --label "$f" --label "$f" "$WORK/base/$f" "$WORK/target/$f" > "$WORK/change.diff" || code=$?
   [[ "$code" == 1 ]] || { echo "BLOCK: no patch for $f"; exit 3; }
   if patch --force --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then
    patch --force --fuzz=0 "$WORK/stage/$f" "$WORK/change.diff" >/dev/null
    echo "PASS: preserved unrelated local changes in $f"
   elif patch --force --reverse --fuzz=0 --dry-run "$WORK/stage/$f" "$WORK/change.diff" >/dev/null 2>&1; then
    echo "PASS: update already applied to $f"
   else
    echo "BLOCK: overlapping production changes in $f; production unchanged"
    CONFLICTS+=("$f"); sha256sum "$ROOT/$f"; continue
   fi
  fi
 fi
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE=reconciliation
if (( ${#CONFLICTS[@]} )); then
 printf 'BLOCK: conflicting file: %s\n' "${CONFLICTS[@]}"
 exit 3
fi
PHASE=integration
"$PHP" -r 'require $argv[1];$r=portal_state_options_map();if(count(portal_country_options())!==249||count($r["NG"])!==37||count($r["US"])!==51||!in_array("Texas",$r["US"],true)||!in_array("Catalonia",$r["ES"],true)||!in_array("Nunavut",$r["CA"],true)||portal_state_options("unknown")!==[])exit(3);echo "PASS: staged international geography\n";' "$WORK/stage/app/helpers.php"
for f in views/register.php views/users.php views/profile.php views/client-profile.php; do grep -Fq 'portal-region-control.js' "$WORK/stage/$f"; grep -Fq 'iwBindRegion(' "$WORK/stage/$f"; done
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/geography-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.geo.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE='HTTP registration smoke check'
curl -fsSL --max-time 30 'https://portal.iworksgt.com/index.php?page=register' -o "$WORK/register.html"
grep -Fq 'iwBindRegion(' "$WORK/register.html"
grep -Fq 'Catalonia' "$WORK/register.html"
grep -Fq 'Texas' "$WORK/register.html"
STARTED=0
echo "SUCCESS: international country and region catalogue installed. Backup: $BACKUP"
