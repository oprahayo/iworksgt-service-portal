<?php
declare(strict_types=1);

// No network, database, or personal information is used by these tests.
$storedReview = null;
$fakeJob = ['id' => 4, 'client_id' => 15, 'status' => 'closed', 'payment_status'=>'paid', 'job_code' => 'JOB-4'];
$lastQuery = '';
$reviewHistory=[];
$legacyNotification=null;
class ReviewTestTransaction {
    private bool $active=false;
    public function inTransaction():bool {return $this->active;}
    public function beginTransaction():bool {$this->active=true;return true;}
    public function commit():bool {$this->active=false;return true;}
    public function rollBack():bool {$this->active=false;return true;}
}
function db():ReviewTestTransaction {static $pdo;return $pdo??=new ReviewTestTransaction();}
function url(string $page,array $params=[]):string {return 'index.php?'.http_build_query(['page'=>$page]+$params);}
function portal_absolute_url(string $path):string {return 'https://example.invalid/'.$path;}
function e(string $value):string {return htmlspecialchars($value,ENT_QUOTES);}
$sentNotifications=[];$moderationHistory=[];$adminNotices=[];
function notify_roles(array $roles,string $title,string $message,string $target):void {$GLOBALS['adminNotices'][]=compact('roles','title','message','target');}
function create_notification(int $userId,string $title,string $message,string $target,array $email=[]):void {$GLOBALS['sentNotifications'][]=compact('userId','title','message','target','email');}
function add_system_job_comment(int $jobId,int $actorId,string $comment,bool $notify):void {
    if($notify)throw new RuntimeException('Review invitation must not duplicate generic notification.');
    if(str_starts_with($comment,'Review publication: ')){$GLOBALS['moderationHistory'][]=['comment'=>$comment];return;}
    $GLOBALS['reviewHistory'][]=['comment'=>$comment,'created_at'=>date('Y-m-d H:i:s'),'actor_name'=>'Staff'];
}
function is_configured(): bool { return true; }
function schema_table_exists(string $table): bool { return true; }
function now(): string { return '2026-11-12 11:00:00'; }
function get_job(int $jobId): ?array { global $fakeJob; return $jobId === 4 ? $fakeJob : null; }
function db_one(string $sql, array $params = []): ?array {
    global $storedReview,$legacyNotification,$fakeJob;
    if(str_contains($sql,'SELECT comment FROM job_comments'))return end($GLOBALS['moderationHistory'])?:null;
    if(str_contains($sql,'FROM notifications'))return $legacyNotification;
    if(str_contains($sql,'FROM jobs WHERE id'))return ['id'=>$fakeJob['id']];
    return str_contains($sql, 'FROM job_reviews') ? $storedReview : null;
}
function db_execute(string $sql, array $params = []): int {
    global $storedReview, $lastQuery;
    $lastQuery = $sql;
    if (str_contains($sql, 'INSERT INTO job_reviews')) {
        $storedReview = $params;
    }
    return 1;
}
function db_all(string $sql, array $params = []): array { global $lastQuery,$reviewHistory; $lastQuery = $sql; return str_contains($sql,'FROM job_comments')?$reviewHistory:[]; }
function expect_review(bool $valid, string $message): void { if (!$valid) { throw new RuntimeException($message); } }
function expect_rejected(callable $fn, string $message): void {
    try { $fn(); } catch (RuntimeException $e) { return; }
    throw new RuntimeException($message);
}
require dirname(__DIR__) . '/app/job_reviews.php';
$client = ['id' => 15, 'role' => 'client', 'full_name' => 'Aisha Johnson'];
expect_review(job_review_display_name('Aisha Johnson') === 'Aisha J.', 'Only abbreviated names may be public.');
expect_review(job_review_display_name('') === 'Verified customer', 'Empty names must be safe.');
expect_rejected(static fn() => validate_job_review_input(0, 'Excellent experience with the team.', true), 'Score below 1 must fail.');
expect_rejected(static fn() => validate_job_review_input(6, 'Excellent experience with the team.', true), 'Score over 5 must fail.');
expect_rejected(static fn() => validate_job_review_input(4, 'Too short', true), 'Public comments must be substantial.');
expect_rejected(static fn() => validate_job_review_input(4, 'Contact me on hello@example.com for details', true), 'Public emails should be disallowed.');
expect_review(validate_job_review_input(3, '', false)['is_public'] === 0, 'Private score-only feedback should be valid.');
expect_review(job_review_five_point_score(9) === 5 && job_review_label(9) === 'Happy', 'Historical 9/10 ratings must map to 5/5 without migration.');
expect_review(job_review_emoji(2) === '🙁', 'Lowest emoji should be the unhappy face.');
expect_review(validate_job_review_input(4,'',false)['rating'] === 8, 'Older forms remain compatible with historical rating values.');
$fakeJob['status'] = 'in_progress';
expect_rejected(static fn() => submit_job_review(4, $client, 5, 'Professional assistance and prompt delivery.', true), 'Unfinished order must not accept ratings.');
$fakeJob['status'] = 'delivered';
expect_review(iw_job_review_can_request(['role'=>'admin','id'=>1],$fakeJob),'Delivered order can request review.');
expect_rejected(static fn() => submit_job_review(4, ['id'=>16, 'role'=>'client'], 5, 'Professional assistance and prompt delivery.', true), 'Other clients cannot rate a job.');
expect_rejected(static fn() => submit_job_review(4, ['id'=>15, 'role'=>'admin'], 5, 'Professional assistance and prompt delivery.', true), 'Staff cannot post a client review.');
submit_job_review(4, $client, 5, 'Professional assistance and prompt delivery.', true);
expect_review($storedReview['job_id'] === 4 && $storedReview['client_id'] === 15, 'Review must belong to the completed order and its owner.');
expect_review($storedReview['rating'] === 10 && $storedReview['is_public'] === 1, 'Score and consent must be saved accurately.');
expect_review($storedReview['display_name'] === 'Aisha J.', 'Public full surname must not be stored.');
expect_review(iw_job_review_publication_state($storedReview)==='pending'&&count($adminNotices)===1,'New consenting review requires admin moderation and notification.');
expect_rejected(static fn()=>iw_job_review_moderate(4,['id'=>21,'role'=>'agent'],'publish'),'Staff cannot publish reviews.');
expect_rejected(static fn()=>iw_job_review_moderate(4,['id'=>1,'role'=>'admin'],'publish'),'Only closed orders can publish.');
$fakeJob['status']='closed';
iw_job_review_moderate(4,['id'=>1,'role'=>'admin'],'publish');
expect_review(iw_job_review_publication_state($storedReview)==='published','Admin approval publishes consenting review.');
iw_job_review_moderate(4,['id'=>1,'role'=>'admin'],'hide');
expect_review(iw_job_review_publication_state($storedReview)==='hidden','Admin can hide public feedback.');
expect_rejected(static fn() => submit_job_review(4, $client, 5, 'Everything was completed.', true), 'Duplicate reviews must be blocked.');
list_public_job_reviews(4);
expect_review(str_contains($lastQuery, 'r.is_public = 1'), 'Public carousel must exclude nonconsented feedback.');
expect_review(str_contains($lastQuery, "j.status = 'closed'"), 'Public carousel must exclude unfinished orders.');
expect_review(str_contains($lastQuery, 'INNER JOIN jobs'), 'Only genuine jobs can supply testimonials.');
expect_review(str_contains($lastQuery,'Review publication: approved')&&str_contains($lastQuery,'ORDER BY c.id DESC'),'Public query checks most recent moderation decision.');
$jobView = file_get_contents(dirname(__DIR__) . '/views/job.php');
expect_review(str_contains($jobView, 'form_action" value="submit_order_review"'), 'Completed order should display a feedback form.');
expect_review(!str_contains($jobView, 'name="publish_consent"'), 'Quick feedback must not ask about publication.');
expect_review(iw_job_review_can_request(['role'=>'agent','id'=>2],['status'=>'closed','payment_status'=>'paid','agent_id'=>2]), 'Assigned staff can request feedback.');
expect_review(!iw_job_review_can_request(['role'=>'agent','id'=>3],['status'=>'closed','payment_status'=>'paid','agent_id'=>2]), 'Unassigned staff cannot request feedback.');
expect_review(!iw_job_review_can_request(['role'=>'admin','id'=>1],['status'=>'closed','payment_status'=>'unpaid']), 'Unpaid orders cannot be reviewed.');
expect_review(iw_job_review_reminder_allowed(0,null,time()), 'First invitation is allowed.');
expect_review(!iw_job_review_reminder_allowed(1,date('Y-m-d H:i:s',time()-60),time()), 'Recent duplicate is blocked.');
expect_review(!iw_job_review_reminder_allowed(3,date('Y-m-d H:i:s',time()-300000),time()), 'Reminder cap.');
expect_review(!iw_job_review_reminder_allowed(2,date('Y-m-d H:i:s',time()-180000),time()), '48 hours is insufficient.');
expect_review(iw_job_review_reminder_allowed(2,date('Y-m-d H:i:s',time()-260000),time()), 'Later reminder allowed.');
$fakeJob['status']='closed';
$fakeJob['agent_id']=21;
$fakeJob['accepted_at']=date('Y-m-d H:i:s',time()-300000);
$storedReview=null;
$staff=['id'=>21,'role'=>'agent'];
$admin=['id'=>1,'role'=>'admin'];
$legacyNotification=['created_at'=>date('Y-m-d H:i:s',time()-300000)];
expect_review(iw_job_review_request_state($fakeJob)['count']===1,'Existing inbox invitation must count.');
$legacyNotification=null;
expect_review(iw_job_review_request_state($fakeJob)['legacy_assumed'],'Unknown historical closure must be explicit.');
$reviewHistory=[['comment'=>'Customer review invitation sent by the service team.','created_at'=>date('Y-m-d H:i:s',time()-300000),'actor_name'=>'Staff']];
expect_review(iw_job_review_request_state($fakeJob)['count']===2,'A manual reminder must not erase the reserved historical slot.');
$reviewHistory=[];
expect_rejected(static fn()=>iw_job_review_request(4,22,['id'=>22,'role'=>'agent']),'Unassigned staff cannot send.');
expect_review(iw_job_review_request(4,1),'Automatic initial invitation on closure.');
expect_review(!iw_job_review_request(4,1),'Automatic duplicate blocked.');
expect_rejected(static fn()=>iw_job_review_request(4,21,$staff),'Immediate reminder blocked.');
$reviewHistory[0]['created_at']=date('Y-m-d H:i:s',time()-300000);
expect_review(iw_job_review_request(4,21,$staff),'Assigned staff can send reminder.');
$reviewHistory[1]['created_at']=date('Y-m-d H:i:s',time()-300000);
expect_review(iw_job_review_request(4,1,$admin),'Admin can send final reminder.');
$reviewHistory[2]['created_at']=date('Y-m-d H:i:s',time()-300000);
expect_rejected(static fn()=>iw_job_review_request(4,1,$admin),'Reminder cap enforced server-side.');
expect_review(count($sentNotifications)===3 && count($reviewHistory)===3,'Notification and durable log counts.');
expect_review(str_contains(iw_job_review_link(4),'review=1#iwOrderReview'),'Direct customer review link.');
submit_job_review(4,$client,4,'Good work.',false);
expect_rejected(static fn()=>iw_job_review_request(4,1,$admin),'No request after feedback.');
expect_review(!db()->inTransaction(),'Transaction released after review request and submission.');
expect_rejected(static fn()=>iw_job_review_moderate(4,$admin,'publish'),'Admin cannot override private customer consent.');
expect_review(str_contains($jobView,'Copy review link')&&str_contains($jobView,'request_order_review'),'Compatible existing request action and copy link.');
foreach(['views/job.php','views/client-job.php'] as $path){
    $view=file_get_contents(dirname(__DIR__).'/'.$path);
    expect_review(str_contains($view,"[1=>['emoji-frown','Sad'],3=>['emoji-neutral','Neutral'],5=>['emoji-smile','Happy']]"),'Exactly three visible choices: '.$path);
    expect_review(str_contains($view,'repeat(3,minmax(0,1fr))'),'Three equal-width options: '.$path);
    expect_review(str_contains($view,'feedback_reasons[]')&&str_contains($view,'data-iw-reason-section')&&!str_contains($view,'name="publish_consent"'),'Optional mood reasons, no publication question: '.$path);
}
expect_review(validate_job_review_input(1,'',false)['rating']===2&&validate_job_review_input(3,'',false)['rating']===6&&validate_job_review_input(5,'',false)['rating']===10,'Three choices preserve existing stored rating scale.');
expect_review(iw_job_review_quick_feedback(5,['fast','easy'],'')==='Reasons: Fast delivery; Easy process','Reason-only feedback works.');
expect_review(iw_job_review_quick_feedback(3,[],'')==='','Rating alone works.');
expect_rejected(static fn()=>iw_job_review_quick_feedback(5,['fast','easy','quality','other'],''),'Maximum three reasons.');
expect_rejected(static fn()=>iw_job_review_quick_feedback(1,['fast'],''),'Wrong mood reasons rejected.');
expect_rejected(static fn()=>iw_job_review_quick_feedback(5,['fast','fast'],''),'Duplicate reason rejected.');
$router=file_get_contents(dirname(__DIR__).'/index.php');
expect_review(str_contains($router,'!$quickReview')&&str_contains($router,'iw_job_review_quick_feedback('),'Quick feedback is private and validated server-side.');
echo "job_review_workflow_test passed\n";
