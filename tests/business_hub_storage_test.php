<?php
declare(strict_types=1);
// Exercise the actual module in a simulated cPanel directory layout.
if(PHP_SAPI!=='cli') exit(2);
$root=sys_get_temp_dir().'/iw-bh-storage-'.bin2hex(random_bytes(12));
mkdir($root.'/public_html/portal/app',0700,true);
copy(dirname(__DIR__).'/app/business_hub.php',$root.'/public_html/portal/app/business_hub.php');
$GLOBALS['bh_test_config']=[];
function app_config(): array { return $GLOBALS['bh_test_config']; }
function bh_check(bool $ok,string $label): void { if(!$ok) throw new RuntimeException($label); }
function bh_cleanup(string $dir): void {
    foreach(scandir($dir) ?: [] as $name) {
        if($name==='.'||$name==='..') continue;
        $path=$dir.'/'.$name;
        if(is_dir($path)&&!is_link($path)) bh_cleanup($path); else unlink($path);
    }
    rmdir($dir);
}
$cwd=getcwd();
try {
    chdir($root);
    $_SERVER['DOCUMENT_ROOT']='';
    require $root.'/public_html/portal/app/business_hub.php';
    $private=iw_bh_storage(true);
    bh_check($private===$root.'/iworks-private/business-hub','CLI storage resolved incorrectly');
    bh_check((fileperms($private)&0777)===0700,'Incorrect private directory permissions');
    bh_check(iw_bh_storage()===$private,'Existing private storage not reusable');
    $GLOBALS['bh_test_config']=['files'=>['business_hub_private_dir'=>$root.'/public_html/unsafe']];
    try { iw_bh_storage(true); throw new LogicException('Accepted public storage'); }
    catch(RuntimeException $e) { bh_check($e->getMessage()==='Private storage must be outside the website.','Unexpected error'); }
    bh_check(!is_dir($root.'/public_html/unsafe'),'Created public storage');
    echo "PASS: CLI empty document root, private directory permissions, public path rejection.\n";
} finally { chdir($cwd); bh_cleanup($root); }
