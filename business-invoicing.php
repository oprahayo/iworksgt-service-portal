<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_invoicing.php';
require __DIR__.'/app/bh_statements.php';
require_roles(['client']);
$user=current_user();
header('Cache-Control: private, no-store');
$pilot=bh_inv_pilot($user)&&iw_bh_schema_ready()&&bh_inv_ready();
$wid=max(0,(int)($_GET['workspace']??0));
$ws=null;$workspaces=[];$customers=[];$items=[];$drafts=[];$draft=null;$companies=[];$issued=null;
$tab=(string)($_GET['tab']??'invoices');
if(!in_array($tab,['invoices','estimates','estimate_editor','estimate_review','estimate_final','customers','statements','items','branding','recurring','reminders','editor','review','issued'],true)) $tab='invoices';
function bh_inv_link(int $wid=0,string $tab='invoices',int $draft=0):string {
    return 'business-invoicing.php?'.http_build_query(['workspace'=>$wid,'tab'=>$tab]+($draft?['draft'=>$draft]:[]));
}
if(method_is('POST')) {
    require_csrf();
    if(!$pilot) { http_response_code(403);exit('Invoicing is not enabled.'); }
    $action=(string)($_POST['form_action']??'');
    $ajax=in_array($action,['add_customer','edit_customer','add_item','edit_item','draft','estimate','tax_profile_save','tax_profile_archive'],true)&&($_POST['inline']??'')==='1';
    try {
        if($action==='workspace') {
            $wid=bh_inv_create_workspace($user,$_POST);
            redirect(bh_inv_link($wid));
        }
        bh_inv_workspace($user,$wid);
        if($action==='add_customer') $result=bh_inv_add_customer($user,$wid,$_POST);
        elseif($action==='edit_customer') $result=bh_inv_edit_customer($user,$wid,(int)($_POST['record_id']??0),$_POST);
        elseif($action==='add_item') $result=bh_inv_add_item($user,$wid,$_POST);
        elseif($action==='edit_item') $result=bh_inv_save_item($user,$wid,(int)($_POST['record_id']??0),$_POST);
        elseif($action==='tax_profile_save') $result=bh_inv_tax_profile_save($user,$wid,(int)($_POST['record_id']??0),$_POST);
        elseif($action==='tax_profile_archive') { bh_inv_tax_profile_archive($user,$wid,(int)($_POST['record_id']??0));$result=['id'=>(int)$_POST['record_id']]; }
        elseif($action==='defaults') { bh_inv_defaults($user,$wid,$_POST);$result=[]; }
        elseif($action==='logo') { bh_inv_save_logo($user,$wid,$_FILES['logo']??[]);$result=[]; }
        elseif($action==='remove_logo') { bh_inv_remove_logo($user,$wid);$result=[]; }
        elseif($action==='schedule_create') {
            if(($_POST['confirm_schedule']??'')!=='1')throw new InvalidArgumentException('Confirm recurring draft generation.');
            bh_inv_schedule_create($user,$wid,(int)($_POST['issued_id']??0),$_POST);
            flash('success','Recurring schedule saved. Drafts only; no automatic sending or debit.');
            redirect(bh_inv_link($wid,'recurring'));
        }
        elseif($action==='schedule_pause'||$action==='schedule_resume') {
            bh_inv_schedule_toggle($user,$wid,(int)($_POST['schedule_id']??0),$action==='schedule_resume');
            flash('success','Schedule updated.');
            redirect(bh_inv_link($wid,'recurring'));
        }
        elseif($action==='record_payment'||$action==='reverse_payment') {
            $id=(int)($_POST['issued_id']??0);
            if($action==='record_payment'){
                if(($_POST['confirm_payment']??'')!=='1')throw new InvalidArgumentException('Confirm that the money has already been received.');
                bh_inv_record_payment($user,$wid,$id,$_POST);
                flash('success','Payment recorded. No funds moved through iWorks.');
            }else{
                bh_inv_reverse_payment($user,$wid,$id,(int)($_POST['payment_id']??0),(string)($_POST['reason']??''));
                flash('success','Payment record reversed. No refund was sent.');
            }
            redirect(bh_inv_link($wid,'issued',$id));
        }
        elseif($action==='share_create'||$action==='share_revoke') {
            $id=(int)($_POST['issued_id']??0);
            if($action==='share_create'){
                if(($_POST['confirm_share']??'')!=='1')throw new InvalidArgumentException('Confirm that the intended recipient may view this invoice.');
                $token=bh_inv_share_create($user,$wid,$id);
                flash('bh_share_'.$wid.'_'.$id,'https://portal.iworksgt.com/business-invoice-share.php#'.$token);
            }else{
                bh_inv_share_revoke($user,$wid,$id);
                flash('success','Previous invoice link revoked.');
            }
            redirect(bh_inv_link($wid,'issued',$id));
        }
        elseif($action==='issue') {
            if(($_POST['confirm_issue']??'')!=='1')throw new InvalidArgumentException('Confirm that the invoice is ready to issue.');
            $id=bh_inv_issue($user,$wid,(int)($_POST['draft_id']??0),(string)($_POST['revision']??''));
            flash('success','Invoice issued. No payment has been collected.');
            redirect(bh_inv_link($wid,'issued',$id));
        } elseif($action==='duplicate') {
            $id=bh_inv_duplicate($user,$wid,(int)($_POST['issued_id']??0));
            flash('success','New draft created.');
            redirect(bh_inv_link($wid,'editor',$id));
        } elseif($action==='convert_estimate') {
            if(($_POST['confirm_conversion']??'')!=='1')throw new InvalidArgumentException('Confirm conversion to a new invoice draft.');
            $id=bh_inv_convert_estimate($user,$wid,(int)($_POST['estimate_id']??0),(string)($_POST['revision']??''));
            flash('success','Estimate converted to an invoice draft. Review before issuing.');
            redirect(bh_inv_link($wid,'editor',$id));
        } elseif($action==='finalize_estimate') {
            if(($_POST['confirm_issue']??'')!=='1')throw new InvalidArgumentException('Confirm that the quotation is ready to finalize.');
            $id=bh_inv_issue($user,$wid,(int)($_POST['draft_id']??0),(string)($_POST['revision']??''),true);
            flash('success','Estimate finalized. No invoice or payment was created.');
            redirect(bh_inv_link($wid,'estimate_final',$id));
        } elseif($action==='draft'||$action==='estimate') {
            // Autosave updates an existing draft only; first save is explicit.
            if($ajax && (int)($_POST['draft_id']??0)<1) throw new InvalidArgumentException('Save the new draft first.');
            $savedRevision=null;
            $id=bh_inv_save_draft($user,$wid,$_POST,$savedRevision,$action==='estimate');
            if($ajax) {
                $result=['id'=>$id,'revision'=>$savedRevision];
            } else {
                flash('success',$action==='estimate'?'Estimate saved.':'Draft saved.');
                $next=$_POST['save_next']??'';
                $editorTab=$action==='estimate'?'estimate_editor':'editor';
                if($next==='review')redirect(bh_inv_link($wid,$action==='estimate'?'estimate_review':'review',$id));
                if($next==='new')redirect(bh_inv_link($wid,$editorTab));
                if($next==='list')redirect(bh_inv_link($wid,$action==='estimate'?'estimates':'invoices'));
                redirect(bh_inv_link($wid,$editorTab,$id));
            }
        } else throw new InvalidArgumentException('Invalid action.');
        if($ajax) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok'=>true,'record'=>$result],JSON_THROW_ON_ERROR);exit;
        }
        flash('success','Saved.');
        redirect(bh_inv_link($wid,$tab));
    } catch(Throwable $e) {
        $message=$e instanceof InvalidArgumentException || $e->getCode()===409 ? $e->getMessage():'Could not save your request. Please try again.';
        if($ajax) { http_response_code($e->getCode()===409?409:422);header('Content-Type: application/json; charset=UTF-8');echo json_encode(['ok'=>false,'message'=>$message]);exit; }
        // Render the submitted editor state after validation instead of discarding it.
        if(in_array($action,['draft','estimate'],true)&&$wid) { $tab=$action==='estimate'?'estimate_editor':'editor';$formError=$message;$submitted=$_POST;if($e->getCode()===409)$submitted['conflict']=true; }
        else { flash('error',$message);redirect(bh_inv_link($wid,$tab,(int)($_GET['draft']??0))); }
    }
}
if($pilot) {
    $workspaces=bh_inv_workspaces($user);
    $setupRequested=($_GET['setup']??'')==='1'&&!$wid;
    if(!$wid&&$workspaces&&!$setupRequested) $wid=(int)$workspaces[0]['id'];
    if($wid) {
        try {$ws=bh_inv_workspace($user,$wid);}
        catch(Throwable $e){http_response_code(404);exit('Workspace not found.');}
        if(in_array($tab,['editor','estimate_editor','customers','statements'],true)) $customers=bh_inv_list($user,$wid,'customers');
        if($tab==='statements'){
            $statement=null;$statementError='';
            $statementCustomer=max(0,(int)($_GET['customer']??0));
            $statementTo=is_string($_GET['to']??null)?$_GET['to']:bh_inv_today();
            $statementFrom=is_string($_GET['from']??null)?$_GET['from']:substr(bh_inv_today(),0,7).'-01';
            if($statementCustomer){
                try{$statement=bh_statement_get($user,$wid,$statementCustomer,$statementFrom,$statementTo);}
                catch(InvalidArgumentException $e){$statementError=$e->getMessage();}
                catch(Throwable $e){$statementError='Statement unavailable. Select a customer and try again.';}
            }
        }
        if($tab==='items') $items=bh_inv_list($user,$wid,'items');
        if(in_array($tab,['branding','editor','estimate_editor'],true))$taxProfiles=bh_inv_tax_profiles($user,$wid);
        if($tab==='estimates') $estimates=bh_inv_estimates($user,$wid);
        if(in_array($tab,['editor','estimate_editor'],true)) {
            $items=bh_inv_list($user,$wid,'items');
            $draftId=max(0,(int)($_GET['draft']??($submitted['draft_id']??0)));
            if($draftId) {
                $draft=$tab==='estimate_editor'?bh_inv_estimate($user,$wid,$draftId):bh_inv_draft($user,$wid,$draftId);
                if(!$draft){http_response_code(404);exit('Document not found.');}
                if($tab==='estimate_editor'){
                    $finalEstimate=bh_inv_final_estimate($user,$wid,$draftId,true);
                    if($finalEstimate)redirect(bh_inv_link($wid,'estimate_final',(int)$finalEstimate['id']));
                    if($draft['converted_draft_id'])redirect(bh_inv_link($wid,'editor',(int)$draft['converted_draft_id']));
                }else{
                    $already=bh_inv_issued_for_draft($user,$wid,$draftId);
                    if($already)redirect(bh_inv_link($wid,'issued',(int)$already['id']));
                }
            }
        }
        if($tab==='estimate_review') {
            $draft=bh_inv_estimate($user,$wid,(int)($_GET['draft']??0));
            if(!$draft){http_response_code(404);exit('Estimate not found.');}
            $finalEstimate=bh_inv_final_estimate($user,$wid,(int)$draft['id'],true);
            if($finalEstimate)redirect(bh_inv_link($wid,'estimate_final',(int)$finalEstimate['id']));
            if($draft['converted_draft_id'])redirect(bh_inv_link($wid,'editor',(int)$draft['converted_draft_id']));
            $reviewCustomer=db_one('SELECT name,phone,email,billing_address FROM bh_inv_customers WHERE id=:id AND workspace_id=:wid',['id'=>(int)$draft['customer_id'],'wid'=>$wid]);
            if(!$reviewCustomer){http_response_code(404);exit('Customer not found.');}
            $logo=bh_inv_logo($wid);
            $reviewRevision=bh_inv_issue_review($draft,$ws,$reviewCustomer,$logo);
            $snapshot=['number'=>'DRAFT','currency'=>'NGN','document_type'=>'estimate','business'=>['name'=>$ws['name'],'color'=>$ws['accent_color'],'template'=>$ws['template'],'logo'=>base64_encode($logo)],
                'customer'=>$reviewCustomer,'issue_on'=>$draft['issue_on'],'due_on'=>$draft['due_on'],'lines'=>json_decode($draft['lines_json'],true,512,JSON_THROW_ON_ERROR),'tax_mode'=>$draft['tax_mode'],'tax_bps'=>(int)$draft['tax_bps'],
                'net_minor'=>(int)$draft['net_minor'],'tax_minor'=>(int)$draft['tax_minor'],'total_minor'=>(int)$draft['total_minor'],'notes'=>$draft['notes'],'document_settings'=>bh_inv_document_read($draft['document_settings_json']??null)];
        }
        if($tab==='estimate_final'){
            $finalEstimate=bh_inv_final_estimate($user,$wid,(int)($_GET['draft']??0));
            if(!$finalEstimate){http_response_code(404);exit('Estimate not found.');}
            $draft=bh_inv_estimate($user,$wid,(int)$finalEstimate['draft_id']);
            if(!$draft){http_response_code(404);exit('Estimate not found.');}
            $snapshot=json_decode($finalEstimate['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
        }
        if($tab==='review') {
            $draft=bh_inv_draft($user,$wid,(int)($_GET['draft']??0));
            if(!$draft){http_response_code(404);exit('Draft not found.');}
            $already=bh_inv_issued_for_draft($user,$wid,(int)$draft['id']);
            if($already)redirect(bh_inv_link($wid,'issued',(int)$already['id']));
            $reviewCustomer=db_one('SELECT name,phone,email,billing_address FROM bh_inv_customers WHERE id=:id AND workspace_id=:wid',['id'=>(int)$draft['customer_id'],'wid'=>$wid]);
            if(!$reviewCustomer){http_response_code(404);exit('Customer not found.');}
            $logo=bh_inv_logo($wid);
            $reviewRevision=bh_inv_issue_review($draft,$ws,$reviewCustomer,$logo);
            $snapshot=['number'=>'DRAFT','currency'=>'NGN','business'=>['name'=>$ws['name'],'color'=>$ws['accent_color'],'template'=>$ws['template'],'logo'=>base64_encode($logo)],
                'customer'=>$reviewCustomer,'issue_on'=>$draft['issue_on'],'due_on'=>$draft['due_on'],
                'lines'=>json_decode($draft['lines_json'],true,512,JSON_THROW_ON_ERROR),'tax_mode'=>$draft['tax_mode'],'tax_bps'=>(int)$draft['tax_bps'],
                'net_minor'=>(int)$draft['net_minor'],'tax_minor'=>(int)$draft['tax_minor'],'total_minor'=>(int)$draft['total_minor'],'notes'=>$draft['notes'],'document_settings'=>bh_inv_document_read($draft['document_settings_json']??null)];
        }
        if($tab==='issued'){
            $issued=bh_inv_issued($user,$wid,(int)($_GET['draft']??0));
            if(!$issued){http_response_code(404);exit('Invoice not found.');}
            $snapshot=json_decode($issued['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
            $paymentRows=bh_inv_payment_rows($user,$wid,(int)$issued['id']);
            $paid=0;foreach($paymentRows as $payment)if(!$payment['reversed_at'])$paid+=(int)$payment['amount_minor'];
            $paymentState=bh_inv_payment_state((int)$issued['total_minor'],$paid,$snapshot['due_on'],bh_inv_today());
            $shareStatus=bh_inv_share_status($user,$wid,(int)$issued['id']);
            $shareLink=$shareStatus?flash('bh_share_'.$wid.'_'.(int)$issued['id']):null;
        }
        if($tab==='invoices'||$tab==='reminders') $drafts=bh_inv_list($user,$wid,'drafts');
        if($tab==='invoices') $salesSeries=bh_inv_sales_series($user,$wid,bh_inv_today());
        if($tab==='recurring') $schedules=bh_inv_schedules($user,$wid);
    }
    $companies=iw_bh_list($user);
}
$_GET['page']='business_hub';
$title='Business invoicing - '.app_name();
require __DIR__.'/views/partials/header.php';
require __DIR__.'/views/business-invoicing.php';
require __DIR__.'/views/partials/footer.php';
