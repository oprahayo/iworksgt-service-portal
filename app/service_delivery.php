<?php
declare(strict_types=1);
function iw_service_checkout_requirements(int $id):array {
 $fields=[];$manual=false;
 foreach(list_intake_forms_for_service($id,true) as $form){
  if((int)($form['is_required']??1)!==1)continue;
  $raw=intake_decode_json_array((string)$form['schema_json']);
  if(!isset($raw['steps'])||!is_array($raw['steps'])){$manual=true;continue;}
  $schema=normalize_intake_schema($raw);
  foreach($schema['steps']??[] as $step)foreach($step['fields']??[] as $field){
   if(!in_array($field['type'],['text','textarea','email','phone','select','radio','date'],true)||!empty($field['conditions'])||!empty($field['validation'])){$manual=true;continue;}
   $key='f'.(int)$form['intake_form_id'].'_'.hash('sha256',(string)$field['key']);
   if(isset($fields[$key])){$manual=true;continue;}$fields[$key]=$field;
  }
 }
 return ['fields'=>$fields,'manual'=>$manual||count($fields)>30];
}
function iw_service_checkout_description(int $id,array $post):string{
 $schema=iw_service_checkout_requirements($id);
 if($schema['manual'])throw new RuntimeException('This service requires secure reviewed information before payment. Contact iWorks.');
 $desc=$post['description']??'';
 if(!is_string($desc)||mb_strlen(trim($desc))<3||mb_strlen($desc)>4000)throw new RuntimeException('Provide your service requirements before payment.');
 $answers=$post['service_answers']??[];if(!is_array($answers))throw new RuntimeException('Invalid service details.');
 $lines=[];
 foreach($schema['fields'] as $key=>$field){
  $value=$answers[$key]??'';if(!is_string($value)||mb_strlen($value)>2000)throw new RuntimeException('Invalid service detail.');
  $value=trim($value);if($value===''&&!empty($field['required']))throw new RuntimeException('Complete '.$field['label'].' before payment.');
  if($value==='')continue;
  if(in_array($field['type'],['select','radio'],true)&&!in_array($value,$field['options'],true))throw new RuntimeException('Choose a valid '.$field['label'].'.');
  if($field['type']==='email'&&!filter_var($value,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email.');
  if($field['type']==='date'&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)||!checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4))))throw new RuntimeException('Enter a valid date.');
  $lines[]=$field['label'].': '.$value;
 }
 $result=trim($desc).($lines?"\n\nSubmitted service details\n".implode("\n",$lines):'');
 if(strlen($result)>50000)throw new RuntimeException('Contact support for a reviewed application.');
 return $result;
}
function iw_service_progress_templates():array{return [
 'review'=>['Application under review','Our staff are reviewing your submitted information.','active'],
 'working'=>['Processing started','Work on your service has started.','active'],
 'submitted'=>['Application submitted','We have submitted your application to the relevant provider or authority.','active'],
 'clarification'=>['Your response is required','Please review the specific request and reply in Messages.','attention'],
 'approved'=>['Approval received','The relevant approval has been received.','complete'],
 'ready'=>['Deliver service','Your service has been delivered. Your completed work is available in Documents.','complete'],
];}
function iw_service_progress_staff(array $user,array $job):bool {
 return ($job['payment_status_effective']??$job['payment_status']??'')==='paid'&&!in_array($job['status'],['delivered','closed','cancelled'],true)&&(!empty($job['agent_id'])||!empty($job['managed_by_admin_id']))&&(($user['role']??'')==='admin'||(($user['role']??'')==='agent'&&(int)$job['agent_id']===(int)$user['id']));
}
function iw_service_progress_publish(array $user,int $id,string $code,string $note,int $proof):void{
 $templates=iw_service_progress_templates();$note=trim($note);
 if(!isset($templates[$code])||mb_strlen($note)>1000||($code==='clarification'&&$note===''))throw new InvalidArgumentException('Choose a valid update and provide the required details.');
 $pdo=db();$pdo->beginTransaction();
 try{
  db_one('SELECT id FROM jobs WHERE id=:id FOR UPDATE',['id'=>$id]);$job=get_job($id);
  if(!$job||!iw_service_progress_staff($user,$job)||iworks_cac_owns_job_intake($id))throw new InvalidArgumentException('Assign a paid non-CAC order before publishing.');
  if(in_array($code,['approved','ready'],true)&&$proof<1)throw new InvalidArgumentException('Upload a delivery document or supporting proof in Documents, then select it before publishing.');
  if($proof>0){$file=db_one("SELECT f.id,f.file_name FROM job_files f JOIN users u ON u.id=f.user_id WHERE f.id=:f AND f.job_id=:j AND u.role IN ('admin','agent') FOR UPDATE",['f'=>$proof,'j'=>$id]);if(!$file)throw new InvalidArgumentException('Choose evidence uploaded by staff for this order.');}
  [$title,$message,$tone]=$templates[$code];
  $body='[Service update: '.$code.'] '.$title."\n".$message.($note!==''?"\n".$note:'').($proof>0?"\nEvidence: ".$file['file_name'].' (document #'.$proof.')':'');
  $last=db_one("SELECT comment FROM job_comments WHERE job_id=:j AND comment_type='system' ORDER BY id DESC LIMIT 1",['j'=>$id]);
  if(($last['comment']??'')===$body)throw new InvalidArgumentException('This update is already recorded.');
  $target=match($code){'review','working','submitted','approved'=>'in_progress','clarification'=>'waiting_client','ready'=>'delivered',default=>null};
  if($target!==null&&$job['status']!==$target)update_job_status($id,$target,(int)$user['id'],(string)$user['role'],$title.'.');
  add_system_job_comment($id,(int)$user['id'],$body,false);
  if($target!=='delivered')create_notification((int)$job['client_id'],$title,$message.' Open your service for details.',url('job',['id'=>$id]));
  $pdo->commit();
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_service_comment_display(array $c):array{
 $body=(string)($c['comment']??'');$tone='neutral';$title='';
 if(($c['comment_type']??'')==='system'){
  $tone='active';
  if(preg_match('/^\[Service update: ([a-z_]+)\] /',$body,$m)&&isset(iw_service_progress_templates()[$m[1]])){[$title,,$tone]=iw_service_progress_templates()[$m[1]];$body=substr($body,strlen($m[0]));}
  $body=str_replace('Agent assignment updated.','Staff assignment updated.',$body);
 }
 return ['body'=>$body,'tone'=>$tone,'title'=>$title];
}
function iw_service_old_form_prompt(array $c):bool{return ($c['comment_type']??'')==='system'&&str_starts_with((string)($c['comment']??''),'Action required: Please complete the intake form(s)');}
