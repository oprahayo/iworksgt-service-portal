<?php
declare(strict_types=1);

/** Telephone countries are independent of residence/billing markets.
 * Dialing codes derived from Google libphonenumber region metadata.
 * Structural checks only: this does not verify ownership or deliverability.
 */
function iw_registration_phone_options():array {
    static $options=null;
    if($options===null)$options=json_decode((string)file_get_contents(__DIR__.'/registration_phone_codes.json'),true,512,JSON_THROW_ON_ERROR);
    return $options;
}
function iw_registration_phone_normalize(string $region,string $input):?string {
    $options=iw_registration_phone_options();
    $region=strtoupper(trim($region));$input=trim($input);
    if(!preg_match('/^\+?[0-9 ().-]+$/D',$input))return null;
    $value=preg_replace('/[ ().-]/','',$input);
    if($region===''){
        // Compatibility with old registration clients: require a full +international number.
        if(!preg_match('/^\+[1-9][0-9]{5,14}$/D',$value))return null;
        foreach($options as $option)if(str_starts_with($value,'+'.$option['code'])&&strlen($value)>strlen($option['code'])+3)return $value;
        return null;
    }
    if(!isset($options[$region]))return null;
    $code=$options[$region]['code'];
    if(str_starts_with($value,'+')){
        if(!str_starts_with($value,'+'.$code))return null;
        $number=substr($value,1+strlen($code));
    }else{
        $number=$value;
        // Only metadata-defined domestic 0 prefixes without transformation rules; preserve significant zeros (e.g. Italy).
        if($options[$region]['zero']&&str_starts_with($number,'0'))$number=substr($number,1);
    }
    $full='+'.$code.$number;
    return preg_match('/^[0-9]{3,14}$/D',$number)&&preg_match('/^\+[1-9][0-9]{5,14}$/D',$full)?$full:null;
}
