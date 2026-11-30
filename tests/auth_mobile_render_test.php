<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('ACADEMY_CI_DATABASE')!=='1'||getenv('DB_NAME')!=='academy_ci')exit(2);
require __DIR__.'/../app/bootstrap.php';
function check_auth(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$dir=__DIR__.'/../docs/visual-qa/auth';if(!is_dir($dir))mkdir($dir,0755,true);
foreach(['root'=>['login',[]],'pretty-login'=>['login',[]],'query-login'=>['login',['page'=>'login']],'register'=>['register',['page'=>'register']],'otp'=>['otp',['page'=>'otp']],'otp-login'=>['otp',['page'=>'otp']]] as $name=>[$page,$query]){
 $_GET=$query;$_POST=[];$_SERVER['REQUEST_URI']=$name==='root'?'/':($name==='pretty-login'?'/login':'/index.php?'.http_build_query($query));$title=ucfirst($page).' - iWorks';
 if($page==='otp'){$otpPurpose=$name==='otp'?'verify_email':'login';$maskedEmail='de********@example.invalid';$otpResendCooldownRemaining=$name==='otp'?2:0;$otpQueueDispatch=['status'=>$name==='otp'?'queued':'failed'];$otpFallbackAllowed=$name==='otp-login';$pendingOtp=['remember'=>true];}
 ob_start();require __DIR__.'/../views/partials/header.php';require __DIR__.'/../views/'.$page.'.php';require __DIR__.'/../views/partials/footer.php';$html=ob_get_clean();
 check_auth(str_contains($html,'portal-guest page-'.$page),'Resolved route must style '.$name);
 check_auth(str_contains($html,'id="iwGuestAccountLayout"')&&str_contains($html,'/assets/css/auth-clean.css?v='),'Critical authentication CSS required');
 check_auth(str_contains($html,'name="csrf_token"'),'CSRF remains present');
 if($page==='login')check_auth(str_contains($html,'class="auth-main"')&&!str_contains($html,'class="navbar navbar-expand-lg'),'Login must not show duplicate guest navbar');
 if($page==='otp'){
 check_auth(substr_count($html,'class="iw-auth-panel iw-otp-panel"')===1&&!str_contains($html,'class="brand-hero'),'One compact OTP panel only');
 check_auth(str_contains($html,'name="otp_challenge_csrf"')&&str_contains($html,'value="verify_otp"')&&str_contains($html,'value="resend_otp"')&&str_contains($html,'autocomplete="one-time-code"'),'OTP verification and recovery contracts preserved');
 check_auth(str_contains($html,'value="fallback_otp"')===($name==='otp-login'),'Fallback is conditional');
 }
 file_put_contents($dir.'/'.$name.'.html',$html);
}
echo "PASS root, pretty and query login plus registration render with correct route and CSRF.\n";
