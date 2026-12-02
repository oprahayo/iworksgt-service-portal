<?php
declare(strict_types=1);
/** Network country, never GPS or an unverified visitor-supplied header. */
function iw_pricing_ip_in_cidr(string $ip,string $cidr):bool {
    [$network,$bits]=explode('/',$cidr,2);$a=inet_pton($ip);$b=inet_pton($network);
    if($a===false||$b===false||strlen($a)!==strlen($b))return false;
    $bits=(int)$bits;$bytes=intdiv($bits,8);$rem=$bits%8;
    if(substr($a,0,$bytes)!==substr($b,0,$bytes))return false;
    return !$rem||((ord($a[$bytes])>>(8-$rem))===(ord($b[$bytes])>>(8-$rem)));
}
function iw_pricing_cf_peer(string $ip):bool {
    // Official Cloudflare proxy networks checked 2026-12-02.
    foreach(['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22','2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32'] as $cidr)
        if(iw_pricing_ip_in_cidr($ip,$cidr))return true;
    return false;
}
function iw_pricing_valid_country(mixed $value):?string {
    if(!is_string($value))return null;
    $c=strtoupper(trim($value));
    return preg_match('/^[A-Z]{2}$/D',$c)&&!in_array($c,['XX','ZZ','EU','AA','AP'],true)?$c:null;
}
/** Optional local DB-IP Lite Nigeria ranges, generated offline in private storage. */
function iw_pricing_range_dir():?string {
    $project=realpath(dirname(__DIR__));
    if(!$project||!preg_match('~^(/home[^/]*/[^/]+)/public_html(?:/|$)~',$project,$m))return null;
    return $m[1].'/.iworks-ip-country';
}
function iw_pricing_nigeria_lookup(string $ip,?string $dir=null):?string {
    $dir=$dir??iw_pricing_range_dir();$packed=inet_pton($ip);
    if(!$dir||$packed===false)return null;
    $size=strlen($packed);$file=$dir.'/ng'.$size.'.bin';
    if(!is_file($file)||is_link($file)||!is_readable($file))return null;
    // A stale local database must not grant an indefinitely outdated discount.
    if(time()-(int)filemtime($file)>100*86400)return null;
    $record=$size*2;$len=filesize($file);
    if(!$len||$len%$record!==0)return null;
    $fh=fopen($file,'rb');if(!$fh)return null;
    try{
        $lo=0;$hi=intdiv($len,$record)-1;
        while($lo<=$hi){
            $mid=intdiv($lo+$hi,2);
            if(fseek($fh,$mid*$record)!==0)return null;
            $range=fread($fh,$record);
            if(strlen($range)!==$record)return null;
            if(strcmp($packed,substr($range,0,$size))<0)$hi=$mid-1;
            elseif(strcmp($packed,substr($range,$size))>0)$lo=$mid+1;
            else return 'NG';
        }
    }finally{fclose($fh);}
    return null;
}
function iw_pricing_country(?array $server=null,?callable $lookup=null):?string {
    $server=$server??$_SERVER;
    $ip=(string)($server['REMOTE_ADDR']??'');
    $peer=(string)($server['CONN_REMOTE_ADDR']??$ip);
    if(filter_var($peer,FILTER_VALIDATE_IP)&&iw_pricing_cf_peer($peer)){
        // A proxy country is accepted only from a verified proxy connection.
        return iw_pricing_valid_country($server['HTTP_CF_IPCOUNTRY']??null);
    }
    // These are server-populated GeoIP variables, not HTTP_* request headers.
    if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return null;
    $countries=[];
    foreach(['GEOIP_COUNTRY_CODE','MM_COUNTRY_CODE'] as $key){
        if($c=iw_pricing_valid_country($server[$key]??null))$countries[]=$c;
    }
    if(count(array_unique($countries))>1)return null;
    if($countries)return $countries[0];
    if($lookup===null&&function_exists('geoip_country_code_by_name'))$lookup=static fn($ip)=>@geoip_country_code_by_name($ip);
    if($lookup!==null){try{if($c=iw_pricing_valid_country($lookup($ip)))return $c;}catch(Throwable $e){}}
    return iw_pricing_nigeria_lookup($ip);
}
function iw_pricing_market(?array $user=null,?array $server=null,?callable $lookup=null):string {
    if(iw_pricing_country($server,$lookup)!=='NG')return 'USD';
    if(($user['role']??'')==='client'&&!in_array(strtolower(trim((string)($user['country']??''))),['nigeria','ng'],true))return 'USD';
    return 'NGN';
}
function iw_pricing_no_shared_cache():void {
    if(!headers_sent()){
        header('Cache-Control: private, no-store, max-age=0');
        header('CDN-Cache-Control: no-store');
        header('Cloudflare-CDN-Cache-Control: no-store');
        header('Pragma: no-cache');
    }
}
