<?php
declare(strict_types=1);

/** Separate customer sales invoicing, initially restricted to an explicit pilot. */
function bh_inv_pilot(array $user): bool {
    $id=iw_bh_require_client($user);
    $cfg=app_config()['business_hub_invoicing'] ?? [];
    // An explicit false is an emergency kill switch. Otherwise a private
    // CLI-managed pilot allowlist may be used without editing app/config.php.
    if(array_key_exists('pilot_enabled',$cfg)) return $cfg['pilot_enabled']===true
        && in_array($id,array_map('intval',(array)($cfg['pilot_client_ids']??[])),true);
    try {
        $path=iw_bh_storage(false).'/invoice-pilot.json';
        if(!is_file($path)||is_link($path)||(fileperms($path)&0077)!==0||filesize($path)>4096)return false;
        $allow=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        return is_array($allow)&&($allow['enabled']??false)===true&&in_array($id,(array)($allow['client_ids']??[]),true);
    } catch(Throwable $e){return false;}
}
function bh_inv_ready(): bool {
    foreach(['bh_inv_workspaces','bh_inv_customers','bh_inv_items','bh_inv_drafts','bh_inv_issued','bh_inv_brand_assets','bh_inv_shares','bh_inv_payments','bh_inv_schedules','bh_inv_occurrences','bh_inv_item_details','bh_inv_estimates','bh_inv_estimate_issued','bh_inv_tax_profiles'] as $table)
        if (!schema_table_exists($table)) return false;
    foreach(['bh_inv_workspaces','bh_inv_drafts','bh_inv_estimates'] as $table)if(!bh_inv_document_column_exists($table))return false;
    if(!bh_inv_address_column_exists())return false;
    return true;
}
function bh_inv_text(mixed $v,int $limit,bool $required=true): string {
    if (!is_string($v)) throw new InvalidArgumentException('Invalid text.');
    $v=trim($v);
    if (($required && $v==='') || mb_strlen($v)>$limit || preg_match('/[\x00-\x1f\x7f]/u',$v)!==0)
        throw new InvalidArgumentException('Check the text length and required fields.');
    return $v;
}
function bh_inv_scaled(mixed $v,int $digits,int $max): int {
    if (!is_string($v) && !is_int($v)) throw new InvalidArgumentException('Enter a valid number.');
    $v=trim((string)$v);
    if (!preg_match('/^\d{1,12}(?:\.\d{1,'.$digits.'})?$/D',$v)) throw new InvalidArgumentException('Enter a valid decimal amount.');
    [$a,$b]=array_pad(explode('.',$v,2),2,'');
    $n=(int)$a*(10**$digits)+(int)str_pad($b,$digits,'0');
    if ($n>$max) throw new InvalidArgumentException('Amount is too large.');
    return $n;
}
function bh_inv_round(int $n,int $d): int {
    if ($n<0 || $d<1) throw new InvalidArgumentException('Invalid calculation.');
    return intdiv($n+intdiv($d,2),$d);
}
/** Exact round(a*b/d) for bounded non-negative amounts, without overflowing PHP integers. */
function bh_inv_ratio(int $a,int $b,int $d):int {
    if($a<0||$b<0||$d<1||$a>$d||$b>$d||$d>50000000000000)throw new InvalidArgumentException('Invalid discount allocation.');
    $q=0;$r=intdiv($d,2);$partQ=intdiv($a,$d);$partR=$a%$d;
    while($b>0){
        if($b%2){$q+=$partQ;$r+=$partR;if($r>=$d){$q++;$r-=$d;}}
        $b=intdiv($b,2);if(!$b)break;
        $partQ*=2;$partR*=2;if($partR>=$d){$partQ++;$partR-=$d;}
    }
    return $q;
}
function bh_inv_discount_spec(array $lines):array {
    return ['discount_mode'=>(string)($lines[0]['discount_mode']??'none'),
        'discount_value'=>number_format((int)($lines[0]['discount_value']??0)/100,2,'.','')];
}
function bh_inv_discount_amount(array $lines):int {
    return array_sum(array_map(static fn(array $l)=>(int)($l['discount_minor']??0),$lines));
}
/** Per-line tax overrides are copied into draft JSON, not linked to mutable profiles. */
function bh_inv_line_tax_meta(array $line):array {
    if(!array_key_exists('line_tax_mode',$line))return [];
    $mode=$line['line_tax_mode'];$bps=$line['line_tax_bps']??null;
    if(!in_array($mode,['none','exclusive','inclusive'],true)||!is_int($bps)||$bps<0||$bps>10000||($mode==='none'&&$bps!==0))
        throw new InvalidArgumentException('Invalid item tax.');
    $label=bh_inv_text($line['line_tax_label']??'',80,false);
    return ['line_tax_mode'=>$mode,'line_tax_bps'=>$bps,'line_tax_label'=>$mode==='none'?'':$label];
}
function bh_inv_line_tax_input(array $line):array {
    $mode=$line['line_tax_mode']??'inherit';
    if($mode==='inherit')return [];
    if(!in_array($mode,['none','exclusive','inclusive'],true))throw new InvalidArgumentException('Choose a valid item tax.');
    return bh_inv_line_tax_meta(['line_tax_mode'=>$mode,'line_tax_bps'=>$mode==='none'?0:bh_inv_scaled($line['line_tax_rate']??'',2,10000),'line_tax_label'=>$line['line_tax_label']??'']);
}
function bh_inv_custom_line(array $line):array {
    $value=bh_inv_text($line['custom_value']??'',40,false);
    return $value!==''?['custom_value'=>$value]:[];
}
function bh_inv_line_input(array $l,bool $keepItem=true):array {
    $tax=bh_inv_line_tax_meta($l);
    return ['item_id'=>$keepItem?($l['item_id']??0):0,'description'=>$l['description'],'detail'=>$l['detail']??'',
        'quantity'=>number_format($l['quantity_milli']/1000,3,'.',''),'price'=>number_format($l['unit_minor']/100,2,'.',''),'custom_value'=>$l['custom_value']??'']
        +($tax?['line_tax_mode'=>$tax['line_tax_mode'],'line_tax_rate'=>number_format($tax['line_tax_bps']/100,2,'.',''),'line_tax_label'=>$tax['line_tax_label']]:[]);
}
function bh_inv_has_item_tax(array $lines):bool {
    foreach($lines as $l)if(array_key_exists('line_tax_mode',$l))return true;
    return false;
}
function bh_inv_line_tax_caption(array $line):string {
    $tax=bh_inv_line_tax_meta($line);
    if(!$tax)return '';
    if($tax['line_tax_mode']==='none')return 'No tax';
    $rate=rtrim(rtrim(number_format($tax['line_tax_bps']/100,2,'.',''),'0'),'.');
    return ($tax['line_tax_label']?:'Tax').' '.$rate.'% ('.($tax['line_tax_mode']==='inclusive'?'included':'added').')';
}
function bh_inv_tax_summary_label(array $snapshot):string {
    if(bh_inv_has_item_tax($snapshot['lines']))return 'Item taxes';
    if($snapshot['tax_mode']==='none')return '';
    $rate=rtrim(rtrim(number_format((int)$snapshot['tax_bps']/100,2,'.',''),'0'),'.');
    return 'Tax ('.$rate.'%'.($snapshot['tax_mode']==='inclusive'?', included':'').')';
}
function bh_inv_totals(array $lines,string $mode,int $bps,string $discountMode='none',int $discountValue=0): array {
    if(!in_array($mode,['none','exclusive','inclusive'],true)||$bps<0||$bps>10000||count($lines)>50)
        throw new InvalidArgumentException('Invalid tax or invoice lines.');
    if(!in_array($discountMode,['none','fixed','percent'],true)||$discountValue<0||($discountMode==='percent'&&$discountValue>10000)||($discountMode==='none'&&$discountValue!==0))
        throw new InvalidArgumentException('Invalid discount.');
    $grosses=[];$grossSum=0;
    foreach($lines as $l){
        $qty=$l['quantity_milli']??null;$price=$l['unit_minor']??null;
        if(!is_int($qty)||!is_int($price)||$qty<1||$qty>1000000||$price<0||$price>1000000000)
            throw new InvalidArgumentException('Invalid quantity or price.');
        $g=bh_inv_round($qty*$price,1000);$grosses[]=$g;$grossSum+=$g;
    }
    $discount=$discountMode==='percent'?bh_inv_round($grossSum*$discountValue,10000):$discountValue;
    if($discount>$grossSum)throw new InvalidArgumentException('Discount cannot exceed the item subtotal.');
    $net=0;$tax=0;$total=0;$out=[];$cumulative=0;$allocated=0;
    foreach(array_values($lines) as $i=>$l){
        $g=$grosses[$i];$cumulative+=$g;
        $target=$grossSum?bh_inv_ratio($cumulative,$discount,$grossSum):0;
        $d=$target-$allocated;$allocated=$target;$g-=$d;
        $override=bh_inv_line_tax_meta($l);
        $lineMode=$override['line_tax_mode']??$mode;$lineBps=$override['line_tax_bps']??$bps;
        $t=$lineMode==='none'?0:bh_inv_round($g*$lineBps,$lineMode==='inclusive'?10000+$lineBps:10000);
        $n=$lineMode==='inclusive'?$g-$t:$g;
        if($override)$l=array_replace($l,$override);
        unset($l['discount_mode'],$l['discount_value'],$l['discount_minor'],$l['net_minor'],$l['tax_minor'],$l['total_minor']);
        if($discountMode!=='none'){
            $l['discount_minor']=$d;
            if($i===0){$l['discount_mode']=$discountMode;$l['discount_value']=$discountValue;}
        }
        $out[]=$l+['net_minor'=>$n,'tax_minor'=>$t,'total_minor'=>$n+$t];
        $net+=$n;$tax+=$t;$total+=$n+$t;
    }
    return ['lines'=>$out,'net_minor'=>$net,'tax_minor'=>$tax,'total_minor'=>$total];
}
function bh_inv_date(string $value): DateTimeImmutable {
    $date=iw_bh_date($value);
    if (!$date || $date->format('Y')<'1900'||$date->format('Y')>'2200') throw new InvalidArgumentException('Enter a valid invoice date.');
    return $date;
}
function bh_inv_due(string $issue,mixed $term,string $custom=''): string {
    $date=bh_inv_date($issue);
    if ($term==='custom') {
        $due=bh_inv_date($custom);
        if ($due<$date) throw new InvalidArgumentException('Due date cannot precede invoice date.');
        return $due->format('Y-m-d');
    }
    if (!in_array((string)$term,['0','1','5','7','15','30','45','60','90'],true)) throw new InvalidArgumentException('Invalid payment term.');
    return $date->modify('+'.(int)$term.' days')->format('Y-m-d');
}
function bh_inv_workspaces(array $user): array {
    return db_all('SELECT * FROM bh_inv_workspaces WHERE client_id=:client ORDER BY name,id',['client'=>iw_bh_require_client($user)]);
}
function bh_inv_workspace(array $user,int $id): array {
    $row=db_one('SELECT * FROM bh_inv_workspaces WHERE id=:id AND client_id=:client',['id'=>$id,'client'=>iw_bh_require_client($user)]);
    if (!$row) throw new RuntimeException('Workspace not found.',404);
    return $row;
}
function bh_inv_create_workspace(array $user,array $input): int {
    $client=iw_bh_require_client($user);
    $company=(int)($input['company_id']??0);
    if ($company) {
        $record=iw_bh_company($user,$company);
        if (!$record) throw new RuntimeException('Business not found.',404);
        $name=$record['name'];$key='company:'.$company;
    } else {
        $name=bh_inv_text($input['name']??'',200);
        $key='trading:'.hash('sha256',mb_strtolower($name));
    }
    db_execute('INSERT INTO bh_inv_workspaces (client_id,company_id,name,identity_key) VALUES (:client,:company,:name,:identity) ON DUPLICATE KEY UPDATE id=id',
        ['client'=>$client,'company'=>$company?:null,'name'=>$name,'identity'=>$key]);
    $row=db_one('SELECT id FROM bh_inv_workspaces WHERE client_id=:client AND identity_key=:identity',['client'=>$client,'identity'=>$key]);
    return (int)$row['id'];
}
function bh_inv_customer_data(array $input): array {
    $name=bh_inv_text($input['name']??'',180);
    $phone=bh_inv_text($input['phone']??'',40,false);
    $email=bh_inv_text($input['email']??'',254,false);
    if ($phone!==''&&!preg_match('/^\+?[0-9 ()-]{5,40}$/D',$phone)) throw new InvalidArgumentException('Enter a valid phone number.');
    if ($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
    $billing_address=bh_inv_text($input['billing_address']??'',500,false);
    return compact('name','phone','email','billing_address');
}
function bh_inv_add_customer(array $user,int $wid,array $input): array {
    bh_inv_workspace($user,$wid);
    $data=bh_inv_customer_data($input);
    db_execute('INSERT INTO bh_inv_customers (workspace_id,name,phone,email,billing_address) VALUES (:wid,:name,:phone,:email,:billing_address)',['wid'=>$wid]+$data);
    return ['id'=>db_last_id()]+$data;
}
function bh_inv_edit_customer(array $user,int $wid,int $id,array $input):array {
    bh_inv_workspace($user,$wid);$data=bh_inv_customer_data($input);
    $pdo=db();$pdo->beginTransaction();
    try{
        if(!db_one('SELECT id FROM bh_inv_customers WHERE id=:id AND workspace_id=:wid FOR UPDATE',['id'=>$id,'wid'=>$wid]))throw new RuntimeException('Customer not found.',404);
        db_execute('UPDATE bh_inv_customers SET name=:name,phone=:phone,email=:email,billing_address=:billing_address WHERE id=:id AND workspace_id=:wid',$data+['id'=>$id,'wid'=>$wid]);
        $pdo->commit();return ['id'=>$id]+$data;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_item_detail(mixed $value):string {
    if(!is_string($value))throw new InvalidArgumentException('Invalid description.');
    $value=trim(str_replace(["\r\n","\r"],"\n",$value));
    if(mb_strlen($value)>600||substr_count($value,"\n")>30||preg_match('/[\x00-\x08\x0b-\x1f\x7f]/u',$value)!==0)
        throw new InvalidArgumentException('Description must be at most 600 characters and 31 lines.');
    return $value;
}
function bh_inv_add_item(array $user,int $wid,array $input): array {
    return bh_inv_save_item($user,$wid,0,$input);
}
function bh_inv_save_item(array $user,int $wid,int $id,array $input):array {
    bh_inv_workspace($user,$wid);
    $name=bh_inv_text($input['name']??'',200);$minor=bh_inv_scaled($input['price']??'',2,1000000000);
    $detail=bh_inv_item_detail($input['detail']??'');$kind=(string)($input['kind']??'service');
    if(!in_array($kind,['product','service'],true))throw new InvalidArgumentException('Select product or service.');
    $pdo=db();$pdo->beginTransaction();
    try{
        if($id){
            if(!db_one('SELECT id FROM bh_inv_items WHERE id=:id AND workspace_id=:wid FOR UPDATE',['id'=>$id,'wid'=>$wid]))throw new RuntimeException('Item not found.',404);
            db_execute('UPDATE bh_inv_items SET name=:name,unit_minor=:price WHERE id=:id AND workspace_id=:wid',['name'=>$name,'price'=>$minor,'id'=>$id,'wid'=>$wid]);
        }else{
            db_execute('INSERT INTO bh_inv_items (workspace_id,name,unit_minor) VALUES (:wid,:name,:price)',['wid'=>$wid,'name'=>$name,'price'=>$minor]);
            $id=db_last_id();
        }
        db_execute('INSERT INTO bh_inv_item_details (item_id,detail,kind) VALUES (:id,:detail,:kind) ON DUPLICATE KEY UPDATE detail=VALUES(detail),kind=VALUES(kind)',
            ['id'=>$id,'detail'=>$detail,'kind'=>$kind]);
        $pdo->commit();return ['id'=>$id,'name'=>$name,'unit_minor'=>$minor,'detail'=>$detail,'kind'=>$kind];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_list(array $user,int $wid,string $kind): array {
    bh_inv_workspace($user,$wid);
    $queries=[
        'customers'=>'SELECT id,name,phone,email,billing_address FROM bh_inv_customers WHERE workspace_id=:wid ORDER BY name,id',
        'items'=>"SELECT i.id,i.name,i.unit_minor,COALESCE(x.detail,'') AS detail,COALESCE(x.kind,'service') AS kind FROM bh_inv_items i LEFT JOIN bh_inv_item_details x ON x.item_id=i.id WHERE i.workspace_id=:wid ORDER BY i.name,i.id",
        'drafts'=>'SELECT d.id,d.customer_name,d.issue_on,d.due_on,d.total_minor,d.updated_at,i.id AS issued_id,i.invoice_number,COALESCE((SELECT SUM(p.amount_minor) FROM bh_inv_payments p WHERE p.issued_id=i.id AND p.reversed_at IS NULL),0) AS paid_minor FROM bh_inv_drafts d LEFT JOIN bh_inv_issued i ON i.draft_id=d.id AND i.workspace_id=d.workspace_id WHERE d.workspace_id=:wid ORDER BY d.updated_at DESC,d.id DESC'
    ];
    if (!isset($queries[$kind])) throw new InvalidArgumentException('Invalid list.');
    return db_all($queries[$kind],['wid'=>$wid]);
}
/** Saved tax profiles are workspace-specific shortcuts; draft tax rates are copied,
 * never linked dynamically to a changing profile. No tax-law eligibility is implied.
 */
function bh_inv_tax_profiles(array $user,int $wid):array {
    bh_inv_workspace($user,$wid);
    return db_all('SELECT id,name,abbreviation,mode,rate_bps FROM bh_inv_tax_profiles WHERE workspace_id=:wid AND archived_at IS NULL ORDER BY name,id',['wid'=>$wid]);
}
function bh_inv_tax_profile_save(array $user,int $wid,int $id,array $input):array {
    bh_inv_workspace($user,$wid);
    $name=bh_inv_text($input['name']??'',80);
    $abbr=bh_inv_text($input['abbreviation']??'',16,false);
    $mode=(string)($input['mode']??'exclusive');
    if(!in_array($mode,['exclusive','inclusive'],true))throw new InvalidArgumentException('Choose how tax is calculated.');
    $rate=bh_inv_scaled($input['rate']??'',2,10000);
    $pdo=db();$pdo->beginTransaction();
    try{
        db_one('SELECT id FROM bh_inv_workspaces WHERE id=:wid FOR UPDATE',['wid'=>$wid]);
        if($id&&!db_one('SELECT id FROM bh_inv_tax_profiles WHERE workspace_id=:wid AND id=:id AND archived_at IS NULL FOR UPDATE',['wid'=>$wid,'id'=>$id]))throw new RuntimeException('Tax profile not found.',404);
        if(db_one('SELECT id FROM bh_inv_tax_profiles WHERE workspace_id=:wid AND name=:name AND id<>:id AND archived_at IS NULL',['wid'=>$wid,'name'=>$name,'id'=>$id]))throw new InvalidArgumentException('A tax profile with this name already exists.');
        $p=['wid'=>$wid,'name'=>$name,'abbr'=>$abbr,'mode'=>$mode,'rate'=>$rate];
        if($id)db_execute('UPDATE bh_inv_tax_profiles SET name=:name,abbreviation=:abbr,mode=:mode,rate_bps=:rate WHERE workspace_id=:wid AND id=:id',$p+['id'=>$id]);
        else{
            db_execute('INSERT INTO bh_inv_tax_profiles(workspace_id,name,abbreviation,mode,rate_bps) VALUES (:wid,:name,:abbr,:mode,:rate)',$p);
            $id=db_last_id();
        }
        $pdo->commit();return ['id'=>$id,'name'=>$name,'abbreviation'=>$abbr,'mode'=>$mode,'rate_bps'=>$rate];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_tax_profile_archive(array $user,int $wid,int $id):void {
    bh_inv_workspace($user,$wid);
    $pdo=db();$pdo->beginTransaction();
    try{
        db_one('SELECT id FROM bh_inv_workspaces WHERE id=:wid FOR UPDATE',['wid'=>$wid]);
        if(!db_one('SELECT id FROM bh_inv_tax_profiles WHERE workspace_id=:wid AND id=:id FOR UPDATE',['wid'=>$wid,'id'=>$id]))throw new RuntimeException('Tax profile not found.',404);
        db_execute('UPDATE bh_inv_tax_profiles SET archived_at=UTC_TIMESTAMP() WHERE workspace_id=:wid AND id=:id AND archived_at IS NULL',['wid'=>$wid,'id'=>$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Document presentation only. All financial fields remain independent. */
function bh_inv_document_fields():array {
    return ['invoice_title'=>['Invoice title',32,'INVOICE'],'estimate_title'=>['Estimate title',32,'ESTIMATE'],
        'subtitle'=>['Subtitle',80,''],'business_address'=>['Business address',180,''],
        'business_contact'=>['Business contact',100,''],'tax_number'=>['Tax registration number',60,''],
        'payment_instructions'=>['Payment instructions',600,''],'footer'=>['Footer message',200,''],
        'default_notes'=>['Default notes',1000,''],'column_description'=>['Description column',20,'Description'],
        'column_quantity'=>['Quantity column',12,'Qty'],'column_price'=>['Unit price column',16,'Unit price'],
        'column_amount'=>['Amount column',16,'Amount'],'custom_column'=>['Extra column (optional)',16,'']];
}
function bh_inv_document_settings(array $input):array {
    $out=[];
    foreach(bh_inv_document_fields() as $key=>[$label,$max,$default]){
        $value=bh_inv_text($input[$key]??$default,$max,false);
        $out[$key]=$value===''&&$default!==''?$default:$value;
    }
    return $out;
}
function bh_inv_document_read(mixed $json):array {
    if($json===null||$json==='')return bh_inv_document_settings([]);
    $data=json_decode((string)$json,true,512,JSON_THROW_ON_ERROR);
    if(!is_array($data))throw new RuntimeException('Invalid document settings.');
    return bh_inv_document_settings($data);
}
function bh_inv_document_snapshot(array $snapshot):array {
    return bh_inv_document_settings(is_array($snapshot['document_settings']??null)?$snapshot['document_settings']:[]);
}
function bh_inv_address_column_exists():bool {
    return db_one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bh_inv_customers' AND COLUMN_NAME='billing_address'")!==null;
}
function bh_inv_document_column_exists(string $table):bool {
    return db_one('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:table AND COLUMN_NAME=:column',['table'=>$table,'column'=>'document_settings_json'])!==null;
}
function bh_inv_templates():array {
    return ['professional'=>'Professional (original)','merchandise'=>'General merchandise (original)','minimal'=>'Modern minimal (original)','executive'=>'Executive (original)','studio'=>'Creative studio (original)','classic'=>'Classic ledger (original)','letterhead'=>'Business letterhead','compact'=>'Compact receipt-style']+bh_inv_refined_templates();
}
/** New template keys are frozen in issued snapshots, leaving original layouts intact. */
function bh_inv_refined_templates():array {
    return ['professional-v2'=>'Professional','merchandise-v2'=>'General merchandise','minimal-v2'=>'Modern minimal','executive-v2'=>'Executive','studio-v2'=>'Creative studio','classic-v2'=>'Classic ledger'];
}
function bh_inv_template_choices(string $current):array {
    $choices=bh_inv_refined_templates()+['letterhead'=>'Business letterhead','compact'=>'Compact receipt-style'];
    if(!isset($choices[$current])&&isset(bh_inv_templates()[$current]))$choices[$current]=bh_inv_templates()[$current];
    return $choices;
}
function bh_inv_template(string $value):string {
    return isset(bh_inv_templates()[$value])?$value:'professional';
}
function bh_inv_defaults(array $user,int $wid,array $input): void {
    $ws=bh_inv_workspace($user,$wid);
    $document=isset($input['document_settings'])?bh_inv_document_settings((array)$input['document_settings']):bh_inv_document_read($ws['document_settings_json']??null);
    $mode=(string)($input['tax_mode']??'none');
    $rate=bh_inv_scaled($input['tax_rate']??'0',2,10000);
    $term=(string)($input['term']??'15');
    $template=(string)($input['template']??'professional');
    $color=(string)($input['color']??'#EA580C');
    if(!in_array($mode,['none','exclusive','inclusive'],true)||!in_array($term,['0','1','5','7','15','30','45','60','90'],true)
       ||!isset(bh_inv_templates()[$template])||!preg_match('/^#[a-fA-F0-9]{6}$/D',$color))
        throw new InvalidArgumentException('Invalid invoice defaults.');
    db_execute('UPDATE bh_inv_workspaces SET tax_mode=:mode,tax_bps=:rate,default_term=:term,template=:template,accent_color=:color,document_settings_json=:document WHERE id=:wid AND client_id=:client',
        ['mode'=>$mode,'rate'=>$mode==='none'?0:$rate,'term'=>(int)$term,'template'=>$template,'color'=>$color,'document'=>json_encode($document,JSON_THROW_ON_ERROR),'wid'=>$wid,'client'=>iw_bh_require_client($user)]);
}
function bh_inv_draft(array $user,int $wid,int $id): ?array {
    bh_inv_workspace($user,$wid);
    return db_one('SELECT * FROM bh_inv_drafts WHERE id=:id AND workspace_id=:wid',['id'=>$id,'wid'=>$wid]);
}
/** Revision hash covers persisted draft values, independent of timestamp granularity. */
function bh_inv_revision(array $draft): string {
    $values=[];
    foreach(['id','workspace_id','customer_id','customer_name','issue_on','due_on','lines_json','tax_mode','tax_bps','net_minor','tax_minor','total_minor','notes','document_settings_json'] as $field)
        $values[$field]=(string)($draft[$field]??'');
    return hash('sha256',json_encode($values,JSON_THROW_ON_ERROR));
}
function bh_inv_save_draft(array $user,int $wid,array $input,?string &$savedRevision=null,bool $estimate=false): int {
    $table=$estimate?'bh_inv_estimates':'bh_inv_drafts';
    $ws=bh_inv_workspace($user,$wid);
    $id=(int)($input['draft_id']??0);
    $customer=db_one('SELECT id,name FROM bh_inv_customers WHERE id=:id AND workspace_id=:wid',
        ['id'=>(int)($input['customer_id']??0),'wid'=>$wid]);
    if (!$customer) throw new InvalidArgumentException('Select a customer.');
    $issue=bh_inv_date((string)($input['issue_on']??''))->format('Y-m-d');
    $due=bh_inv_due($issue,$input['term']??'custom',(string)($input['due_on']??''));
    $lines=$input['lines']??[];
    if(!is_array($lines)||!$lines||count($lines)>50) throw new InvalidArgumentException('Add between 1 and 50 items.');
    $clean=[];
    foreach($lines as $line) {
        if(!is_array($line)) throw new InvalidArgumentException('Invalid line item.');
        $item=(int)($line['item_id']??0);
        if($item&&!db_one('SELECT id FROM bh_inv_items WHERE id=:id AND workspace_id=:wid',['id'=>$item,'wid'=>$wid]))
            throw new InvalidArgumentException('Select an item belonging to this business.');
        $clean[]=['item_id'=>$item?:null,'description'=>bh_inv_text($line['description']??'',300),'detail'=>bh_inv_item_detail($line['detail']??''),
            'quantity_milli'=>bh_inv_scaled($line['quantity']??'',3,1000000),
            'unit_minor'=>bh_inv_scaled($line['price']??'',2,1000000000)]+bh_inv_line_tax_input($line)+bh_inv_custom_line($line);
    }
    $mode=(string)($input['tax_mode']??$ws['tax_mode']);
    $bps=bh_inv_scaled($input['tax_rate']??number_format((int)$ws['tax_bps']/100,2,'.',''),2,10000);
    $discountMode=(string)($input['discount_mode']??'none');
    $discountValue=$discountMode==='none'?0:bh_inv_scaled($input['discount_value']??'',2,$discountMode==='percent'?10000:50000000000000);
    $tot=bh_inv_totals($clean,$mode,$bps,$discountMode,$discountValue);
    $existingDocument=$id?db_one("SELECT document_settings_json FROM $table WHERE id=:id AND workspace_id=:wid",['id'=>$id,'wid'=>$wid]):null;
    $document=isset($input['document_settings'])?bh_inv_document_settings((array)$input['document_settings']):bh_inv_document_read($id?($existingDocument['document_settings_json']??null):($ws['document_settings_json']??null));
    $notes=bh_inv_text($input['notes']??($id?'':$document['default_notes']),1000,false);
    $p=['wid'=>$wid,'customer'=>(int)$customer['id'],'name'=>$customer['name'],'issue'=>$issue,'due'=>$due,
        'lines'=>json_encode($tot['lines'],JSON_THROW_ON_ERROR),'mode'=>$mode,'bps'=>$bps,'net'=>$tot['net_minor'],'tax'=>$tot['tax_minor'],'total'=>$tot['total_minor'],'notes'=>$notes,'document'=>json_encode($document,JSON_THROW_ON_ERROR)];
    if($id) {
        $pdo=db();$pdo->beginTransaction();
        try {
            $current=db_one("SELECT * FROM $table WHERE id=:id AND workspace_id=:wid FOR UPDATE",['id'=>$id,'wid'=>$wid]);
            if(!$current) throw new RuntimeException('Draft not found.',404);
            if($estimate&&(!empty($current['converted_draft_id'])||db_one('SELECT id FROM bh_inv_estimate_issued WHERE workspace_id=:wid AND draft_id=:id',['wid'=>$wid,'id'=>$id])))throw new RuntimeException('This estimate is finalized or converted and cannot be edited.',409);
            if(!$estimate&&db_one('SELECT id FROM bh_inv_issued WHERE workspace_id=:wid AND draft_id=:id',['wid'=>$wid,'id'=>$id]))
                throw new RuntimeException('Issued invoices cannot be edited. Duplicate the invoice to make a new draft.',409);
            $revision=(string)($input['revision']??'');
            if(!hash_equals(bh_inv_revision($current),$revision))
                throw new RuntimeException('This draft changed in another session. Reopen it before saving.',409);
            db_execute("UPDATE $table SET customer_id=:customer,customer_name=:name,issue_on=:issue,due_on=:due,lines_json=:lines,tax_mode=:mode,tax_bps=:bps,net_minor=:net,tax_minor=:tax,total_minor=:total,notes=:notes,document_settings_json=:document WHERE id=:id AND workspace_id=:wid",$p+['id'=>$id]);
            $saved=db_one("SELECT * FROM $table WHERE id=:id AND workspace_id=:wid",['id'=>$id,'wid'=>$wid]);
            if(!$saved) throw new RuntimeException('Draft save could not be verified.');
            $savedRevision=bh_inv_revision($saved);
            $pdo->commit();return $id;
        } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();throw $e; }
    }
    db_execute("INSERT INTO $table (workspace_id,customer_id,customer_name,issue_on,due_on,lines_json,tax_mode,tax_bps,net_minor,tax_minor,total_minor,notes,document_settings_json) VALUES (:wid,:customer,:name,:issue,:due,:lines,:mode,:bps,:net,:tax,:total,:notes,:document)",$p);
    return db_last_id();
}
/** Estimates are separate from invoices and never count as sales or receivables. */
function bh_inv_estimate(array $user,int $wid,int $id):?array {
    bh_inv_workspace($user,$wid);
    return db_one('SELECT * FROM bh_inv_estimates WHERE workspace_id=:wid AND id=:id',['wid'=>$wid,'id'=>$id]);
}
function bh_inv_estimates(array $user,int $wid):array {
    bh_inv_workspace($user,$wid);
    return db_all('SELECT e.id,e.customer_name,e.issue_on,e.due_on,e.total_minor,e.converted_draft_id,q.id AS finalized_id,q.invoice_number AS estimate_number FROM bh_inv_estimates e LEFT JOIN bh_inv_estimate_issued q ON q.draft_id=e.id AND q.workspace_id=e.workspace_id WHERE e.workspace_id=:wid ORDER BY e.updated_at DESC,e.id DESC',['wid'=>$wid]);
}
function bh_inv_convert_estimate(array $user,int $wid,int $id,string $revision):int {
    $ws=bh_inv_workspace($user,$wid);$pdo=db();$pdo->beginTransaction();
    try{
        $est=db_one('SELECT * FROM bh_inv_estimates WHERE workspace_id=:wid AND id=:id FOR UPDATE',['wid'=>$wid,'id'=>$id]);
        if(!$est)throw new RuntimeException('Estimate not found.',404);
        if($est['converted_draft_id']){$pdo->commit();return (int)$est['converted_draft_id'];}
        if(!hash_equals(bh_inv_revision($est),$revision))throw new RuntimeException('Estimate changed. Review it before converting.',409);
        $today=bh_inv_today();
        if($est['due_on']<$today)throw new InvalidArgumentException('This estimate has expired. Update its validity before converting.');
        $lines=array_map(static fn(array $l)=>bh_inv_line_input($l),json_decode($est['lines_json'],true,512,JSON_THROW_ON_ERROR));
        $draft=bh_inv_save_draft($user,$wid,['customer_id'=>(int)$est['customer_id'],'issue_on'=>$today,'term'=>(string)$ws['default_term'],
            'lines'=>$lines,'tax_mode'=>$est['tax_mode'],'tax_rate'=>number_format($est['tax_bps']/100,2,'.',''),'notes'=>$est['notes'],'document_settings'=>bh_inv_document_read($est['document_settings_json']??null)]+bh_inv_discount_spec(json_decode($est['lines_json'],true,512,JSON_THROW_ON_ERROR)));
        db_execute('UPDATE bh_inv_estimates SET converted_draft_id=:draft WHERE id=:id AND workspace_id=:wid',['draft'=>$draft,'id'=>$id,'wid'=>$wid]);
        $pdo->commit();return $draft;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Issue exactly once, with a workspace lock protecting sequential numbering.
 * Neither issuing nor viewing an invoice initiates a payment.
 */
function bh_inv_issued(array $user,int $wid,int $id): ?array {
    bh_inv_workspace($user,$wid);
    return db_one('SELECT * FROM bh_inv_issued WHERE workspace_id=:wid AND id=:id',['wid'=>$wid,'id'=>$id]);
}
function bh_inv_issued_for_draft(array $user,int $wid,int $id): ?array {
    bh_inv_workspace($user,$wid);
    return db_one('SELECT * FROM bh_inv_issued WHERE workspace_id=:wid AND draft_id=:id',['wid'=>$wid,'id'=>$id]);
}
function bh_inv_logo(int $wid): string {
    $row=db_one('SELECT logo_png FROM bh_inv_brand_assets WHERE workspace_id=:wid',['wid'=>$wid]);
    return (string)($row['logo_png']??'');
}
/** Only the owner can change a logo. Normalize with GD; no SVG or external URL. */
function bh_inv_save_logo(array $user,int $wid,array $file): void {
    bh_inv_workspace($user,$wid);
    if(!function_exists('imagecreatefromstring'))throw new InvalidArgumentException('Logo processing is not available on this server yet.');
    $tmp=(string)($file['tmp_name']??'');
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($tmp)||filesize($tmp)>2097152)
        throw new InvalidArgumentException('Upload a PNG or JPEG up to 2 MB.');
    $size=@getimagesize($tmp);
    if(!$size||!in_array($size[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG],true)||$size[0]<1||$size[1]<1||$size[0]>3000||$size[1]>3000||$size[0]*$size[1]>4000000)
        throw new InvalidArgumentException('Use a PNG or JPEG logo under 4 megapixels.');
    $source=@imagecreatefromstring((string)file_get_contents($tmp));
    if(!$source)throw new InvalidArgumentException('The logo could not be decoded.');
    $scale=min(1,600/$size[0],220/$size[1]);
    $w=max(1,(int)round($size[0]*$scale));$h=max(1,(int)round($size[1]*$scale));
    $dest=imagecreatetruecolor($w,$h);
    if(!$dest)throw new RuntimeException('Logo processing failed.');
    imagealphablending($dest,false);imagesavealpha($dest,true);
    imagefill($dest,0,0,imagecolorallocatealpha($dest,255,255,255,127));
    imagecopyresampled($dest,$source,0,0,0,0,$w,$h,$size[0],$size[1]);
    ob_start();$ok=imagepng($dest,null,7);$png=(string)ob_get_clean();
    imagedestroy($source);imagedestroy($dest);
    if(!$ok||strlen($png)>600000)throw new InvalidArgumentException('Use a simpler or smaller logo.');
    $pdo=db();$pdo->beginTransaction();
    try{
        db_one('SELECT id FROM bh_inv_workspaces WHERE id=:wid FOR UPDATE',['wid'=>$wid]);
        db_execute('INSERT INTO bh_inv_brand_assets(workspace_id,logo_png) VALUES (:wid,:png) ON DUPLICATE KEY UPDATE logo_png=VALUES(logo_png)',['wid'=>$wid,'png'=>$png]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_remove_logo(array $user,int $wid):void {
    bh_inv_workspace($user,$wid);$pdo=db();$pdo->beginTransaction();
    try{db_one('SELECT id FROM bh_inv_workspaces WHERE id=:wid FOR UPDATE',['wid'=>$wid]);
        db_execute('DELETE FROM bh_inv_brand_assets WHERE workspace_id=:wid',['wid'=>$wid]);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_logo_uri(string $base64):string {
    if($base64===''||strlen($base64)>800000)return '';
    $raw=base64_decode($base64,true);
    if(!$raw||!str_starts_with($raw,"\x89PNG\r\n\x1a\n"))return '';
    return 'data:image/png;base64,'.$base64;
}
function bh_inv_issue_review(array $draft,array $ws,array $customer,string $logo=''): string {
    return hash('sha256',json_encode([bh_inv_revision($draft),$ws['name'],$ws['accent_color'],$ws['template'],
        $customer['name'],$customer['phone'],$customer['email'],$customer['billing_address']??'',hash('sha256',$logo)],JSON_THROW_ON_ERROR));
}
function bh_inv_final_estimate(array $user,int $wid,int $id,bool $byDraft=false):?array {
    bh_inv_workspace($user,$wid);
    $field=$byDraft?'draft_id':'id';
    return db_one("SELECT * FROM bh_inv_estimate_issued WHERE workspace_id=:wid AND $field=:id",['wid'=>$wid,'id'=>$id]);
}
function bh_inv_issue(array $user,int $wid,int $id,string $revision,bool $estimate=false): int {
    $draftTable=$estimate?'bh_inv_estimates':'bh_inv_drafts';
    $issuedTable=$estimate?'bh_inv_estimate_issued':'bh_inv_issued';
    bh_inv_workspace($user,$wid);
    $pdo=db();$pdo->beginTransaction();
    try {
        $ws=db_one('SELECT * FROM bh_inv_workspaces WHERE id=:wid AND client_id=:client FOR UPDATE',
            ['wid'=>$wid,'client'=>iw_bh_require_client($user)]);
        if(!$ws)throw new RuntimeException('Workspace not found.',404);
        $draft=db_one("SELECT * FROM $draftTable WHERE id=:id AND workspace_id=:wid FOR UPDATE",['id'=>$id,'wid'=>$wid]);
        if(!$draft)throw new RuntimeException('Draft not found.',404);
        $existing=db_one("SELECT id FROM $issuedTable WHERE workspace_id=:wid AND draft_id=:id",['wid'=>$wid,'id'=>$id]);
        if($existing){$pdo->commit();return (int)$existing['id'];}
        if($estimate&&!empty($draft['converted_draft_id']))throw new RuntimeException('Converted estimate cannot be finalized.',409);
        if($estimate&&$draft['due_on']<bh_inv_today())throw new InvalidArgumentException('Update the expired estimate validity first.');
        $customer=db_one('SELECT name,phone,email,billing_address FROM bh_inv_customers WHERE id=:id AND workspace_id=:wid FOR UPDATE',
            ['id'=>(int)$draft['customer_id'],'wid'=>$wid]);
        if(!$customer)throw new RuntimeException('Customer not found.',404);
        $logo=bh_inv_logo($wid);
        if(!hash_equals(bh_inv_issue_review($draft,$ws,$customer,$logo),$revision))
            throw new RuntimeException('The draft, customer or branding changed. Review it again before issuing.',409);
        $lines=json_decode((string)$draft['lines_json'],true,512,JSON_THROW_ON_ERROR);
        // Recompute financial amounts from authoritative decimal quantities and prices.
        $clean=array_map(static fn(array $l)=>['item_id'=>$l['item_id']??null,'description'=>(string)$l['description'],'detail'=>bh_inv_item_detail($l['detail']??''),
            'quantity_milli'=>(int)$l['quantity_milli'],'unit_minor'=>(int)$l['unit_minor']]+bh_inv_line_tax_meta($l)+bh_inv_custom_line($l),$lines);
        if(!$clean)throw new InvalidArgumentException('Add at least one invoice item.');
        $discountMode=(string)($lines[0]['discount_mode']??'none');$discountValue=(int)($lines[0]['discount_value']??0);
        $totals=bh_inv_totals($clean,(string)$draft['tax_mode'],(int)$draft['tax_bps'],$discountMode,$discountValue);
        if($totals['total_minor']!==(int)$draft['total_minor']||$totals['net_minor']!==(int)$draft['net_minor']||$totals['tax_minor']!==(int)$draft['tax_minor'])
            throw new RuntimeException('Invoice totals need to be reviewed.',409);
        $last=db_one("SELECT COALESCE(MAX(sequence_no),0) AS last_no FROM $issuedTable WHERE workspace_id=:wid",['wid'=>$wid]);
        $seq=(int)$last['last_no']+1;
        if($seq>999999999)throw new RuntimeException('Invoice sequence limit reached.');
        $number=($estimate?'EST-':'INV-').str_pad((string)$seq,5,'0',STR_PAD_LEFT);
        $snapshot=['version'=>1,'currency'=>'NGN','number'=>$number,'business'=>['name'=>$ws['name'],'color'=>$ws['accent_color'],'template'=>$ws['template'],'logo'=>base64_encode($logo)],
            'customer'=>$customer,'issue_on'=>$draft['issue_on'],'due_on'=>$draft['due_on'],'tax_mode'=>$draft['tax_mode'],'tax_bps'=>(int)$draft['tax_bps'],
            'notes'=>$draft['notes'],'document_settings'=>bh_inv_document_read($draft['document_settings_json']??null)]+$totals;
        if($estimate)$snapshot['document_type']='estimate';
        db_execute("INSERT INTO $issuedTable (workspace_id,draft_id,sequence_no,invoice_number,snapshot_json,total_minor)
            VALUES (:wid,:draft,:seq,:number,:snapshot,:total)",['wid'=>$wid,'draft'=>$id,'seq'=>$seq,'number'=>$number,
            'snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'total'=>$totals['total_minor']]);
        $issued=db_last_id();$pdo->commit();return $issued;
    } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_duplicate(array $user,int $wid,int $id): int {
    $issued=bh_inv_issued($user,$wid,$id);
    if(!$issued)throw new RuntimeException('Invoice not found.',404);
    $original=bh_inv_draft($user,$wid,(int)$issued['draft_id']);
    if(!$original)throw new RuntimeException('Original draft not found.',404);
    $snapshot=json_decode($issued['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
    $today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
    $ws=bh_inv_workspace($user,$wid);
    $lines=array_map(static fn(array $l)=>bh_inv_line_input($l),$snapshot['lines']);
    return bh_inv_save_draft($user,$wid,['customer_id'=>(int)$original['customer_id'],'issue_on'=>$today,'term'=>(string)$ws['default_term'],
        'lines'=>$lines,'tax_mode'=>$snapshot['tax_mode'],'tax_rate'=>number_format($snapshot['tax_bps']/100,2,'.',''),'notes'=>$snapshot['notes'],'document_settings'=>bh_inv_document_snapshot($snapshot)]+bh_inv_discount_spec($snapshot['lines']));
}
/** Recipient links are bearer capabilities, not customer account access.
 * Store only the hash; rotation invalidates the previous link immediately.
 */
function bh_inv_share_create(array $user,int $wid,int $id): string {
    if(!bh_inv_issued($user,$wid,$id))throw new RuntimeException('Invoice not found.',404);
    $token=bin2hex(random_bytes(32));
    $pdo=db();$pdo->beginTransaction();
    try{
        $row=db_one('SELECT id FROM bh_inv_issued WHERE workspace_id=:wid AND id=:id FOR UPDATE',['wid'=>$wid,'id'=>$id]);
        if(!$row)throw new RuntimeException('Invoice not found.',404);
        db_execute('INSERT INTO bh_inv_shares(issued_id,token_hash,expires_at,created_at)
            VALUES (:id,:hash,UTC_TIMESTAMP()+INTERVAL 7 DAY,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),expires_at=VALUES(expires_at),created_at=VALUES(created_at)',
            ['id'=>$id,'hash'=>hash('sha256',$token)]);
        $pdo->commit();return $token;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_share_revoke(array $user,int $wid,int $id):void {
    if(!bh_inv_issued($user,$wid,$id))throw new RuntimeException('Invoice not found.',404);
    db_execute('DELETE FROM bh_inv_shares WHERE issued_id=:id',['id'=>$id]);
}
function bh_inv_share_status(array $user,int $wid,int $id):?array {
    if(!bh_inv_issued($user,$wid,$id))throw new RuntimeException('Invoice not found.',404);
    return db_one('SELECT expires_at FROM bh_inv_shares WHERE issued_id=:id AND expires_at>UTC_TIMESTAMP()',['id'=>$id]);
}
function bh_inv_share_resolve(string $token):?array {
    if(!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
    return db_one('SELECT i.snapshot_json,w.client_id,COALESCE((SELECT SUM(p.amount_minor) FROM bh_inv_payments p WHERE p.issued_id=i.id AND p.reversed_at IS NULL),0) AS paid_minor FROM bh_inv_shares s
        JOIN bh_inv_issued i ON i.id=s.issued_id JOIN bh_inv_workspaces w ON w.id=i.workspace_id
        WHERE s.token_hash=:hash AND s.expires_at>UTC_TIMESTAMP() LIMIT 1',['hash'=>hash('sha256',$token)]);
}
/** Manual records are merchant assertions, not provider-confirmed payments. */
/** Monthly invoiced sales and actually recorded receipts, not profit or cash flow. */
function bh_inv_sales_series(array $user,int $wid,string $today):array {
    bh_inv_workspace($user,$wid);
    $last=bh_inv_date($today)->modify('first day of this month');
    $first=$last->modify('-11 months');
    $end=$last->modify('+1 month');
    $period=['wid'=>$wid,'first'=>$first->format('Y-m-d'),'end'=>$end->format('Y-m-d')];
    $rows=db_all("SELECT DATE_FORMAT(d.issue_on,'%Y-%m') AS period,SUM(i.total_minor) AS amount
        FROM bh_inv_issued i JOIN bh_inv_drafts d ON d.id=i.draft_id AND d.workspace_id=i.workspace_id
        WHERE i.workspace_id=:wid AND d.issue_on>=:first AND d.issue_on<:end GROUP BY DATE_FORMAT(d.issue_on,'%Y-%m')",$period);
    $receipts=db_all("SELECT DATE_FORMAT(p.paid_on,'%Y-%m') AS period,SUM(p.amount_minor) AS amount
        FROM bh_inv_payments p JOIN bh_inv_issued i ON i.id=p.issued_id
        WHERE i.workspace_id=:wid AND p.reversed_at IS NULL AND p.paid_on>=:first AND p.paid_on<:end
        GROUP BY DATE_FORMAT(p.paid_on,'%Y-%m')",$period);
    $sales=array_column($rows,'amount','period');$paid=array_column($receipts,'amount','period');
    $series=[];
    for($i=0;$i<12;$i++){
        $d=$first->modify('+'.$i.' months');$k=$d->format('Y-m');
        $series[]=['month'=>$k,'label'=>$d->format('M y'),'invoiced'=>(int)($sales[$k]??0),'received'=>(int)($paid[$k]??0)];
    }
    return $series;
}
function bh_inv_payment_state(int $total,int $paid,string $due,string $today):array {
    if($total<0||$paid<0||$paid>$total)throw new RuntimeException('Invalid payment ledger balance.');
    $balance=$total-$paid;
    $overdue=$balance>0&&bh_inv_date($due)<bh_inv_date($today);
    $status=$balance===0?'Paid':($overdue?'Overdue':($paid>0?'Partially paid':'Unpaid'));
    return ['paid_minor'=>$paid,'balance_minor'=>$balance,'overdue'=>$overdue,'status'=>$status];
}
function bh_inv_today():string {
    return (new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
}
function bh_inv_payment_rows(array $user,int $wid,int $id):array {
    if(!bh_inv_issued($user,$wid,$id))throw new RuntimeException('Invoice not found.',404);
    return db_all('SELECT * FROM bh_inv_payments WHERE issued_id=:id ORDER BY paid_on DESC,id DESC',['id'=>$id]);
}
function bh_inv_payment_total(int $id):int {
    return (int)(db_one('SELECT COALESCE(SUM(amount_minor),0) AS paid FROM bh_inv_payments WHERE issued_id=:id AND reversed_at IS NULL',['id'=>$id])['paid']??0);
}
function bh_inv_record_payment(array $user,int $wid,int $id,array $input):int {
    bh_inv_workspace($user,$wid);$actor=iw_bh_require_client($user);
    $key=(string)($input['payment_key']??'');
    if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new InvalidArgumentException('Refresh the invoice before recording payment.');
    $amount=bh_inv_scaled($input['amount']??'',2,100000000000000);
    $date=bh_inv_date((string)($input['paid_on']??''))->format('Y-m-d');
    if($amount<1||$date>bh_inv_today())throw new InvalidArgumentException('Enter a positive amount and an actual payment date.');
    $method=(string)($input['method']??'');
    if(!in_array($method,['bank_transfer','cash','other'],true))throw new InvalidArgumentException('Select a payment method.');
    $reference=bh_inv_text($input['reference']??'',120,false);
    $pdo=db();$pdo->beginTransaction();
    try{
        $issued=db_one('SELECT * FROM bh_inv_issued WHERE workspace_id=:wid AND id=:id FOR UPDATE',['wid'=>$wid,'id'=>$id]);
        if(!$issued)throw new RuntimeException('Invoice not found.',404);
        $old=db_one('SELECT * FROM bh_inv_payments WHERE issued_id=:id AND request_key=:key',['id'=>$id,'key'=>$key]);
        if($old){
            if((int)$old['amount_minor']!==$amount||$old['paid_on']!==$date||$old['method']!==$method||$old['reference_text']!==$reference)
                throw new RuntimeException('This payment request has already been used. Refresh before recording another payment.',409);
            $pdo->commit();return (int)$old['id'];
        }
        if($amount>(int)$issued['total_minor']-bh_inv_payment_total($id))
            throw new InvalidArgumentException('Payment exceeds the outstanding balance.');
        db_execute('INSERT INTO bh_inv_payments(issued_id,request_key,amount_minor,paid_on,method,reference_text,recorded_by)
            VALUES (:id,:key,:amount,:date,:method,:reference,:actor)',
            ['id'=>$id,'key'=>$key,'amount'=>$amount,'date'=>$date,'method'=>$method,'reference'=>$reference,'actor'=>$actor]);
        $payment=db_last_id();$pdo->commit();return $payment;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_reverse_payment(array $user,int $wid,int $id,int $payment,string $reason):void {
    bh_inv_workspace($user,$wid);$actor=iw_bh_require_client($user);
    $reason=bh_inv_text($reason,250);
    $pdo=db();$pdo->beginTransaction();
    try{
        if(!db_one('SELECT id FROM bh_inv_issued WHERE workspace_id=:wid AND id=:id FOR UPDATE',['wid'=>$wid,'id'=>$id]))
            throw new RuntimeException('Invoice not found.',404);
        $row=db_one('SELECT id,reversed_at FROM bh_inv_payments WHERE issued_id=:id AND id=:p FOR UPDATE',['id'=>$id,'p'=>$payment]);
        if(!$row)throw new RuntimeException('Payment not found.',404);
        if(!$row['reversed_at'])db_execute('UPDATE bh_inv_payments SET reversed_at=UTC_TIMESTAMP(),reversed_by=:actor,reversal_reason=:reason WHERE id=:p AND issued_id=:id AND reversed_at IS NULL',
            ['actor'=>$actor,'reason'=>$reason,'p'=>$payment,'id'=>$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Calendar anchored recurrence: Jan 31 -> Feb last day -> Mar 31.
 * Pure calculation only; no scheduler or customer email is enabled here.
 */
function bh_inv_occurrence(string $start,string $frequency,int $index):string {
    if($index<0||$index>1200)throw new InvalidArgumentException('Invalid recurrence index.');
    $date=bh_inv_date($start);
    if($frequency==='weekly')return $date->modify('+'.($index*7).' days')->format('Y-m-d');
    $months=['monthly'=>1,'quarterly'=>3,'yearly'=>12][$frequency]??0;
    if(!$months)throw new InvalidArgumentException('Invalid recurrence frequency.');
    $month=$date->modify('first day of this month')->modify('+'.($months*$index).' months');
    return $month->setDate((int)$month->format('Y'),(int)$month->format('m'),min((int)$date->format('d'),(int)$month->format('t')))->format('Y-m-d');
}
/** A recurring schedule copies an issued invoice into reviewable drafts only. */
function bh_inv_schedule_create(array $user,int $wid,int $id,array $input):int {
    $source=bh_inv_issued($user,$wid,$id);
    if(!$source)throw new RuntimeException('Invoice not found.',404);
    $start=bh_inv_date((string)($input['start_on']??''))->format('Y-m-d');
    if($start<bh_inv_today())throw new InvalidArgumentException('Choose today or a future first invoice date.');
    $freq=(string)($input['frequency']??'');
    bh_inv_occurrence($start,$freq,0);
    $end=trim((string)($input['end_on']??''));
    if($end!==''&&bh_inv_date($end)<bh_inv_date($start))throw new InvalidArgumentException('End date cannot precede first invoice date.');
    $snapshot=json_decode($source['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
    $term=(int)bh_inv_date($snapshot['issue_on'])->diff(bh_inv_date($snapshot['due_on']))->format('%r%a');
    if($term<0||$term>365)throw new InvalidArgumentException('Recurring invoices require payment terms of 365 days or less.');
    db_execute('INSERT INTO bh_inv_schedules(workspace_id,source_issued_id,frequency,start_on,end_on,next_on,term_days)
        VALUES (:wid,:id,:freq,:start,:end,:next,:term) ON DUPLICATE KEY UPDATE id=id',
        ['wid'=>$wid,'id'=>$id,'freq'=>$freq,'start'=>$start,'end'=>$end?:null,'next'=>$start,'term'=>$term]);
    return (int)db_one('SELECT id FROM bh_inv_schedules WHERE workspace_id=:wid AND source_issued_id=:id',['wid'=>$wid,'id'=>$id])['id'];
}
function bh_inv_schedules(array $user,int $wid):array {
    bh_inv_workspace($user,$wid);
    return db_all('SELECT s.*,i.invoice_number,d.customer_name FROM bh_inv_schedules s
        JOIN bh_inv_issued i ON i.id=s.source_issued_id AND i.workspace_id=s.workspace_id
        JOIN bh_inv_drafts d ON d.id=i.draft_id WHERE s.workspace_id=:wid ORDER BY s.next_on,s.id',['wid'=>$wid]);
}
function bh_inv_schedule_toggle(array $user,int $wid,int $sid,bool $resume):void {
    bh_inv_workspace($user,$wid);
    $pdo=db();$pdo->beginTransaction();
    try{
        $s=db_one('SELECT * FROM bh_inv_schedules WHERE workspace_id=:wid AND id=:sid FOR UPDATE',['wid'=>$wid,'sid'=>$sid]);
        if(!$s)throw new RuntimeException('Schedule not found.',404);
        if($resume&&($s['state']==='finished'||($s['end_on']&&$s['next_on']>$s['end_on'])))throw new InvalidArgumentException('This schedule has ended.');
        if($s['state']!=='finished')db_execute('UPDATE bh_inv_schedules SET state=:state WHERE id=:sid AND workspace_id=:wid',['state'=>$resume?'active':'paused','sid'=>$sid,'wid'=>$wid]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
/** Caller must verify the account's pilot entitlement before worker invocation.
 * A transaction links each occurrence to its draft and advances the cursor.
 */
function bh_inv_generate_occurrence(array $user,int $wid,int $sid,string $today):?int {
    bh_inv_workspace($user,$wid);bh_inv_date($today);
    $pdo=db();$pdo->beginTransaction();
    try{
        $s=db_one('SELECT * FROM bh_inv_schedules WHERE workspace_id=:wid AND id=:sid FOR UPDATE',['wid'=>$wid,'sid'=>$sid]);
        if(!$s)throw new RuntimeException('Schedule not found.',404);
        if($s['state']!=='active'||$s['next_on']>$today){$pdo->commit();return null;}
        if($s['end_on']&&$s['next_on']>$s['end_on']){
            db_execute("UPDATE bh_inv_schedules SET state='finished' WHERE id=:sid",['sid'=>$sid]);$pdo->commit();return null;
        }
        $index=(int)$s['next_index'];$date=bh_inv_occurrence($s['start_on'],$s['frequency'],$index);
        if($date!==$s['next_on'])throw new RuntimeException('Schedule cursor mismatch.');
        $old=db_one('SELECT draft_id FROM bh_inv_occurrences WHERE schedule_id=:sid AND occurrence_no=:n',['sid'=>$sid,'n'=>$index]);
        if($old)throw new RuntimeException('Duplicate recurrence cursor. Review schedule.');
        $source=bh_inv_issued($user,$wid,(int)$s['source_issued_id']);
        if(!$source)throw new RuntimeException('Source invoice not found.');
        $original=bh_inv_draft($user,$wid,(int)$source['draft_id']);
        if(!$original)throw new RuntimeException('Source draft not found.');
        $snapshot=json_decode($source['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
        // Keep the issued prices and descriptions; do not silently apply updated catalogue prices.
        $lines=array_map(static fn(array $l)=>bh_inv_line_input($l,false),$snapshot['lines']);
        $due=bh_inv_date($date)->modify('+'.(int)$s['term_days'].' days')->format('Y-m-d');
        $draft=bh_inv_save_draft($user,$wid,['customer_id'=>(int)$original['customer_id'],'issue_on'=>$date,'term'=>'custom','due_on'=>$due,
            'lines'=>$lines,'tax_mode'=>$snapshot['tax_mode'],'tax_rate'=>number_format($snapshot['tax_bps']/100,2,'.',''),'notes'=>$snapshot['notes'],'document_settings'=>bh_inv_document_snapshot($snapshot)]+bh_inv_discount_spec($snapshot['lines']));
        db_execute('INSERT INTO bh_inv_occurrences(schedule_id,occurrence_no,occurs_on,draft_id) VALUES (:sid,:n,:date,:draft)',
            ['sid'=>$sid,'n'=>$index,'date'=>$date,'draft'=>$draft]);
        $next=$index<1200?bh_inv_occurrence($s['start_on'],$s['frequency'],$index+1):$date;
        $state=$index>=1200||($s['end_on']&&$next>$s['end_on'])?'finished':'active';
        db_execute('UPDATE bh_inv_schedules SET next_index=:n,next_on=:next,state=:state WHERE id=:sid',
            ['n'=>$index+1,'next'=>$next,'state'=>$state,'sid'=>$sid]);
        $pdo->commit();return $draft;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function bh_inv_schema(): void {
    if(!iworks_schema_mutation_allowed()) throw new RuntimeException('Controlled migration required.');
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_workspaces (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, client_id INT UNSIGNED NOT NULL, company_id INT UNSIGNED NULL,
        name VARCHAR(200) NOT NULL, identity_key VARCHAR(80) NOT NULL,
        tax_mode VARCHAR(12) NOT NULL DEFAULT 'none', tax_bps SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        default_term SMALLINT UNSIGNED NOT NULL DEFAULT 15, template VARCHAR(24) NOT NULL DEFAULT 'professional',
        accent_color CHAR(7) NOT NULL DEFAULT '#EA580C', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_inv_identity(client_id,identity_key), KEY bh_inv_owner(client_id,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_customers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, name VARCHAR(180) NOT NULL,
        phone VARCHAR(40) NOT NULL DEFAULT '', email VARCHAR(254) NOT NULL DEFAULT '',
        KEY bh_inv_customer_scope(workspace_id,name), CONSTRAINT bh_inv_customer_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, name VARCHAR(200) NOT NULL,
        unit_minor BIGINT UNSIGNED NOT NULL, KEY bh_inv_item_scope(workspace_id,name),
        CONSTRAINT bh_inv_item_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_drafts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, customer_id INT UNSIGNED NOT NULL,
        customer_name VARCHAR(180) NOT NULL, issue_on DATE NOT NULL, due_on DATE NOT NULL, lines_json LONGTEXT NOT NULL,
        tax_mode VARCHAR(12) NOT NULL, tax_bps SMALLINT UNSIGNED NOT NULL, net_minor BIGINT UNSIGNED NOT NULL,
        tax_minor BIGINT UNSIGNED NOT NULL, total_minor BIGINT UNSIGNED NOT NULL, notes VARCHAR(1000) NOT NULL DEFAULT '',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY bh_inv_draft_scope(workspace_id,updated_at), CONSTRAINT bh_inv_draft_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_issued (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, draft_id INT UNSIGNED NOT NULL,
        sequence_no INT UNSIGNED NOT NULL, invoice_number VARCHAR(32) NOT NULL, snapshot_json LONGTEXT NOT NULL,
        total_minor BIGINT UNSIGNED NOT NULL, issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_inv_once(workspace_id,draft_id), UNIQUE KEY bh_inv_sequence(workspace_id,sequence_no),
        UNIQUE KEY bh_inv_number(workspace_id,invoice_number), CONSTRAINT bh_inv_issued_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id),
        CONSTRAINT bh_inv_issued_draft FOREIGN KEY(draft_id) REFERENCES bh_inv_drafts(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_brand_assets (
        workspace_id INT UNSIGNED PRIMARY KEY, logo_png MEDIUMBLOB NOT NULL,
        CONSTRAINT bh_inv_brand_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_shares (
        issued_id INT UNSIGNED PRIMARY KEY, token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL,
        UNIQUE KEY bh_inv_share_token(token_hash), CONSTRAINT bh_inv_share_invoice FOREIGN KEY(issued_id) REFERENCES bh_inv_issued(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_payments (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, issued_id INT UNSIGNED NOT NULL,
        request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        amount_minor BIGINT UNSIGNED NOT NULL, paid_on DATE NOT NULL, method VARCHAR(24) NOT NULL,
        reference_text VARCHAR(120) NOT NULL DEFAULT '', recorded_by INT UNSIGNED NOT NULL,
        recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reversed_at DATETIME NULL, reversed_by INT UNSIGNED NULL, reversal_reason VARCHAR(250) NULL,
        UNIQUE KEY bh_inv_payment_once(issued_id,request_key), KEY bh_inv_payment_balance(issued_id,reversed_at),
        CONSTRAINT bh_inv_payment_invoice FOREIGN KEY(issued_id) REFERENCES bh_inv_issued(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_schedules (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, source_issued_id INT UNSIGNED NOT NULL,
        frequency VARCHAR(16) NOT NULL, start_on DATE NOT NULL, end_on DATE NULL, next_on DATE NOT NULL,
        next_index INT UNSIGNED NOT NULL DEFAULT 0, term_days SMALLINT UNSIGNED NOT NULL,
        state VARCHAR(16) NOT NULL DEFAULT 'active', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_inv_schedule_source(workspace_id,source_issued_id), KEY bh_inv_schedule_due(state,next_on),
        CONSTRAINT bh_inv_schedule_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id),
        CONSTRAINT bh_inv_schedule_source_fk FOREIGN KEY(source_issued_id) REFERENCES bh_inv_issued(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_occurrences (
        schedule_id INT UNSIGNED NOT NULL, occurrence_no INT UNSIGNED NOT NULL, occurs_on DATE NOT NULL,
        draft_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(schedule_id,occurrence_no), UNIQUE KEY bh_inv_occurrence_date(schedule_id,occurs_on), UNIQUE KEY bh_inv_occurrence_draft(draft_id),
        CONSTRAINT bh_inv_occurrence_schedule FOREIGN KEY(schedule_id) REFERENCES bh_inv_schedules(id),
        CONSTRAINT bh_inv_occurrence_draft_fk FOREIGN KEY(draft_id) REFERENCES bh_inv_drafts(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_item_details (
        item_id INT UNSIGNED PRIMARY KEY, detail VARCHAR(600) NOT NULL DEFAULT '', kind VARCHAR(12) NOT NULL DEFAULT 'service',
        CONSTRAINT bh_inv_item_detail_fk FOREIGN KEY(item_id) REFERENCES bh_inv_items(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_estimates (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, customer_id INT UNSIGNED NOT NULL,
        customer_name VARCHAR(180) NOT NULL, issue_on DATE NOT NULL, due_on DATE NOT NULL, lines_json LONGTEXT NOT NULL,
        tax_mode VARCHAR(12) NOT NULL, tax_bps SMALLINT UNSIGNED NOT NULL, net_minor BIGINT UNSIGNED NOT NULL,
        tax_minor BIGINT UNSIGNED NOT NULL, total_minor BIGINT UNSIGNED NOT NULL, notes VARCHAR(1000) NOT NULL DEFAULT '',
        converted_draft_id INT UNSIGNED NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY bh_inv_estimate_scope(workspace_id,updated_at), UNIQUE KEY bh_inv_estimate_conversion(converted_draft_id),
        CONSTRAINT bh_inv_estimate_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id),
        CONSTRAINT bh_inv_estimate_draft FOREIGN KEY(converted_draft_id) REFERENCES bh_inv_drafts(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_estimate_issued (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL, draft_id INT UNSIGNED NOT NULL,
        sequence_no INT UNSIGNED NOT NULL, invoice_number VARCHAR(32) NOT NULL, snapshot_json LONGTEXT NOT NULL,
        total_minor BIGINT UNSIGNED NOT NULL, issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY bh_est_once(workspace_id,draft_id), UNIQUE KEY bh_est_seq(workspace_id,sequence_no),
        UNIQUE KEY bh_est_number(workspace_id,invoice_number),
        CONSTRAINT bh_est_final_ws FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id),
        CONSTRAINT bh_est_final_draft FOREIGN KEY(draft_id) REFERENCES bh_inv_estimates(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db_execute("CREATE TABLE IF NOT EXISTS bh_inv_tax_profiles (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, workspace_id INT UNSIGNED NOT NULL,
        name VARCHAR(80) NOT NULL, abbreviation VARCHAR(16) NOT NULL DEFAULT '',
        mode VARCHAR(12) NOT NULL, rate_bps SMALLINT UNSIGNED NOT NULL,
        archived_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY bh_inv_tax_scope(workspace_id,archived_at,name),
        CONSTRAINT bh_inv_tax_workspace FOREIGN KEY(workspace_id) REFERENCES bh_inv_workspaces(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if(!bh_inv_address_column_exists())db_execute("ALTER TABLE bh_inv_customers ADD COLUMN billing_address VARCHAR(500) NOT NULL DEFAULT ''");
    foreach(['bh_inv_workspaces','bh_inv_drafts','bh_inv_estimates'] as $table){
        if(!bh_inv_document_column_exists($table))db_execute("ALTER TABLE $table ADD COLUMN document_settings_json TEXT NULL");
    }
}
