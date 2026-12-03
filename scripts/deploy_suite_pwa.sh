#!/usr/bin/env bash
# Independent PWA upgrade. No database changes, no private page caching.
set -Eeuo pipefail
umask 077
MODE="${1:---check}"
[[ "$MODE" == --check || "$MODE" == --apply ]] || { echo 'Use --check or --apply'; exit 2; }
BASE=3af54f991a8ff8ddbae0ff73c9bff6a3667e198c
RELEASE=96aee2149b3488cac45ad6db107c0c6ec263d516
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ "$ROOT" == "$HOME/public_html/"* && -f "$ROOT/app/bootstrap.php" ]] || { echo 'BLOCK: portal root missing'; exit 3; }
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]]; then PHP="$p"; break; fi
done
"$PHP" -r 'if(PHP_VERSION_ID<80200)exit(3);'
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
LOCK="$OPS/.release-lock"; ALOCK="$OPS/.academy-release-lock"
mkdir "$LOCK" || { echo 'BLOCK: another release running'; exit 3; }
if ! mkdir "$ALOCK"; then rmdir "$LOCK"; exit 3; fi
WORK=""; BACKUP=""; STARTED=0; PHASE=startup
FILES=(assets/branding/iworks-app-180.png assets/branding/iworks-app-192.png assets/branding/iworks-app-512.png portal.webmanifest portal-sw.js assets/js/suite-install.js views/partials/client-header.php views/partials/header.php .htaccess)
PRESENT=(); ABSENT=()
finish(){
 rc=$?
 trap - EXIT
 if (( rc!=0 )); then echo "BLOCK: $PHASE (exit $rc)" >&2; fi
 if (( STARTED==1 && rc!=0 )); then
   tar -xzf "$BACKUP/source.tgz" -C "$ROOT" || echo "Manual restore required: $BACKUP"
   for f in "${ABSENT[@]}"; do rm -f -- "$ROOT/$f"; done
   echo 'Previous release restored.'
 fi
 [[ -z "$WORK" ]] || rm -rf "$WORK"
 rmdir "$ALOCK" "$LOCK" || true
 exit "$rc"
}
trap finish EXIT
WORK="$(mktemp -d "$OPS/.suite-pwa.XXXXXXXX")"
mkdir -p "$WORK"/{stage,target,original}
fetch(){ mkdir -p "$(dirname "$3")"; curl -fsSL --retry 2 --max-time 100 "$REPO/$1/$2" -o "$3"; }
echo "iWorks installable app: $MODE"
# A release can be applied to a production header with unrelated branding changes.
cat > "$WORK/header.php" <<'PHP'
<?php
declare(strict_types=1);
try{
 $file=$argv[1];$source=file_get_contents($file);
 if($source===false||substr_count($source,'</head>')!==1)throw new RuntimeException('Invalid header');
 [$head,$body]=explode('</head>',$source,2);
 $tags=[
  '~<link\b[^>]*\brel\s*=\s*["\x27]manifest["\x27][^>]*>~i'=>'<link rel="manifest" href="/portal.webmanifest?v=2">',
  '~<link\b[^>]*\brel\s*=\s*["\x27]apple-touch-icon["\x27][^>]*>~i'=>'<link rel="apple-touch-icon" sizes="180x180" href="/assets/branding/iworks-app-180.png">',
  '~<meta\b[^>]*\bname\s*=\s*["\x27]apple-mobile-web-app-capable["\x27][^>]*>~i'=>'<meta name="apple-mobile-web-app-capable" content="yes">',
  '~<meta\b[^>]*\bname\s*=\s*["\x27]apple-mobile-web-app-status-bar-style["\x27][^>]*>~i'=>'<meta name="apple-mobile-web-app-status-bar-style" content="default">',
  '~<script\b[^>]*\bsrc\s*=\s*["\x27](?:/)?assets/js/suite-install\.js(?:\?v=[0-9]+)?["\x27][^>]*>\s*</script>~i'=>'<script src="/assets/js/suite-install.js?v=2" defer></script>'
 ];
 foreach($tags as $pattern=>$tag){
  $n=preg_match_all($pattern,$head,$matches);
  if($n>1)throw new RuntimeException('Duplicate install metadata');
  if($n===1){
   if(str_contains($tag,'rel="manifest"')&&!str_contains($matches[0][0],'/portal.webmanifest'))throw new RuntimeException('Custom manifest already configured');
   $head=str_replace($matches[0][0],$tag,$head);
  }else $head=rtrim($head)."\n  ".$tag."\n";
 }
 if(file_put_contents($file,$head.'</head>'.$body)===false)throw new RuntimeException('Staging write failed');
}catch(Throwable $e){fwrite(STDERR,"BLOCK: header: ".$e->getMessage()."\n");exit(3);}
PHP
for f in "${FILES[@]}"; do
 PHASE="stage $f"; echo "Checking: $f"
 parent="$(dirname "$f")"; expected="$ROOT"; [[ "$parent" == . ]] || expected="$ROOT/$parent"
 [[ ! -L "$ROOT/$f" && "$(readlink -f "$(dirname "$ROOT/$f")")" == "$expected" ]] || exit 3
 mkdir -p "$WORK/stage/$(dirname "$f")" "$WORK/original/$(dirname "$f")"
 if [[ -f "$ROOT/$f" ]]; then PRESENT+=("$f"); cp -p "$ROOT/$f" "$WORK/original/$f"; elif [[ -e "$ROOT/$f" ]]; then exit 3; else ABSENT+=("$f"); fi
 case "$f" in
  views/partials/*)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   "$PHP" -d display_errors=stderr "$WORK/header.php" "$WORK/stage/$f"
   "$PHP" -l "$WORK/stage/$f";;
  .htaccess)
   [[ -f "$ROOT/$f" ]] || { echo 'BLOCK: existing protected .htaccess missing'; exit 3; }
   cp "$ROOT/$f" "$WORK/stage/$f"
   if ! grep -Fxq '# BEGIN IWORKS PWA ASSET TYPES' "$WORK/stage/$f"; then
     cat >> "$WORK/stage/$f" <<'APACHE'

# BEGIN IWORKS PWA ASSET TYPES
<IfModule mod_mime.c>
  AddType application/manifest+json .webmanifest
</IfModule>
<IfModule mod_headers.c>
  <FilesMatch "^(portal\.webmanifest|portal-sw\.js)$">
    Header set Cache-Control "no-cache, must-revalidate"
  </FilesMatch>
</IfModule>
# END IWORKS PWA ASSET TYPES
APACHE
   fi
   grep -Fxq '# END IWORKS PWA ASSET TYPES' "$WORK/stage/$f";;
  portal-sw.js)
   if [[ -f "$ROOT/$f" ]]; then cp "$ROOT/$f" "$WORK/stage/$f"; else fetch "$RELEASE" "$f" "$WORK/stage/$f"; fi;;
  *)
   fetch "$RELEASE" "$f" "$WORK/stage/$f"
   if [[ -f "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/stage/$f"; then
     case "$f" in portal.webmanifest|assets/js/suite-install.js)
       fetch "$BASE" "$f" "$WORK/old"
       cmp -s "$ROOT/$f" "$WORK/old" || { echo "BLOCK: unrecognized existing $f; production unchanged"; exit 3; };;
     *) echo "BLOCK: existing custom asset $f"; exit 3;;
     esac
   fi;;
 esac
done
PHASE='manifest and icons'
"$PHP" -d display_errors=stderr -r '
$root=$argv[1];$m=json_decode(file_get_contents($root."/portal.webmanifest"),true,512,JSON_THROW_ON_ERROR);
if($m["id"]!=="/index.php"||$m["start_url"]!=="/index.php"||$m["display"]!=="standalone")throw new RuntimeException("Invalid app identity");
foreach([180,192,512] as $n){$file=$root."/assets/branding/iworks-app-".$n.".png";$info=getimagesize($file);if(!$info||$info[0]!==$n||$info[1]!==$n||$info["mime"]!=="image/png")throw new RuntimeException("Invalid icon ".$n);}
echo "PASS: standalone manifest and three correctly sized icons\n";' "$WORK/stage"
if command -v node >/dev/null; then node --check "$WORK/stage/assets/js/suite-install.js"; node --check "$WORK/stage/portal-sw.js"; fi
if [[ "$MODE" == --check ]]; then echo 'CHECK PASSED: no production changes'; exit 0; fi
PHASE=backup
BACKUP="$(mktemp -d "$OPS/suite-pwa-backup-XXXXXXXX")"; chmod 0700 "$BACKUP"
tar -czf "$BACKUP/source.tgz" -C "$ROOT" "${PRESENT[@]}"
tar -tzf "$BACKUP/source.tgz" >/dev/null
for f in "${PRESENT[@]}"; do cmp -s "$ROOT/$f" "$WORK/original/$f" || { echo "BLOCK: concurrent edit $f"; exit 3; }; done
for f in "${ABSENT[@]}"; do [[ ! -e "$ROOT/$f" && ! -L "$ROOT/$f" ]]; done
STARTED=1
for f in "${FILES[@]}"; do
 PHASE="install $f"
 temp="$(mktemp "$(dirname "$ROOT/$f")/.suite-pwa.XXXXXX")"
 cat "$WORK/stage/$f" > "$temp"
 if [[ -f "$ROOT/$f" ]]; then chmod --reference="$ROOT/$f" "$temp"; else chmod 0644 "$temp"; fi
 mv -f "$temp" "$ROOT/$f"
 cmp -s "$ROOT/$f" "$WORK/stage/$f"
 echo "Installed: $f"
done
PHASE='public asset HTTP checks'
for f in portal.webmanifest portal-sw.js assets/branding/iworks-app-180.png assets/branding/iworks-app-192.png assets/branding/iworks-app-512.png assets/js/suite-install.js; do
 result="$(curl -sS --max-time 30 -o "$WORK/http" -w '%{http_code} %{content_type}' "https://portal.iworksgt.com/$f?verify=$(date +%s)")"
 case "$f:$result" in
  portal.webmanifest:200\ application/manifest+json*|portal.webmanifest:200\ application/json*|*.js:200\ application/javascript*|*.js:200\ text/javascript*|*.png:200\ image/png*) ;;
  *) echo "BLOCK: public asset $f returned $result"; exit 3;;
 esac
 cmp -s "$WORK/http" "$WORK/stage/$f" || { echo "BLOCK: public content differs for $f"; exit 3; }
 echo "PASS: $f $result"
done
PHASE='protected app routes'
for f in business-hub.php business-invoicing.php; do
 status="$(curl -sS --max-time 25 -o /dev/null -w '%{http_code}' "https://portal.iworksgt.com/$f")"
 case "$status" in 302|303|401|403) echo "PASS: protected $f HTTP $status";; *) echo "BLOCK: $f HTTP $status"; exit 3;; esac
done
STARTED=0
echo "SUCCESS: iWorks installable app updated. Private data unchanged. Backup: $BACKUP"
