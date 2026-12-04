<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/business_hub.php';
require __DIR__.'/app/bh_verification.php';
require __DIR__.'/app/bh_invoicing.php';
require_once __DIR__.'/app/iw_compliance_roadmap.php';
require_roles(['client']);
$user=current_user();
header('Cache-Control: private, no-store');
if (!iw_bh_schema_ready()) { http_response_code(503); exit('Business Hub is not available yet.'); }
$id=max(0,(int)($_GET['id'] ?? 0));
$company=$id ? iw_bh_company($user,$id) : null;
if ($id && !$company) { http_response_code(404); exit('Business not found.'); }
if (method_is('POST')) {
    require_csrf();
    try {
        $action=(string)($_POST['form_action'] ?? '');
        if ($action==='add_company' && !$id) {
            if (empty($_POST['authority'])) throw new InvalidArgumentException('Confirm that you are authorized to manage this business.');
            $id=iw_bh_add_company($user,$_POST);
            flash('success','Business saved. Add documents for verification.');
         } elseif ($action==='roadmap_request' && $company) {
            $ticket=iw_roadmap_request($user,$id,$_POST['activity']??null,$_POST['requirement']??null);
            flash('success','Your compliance assessment request is available in Support.');
            redirect(url('support',['ticket_id'=>$ticket]));
        } elseif ($action==='upload_document' && $company) {
            iw_bh_upload_document($user,$id,(string)($_POST['kind'] ?? ''),$_FILES['document'] ?? []);
            flash('success','Document saved securely.');
        } elseif($action==='submit_verification' && $company){
            iw_bh_submit_review($user,$id);
            flash('success','Your business has been submitted for verification.');
        } else { throw new InvalidArgumentException('Invalid request.'); }
    } catch (InvalidArgumentException $e) {
        flash('error',$e->getMessage());
    } catch (Throwable $e) {
        error_log('Business Hub request failed: '.get_class($e));
        flash('error','Could not save your request. Please try again or contact support.');
    }
    redirect('business-hub.php'.($id?'?id='.$id:''));
}
$today=(new DateTimeImmutable('today',new DateTimeZone('Africa/Lagos')))->format('Y-m-d');
$companies=$company ? [] : iw_bh_list($user);
$obligations=$company ? iw_bh_obligations($user,$id) : [];
$documents=$company ? iw_bh_documents($user,$id) : [];
$reviewHistory=$company ? iw_bh_review_history($id) : [];
$invoicingEnabled=bh_inv_ready()&&bh_inv_pilot($user);
$invoiceWorkspaces=$invoicingEnabled?bh_inv_workspaces($user):[];
// Only presentation state; navigation remains rooted in existing portal shell.
$_GET['page']='business_hub';
$title='My Businesses - '.app_name();
require __DIR__.'/views/partials/header.php';
require __DIR__.'/views/business-hub.php';
require __DIR__.'/views/partials/footer.php';
