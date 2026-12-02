<?php
declare(strict_types=1);
function current_user(): ?array { return $GLOBALS['fixtureUser']; }
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function renderWelcome(array $user, array $session): array {
    $GLOBALS['fixtureUser'] = $user;
    $_SESSION = $session;
    ob_start();
    require __DIR__.'/../views/partials/client-first-welcome.php';
    return [ob_get_clean(),$_SESSION];
}
function check(bool $ok,string $label): void { if (!$ok) throw new RuntimeException($label); echo 'PASS '.$label.PHP_EOL; }
$client = ['id'=>123,'role'=>'client','email_verified_at'=>'2026-12-02 12:00:00','first_name'=>'<Test>'];
[$html,$session] = renderWelcome($client,['iw_new_client_welcome'=>123]);
check(str_contains($html,'id="iwFirstWelcome"'),'verified first onboarding renders');
check(str_contains($html,'&lt;Test&gt;'),'customer name escaped');
check(!isset($session['iw_new_client_welcome']),'marker consumed');
check(renderWelcome($client,$session)[0]==='','refresh does not replay');
check(renderWelcome($client,['iw_new_client_welcome'=>99])[0]==='','different account cannot replay marker');
check(renderWelcome(array_replace($client,['role'=>'student']),['iw_new_client_welcome'=>123])[0]==='','student excluded');
check(renderWelcome(array_replace($client,['email_verified_at'=>null]),['iw_new_client_welcome'=>123])[0]==='','unverified customer excluded');
check(str_contains($html,'prefers-reduced-motion'),'motion preference respected');
check(str_contains($html,'setTimeout(clear,3000)'),'animation cleanup');
