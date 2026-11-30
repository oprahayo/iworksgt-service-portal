<?php
declare(strict_types=1);

// No network, database, or personal information is used by these tests.
$storedReview = null;
$fakeJob = ['id' => 4, 'client_id' => 15, 'status' => 'closed', 'job_code' => 'JOB-4'];
$lastQuery = '';
$reviewHistory = [];
$sentNotifications = [];
$legacyNotification = null;
$fakeJob['agent_id'] = 21;
$fakeJob['payment_status'] = 'paid';
class ReviewTestTransaction {
    private bool $active = false;
    public function inTransaction(): bool { return $this->active; }
    public function beginTransaction(): bool { $this->active = true; return true; }
    public function commit(): bool { $this->active = false; return true; }
    public function rollBack(): bool { $this->active = false; return true; }
}
function db(): ReviewTestTransaction { static $pdo; return $pdo ??= new ReviewTestTransaction(); }
function url(string $page, array $params = []): string { return 'index.php?' . http_build_query(['page'=>$page] + $params); }
function create_notification(int $userId, string $title, string $message, string $target): void {
    $GLOBALS['sentNotifications'][] = compact('userId','title','message','target');
}
function add_system_job_comment(int $jobId, int $actorId, string $comment, bool $notify): void {
    if ($notify) throw new RuntimeException('Duplicate generic notifications must be suppressed.');
    $GLOBALS['reviewHistory'][] = ['comment'=>$comment,'created_at'=>now(),'actor_name'=>'Staff'];
}
function is_configured(): bool { return true; }
function schema_table_exists(string $table): bool { return true; }
function now(): string { return '2026-11-12 11:00:00'; }
function get_job(int $jobId): ?array { global $fakeJob; return $jobId === 4 ? $fakeJob : null; }
function db_one(string $sql, array $params = []): ?array {
    global $storedReview, $fakeJob, $legacyNotification;
    if (str_contains($sql, 'FROM jobs WHERE id')) return (int) $params['id'] === 4 ? $fakeJob : null;
    if (str_contains($sql, 'FROM notifications')) return $legacyNotification;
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
function db_all(string $sql, array $params = []): array { global $lastQuery, $reviewHistory; $lastQuery = $sql; return str_contains($sql, 'FROM job_comments') ? $reviewHistory : []; }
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
expect_review(job_review_five_point_score(9) === 5 && job_review_label(9) === 'Excellent', 'Historical 9/10 ratings must map to 5/5 without migration.');
expect_review(job_review_emoji(2) === '😠', 'Lowest emoji should be the unhappy face.');
expect_review(validate_job_review_input(4,'',false)['rating'] === 8, 'Four emoji selection must map to eight stored points.');
$fakeJob['status'] = 'in_progress';
expect_rejected(static fn() => submit_job_review(4, $client, 5, 'Professional assistance and prompt delivery.', true), 'Unfinished order must not accept ratings.');
$fakeJob['status'] = 'closed';
expect_rejected(static fn() => submit_job_review(4, ['id'=>16, 'role'=>'client'], 5, 'Professional assistance and prompt delivery.', true), 'Other clients cannot rate a job.');
expect_rejected(static fn() => submit_job_review(4, ['id'=>15, 'role'=>'admin'], 5, 'Professional assistance and prompt delivery.', true), 'Staff cannot post a client review.');
submit_job_review(4, $client, 5, 'Professional assistance and prompt delivery.', true);
expect_review($storedReview['job_id'] === 4 && $storedReview['client_id'] === 15, 'Review must belong to the completed order and its owner.');
expect_review($storedReview['rating'] === 10 && $storedReview['is_public'] === 1, 'Score and consent must be saved accurately.');
expect_review($storedReview['display_name'] === 'Aisha J.', 'Public full surname must not be stored.');
expect_rejected(static fn() => submit_job_review(4, $client, 5, 'Everything was completed.', true), 'Duplicate reviews must be blocked.');
list_public_job_reviews(4);
expect_review(str_contains($lastQuery, 'r.is_public = 1'), 'Public carousel must exclude nonconsented feedback.');
expect_review(str_contains($lastQuery, "j.status = 'closed'"), 'Public carousel must exclude unfinished orders.');
expect_review(str_contains($lastQuery, 'INNER JOIN jobs'), 'Only genuine jobs can supply testimonials.');
$jobView = file_get_contents(dirname(__DIR__) . '/views/job.php');
expect_review(str_contains($jobView, 'form_action" value="submit_order_review"'), 'Completed order should display a feedback form.');
expect_review(str_contains($jobView, 'publish_consent'), 'Publication consent must be explicit.');
// Review-request authorization, cooldown, historical notifications and deep links.
$admin = ['id'=>1,'role'=>'admin'];
$staff = ['id'=>21,'role'=>'agent'];
$otherStaff = ['id'=>22,'role'=>'agent'];
$storedReview = null;
$fakeJob['status'] = 'in_progress';
expect_rejected(static fn() => request_job_review(4, $admin), 'Open jobs cannot request feedback.');
$fakeJob['status'] = 'closed';
expect_rejected(static fn() => request_job_review(4, $otherStaff), 'Unassigned staff must not request reviews.');
expect_rejected(static fn() => request_job_review(4, $client), 'Clients cannot send invitations.');
expect_rejected(static fn() => request_job_review(4, ['id'=>8,'role'=>'finance']), 'Finance cannot request feedback.');
$fakeJob['accepted_at'] = now();
automatically_request_job_review(4, 1);
expect_review(count($sentNotifications) === 1 && count($reviewHistory) === 1, 'Automatic invitation and durable history required.');
expect_review($sentNotifications[0]['userId'] === 15 && str_ends_with($sentNotifications[0]['target'], 'review=1#customer-feedback'), 'Invitation must target the customer and feedback section.');
automatically_request_job_review(4, 1);
expect_review(count($sentNotifications) === 1, 'Repeated automatic closure must not resend.');
expect_rejected(static fn() => request_job_review(4, $staff), 'Immediate reminders must be rejected.');
$reviewHistory[0]['created_at'] = '2026-11-08 10:00:00';
request_job_review(4, $staff);
expect_review(count($sentNotifications) === 2 && count($reviewHistory) === 2, 'Assigned staff can send an eligible reminder.');
$reviewHistory[1]['created_at'] = '2026-11-08 11:00:00';
request_job_review(4, $admin);
expect_review(count($sentNotifications) === 3, 'Admin can send second reminder.');
$reviewHistory[2]['created_at'] = '2026-11-08 12:00:00';
expect_rejected(static fn() => request_job_review(4, $admin), 'Maximum of three invitations must be enforced.');
$reviewHistory = [];
$fakeJob['accepted_at'] = '2026-11-08 10:00:00';
$legacyNotification = ['created_at'=>'2026-11-08 10:00:00'];
expect_review(job_review_request_state($fakeJob)['count'] === 1, 'Historical automatic notification must count.');
$legacyNotification = null;
expect_review(job_review_request_state($fakeJob)['legacy_closure'], 'Cleared inbox must not imply a verified historical request.');
submit_job_review(4, $client, 5, 'Everything was completed.', false);
expect_rejected(static fn() => request_job_review(4, $admin), 'Reviewed orders must not receive reminders.');
expect_review(!db()->inTransaction(), 'Review transactions must be closed.');
$index = file_get_contents(dirname(__DIR__) . '/index.php');
$staffView = file_get_contents(dirname(__DIR__) . '/views/partials/staff-customer-feedback.php');
expect_review(str_contains($index, "request_job_review(\$jobId, \$user)"), 'Manual requests must use authenticated server-side authorization.');
expect_review(str_contains($staffView, 'csrf_token') && str_contains($staffView, 'Copy review link'), 'Staff controls must be CSRF protected and shareable.');
echo "job_review_workflow_test passed\n";
