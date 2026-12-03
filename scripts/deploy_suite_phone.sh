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
DEPENDENCIES=(views/partials/mobile-suite-nav.php assets/css/mobile-suite.css portal.webmanifest portal-sw.js)
FILES=("${DEPENDENCIES[@]}" "${NEW[@]}" "${PATCHED[@]}")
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
  views/partials/mobile-suite-nav.php|assets/css/mobile-suite.css|portal.webmanifest|portal-sw.js)
   if [[ -f "$ROOT/$f" ]]; then
     cp -p "$ROOT/$f" "$WORK/stage/$f"
     echo "PASS: existing dependency preserved: $f"
   elif [[ -e "$ROOT/$f" ]]; then
     echo "BLOCK: dependency is not a regular file: $f"; exit 3
   else
     cp "$WORK/target/$f" "$WORK/stage/$f"
     echo "READY: restore missing dependency: $f"
   fi;;
  assets/css/suite-phone.css|assets/js/suite-install.js)
   if [[ -e "$ROOT/$f" ]] && ! cmp -s "$ROOT/$f" "$WORK/target/$f"; then echo "BLOCK: existing custom file $f"; exit 3; fi
   cp "$WORK/target/$f" "$WORK/stage/$f";;
  views/partials/client-header.php)
   [[ -f "$ROOT/$f" ]] || exit 3
   cp "$ROOT/$f" "$WORK/stage/$f"
   # Change individual static head elements, not the surrounding branding/favicon markup.
   cat > "$WORK/patch-header.php" <<'PHP'
<?php
declare(strict_types=1);
try {
    $file=$argv[1];$source=file_get_contents($file);
    if($source===false)throw new RuntimeException('Header unreadable');
    if(substr_count($source,'</head>')!==1)throw new RuntimeException('Expected one closing head');
    [$head,$body]=explode('</head>',$source,2);
    $one=static function(string $pattern,string $label)use(&$head):array{
        $n=preg_match_all($pattern,$head,$matches,PREG_SET_ORDER);
        if($n!==1)throw new RuntimeException('Expected one '.$label.'; found '.(int)$n);
        return $matches[0];
    };
    $viewport=$one('~<meta\b[^>]*\bname\s*=\s*["\x27]viewport["\x27][^>]*>~i','viewport meta');
    $tag=$viewport[0];
    if(!preg_match('~\bviewport-fit\s*=\s*cover\b~i',$tag)){
        $new=preg_replace_callback('~(\bcontent\s*=\s*)(["\x27])([^"\x27]*)\2~i',static function($m){
            $value=preg_replace('~(?:^|,\s*)viewport-fit\s*=\s*[^,]+~i','',$m[3]);
            return $m[1].$m[2].rtrim($value," ,").', viewport-fit=cover'.$m[2];
        },$tag,-1,$count);
        if($count!==1)throw new RuntimeException('Viewport content missing');
        $head=str_replace($tag,$new,$head);
    }
    $insert=[];
    foreach(['theme-color'=>'#ffffff','apple-mobile-web-app-capable'=>'yes','apple-mobile-web-app-status-bar-style'=>'default'] as $name=>$value){
        $n=preg_match_all('~<meta\b[^>]*\bname\s*=\s*["\x27]'.preg_quote($name,'~').'["\x27][^>]*>~i',$head);
        if($n>1)throw new RuntimeException('Duplicate meta '.$name);
        if(!$n)$insert[]='<meta name="'.$name.'" content="'.$value.'">';
    }
    foreach(['manifest'=>'/portal.webmanifest','apple-touch-icon'=>'/assets/branding/iworks-favicon-180.png'] as $rel=>$href){
        $n=preg_match_all('~<link\b[^>]*\brel\s*=\s*["\x27]'.preg_quote($rel,'~').'["\x27][^>]*>~i',$head,$matches);
        if($rel==='manifest'&&$n>1)throw new RuntimeException('Duplicate manifest');
        if($rel==='manifest'&&$n===1&&!str_contains($matches[0][0],$href))throw new RuntimeException('Different manifest already configured');
        if(!$n)$insert[]='<link rel="'.$rel.'" href="'.$href.'">';
    }
    $launcher=$one('~<script\b[^>]*\bsrc\s*=\s*["\x27](?:/)?assets/js/suite-launcher\.js(?:\?v=[0-9]+)?["\x27][^>]*>\s*</script>~i','suite launcher script');
    $head=str_replace($launcher[0],preg_replace('~suite-launcher\.js(?:\?v=[0-9]+)?~','suite-launcher.js?v=3',$launcher[0]),$head);
    foreach(['assets/css/suite-phone.css'=>'<link rel="stylesheet" href="assets/css/suite-phone.css?v=1">','assets/js/suite-install.js'=>'<script src="assets/js/suite-install.js?v=1" defer></script>'] as $asset=>$markup){
        $n=substr_count($head,$asset);
        if($n>1||($n===1&&!str_contains($head,$asset.'?v=1')))throw new RuntimeException('Conflicting asset '.$asset);
        if(!$n)$insert[]=$markup;
    }
    if(!str_contains($head,'portal-transition-head.php')||!str_contains($body,'mobile-suite-nav.php')||!str_contains($body,'suite-launcher.php'))throw new RuntimeException('Required existing suite integration missing');
    if($insert)$head=rtrim($head)."\n  ".implode("\n  ",$insert)."\n";
    if(file_put_contents($file,$head.'</head>'.$body)===false)throw new RuntimeException('Staging write failed');
    echo "PASS: targeted header reconciliation; existing branding and navigation preserved\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: header reconciliation: ".$e->getMessage()."\n");exit(3);}
PHP
   "$PHP" -d display_errors=stderr "$WORK/patch-header.php" "$WORK/stage/$f";;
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
for dep in "${DEPENDENCIES[@]}"; do
 [[ -s "$WORK/stage/$dep" ]] || { echo "BLOCK: missing or empty staged dependency: $dep"; exit 3; }
done
"$PHP" -d display_errors=stderr -r '
try {
 $m=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);
 if(!is_array($m)||empty($m["name"])||empty($m["start_url"])||empty($m["display"]))throw new RuntimeException("Incomplete manifest");
 echo "PASS: staged app manifest is valid JSON\n";
}catch(Throwable $e){fwrite(STDERR,"BLOCK: manifest validation: ".$e->getMessage()."\n");exit(3);}
' "$WORK/stage/portal.webmanifest"
grep -Fq 'mobile-suite-nav.php' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-phone.css?v=1' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-install.js?v=1' "$WORK/stage/views/partials/client-header.php"
grep -Fq 'suite-motion.css?v=2' "$WORK/stage/views/partials/portal-transition-head.php"
grep -Fq 'iwInstallApp' "$WORK/stage/views/partials/suite-launcher.php"
! grep -Fq 'view-transition-name:iw-workspace' "$WORK/stage/assets/css/suite-motion.css" || { echo 'BLOCK: obsolete animation layer remains'; exit 3; }
echo 'PASS: phone shell and staged app dependencies; no database changes'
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
