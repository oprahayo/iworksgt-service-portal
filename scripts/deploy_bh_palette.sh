#!/usr/bin/env bash
# Sales register UI only; no database migrations or pilot changes.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=8edb25d0021f4b83be6e87de83069b8eb3b10745
RELEASE=b92d4d851fb3785244d73a04ded94d3edffd3a24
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
NEW=(assets/css/bh-color-palette.css)
PATCHED=(assets/js/bh-template-picker.js views/business-invoicing.php)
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
WORK="$(mktemp -d "$OPS/.bh-palette.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,base,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks color palette: $MODE"
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 fetch "$RELEASE" "$f" "$WORK/target/$f"
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; else ABSENT+=("$f"); fi
 case "$f" in
  assets/css/bh-color-palette.css)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: existing custom palette stylesheet"; exit 3; fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  assets/js/bh-template-picker.js)
   [[ -f "$ROOT/$f" ]] || { echo "BLOCK: existing template picker missing"; exit 3; }
   fetch "$BASE" "$f" "$WORK/base/$f"
   if ! cmp -s "$ROOT/$f" "$WORK/target/$f" && ! cmp -s "$ROOT/$f" "$WORK/base/$f"; then echo "BLOCK: unrecognized template picker";exit 3;fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/business-invoicing.php)
   [[ -f "$ROOT/$f" ]] || exit 3
   fetch "$BASE" "$f" "$WORK/base/$f"
   cp "$ROOT/$f" "$WORK/stage/$f"
   cat > "$WORK/patch-palette.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 [$unused,$file,$base,$target]=$argv;
 $s=file_get_contents($file);$old=file_get_contents($base);$new=file_get_contents($target);
 if($s===false||$old===false||$new===false)throw new RuntimeException('Template unreadable');
 $pattern='~<fieldset class="col-12 bh-color-field">[\s\S]*?</fieldset>~';
 $get=static function(string $source)use($pattern):string{
  if(preg_match_all($pattern,$source,$matches)!==1)throw new RuntimeException('Expected exactly one color field');
  return $matches[0][0];
 };
 $field=$get($s);$before=$get($old);$after=$get($new);
 if($field!==$before&&$field!==$after)throw new RuntimeException('Unrecognized color field; existing changes preserved');
 $s=str_replace($field,$after,$s);
 $style='<link rel="stylesheet" href="assets/css/bh-color-palette.css?v=1">';
 if(!str_contains($s,$style)){
  if(str_contains($s,'bh-color-palette.css'))throw new RuntimeException('Different palette stylesheet');
  $s=preg_replace_callback('~<link rel="stylesheet" href="assets/css/bh-invoicing\.css\?v=[0-9]+">~',static fn($m)=>$m[0]."\n".$style,$s,-1,$n);
  if($n!==1)throw new RuntimeException('Existing invoice stylesheet anchor missing');
 }
 $s=str_replace('bh-template-picker.js?v=2','bh-template-picker.js?v=3',$s);
 if(substr_count($s,'bh-template-picker.js?v=3')!==1||substr_count($s,$style)!==1)throw new RuntimeException('Asset version conflict');
 if(file_put_contents($file,$s)===false)throw new RuntimeException('Cannot write staged template');
 echo "PASS: color field updated without altering sales layout or other invoice fields\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: palette: ".$e->getMessage()."\n");exit(3);}
PHP
   "$PHP" -d display_errors=stderr "$WORK/patch-palette.php" "$WORK/stage/$f" "$WORK/base/$f" "$WORK/target/$f";;

 esac
 case "$f" in *.php) "$PHP" -d display_errors=stderr -l "$WORK/stage/$f";; *.js) if command -v node >/dev/null; then node --check "$WORK/stage/$f"; fi;; esac
done
PHASE='palette integration checks'
grep -Fq 'bhColorHex' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'bh-color-palette.css?v=1' "$WORK/stage/views/business-invoicing.php"
grep -Fq 'bh-template-picker.js?v=3' "$WORK/stage/views/business-invoicing.php"
echo 'PASS: palette assets integrated; no database changes'
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/bh-palette-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.bh-palette.XXXXXX")"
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
echo "SUCCESS: brand color palette installed; customer data and pilot access unchanged. Backup: $BACKUP"
