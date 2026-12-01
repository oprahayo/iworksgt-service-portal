<?php
declare(strict_types=1);

/**
 * Order-linked client feedback. One review per completed order.
 * Public quotes require explicit customer opt-in and never expose
 * customer email, phone, job number, or the full account name.
 */

function ensure_job_review_schema(): void
{
    static $checked = false;
    if ($checked || !is_configured()) {
        return;
    }
    $checked = true;
    if (schema_table_exists('job_reviews')) {
        return;
    }
    if (!iworks_schema_mutation_allowed()) {
        throw new RuntimeException('The site requires a controlled database schema update.');
    }
    db_execute(
        "CREATE TABLE IF NOT EXISTS job_reviews (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            job_id INT UNSIGNED NOT NULL,
            client_id INT UNSIGNED NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            feedback TEXT NULL,
            display_name VARCHAR(100) NOT NULL,
            is_public TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uniq_job_review_job (job_id),
            KEY idx_job_review_public (is_public, created_at),
            CONSTRAINT fk_job_review_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
            CONSTRAINT fk_job_review_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function job_review_display_name(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $parts = array_values(array_filter($parts, static fn($part) => $part !== ''));
    if ($parts === []) {
        return 'Verified customer';
    }
    $first = (string) $parts[0];
    if (count($parts) < 2) {
        return $first;
    }
    preg_match('/^./us', (string) $parts[count($parts) - 1], $initial);
    $firstLetter = $initial[0] ?? '';
    return trim($first . ($firstLetter !== '' ? ' ' . $firstLetter . '.' : ''));
}

function iw_job_review_reason_options(int $rating):array
{
    return match($rating){
        1=>['delay'=>'Took too long','communication'=>'Poor communication','unclear'=>'Process was unclear','quality'=>'Not what I expected','other'=>'Something else'],
        3=>['speed'=>'Faster delivery','updates'=>'Better updates','clarity'=>'Clearer process','support'=>'More support','other'=>'Something else'],
        5=>['fast'=>'Fast delivery','communication'=>'Good communication','easy'=>'Easy process','quality'=>'Great service','other'=>'Something else'],
        default=>[],
    };
}
function iw_job_review_quick_feedback(int $rating,array $reasons,string $feedback):string
{
    $options=iw_job_review_reason_options($rating);
    if(!$options)throw new RuntimeException('Choose Sad, Neutral or Happy.');
    if(count($reasons)>3)throw new RuntimeException('Select up to three reasons.');
    $labels=[];
    foreach($reasons as $reason){
        if(!is_string($reason)||!isset($options[$reason])||isset($labels[$reason]))throw new RuntimeException('Choose valid, distinct reasons for your rating.');
        $labels[$reason]=$options[$reason];
    }
    $note=trim(strip_tags($feedback));
    if((function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note))>1100)throw new RuntimeException('Keep additional feedback under 1,100 characters.');
    return ($labels?'Reasons: '.implode('; ',$labels):'').($labels&&$note?"\n\n":'').$note;
}

function validate_job_review_input(int $rating, string $feedback, bool $public): array
{
    if ($rating < 1 || $rating > 5) {
        throw new RuntimeException('Choose Sad, Neutral or Happy.');
    }
    $feedback = trim(strip_tags($feedback));
    $length = function_exists('mb_strlen') ? mb_strlen($feedback, 'UTF-8') : strlen($feedback);
    if ($length > 1400) {
        throw new RuntimeException('Keep your feedback under 1,400 characters.');
    }
    if ($public && $length < 15) {
        throw new RuntimeException('Please write at least 15 characters to publish a public review.');
    }
    if ($public && (preg_match('/[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}/', $feedback) || preg_match('/https?:\/\/|www\./i', $feedback))) {
        throw new RuntimeException('Remove email addresses and website links before publishing your feedback.');
    }
    // Preserve the historical ten-point database scale without rewriting existing reviews.
    // Three visible choices submit 1,3,5 (stored 2,6,10). Older forms may still submit 2 or 4.
    return ['rating' => $rating * 2, 'feedback' => $feedback, 'is_public' => $public ? 1 : 0];
}

function job_review_five_point_score(int $storedRating): int
{
    // Existing 1–10 feedback maps fairly to the new five-choice display.
    return max(1, min(5, (int) round($storedRating / 2, 0, PHP_ROUND_HALF_UP)));
}

function job_review_emoji(int $storedRating): string
{
    $options = [1=>'🙁', 2=>'🙁', 3=>'😐', 4=>'🙂', 5=>'🙂'];
    return $options[job_review_five_point_score($storedRating)];
}

function job_review_label(int $storedRating): string
{
    $options = [1=>'Sad', 2=>'Sad', 3=>'Neutral', 4=>'Happy', 5=>'Happy'];
    return $options[job_review_five_point_score($storedRating)];
}

function job_review_for_order(int $jobId): ?array
{
    if ($jobId <= 0 || !schema_table_exists('job_reviews')) {
        return null;
    }
    return db_one('SELECT * FROM job_reviews WHERE job_id = :job_id LIMIT 1', ['job_id' => $jobId]);
}

function submit_job_review(int $jobId, array $client, int $rating, string $feedback, bool $publish): void
{
    $clientId = (int) ($client['id'] ?? 0);
    if ($clientId <= 0 || (string) ($client['role'] ?? '') !== 'client') {
        throw new RuntimeException('Only the customer who placed the order can rate it.');
    }
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
    db_one('SELECT id FROM jobs WHERE id=:id FOR UPDATE',['id'=>$jobId]);
    $job = get_job($jobId);
    if (!$job || (int) ($job['client_id'] ?? 0) !== $clientId) {
        throw new RuntimeException('This order does not belong to your account.');
    }
    if (!in_array((string)($job['status']??''),['delivered','closed'],true) || ($job['payment_status_effective']??$job['payment_status']??'')!=='paid') {
        throw new RuntimeException('Reviews are available after a paid order has been delivered.');
    }
    if (job_review_for_order($jobId)) {
        throw new RuntimeException('You have already reviewed this order.');
    }
    $review = validate_job_review_input($rating, $feedback, $publish);
    db_execute(
        'INSERT INTO job_reviews (job_id, client_id, rating, feedback, display_name, is_public, created_at)
         VALUES (:job_id, :client_id, :rating, :feedback, :display_name, :is_public, :created_at)',
        [
            'job_id' => $jobId,
            'client_id' => $clientId,
            'rating' => $review['rating'],
            'feedback' => $review['feedback'],
            'display_name' => job_review_display_name((string) ($client['full_name'] ?? '')),
            'is_public' => $review['is_public'],
            'created_at' => now(),
        ]
    );
    if($publish)add_system_job_comment($jobId,$clientId,'Review publication: pending',false);
    notify_roles(['admin'],'New customer review','A customer submitted feedback for order '.(string)$job['job_code'].'. Open the job to view the feedback.',url('job',['id'=>$jobId]).'#iwStaffReview');
    if ($own) $pdo->commit();
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** The initial review invitation and subsequent reminders share one durable job log.
 * A row lock prevents concurrent duplicate reminders. No reminders after a review.
 */
function iw_job_review_can_request(array $actor,array $job):bool {
    return (int)($actor['id']??0)>0 && in_array(($job['status']??''),['delivered','closed'],true)
        && ($job['payment_status_effective']??$job['payment_status']??'')==='paid'
        && (($actor['role']??'')==='admin'
            || (($actor['role']??'')==='agent' && (int)($job['agent_id']??0)===(int)($actor['id']??0)));
}
function iw_job_review_reminder_allowed(int $count,?string $last,int $now):bool {
    return $count<3 && ($count===0 || ($last!==null && strtotime($last)!==false && $now-strtotime($last)>=259200));
}

/** Read the original delivery-workflow marker, newer markers, and surviving
 * legacy inbox evidence. Keep historical uncertainty explicit.
 */
function iw_job_review_request_state(array $job, ?int $clock=null):array {
    $clock=$clock??time();
    if(!is_configured())return ['history'=>[],'last'=>null,'legacy_assumed'=>false,'count'=>0,'allowed'=>true,'reason'=>''];
    $jobId=(int)$job['id'];
    $entries=db_all(
        "SELECT c.comment,c.created_at,u.full_name AS actor_name
         FROM job_comments c LEFT JOIN users u ON u.id=c.user_id
         WHERE c.job_id=:id AND c.comment_type='system'
           AND c.comment IN ('Review invitation sent.','Automatic customer review invitation sent.','Customer review invitation sent by the service team.')
         ORDER BY c.created_at DESC,c.id DESC",['id'=>$jobId]);
    $legacy=db_one(
        "SELECT created_at FROM notifications WHERE user_id=:client AND title=:title AND target_url=:target ORDER BY created_at DESC,id DESC LIMIT 1",
        ['client'=>(int)$job['client_id'],'title'=>'Your order is complete — leave a review','target'=>url('job',['id'=>$jobId])]);
    if ($legacy) $entries[]=['comment'=>'Legacy automatic invitation','created_at'=>$legacy['created_at'],'actor_name'=>null];
    usort($entries,static fn(array $a,array $b):int=>strcmp((string)$b['created_at'],(string)$a['created_at']));
    $last=$entries[0]??null;
    // Manual reminders cannot erase the slot reserved for an unknown earlier
    // invitation. Existing generic markers already constitute known history.
    $initialKnown=(bool)$legacy;
    foreach($entries as $entry) {
        if(in_array($entry['comment'],['Review invitation sent.','Automatic customer review invitation sent.','Legacy automatic invitation'],true)) $initialKnown=true;
    }
    $assumed=!$initialKnown && ($job['status']??'')==='closed' && !empty($job['accepted_at']);
    $lastAt=$last['created_at']??($assumed?$job['accepted_at']:null);
    if($assumed && strtotime((string)$job['accepted_at'])>strtotime((string)$lastAt)) $lastAt=$job['accepted_at'];
    $count=count($entries)+($assumed?1:0);
    $allowed=iw_job_review_reminder_allowed($count,$lastAt,$clock);
    $reason=$count>=3?'Invitation limit reached.':(!$allowed?'Next reminder available 72 hours after the last invitation.':'');
    return ['history'=>$entries,'last'=>$last,'legacy_assumed'=>$assumed,'count'=>$count,'allowed'=>$allowed,'reason'=>$reason];
}

function iw_job_review_link(int $jobId):string {
    return portal_absolute_url(url('job',['id'=>$jobId,'review'=>1])) . '#iwOrderReview';
}
function iw_job_review_request(int $jobId,int $actorId,?array $manualActor=null):bool {
    $pdo=db();$own=!$pdo->inTransaction();if($own)$pdo->beginTransaction();
    try {
        db_one('SELECT id FROM jobs WHERE id=:id FOR UPDATE',['id'=>$jobId]);
        $job=get_job($jobId);
        if (!$job || !in_array(($job['status']??''),['delivered','closed'],true) || ($job['payment_status_effective']??$job['payment_status']??'')!=='paid'
            || ($manualActor!==null && !iw_job_review_can_request($manualActor,$job))) {
            if($manualActor!==null)throw new RuntimeException('Only authorised staff may request feedback for a paid delivered order.');
            if($own)$pdo->commit();return false;
        }
        if (!schema_table_exists('job_reviews') || job_review_for_order($jobId)) {
            if($manualActor!==null)throw new RuntimeException('Review already submitted or review storage is unavailable.');
            if($own)$pdo->commit();return false;
        }
        $marker=$manualActor===null?'Automatic customer review invitation sent.':'Customer review invitation sent by the service team.';
        $state=iw_job_review_request_state($job);
        // Initial automatic delivery/closure invitation is sent once. A
        // newly closed job timestamp is not evidence that an invite was sent.
        if (($manualActor===null && $state['history']) || ($manualActor!==null && !$state['allowed'])) {
            if($manualActor!==null)throw new RuntimeException($state['reason']);
            if($own)$pdo->commit();return false;
        }
        $service=(string)($job['service_name']??'your service');
        $message='Thank you for choosing iWorks for '.$service.'. How satisfied were you? Tap an emoji and optionally share feedback.';
        $target=url('job',['id'=>$jobId,'review'=>1]);
        $link=iw_job_review_link($jobId);
        create_notification((int)$job['client_id'],'How was your iWorks experience?',$message,$target,
            ['plain'=>$message."\n\nRate your service: ".$link,'html'=>'<p>'.e($message).'</p><p><a href="'.e($link).'">Rate your service</a></p>']);
        add_system_job_comment($jobId,$actorId,$marker,false);
        if($own)$pdo->commit();return true;
    } catch(Throwable $e){if($own&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function iw_job_delivery_notification(array $job):void {
    $id=(int)$job['id'];$client=(int)$job['client_id'];
    $service=(string)($job['service_name']??'Your service');
    $page=url('job',['id'=>$id]);
    $links=[];$htmlLinks=[];$finalIds=[];
    if(iworks_cac_owns_job_intake($id)){
        require_once __DIR__.'/cac_progress.php';
        $finalIds=iw_cac_final_document_ids($id);
    }
    foreach(list_job_files($id) as $file){
        if(!in_array($file['uploader_role']??'',['admin','agent','finance'],true))continue;
        $fileId=(int)($file['id']??0);if($fileId<=0||($finalIds&&!in_array($fileId,$finalIds,true)))continue;
        $name=str_replace(["\r","\n"],' ',(string)$file['file_name']);
        $link=portal_absolute_url(url('job',['id'=>$id,'preview_file'=>$fileId]));
        $links[]=$name.': '.$link;
        $htmlLinks[]='<li><a href="'.e($link).'">'.e($name).'</a></li>';
    }
    $message=$service.' has been delivered. Your completed work is available in your secure iWorks portal.';
    $plain=$message."\n\nOpen your service: ".portal_absolute_url($page);
    if($links)$plain.="\n\nDelivered documents (sign in to preview or download):\n".implode("\n",$links);
    $html='<p>'.e($message).'</p><p><a href="'.e(portal_absolute_url($page)).'">Open your service</a></p>';
    if($htmlLinks)$html.='<p>Delivered documents (sign in to preview or download):</p><ul>'.implode('',$htmlLinks).'</ul>';
    create_notification($client,'Your iWorks service has been delivered',$message,$page,['plain'=>$plain,'html'=>$html]);
}

/** Existing is_public is customer consent, not staff approval. New reviews
 * require an explicit moderation decision; previously published reviews stay
 * visible until an administrator hides them. */
function iw_job_review_publication_state(array $review):string {
    if(empty($review['is_public']))return 'private';
    $row=db_one("SELECT comment FROM job_comments WHERE job_id=:id AND comment_type='system' AND comment IN ('Review publication: pending','Review publication: approved','Review publication: hidden') ORDER BY id DESC LIMIT 1",['id'=>(int)$review['job_id']]);
    return match($row['comment']??''){'Review publication: pending'=>'pending','Review publication: hidden'=>'hidden',default=>'published'};
}
function iw_job_review_moderate(int $jobId,array $actor,string $decision):void {
    if(($actor['role']??'')!=='admin'||(int)($actor['id']??0)<1||!in_array($decision,['publish','hide'],true))throw new RuntimeException('Only administrators can moderate reviews.');
    $pdo=db();$own=!$pdo->inTransaction();if($own)$pdo->beginTransaction();
    try {
        db_one('SELECT id FROM jobs WHERE id=:id FOR UPDATE',['id'=>$jobId]);
        $job=get_job($jobId);$review=job_review_for_order($jobId);
        if(!$job||!$review||empty($review['is_public']))throw new RuntimeException('The customer has not consented to public feedback.');
        if($decision==='publish'&&(($job['status']??'')!=='closed'||($job['payment_status_effective']??$job['payment_status']??'')!=='paid'))throw new RuntimeException('Close the paid job before publishing its review.');
        $state=iw_job_review_publication_state($review);
        if(($decision==='publish'&&$state!=='published')||($decision==='hide'&&$state!=='hidden'))add_system_job_comment($jobId,(int)$actor['id'],$decision==='publish'?'Review publication: approved':'Review publication: hidden',false);
        if($own)$pdo->commit();
    }catch(Throwable $e){if($own&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function list_public_job_reviews(int $limit = 4): array
{
    if (!is_configured() || !schema_table_exists('job_reviews')) {
        return [];
    }
    $limit = max(1, min(12, $limit));
    return db_all(
        "SELECT r.rating, r.feedback, r.display_name, r.created_at, s.name AS service_name
         FROM job_reviews r
         INNER JOIN jobs j ON j.id = r.job_id AND j.client_id = r.client_id
         INNER JOIN services s ON s.id = j.service_id
         WHERE r.is_public = 1 AND j.status = 'closed' AND j.payment_status = 'paid'
           AND COALESCE((SELECT c.comment FROM job_comments c WHERE c.job_id=r.job_id AND c.comment_type='system' AND c.comment IN ('Review publication: pending','Review publication: approved','Review publication: hidden') ORDER BY c.id DESC LIMIT 1),'Review publication: approved') = 'Review publication: approved'
           AND LENGTH(TRIM(COALESCE(r.feedback, ''))) >= 15
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT " . $limit
    );
}
