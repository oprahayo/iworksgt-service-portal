<?php
declare(strict_types=1);
function app_config(): array { return []; }
require __DIR__ . '/../app/auth.php';
function check_hardening(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
}
validate_new_password('long-enough-password');
foreach (['short', str_repeat('x', 73), "long-enough\0password"] as $weak) {
    $rejected = false;
    try { validate_new_password($weak); } catch (RuntimeException $e) { $rejected = true; }
    check_hardening($rejected, 'Invalid new password accepted');
}
check_hardening(auth_requires_fresh_otp(['role'=>'admin']), 'Admin needs OTP');
check_hardening(auth_requires_fresh_otp(['role'=>'finance']), 'Finance needs OTP');
check_hardening(!auth_requires_fresh_otp(['role'=>'client']), 'Client may remember device');
check_hardening(google_pkce_challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk') === 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', 'RFC 7636 S256 vector');
putenv('OTP_QUEUE_KEY=' . base64_encode(random_bytes(32)));
$row = ['user_id'=>1,'purpose'=>'login','to_email'=>'test@example.invalid','subject'=>'OTP'];
$message = 'Your test code is 123456';
$row['message'] = otp_queue_encrypt($message, $row);
check_hardening(is_string($row['message']) && !str_contains($row['message'], '123456'), 'Queue contains plaintext');
check_hardening(otp_queue_decrypt($row) === $message, 'Queue round trip failed');
$altered = $row; $altered['to_email'] = 'other@example.invalid';
check_hardening(otp_queue_decrypt($altered) === null, 'Changed recipient accepted');
$altered = $row; $altered['message'] = 'legacy plaintext';
check_hardening(otp_queue_decrypt($altered) === null, 'Legacy plaintext accepted');
putenv('OTP_QUEUE_KEY');
check_hardening(otp_queue_decrypt($row) === null, 'Missing key did not fail closed');
echo "auth_hardening_contract_test passed\n";
