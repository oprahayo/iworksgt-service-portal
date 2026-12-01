<?php
$purposeTitle = $otpPurpose === 'verify_email' ? 'Verify your email' : 'Verify your sign-in';
$otpQueueStatus = is_array($otpQueueDispatch ?? null) ? (string) ($otpQueueDispatch['status'] ?? '') : '';
$otpCooldown = max(0, (int) ($otpResendCooldownRemaining ?? 0));
?>
<style>
body.portal-guest .iw-auth-panel.iw-otp-panel{max-width:420px;padding:24px;width:100%;margin-inline:auto}
.iw-otp-panel .iw-auth-header p{margin-bottom:20px;overflow-wrap:anywhere}
.iw-otp-panel .iw-auth-header p strong{color:#334155}
.iw-otp-panel #otp_code{font-size:20px;letter-spacing:.23em;font-variant-numeric:tabular-nums;text-align:center;height:52px}
.iw-otp-panel .iw-auth-form-options{margin:0}
.iw-otp-panel .iw-auth-form-options .iw-auth-remember{align-items:flex-start;line-height:1.55}
.iw-otp-panel .iw-otp-help{font-size:13px;color:#536174;text-align:center;margin:18px 0 0}
.iw-otp-panel .iw-otp-actions{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:4px 14px}
.iw-otp-panel .iw-otp-actions form{margin:0}
.iw-otp-panel .iw-otp-link{font:600 13px/1.5 Inter,system-ui,sans-serif;display:inline-flex;align-items:center;justify-content:center;min-height:44px;background:transparent;border:0;padding:6px;color:#a9440b;text-decoration:underline;text-underline-offset:2px;cursor:pointer}
.iw-otp-panel .iw-otp-link:disabled{color:#657386;text-decoration:none;cursor:default}
.iw-otp-panel .iw-otp-status{font-size:13px;line-height:1.5;padding:10px 12px;border-radius:7px;background:#f1f5f9;color:#334155;margin:0 0 14px}
.iw-otp-panel .iw-otp-status[data-delayed]{background:#fff5e8;color:#82490b}
.iw-otp-panel .iw-auth-switch{margin-top:8px}
.iw-otp-panel .iw-auth-switch a{display:inline-flex;align-items:center;min-height:44px}
@media(max-width:550px){body.portal-guest .iw-auth-panel.iw-otp-panel{padding:20px 16px}.iw-otp-panel #otp_code{font-size:20px}}
</style>
<section class="iw-auth-panel iw-otp-panel" aria-labelledby="iwOtpTitle">
  <header class="iw-auth-header">
    <h1 id="iwOtpTitle"><?= e($purposeTitle) ?></h1>
    <p>Enter the 6-digit code sent to <strong><?= e($maskedEmail) ?></strong>. It expires in <?= (int) otp_expiry_minutes() ?> minutes.</p>
  </header>
  <?php if (in_array($otpQueueStatus, ['queued', 'processing', 'retrying'], true)): ?>
    <p class="iw-otp-status" role="status">Your code is on its way.</p>
  <?php elseif ($otpQueueStatus === 'failed'): ?>
    <p class="iw-otp-status" data-delayed role="status">Delivery is delayed. Request another code<?= !empty($otpFallbackAllowed) ? ' or try alternative delivery' : '' ?>.</p>
  <?php endif; ?>
  <form class="iw-auth-form" method="post" action="<?= e(url('otp')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="otp_challenge_csrf" value="<?= e(otp_recovery_form_token()) ?>">
    <input type="hidden" name="form_action" value="verify_otp">
    <div>
      <label for="otp_code">Verification code</label>
      <input id="otp_code" name="otp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" required placeholder="000000" autocomplete="one-time-code" spellcheck="false">
    </div>
    <div class="iw-auth-form-options">
      <input type="hidden" name="remember_30days" value="0">
      <label class="iw-auth-remember" for="remember_30days"><input type="checkbox" id="remember_30days" name="remember_30days" value="1" <?= checked_if(!empty($pendingOtp['remember'])) ?>> Trust this private device for 30 days</label>
    </div>
    <button class="iw-auth-submit" type="submit">Verify and continue</button>
  </form>
  <p class="iw-otp-help">Didn't receive a code? Check spam and use the latest email only.</p>
  <?php if(!empty($otpRequestWait)): ?><p class="iw-otp-status" data-delayed role="status">Request limit reached. You can still enter the latest valid code, or contact support for a fresh code. The resend button becomes available when the limit resets.</p><?php endif; ?>
  <div class="iw-otp-actions">
    <form method="post" action="<?= e(url('otp')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="otp_challenge_csrf" value="<?= e(otp_recovery_form_token()) ?>">
      <input type="hidden" name="form_action" value="resend_otp">
      <button class="iw-otp-link" type="submit" id="otpResendBtn" data-cooldown-seconds="<?= (int) $otpCooldown ?>" <?= $otpCooldown > 0 ? 'disabled' : '' ?>><?= $otpCooldown > 0 ? 'Resend in ' . (int) $otpCooldown . 's' : 'Resend code' ?></button>
    </form>
    <?php if (!empty($otpFallbackAllowed)): ?>
      <form method="post" action="<?= e(url('otp')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="otp_challenge_csrf" value="<?= e(otp_recovery_form_token()) ?>">
        <input type="hidden" name="form_action" value="fallback_otp">
        <button class="iw-otp-link" type="submit">Try alternative delivery</button>
      </form>
    <?php endif; ?>
  </div>
  <p class="iw-auth-switch"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
</section>
<script>
(function () {
  var input = document.getElementById('otp_code');
  if (input) {
    input.addEventListener('input', function () { input.value = input.value.replace(/[^0-9]/g, '').slice(0, 6); });
    input.addEventListener('paste', function (event) {
      if (!event.clipboardData) return;
      var code = event.clipboardData.getData('text').replace(/[^0-9]/g, '');
      if (code.length === 6) { event.preventDefault(); input.value = code; }
    });
  }
  var resendBtn = document.getElementById('otpResendBtn');
  if (!resendBtn) return;
  var seconds = parseInt(resendBtn.getAttribute('data-cooldown-seconds') || '0', 10);
  if (!Number.isFinite(seconds) || seconds <= 0) return;
  var deadline = Date.now() + seconds * 1000;
  function tick() {
    var remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    resendBtn.disabled = remaining > 0;
    resendBtn.textContent = remaining > 0 ? 'Resend in ' + (remaining>=60?Math.floor(remaining/60)+'m '+remaining%60+'s':remaining+'s') : 'Resend code';
    if (remaining > 0) window.setTimeout(tick, 250);
  }
  tick();
})();
</script>
