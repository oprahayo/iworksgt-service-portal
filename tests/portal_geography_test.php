<?php
declare(strict_types=1);
require __DIR__.'/../app/helpers.php';
function geoCheck(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}
$countries=portal_country_options();
$regions=portal_state_options_map();
geoCheck(count($countries)===249, 'All ISO 3166-1 entries must be selectable');
geoCheck(array_keys($countries)===array_keys($regions), 'Every country must have an explicit region-list entry');
geoCheck(count(array_unique($countries))===count($countries), 'Country labels must not be ambiguous');
geoCheck(array_sum(array_map('count',$regions))>3500, 'Region catalogue unexpectedly incomplete');
foreach($regions as $iso=>$names){
    geoCheck((bool)preg_match('/^[A-Z]{2}$/D',$iso),'ISO format');
    geoCheck(count(array_unique($names))===count($names),'Duplicate regions: '.$iso);
    foreach($names as $name) geoCheck(is_string($name)&&$name!==''&&mb_strlen($name)<=90,'Invalid stored region: '.$iso);
}
foreach(['NG'=>['Lagos',37], 'US'=>['Texas',51], 'CA'=>['Nunavut',13], 'ES'=>['Catalonia',19],
 'GB'=>['Scotland',4], 'AU'=>['Queensland',8], 'IN'=>['Ladakh',36], 'DE'=>['Bavaria',16],
 'IE'=>['Dublin',26], 'BR'=>['São Paulo',27], 'KE'=>['Nairobi',47]] as $iso=>[$name,$count]){
    geoCheck(count(portal_state_options($countries[$iso]))===$count, 'Wrong subdivision count: '.$iso);
    geoCheck(in_array($name,portal_state_options($iso),true), 'Missing '.$name);
}
geoCheck(portal_country_iso('United States')==='US','Country name lookup');
geoCheck(portal_country_iso('unknown')===''&&portal_state_options('unknown')===[],'Unknown country must not default to Nigeria');
geoCheck(portal_state_options('Singapore')!==[],'International regions available');
geoCheck(portal_state_options('Gibraltar')===[],'No fabricated subdivision');
geoCheck(iworks_client_country_currency(['role'=>'client','country'=>'Nigeria'])==='NGN','Nigeria billing unchanged');
geoCheck(iworks_client_country_currency(['role'=>'client','country'=>'United States'])==='USD','International billing unchanged');
echo "PASS: worldwide catalogue, legacy names, subdivisions, no-region fallback data and billing rules\n";
