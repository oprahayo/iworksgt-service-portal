<?php
/** Focused checkout for one published, non-guided iWorks product. */
$checkoutService = is_array($checkoutService ?? null) ? $checkoutService : [];
$checkoutId = (int)($checkoutService['id'] ?? 0);
$checkoutName = trim((string)($checkoutService['name'] ?? 'Service'));
$checkoutSummary = trim((string)preg_replace('/\s+/', ' ', strip_tags((string)($checkoutService['short_description'] ?? $checkoutService['description'] ?? ''))));
$checkoutUser = function_exists('current_user') ? current_user() : null;
$checkoutCurrency = function_exists('iworks_client_country_currency')
    ? (iworks_client_country_currency(is_array($checkoutUser) ? $checkoutUser : null)
        ?: strtoupper((string)($checkoutService['currency'] ?? default_currency())))
    : strtoupper((string)($checkoutService['currency'] ?? default_currency()));
$checkoutPrice = (float)($checkoutService['price'] ?? 0);
$nativeCurrency = strtoupper((string)($checkoutService['currency'] ?? default_currency()));
if ($checkoutCurrency !== $nativeCurrency) {
    // Existing database price still belongs to its currency. Do not treat
    // the same numeric amount as interchangeable NGN and USD.
    $checkoutPrice = convert_amount($checkoutPrice, $nativeCurrency, $checkoutCurrency);
}
$checkoutTaxPercent = max(0.0, min(100.0, (float)($checkoutService['tax_percent'] ?? 0)));
$checkoutTax = round($checkoutPrice * $checkoutTaxPercent / 100, 2);
$checkoutTotal = round($checkoutPrice + $checkoutTax, 2);
$requiredDetails=iw_service_checkout_requirements($checkoutId);
?>
<main class="iw-focused-checkout" id="main-content">
  <div class="iw-focused-checkout-heading">
    <a class="iw-focused-back" href="<?= e(url('dashboard',['section'=>'services'])) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> All services</a>
    <span class="iw-client-eyebrow">NEW SERVICE REQUEST</span>
    <h1>Review your service</h1>
    <p>Confirm the scope below, provide any requirements and continue to your invoice.</p>
  </div>
  <div class="iw-focused-checkout-grid">
    <section class="iw-focused-main" aria-labelledby="iwFocusedServiceTitle">
      <div class="iw-focused-category"><i class="bi <?= e(iworks_client_service_icon($checkoutService)) ?>" aria-hidden="true"></i><span><?= e(ucwords(str_replace(['-', '_'], ' ', (string)($checkoutService['category'] ?? 'Services')))) ?></span></div>
      <h2 id="iwFocusedServiceTitle"><?= e($checkoutName) ?></h2>
      <?php if ($checkoutSummary !== ''): ?><p class="iw-focused-summary"><?= e($checkoutSummary) ?></p><?php endif; ?>
      <?php if (!empty($checkoutService['featured_bullets']) && is_array($checkoutService['featured_bullets'])): ?>
        <ul class="iw-focused-benefits">
          <?php foreach (array_slice($checkoutService['featured_bullets'],0,6) as $benefit): ?>
            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= e((string)$benefit) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <a class="iw-focused-details-link" href="<?= e(public_url('service',['slug'=>(string)($checkoutService['slug'] ?? '')])) ?>" target="_blank" rel="noopener noreferrer">Full service details <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
      <div class="iw-focused-next">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <p>You will receive an invoice before payment. Work begins according to the service requirements and payment status. To request another service, return to the catalogue.</p>
      </div>
    </section>
    <aside class="iw-focused-summary-card" aria-labelledby="iwFocusedOrderSummary">
      <h2 id="iwFocusedOrderSummary">Order summary</h2>
      <dl class="iw-focused-prices">
        <div><dt>Base price</dt><dd><?= e(money($checkoutPrice,$checkoutCurrency)) ?></dd></div>
        <div><dt>Tax (<?= e(number_format($checkoutTaxPercent,2)) ?>%)</dt><dd><?= e(money($checkoutTax,$checkoutCurrency)) ?></dd></div>
        <div class="iw-focused-grand"><dt>Estimated total</dt><dd><?= e(money($checkoutTotal,$checkoutCurrency)) ?></dd></div>
      </dl>
      <?php if($requiredDetails['manual']): ?>
      <p>This service needs a reviewed application and required documents before payment.</p><a class="iw-focused-submit" href="<?= e(public_url('contact')) ?>">Contact iWorks</a>
      <?php else: ?><form method="post" action="<?= e(url('jobs')) ?>" id="iwFocusedOrderForm">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="form_action" value="create_job">
        <input type="hidden" name="service_id" value="<?= $checkoutId ?>">
        <input type="hidden" name="title" value="<?= e($checkoutName) ?>">
        <label for="iwFocusedRequirements">Your requirements (required)</label>
        <textarea name="description" id="iwFocusedRequirements" rows="4" minlength="3" maxlength="4000" required placeholder="Tell us what you need, timelines and any important context."></textarea>
        <?php foreach($requiredDetails['fields'] as $key=>$field): ?>
          <label for="<?= e($key) ?>"><?= e((string)$field['label']) ?><?= $field['required']?' *':'' ?></label>
          <?php if(in_array($field['type'],['select','radio'],true)): ?><select id="<?= e($key) ?>" name="service_answers[<?= e($key) ?>]" <?= $field['required']?'required':'' ?>><option value="">Choose</option><?php foreach($field['options'] as $option): ?><option value="<?= e($option) ?>"><?= e($option) ?></option><?php endforeach; ?></select>
          <?php elseif($field['type']==='textarea'): ?><textarea id="<?= e($key) ?>" name="service_answers[<?= e($key) ?>]" maxlength="2000" rows="3" <?= $field['required']?'required':'' ?>></textarea>
          <?php else: ?><input id="<?= e($key) ?>" name="service_answers[<?= e($key) ?>]" type="<?= e($field['type']==='phone'?'tel':$field['type']) ?>" maxlength="2000" <?= $field['required']?'required':'' ?>><?php endif; ?>
        <?php endforeach; ?>
        <input type="hidden" name="pay_currency" value="<?= e($checkoutCurrency) ?>">
        <p class="iw-focused-fx-note">Billing currency: <strong><?= e($checkoutCurrency) ?></strong>, based on your account country of residence. The invoice is calculated on the server; confirm the final amount before payment. Contact support if your registered residence has changed.</p>
        <label for="iwFocusedPayMethod">Preferred payment method</label>
        <select id="iwFocusedPayMethod" name="checkout_pay_method">
          <option value="card">Card</option>
          <option value="bank">Bank transfer</option>
          <option value="crypto">Cryptocurrency (where supported)</option>
        </select>
        <p class="iw-focused-fx-note">By continuing, you request this service under our <a href="<?= e(public_url('terms')) ?>">Terms &amp; Conditions</a> and acknowledge the <a href="<?= e(public_url('privacy')) ?>">Privacy Policy</a>. Any applicable official filing fees and refund terms will be shown in your final quotation or invoice.</p>
        <button type="submit" class="iw-focused-submit">Continue to invoice <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        <a class="iw-focused-cancel" href="<?= e(url('dashboard',['section'=>'services'])) ?>">Choose another service</a>
      </form><?php endif; ?>
    </aside>
  </div>
</main>
