<?php
declare(strict_types=1);
// Keep the compact-home release and remove only the redundant old launch advert.
function iw_remove_duplicate_launch_ad(string $source):string {
    if(substr_count($source,"'/partials/business-launch-side.php'")!==1 &&
       substr_count($source,"/partials/business-launch-side.php")!==1)
        throw new RuntimeException('Compact homepage sidebar not found; reconcile existing homepage first.');
    // Legacy promotion was a single inline-styled div with this specific heading and copy.
    $pattern='~^[ \t]*<div\b[^>\r\n]*>\s*<div\b[^>\r\n]*>\s*<strong>\s*iWorks Business Launch\s*</strong>\s*<p\b[^>]*>Starting a business\? Get registration, branding and digital setup in one package\.</p>\s*</div>\s*<a\b[^\r\n]*?Explore launch packages[^\r\n]*?</a>\s*</div>[ \t]*\r?\n?~mi';
    $source=preg_replace($pattern,'',$source,-1,$n);
    if($source===null||$n>1)throw new RuntimeException('Ambiguous legacy launch advert.');
    if(str_contains($source,'Starting a business? Get registration, branding and digital setup in one package.'))throw new RuntimeException('Legacy launch advert has a different structure; no changes made.');
    return $source;
}
if(PHP_SAPI==='cli'&&isset($argv[0])&&realpath($argv[0])===__FILE__){
    if($argc!==3)exit(2);
    $s=file_get_contents($argv[1]);if($s===false)exit(3);
    $next=iw_remove_duplicate_launch_ad($s);
    if(file_put_contents($argv[2],$next)!==strlen($next))exit(3);
}
