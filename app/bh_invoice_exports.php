<?php
declare(strict_types=1);
/** Reuse the existing account-local Academy environment without changing it. */
function bh_inv_renderer_environment(): array {
    $project=realpath(dirname(__DIR__));
    if(!$project||!function_exists('proc_open')||!preg_match('~^(/home[^/]*/[^/]+)/public_html(?:/|$)~',$project,$m))
        throw new RuntimeException('Invoice renderer not available.');
    $home=$m[1];
    $python=$home.'/.iworks-academy-renderer/bin/python';
    $fonts=$home.'/.local/share/fonts/iworks-academy';
    $script=$project.'/scripts/render_bh_invoice.py';
    if(!is_executable($python)||!is_readable($script)||!is_readable($fonts.'/Lato-Regular.ttf')||!is_readable($fonts.'/Lato-Bold.ttf'))
        throw new RuntimeException('Invoice renderer not available.');
    return [$python,$script,$fonts];
}
function bh_inv_render_export(array $issued,string $format,bool $statement=false): array {
    if(!in_array($format,['pdf','png'],true))throw new InvalidArgumentException('Unsupported export.');
    [$python,$script,$fonts]=bh_inv_renderer_environment();
    if($statement){if($format!=='pdf')throw new InvalidArgumentException('Unsupported statement export.');$script=dirname($script).'/render_bh_statement.py';if(!is_readable($script))throw new RuntimeException('Statement renderer unavailable.');}
    $snapshot=(string)$issued['snapshot_json'];
    if(strlen($snapshot)>1000000)throw new RuntimeException('Invoice too large.');
    $root=iw_bh_storage(false);
    $lock=fopen($root.'/invoice-render.lock','c');
    if(!$lock)throw new RuntimeException('Invoice renderer busy.');
    if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);throw new RuntimeException('Invoice renderer busy.');}
    $dir=$root.'/.render-'.bin2hex(random_bytes(16));
    $proc=null;
    try {
        if(!mkdir($dir,0700))throw new RuntimeException('Private render directory unavailable.');
        $input=$dir.'/snapshot.json';
        if(file_put_contents($input,$snapshot)!==strlen($snapshot)||!chmod($input,0600))throw new RuntimeException('Could not prepare export.');
        $proc=proc_open([$python,'-I',$script,$input,$dir,$fonts,$format],
            [0=>['file','/dev/null','r'],1=>['file','/dev/null','a'],2=>['file','/dev/null','a']],$pipes);
        if(!is_resource($proc))throw new RuntimeException('Invoice renderer unavailable.');
        $deadline=microtime(true)+25;
        do {
            $s=proc_get_status($proc);
            if(!$s['running'])break;
            if(microtime(true)>$deadline){proc_terminate($proc,9);throw new RuntimeException('Invoice rendering timed out.');}
            usleep(100000);
        }while(true);
        $exit=$s['exitcode'];$closed=proc_close($proc);$proc=null;
        if($exit!==0&&$closed!==0)throw new RuntimeException('Invoice rendering failed.');
        $ext=$format==='pdf'?'pdf':(is_file($dir.'/invoice.png')?'png':'zip');
        $file=$dir.'/invoice.'.$ext;
        if(!is_file($file)||is_link($file)||filesize($file)>20971520)throw new RuntimeException('Invoice export unavailable.');
        $body=file_get_contents($file);
        $magic=['pdf'=>'%PDF-','png'=>"\x89PNG\r\n\x1a\n",'zip'=>"PK\x03\x04"][$ext];
        if(!$body||!str_starts_with($body,$magic))throw new RuntimeException('Invalid invoice export.');
        return ['body'=>$body,'extension'=>$ext,'mime'=>['pdf'=>'application/pdf','png'=>'image/png','zip'=>'application/zip'][$ext]];
    }finally{
        if(is_resource($proc)){proc_terminate($proc,9);proc_close($proc);}
        foreach(['snapshot.json','invoice.pdf','invoice.png','invoice.zip'] as $name)if(is_file($dir.'/'.$name))@unlink($dir.'/'.$name);
        if(is_dir($dir))@rmdir($dir);
        flock($lock,LOCK_UN);fclose($lock);
    }
}
