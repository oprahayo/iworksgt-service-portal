<?php
declare(strict_types=1);
require_once __DIR__.'/regional_pricing.php';
/** Fixed professional fees for the published launch scope. No automatic statutory fee or FX estimates. */
function iw_business_launch_plans(): array {
    return [
        'starter'=>['name'=>'Business Starter','NGN'=>49000,'USD'=>99,'summary'=>'For sole proprietors launching a small business.','items'=>['Business Name registration support (one proprietor)','Business structure consultation and name screening','CAC document preparation and handover','Tax ID assistance','Post-registration checklist and first-year compliance calendar']],
        'professional'=>['name'=>'Business Professional','NGN'=>349000,'USD'=>599,'summary'=>'For founders building a registered company and professional online presence.','items'=>['Private Limited Company registration support (standard Nigerian-owned structure)','Corporate documentation and tax assistance','Logo and letterhead','Template-based responsive business website, up to 5 pages (client supplies content)','Standard domain, hosting and one mailbox for one year','Compliance calendar and handover']],
        'global'=>['name'=>'Global Business Launch','NGN'=>499000,'USD'=>899,'summary'=>'For diaspora founders needing more coordinated remote support. Foreign participation is quoted separately.','items'=>['Business Professional deliverables for standard scope','Dedicated service coordinator and remote incorporation assistance','Registered-office options and guidance','Remote ownership and compliance assessment','Corporate profile document','90 days of post-launch support']],
    ];
}
function iw_business_launch_market():string {
    $user=function_exists('current_user')?current_user():null;
    return iw_pricing_market(is_array($user)?$user:null);
}
function iw_business_launch_amount(int $amount,string $currency):string {
    return ($currency==='USD'?'$':'₦').number_format($amount);
}
/** Validate all request details; only trusted plan configuration supplies prices. */
function iw_business_launch_request(array $input):array {
    $value=static function(string $key,int $max)use($input):string{
        if(!is_string($input[$key]??null))throw new InvalidArgumentException('Complete the required fields.');
        $s=trim($input[$key]);if(strlen($s)>$max||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$s))throw new InvalidArgumentException('Check your request details.');return $s;
    };
    $planKey=$value('launch_plan',30);$plans=iw_business_launch_plans();
    if(!isset($plans[$planKey]))throw new InvalidArgumentException('Choose a business launch package.');
    $residence=$value('launch_residence',20);$ownership=$value('launch_ownership',20);
    if(!in_array($residence,['nigeria','abroad'],true)||!in_array($ownership,['nigerian','foreign','unsure'],true))throw new InvalidArgumentException('Choose your residence and ownership.');
    // Foreign participation and uncertain ownership need assessment. Never
    // represent a standard Business Name or Ltd as a compliant foreign structure.
    $assessment=$ownership!=='nigerian';
    $plan=$plans[$planKey];$currency=iw_business_launch_market();
    $name=$value('full_name',150);$email=$value('email',190);$phone=$value('phone',50);$activity=$value('launch_activity',1000);
    if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$activity==='')throw new InvalidArgumentException('Enter your name, valid email and planned business activity.');
    $msg="Business Launch request\nSelected package: ".$plan['name']."\nResidence: ".($residence==='nigeria'?'Nigeria':'Outside Nigeria')."\nOwnership: ".(['nigerian'=>'All owners Nigerian','foreign'=>'At least one foreign owner','unsure'=>'Not sure'][$ownership])."\n".($assessment?'Foreign participation: bespoke quotation; selected standard package is a scope reference only.':'Published professional fee: '.$currency.' '.number_format($plan[$currency]))."\nScope: ".implode('; ',$plan['items'])."\n".($assessment?'SPECIALIST ASSESSMENT REQUIRED: confirm foreign participation, share capital, statutory permits and additional professional scope before quoting.':'Confirm eligibility and standard scope before issuing invoice.')."\nOfficial fees, capital, permits, office rental, additional services and applicable tax are separate. No payment taken.\nBusiness activity: ".$activity;
    return ['full_name'=>$name,'email'=>$email,'phone'=>$phone,'company_name'=>'','message'=>$msg,'page_slug'=>'business-launch'];
}
