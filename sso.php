<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

$email = strtolower(trim($_GET['email'] ?? ''));
$name = trim($_GET['name'] ?? '');
// Do not accept unsigned profile fields from the handoff.
$timestamp = (int) ($_GET['ts'] ?? 0);
$signature = (string) ($_GET['sig'] ?? '');

if ($email === '' || $name === '' || $timestamp <= 0 || $signature === '') {
    http_response_code(400);
    exit('Invalid SSO payload.');
}

if (abs(time() - $timestamp) > 300) {
    http_response_code(401);
    exit('SSO payload expired.');
}

$secret = sso_secret();
if (strlen($secret) < 32 || $secret === 'change-this-sso-secret') {
    http_response_code(503);
    exit('SSO is unavailable.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || str_contains($email, '|') || str_contains($name, '|')) {
    http_response_code(400);
    exit('Invalid SSO identity.');
}
$expected = hash_hmac('sha256', $email . '|' . $name . '|' . $timestamp, $secret);
if (!hash_equals($expected, $signature)) {
    http_response_code(401);
    exit('Invalid SSO signature.');
}

$user = find_user_by_email($email);
if ($user && (auth_requires_fresh_otp($user) || ($user['status'] ?? '') !== 'active' || ($user['account_state'] ?? '') !== 'active')) {
    http_response_code(403);
    exit('Account must use the normal sign-in flow.');
}

// Atomically claim this signed handoff in the existing authentication ledger.
// Keep claims until every accepted timestamp has expired.
db_execute("DELETE FROM auth_attempt_limits WHERE scope = 'sso_replay' AND window_started_at < :cutoff", ['cutoff' => time() - 300]);
$claim = db_query("INSERT IGNORE INTO auth_attempt_limits (scope, subject_hash, window_started_at, attempts) VALUES ('sso_replay', :digest, :ts, 1)", [
    'digest' => hash('sha256', $expected), 'ts' => $timestamp,
]);
if ($claim->rowCount() !== 1) {
    http_response_code(401);
    exit('SSO request already used.');
}

if (!$user) {
    $randomPassword = bin2hex(random_bytes(32));
    $userId = create_user([
        'full_name' => $name,
        'email' => $email,
        'password' => $randomPassword,
        'role' => 'client',
        'email_verified' => true,
    ]);
    login_user($userId);
} else {
    if (!is_email_verified($user)) {
        mark_email_verified((int) $user['id']);
    }
    login_user((int) $user['id']);
}

flash('success', 'Signed in via iworksgt.com');
redirect(url('dashboard'));
