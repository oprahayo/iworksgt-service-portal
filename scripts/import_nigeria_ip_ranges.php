<?php
declare(strict_types=1);
// DB-IP Lite country data (CC BY 4.0), https://db-ip.com/db/lite.php.
// Compile only Nigeria ranges. No visitor addresses or request logs are stored.
if(PHP_SAPI!=='cli'||$argc!==3)exit(2);
[$script,$csv,$dir]=$argv;
if(!is_file($csv)||!is_dir($dir)||is_link($dir))throw new RuntimeException('Invalid paths');
$fh=gzopen($csv,'rb');if(!$fh)throw new RuntimeException('Cannot open DB-IP CSV');
$ranges=[4=>[],16=>[]];$count=0;
try{
    while(!gzeof($fh)){
        $row=str_getcsv(gzgets($fh)?:'',',','"','');
        if(count($row)!==3||trim($row[2])!=='NG')continue;
        $a=inet_pton($row[0]);$b=inet_pton($row[1]);
        if($a===false||$b===false||strlen($a)!==strlen($b)||strcmp($a,$b)>0)throw new RuntimeException('Invalid range');
        $ranges[strlen($a)][]=$a.$b;$count++;
    }
}finally{gzclose($fh);}
if($count<100||!$ranges[4]||!$ranges[16])throw new RuntimeException('Incomplete IP dataset');
foreach($ranges as $size=>$list){
    usort($list,'strcmp');$last=null;
    foreach($list as $range){
        if($last!==null&&strcmp(substr($range,0,$size),$last)<=0)throw new RuntimeException('Overlapping ranges');
        $last=substr($range,$size);
    }
    $path=$dir.'/ng'.$size.'.bin';$tmp=tempnam($dir,'.ng-');
    if($tmp===false||file_put_contents($tmp,implode('',$list))!==count($list)*$size*2||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Cannot install database');
}
echo "IP country ranges installed: $count\n";
