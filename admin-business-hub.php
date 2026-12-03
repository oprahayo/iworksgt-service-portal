<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_verification.php';
require __DIR__.'/app/bh_compliance.php';
require_roles(['admin']);
$user=current_user();
iw_bh_review_admin($user);
header('Cache-Control: private, no-store');
if(!iw_bh_schema_ready()){http_response_code(503);exit('Business Hub is not available yet.');}
$id=max(0,(int)($_GET['id']??0));
$filter=is_string($_GET['filter']??null)?$_GET['filter']:'review';
$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
$offset=max(0,min(100000,(int)($_GET['offset']??0)));
$filters=['review'=>'Ready for review','pending'=>'Awaiting documents','needs_information'=>'More information','verified'=>'Verified','rejected'=>'Not verified','all'=>'All businesses'];
if(!isset($filters[$filter]))$filter='review';
$base='admin-business-hub.php?'.http_build_query(['filter'=>$filter,'q'=>$search,'offset'=>$offset]);
if(method_is('POST')){
    require_csrf();
    try{
        if(!$id)throw new InvalidArgumentException('Choose a business.');
        switch($_POST['form_action']??''){
          case 'review':
            iw_bh_review_decide($user,$id,(string)($_POST['decision']??''),(string)($_POST['note']??''),(string)($_POST['revision']??''),($_POST['confirmed']??'')==='1');flash('success','Verification decision saved.');break;
          case 'compliance_year':iw_bh_compliance_save($user,$id,$_POST);flash('success','Filing year saved.');break;
          case 'compliance_history':iw_bh_compliance_confirm_history($user,$id,(string)($_POST['revision']??''),($_POST['confirmed']??'')==='1');flash('success','Filing history reviewed.');break;
          default:throw new InvalidArgumentException('Invalid review action.');
        }
    }catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
    catch(Throwable $e){flash('error',$e->getCode()===409?'Review changed. Check the latest details.':'Could not save this decision.');error_log('Business Hub review: '.get_class($e));}
    redirect($base.'&id='.$id);
}
try{$detail=$id?iw_bh_review_detail($user,$id):null;$compliance=$detail?iw_bh_compliance_detail($user,$detail['company']):null;$queue=$detail?[]:iw_bh_review_queue($user,$filter,$search,$offset);}
catch(Throwable $e){http_response_code($e->getCode()===404?404:503);exit('Review unavailable.');}
$_GET['page']='business_hub_admin';$title='Business Hub - '.app_name();
require __DIR__.'/views/partials/header.php';
require __DIR__.'/views/admin-business-hub.php';
require __DIR__.'/views/partials/footer.php';
