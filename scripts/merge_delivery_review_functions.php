<?php
declare(strict_types=1);

/**
 * Upgrade only recognized review functions. The caller supplies immutable
 * repository versions, not server configuration or customer information.
 * Unrecognized overlapping changes must be reconciled, never overwritten.
 */
function iw_release_review_functions(string $source): array
{
    $tokens=token_get_all($source,TOKEN_PARSE);
    $offsets=[];$offset=0;$result=[];
    foreach($tokens as $i=>$token){$offsets[$i]=$offset;$offset+=strlen(is_array($token)?$token[1]:$token);}
    foreach($tokens as $token)if(is_array($token)&&$token[0]===T_CLOSE_TAG)throw new RuntimeException('Unexpected closing PHP tag.');
    for($i=0,$n=count($tokens);$i<$n;$i++){
        $t=$tokens[$i];if(!is_array($t)||$t[0]!==T_FUNCTION)continue;
        $j=$i+1;
        while($j<$n){
            $next=$tokens[$j];
            if($next==='&'||(is_array($next)&&in_array($next[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT,T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG,T_AMPERSAND_FOLLOWED_BY_VAR_OR_VARARG],true))){$j++;continue;}
            break;
        }
        if(!is_array($tokens[$j]??null)||$tokens[$j][0]!==T_STRING)throw new RuntimeException('Unexpected top-level anonymous function.');
        $name=$tokens[$j][1];
        while($j<$n&&$tokens[$j]!=='{')$j++;
        if($j===$n)throw new RuntimeException('Function body missing: '.$name);
        $depth=1;
        for($k=$j+1;$k<$n;$k++){
            $q=$tokens[$k];
            if($q==='{'||(is_array($q)&&in_array($q[0],[T_CURLY_OPEN,T_DOLLAR_OPEN_CURLY_BRACES],true)))$depth++;
            elseif($q==='}'&&--$depth===0)break;
        }
        if($k===$n||isset($result[$name]))throw new RuntimeException('Unrecognized or duplicate function: '.$name);
        $start=$offsets[$i];$end=$offsets[$k]+1;
        $result[$name]=['start'=>$start,'end'=>$end,'code'=>substr($source,$start,$end-$start)];
        $i=$k;
    }
    return $result;
}
function iw_release_review_fingerprint(string $code):string
{
    $out=[];
    foreach(token_get_all('<?php '.$code) as $token){
        if(is_array($token)){
            if(in_array($token[0],[T_OPEN_TAG,T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true))continue;
            $out[]=[$token[0],$token[1]];
        }else $out[]=$token;
    }
    return hash('sha256',serialize($out));
}
function iw_release_merge_review_source(string $live,string $target,array $historical):string
{
    if(!$historical)throw new RuntimeException('Known source baselines are required.');
    $local=iw_release_review_functions($live);$wanted=iw_release_review_functions($target);
    $known=array_map('iw_release_review_functions',$historical);$latest=$known[0];
    $essential=['submit_job_review','iw_job_review_request','iw_job_delivery_notification','list_public_job_reviews'];
    foreach($essential as $name)if(!isset($local[$name],$wanted[$name]))throw new RuntimeException('Live review workflow is incompatible: '.$name);
    $protected=array_merge($essential,['iw_job_review_request_state','iw_job_review_can_request','iw_job_review_reminder_allowed','iw_job_review_link','iw_job_review_publication_state','iw_job_review_moderate']);
    $edits=[];$append=[];
    foreach($wanted as $name=>$new){
        $fingerprint=iw_release_review_fingerprint($new['code']);
        if(!isset($local[$name])){
            // A missing function may be added only if a verified older release
            // also lacked it. Existing core functionality cannot disappear.
            $wasAbsent=false;
            foreach($known as $version)if(!isset($version[$name]))$wasAbsent=true;
            if(!$wasAbsent)throw new RuntimeException('Expected review function missing: '.$name);
            $append[]=$new['code'];continue;
        }
        $old=$local[$name];$oldHash=iw_release_review_fingerprint($old['code']);
        if($oldHash===$fingerprint)continue;
        $recognized=false;
        foreach($known as $version)if(isset($version[$name])&&iw_release_review_fingerprint($version[$name]['code'])===$oldHash){$recognized=true;break;}
        if(!$recognized){
            if(!in_array($name,$protected,true)&&isset($latest[$name])&&iw_release_review_fingerprint($latest[$name]['code'])===$fingerprint)continue;
            throw new RuntimeException('Overlapping custom review function: '.$name.' (fingerprint '.substr($oldHash,0,16).')');
        }
        $edits[]=['start'=>$old['start'],'end'=>$old['end'],'code'=>$new['code']];
    }
    usort($edits,static fn(array $a,array $b):int=>$b['start']<=>$a['start']);
    foreach($edits as $edit)$live=substr_replace($live,$edit['code'],$edit['start'],$edit['end']-$edit['start']);
    if($append)$live=rtrim($live)."\n\n".implode("\n\n",$append)."\n";
    $merged=iw_release_review_functions($live);
    foreach($protected as $name)if(isset($wanted[$name])&&(!isset($merged[$name])||iw_release_review_fingerprint($merged[$name]['code'])!==iw_release_review_fingerprint($wanted[$name]['code'])))throw new RuntimeException('Review function verification failed: '.$name);
    return $live;
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        if($argc<5)throw new RuntimeException('Usage: helper live target output baseline...');
        $read=static function(string $p):string{$s=file_get_contents($p);if($s===false||$s==='')throw new RuntimeException('Could not read required source.');return $s;};
        $merged=iw_release_merge_review_source($read($argv[1]),$read($argv[2]),array_map($read,array_slice($argv,4)));
        if(file_put_contents($argv[3],$merged)===false)throw new RuntimeException('Could not write staged review file.');
        echo "PASS compatible review functions merged; unrelated functions preserved.\n";
    }catch(Throwable $e){fwrite(STDERR,"BLOCK: ".$e->getMessage()."\n");exit(3);}
}
