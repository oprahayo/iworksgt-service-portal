<?php
require_once dirname(__DIR__).'/app/registration_phone.php';
$phoneOptions = iw_registration_phone_options();
$oldPhoneRegion = (string) old_input('phone_region','');
$countryOptions = portal_country_options();
$stateMap = portal_state_options_map();
// Billing country must be actively selected by the customer. Neither an
// absent CDN hint nor an IP-based guess may silently default to Nigeria.
$oldCountryValue = (string) old_input('country', '');
$oldStateValue = (string) old_input('state_region');
?>
<section class="iw-auth-panel iw-auth-register" aria-labelledby="iwRegisterTitle">
  <a class="iw-auth-home" href="<?= e(public_url('home')) ?>" aria-label="Back to iWorks homepage"><i class="bi bi-house-door" aria-hidden="true"></i><span>Home</span></a>
  <div class="iw-auth-header">
    <?php if (!empty($iwEmbeddedPublicAuth)): ?>
      <h2 id="iwRegisterTitle">Create an account</h2>
    <?php else: ?>
      <h1 id="iwRegisterTitle">Create an account</h1>
    <?php endif; ?>
    <p>One account to order services, share documents and track your work.</p>
  </div>
  <form class="iw-auth-form" id="iwRegisterForm" method="post" action="<?= e(url('register')) ?>" target="_top">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <p class="iw-register-progress" id="iwRegisterProgress" aria-live="polite">Your details</p>

    <fieldset class="iw-auth-step" data-register-step="1">
      <legend class="iw-auth-step-title">Your account details</legend>
      <div class="iw-auth-fields">
        <div><label for="iwFirstName">First name *</label><input id="iwFirstName" name="first_name" autocomplete="given-name" value="<?= e(old_input('first_name')) ?>" required maxlength="100"></div>
        <div><label for="iwLastName">Last name *</label><input id="iwLastName" name="last_name" autocomplete="family-name" value="<?= e(old_input('last_name')) ?>" required maxlength="100"></div>
        <div class="iw-auth-full"><label for="iwRegisterEmail">Email *</label><input id="iwRegisterEmail" type="email" name="email" autocomplete="email" value="<?= e(old_input('email')) ?>" required maxlength="190"></div>
        <div class="iw-auth-full"><label for="iwPhone">Phone *</label>
          <div class="iw-phone-fields" style="display:grid;grid-template-columns:minmax(0,40%) minmax(0,1fr);gap:8px;align-items:start">
            <select id="iwPhoneRegion" name="phone_region" autocomplete="tel-country-code" aria-label="Phone country or territory calling code" required style="width:100%;min-width:0">
              <option value="" <?= $oldPhoneRegion===''?'selected':'' ?> disabled>Country code</option>
              <?php foreach($phoneOptions as $iso=>$option): ?><option value="<?= e($iso) ?>" data-code="<?= e($option['code']) ?>" <?= selected_if($iso,$oldPhoneRegion) ?>><?= e($option['name'].' (+'.$option['code'].')') ?></option><?php endforeach; ?>
            </select>
            <input id="iwPhone" type="tel" name="phone" autocomplete="tel-national" inputmode="tel" value="<?= e(old_input('phone')) ?>" required maxlength="30" placeholder="Phone number" aria-describedby="iwPhoneHelp" style="width:100%;min-width:0">
          </div>
          <small id="iwPhoneHelp" class="iw-auth-small">Select your phone's country code, or paste a number beginning with +. For countries with special dialing rules, use the full international format.</small>
        </div>
        <div><label for="iwPassword">Password *</label><div class="iw-auth-password"><input id="iwPassword" type="password" name="password" autocomplete="new-password" minlength="6" required><button type="button" data-iw-password="iwPassword" aria-controls="iwPassword" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
        <div><label for="iwConfirmPassword">Confirm password *</label><div class="iw-auth-password"><input id="iwConfirmPassword" type="password" name="confirm_password" autocomplete="new-password" minlength="6" required><button type="button" data-iw-password="iwConfirmPassword" aria-controls="iwConfirmPassword" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
      </div>
    </fieldset>

    <fieldset class="iw-auth-step" data-register-step="2">
      <legend class="iw-auth-step-title">Location and contact</legend>
      <div class="iw-auth-fields">
        <div><label for="iwCountry">Country of residence *</label><select id="iwCountry" name="country" required>
          <option value="" <?= $oldCountryValue === '' ? 'selected' : '' ?> disabled>Select your country of residence</option>
          <?php foreach ($countryOptions as $iso => $country): ?><option value="<?= e($country) ?>" data-iso="<?= e((string) $iso) ?>" <?= selected_if($country, $oldCountryValue) ?>><?= e($country) ?></option><?php endforeach; ?>
        </select></div>
        <div><label for="iwState">State / region *</label><select id="iwState" name="state_region" data-previous="<?= e($oldStateValue) ?>" required></select></div>
        <div><label for="iwCity">City *</label><input id="iwCity" name="city" value="<?= e(old_input('city')) ?>" autocomplete="address-level2" required></div>
        <div><label for="iwAddress">Street address *</label><input id="iwAddress" name="address_line" value="<?= e(old_input('address_line')) ?>" autocomplete="street-address" required></div>
      </div>
    </fieldset>
    <p class="iw-auth-small">Select your actual country of residence. It determines which verified billing market may be used; a network-location estimate is not proof of residence. Your email may need a verification code before the account is ready.</p>
    <p class="iw-auth-small">By creating an account, you agree to the <a href="<?= e(public_url('terms')) ?>" target="_blank" rel="noopener noreferrer">Terms &amp; Conditions</a> and acknowledge our <a href="<?= e(public_url('privacy')) ?>" target="_blank" rel="noopener noreferrer">Privacy Policy</a>. Review the relevant service fees and cancellation terms before payment.</p>
    <div class="iw-register-controls">
      <button class="iw-auth-back" id="iwRegisterBack" type="button" hidden><i class="bi bi-arrow-left" aria-hidden="true"></i> Back</button>
      <button class="iw-auth-submit iw-auth-next" id="iwRegisterNext" type="button" hidden>Continue <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      <button class="iw-auth-submit iw-auth-register-submit" id="iwRegisterSubmit" type="submit">Create account <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </div>
  </form>
  <?php if (google_auth_ready()): ?>
    <a class="iw-auth-google iw-auth-register-google" href="<?= e(portal_url('google_start')) ?>"><i class="bi bi-google" aria-hidden="true"></i> Continue with Google</a>
  <?php endif; ?>
  <p class="iw-auth-switch">Already registered? <a href="<?= e(url('login', !empty($_GET['embed']) ? ['embed'=>'1'] : [])) ?>"<?= !empty($_GET['embed']) ? ' data-iw-auth-switch="login"' : '' ?>>Sign in</a></p>
</section>
<script>
(function () {
  'use strict';
  var countries = <?= json_encode($stateMap, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var form = document.getElementById('iwRegisterForm');
  var phoneRegion = document.getElementById('iwPhoneRegion');
  var phone = document.getElementById('iwPhone');
  function phoneCountryFromPaste() {
    var value = phone.value.trim().replace(/[ ().-]/g, '');
    if (value.charAt(0) !== '+') return;
    var selected = phoneRegion.options[phoneRegion.selectedIndex];
    if (selected && selected.dataset.code && value.indexOf('+' + selected.dataset.code) === 0) return;
    var matches = Array.from(phoneRegion.options).filter(function(option) {
      return option.dataset.code && value.indexOf('+' + option.dataset.code) === 0;
    });
    if (matches.length === 1) phoneRegion.value = matches[0].value;
    else if (matches.length > 1) phoneRegion.value = '';
  }
  if (phone && phoneRegion) {
    phone.addEventListener('change', phoneCountryFromPaste);
    phoneCountryFromPaste();
  }
  var country = document.getElementById('iwCountry');
  var state = document.getElementById('iwState');
  function setStates() {
    if (!country || !state) return;
    var selected = country.options[country.selectedIndex];
    var iso = (selected && selected.getAttribute('data-iso')) || '';
    var options = countries[String(iso).toUpperCase()] || [];
    state.disabled = !iso;
    state.required = Boolean(iso);
    var previous = state.getAttribute('data-previous') || state.value || '';
    state.textContent = '';
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Select state or region';
    state.appendChild(placeholder);
    if (!iso) return;
    if (!options.length) options = ['Other'];
    options.forEach(function (name) {
      var option = document.createElement('option');
      option.value = name;
      option.textContent = name;
      option.selected = name === previous;
      state.appendChild(option);
    });
  }
  setStates();
  if (country) country.addEventListener('change', function () {
    state.setAttribute('data-previous', '');
    setStates();
  });

  var panel = document.querySelector('.iw-auth-register');
  var first = form && form.querySelector('[data-register-step="1"]');
  var second = form && form.querySelector('[data-register-step="2"]');
  var next = document.getElementById('iwRegisterNext');
  var back = document.getElementById('iwRegisterBack');
  var submit = document.getElementById('iwRegisterSubmit');
  var progress = document.getElementById('iwRegisterProgress');
  var password = document.getElementById('iwPassword');
  var confirm = document.getElementById('iwConfirmPassword');

  function passwordsMatch() {
    if (!confirm || !password) return true;
    var matches = confirm.value === password.value;
    confirm.setCustomValidity(matches ? '' : 'Passwords must match.');
    return matches;
  }
  if (confirm) confirm.addEventListener('input', passwordsMatch);
  if (password) password.addEventListener('input', passwordsMatch);

  if (panel && first && second && next && back && submit && progress) {
    panel.classList.add('js-stepped');
    function showStep(step) {
      first.hidden = step !== 1;
      second.hidden = step !== 2;
      next.hidden = step !== 1;
      back.hidden = step !== 2;
      submit.hidden = step !== 2;
      progress.textContent = 'Step ' + step + ' of 2';
    }
    next.addEventListener('click', function () {
      passwordsMatch();
      var fields = first.querySelectorAll('input, select');
      for (var i = 0; i < fields.length; i++) {
        if (!fields[i].checkValidity()) {
          fields[i].reportValidity();
          return;
        }
      }
      showStep(2);
    });
    back.addEventListener('click', function () { showStep(1); });
    form.addEventListener('submit', function (event) {
      passwordsMatch();
      if (!form.checkValidity()) {
        event.preventDefault();
        if (!first.checkValidity()) showStep(1);
        form.reportValidity();
      }
    });
    showStep(1);
  }
  document.querySelectorAll('[data-iw-auth-switch]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (window.parent === window || !document.referrer) return;
      try {
        var targetOrigin = new URL(document.referrer).origin;
        event.preventDefault();
        window.parent.postMessage({ iwAuthSwitch: 'login' }, targetOrigin);
      } catch (err) { /* Use regular navigation as fallback. */ }
    });
  });
})();
</script>
<script>
(function(){document.querySelectorAll('[data-iw-password]').forEach(function(button){button.addEventListener('click',function(){var input=document.getElementById(button.getAttribute('data-iw-password'));if(!input)return;var visible=input.type==='password';input.type=visible?'text':'password';button.setAttribute('aria-label',visible?'Hide password':'Show password');button.setAttribute('aria-pressed',String(visible));button.querySelector('i').className=visible?'bi bi-eye-slash':'bi bi-eye';});});})();
</script>
