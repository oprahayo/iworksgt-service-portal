<?php $canEditServices=has_role(['admin']); $isSpecial=in_array($editService['slug']??'',['company-registration','trademark'],true); ?>
<div class="iw-service-admin">
<header class="iw-svc-header">
  <div><?php if($serviceFormMode): ?><a class="iw-svc-back" href="<?= e(url('services')) ?>"><i class="bi bi-arrow-left"></i> All services</a><?php endif; ?>
  <h1><?= $serviceFormMode?e((string)($editService['name']??'New service')):'Services' ?></h1>
  <p><?= $serviceFormMode?'Manage service details, pricing and visibility.':'Manage your catalogue, prices and website visibility.' ?></p></div>
  <div class="iw-svc-header-actions">
    <?php if(!$serviceFormMode): ?><a class="btn btn-outline-secondary" href="<?= e(public_url('services')) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Public catalogue</a>
    <?php if($canEditServices): ?><a class="btn btn-primary" href="<?= e(url('services',['action'=>'new'])) ?>"><i class="bi bi-plus-lg"></i> Add service</a><?php endif; ?>
    <?php elseif($isSpecial && $canEditServices): ?><a class="btn btn-outline-primary" href="#<?= ($editService['slug']??'')==='company-registration'?'cac-pricing':'trademark-pricing' ?>"><i class="bi bi-cash-stack"></i> Manage pricing</a><?php endif; ?>
  </div>
</header>
<?php
require_once __DIR__ . '/partials/admin-media-picker.php';

$mediaAssets = is_array($mediaAssets ?? null) ? $mediaAssets : [];
$servicesReturnUrl = url('services');
if ($serviceFormMode && $editService && !empty($editService['id'])) {
    $servicesReturnUrl = url('services', ['action' => 'edit', 'id' => (int) $editService['id']]);
}
?>

<?php if ($serviceFormMode && has_role(['admin'])): ?>
<section class="iw-svc-editor">
    <form method="post" action="<?= e(url('services')) ?>" class="iw-svc-edit-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form_action" value="save_service">
      <?php if ($editService): ?>
        <input type="hidden" name="service_id" value="<?= (int) $editService['id'] ?>">
      <?php endif; ?>
      <details class="iw-svc-panel" open><summary><span><i class="bi bi-info-circle"></i> Service details</span><i class="bi bi-chevron-down"></i></summary><div class="iw-svc-fields">
        <div class="iw-svc-span">
          <label class="form-label">Service name</label>
          <input class="form-control" name="name" required value="<?= e($editService['name'] ?? '') ?>" <?= in_array($editService['slug']??'',['company-registration','trademark'],true)?'readonly':'' ?>>
        </div>
        <div >
          <label class="form-label">Public category</label>
          <input class="form-control" name="category" value="<?= e($editService['category'] ?? 'general') ?>" placeholder="business-setup">
          <small class="text-muted">Used for the public frontend service grouping.</small>
        </div>
        <div >
          <label class="form-label">Short description</label>
          <input class="form-control" name="short_description" maxlength="255" value="<?= e($editService['short_description'] ?? '') ?>" placeholder="Short summary shown on the website and catalog cards.">
        </div>
      </div></details>
      <details class="iw-svc-panel" open><summary><span><i class="bi bi-cash-stack"></i> Pricing</span><i class="bi bi-chevron-down"></i></summary><div class="iw-svc-fields">
        <?php if(!in_array($editService['slug']??'',['company-registration','trademark'],true)): ?>
        <div>
          <label class="form-label">Nigeria base price (NGN)</label>
          <input class="form-control" name="price" type="number" min="0" step="0.01" required value="<?= e(($editService['currency']??'NGN')==='NGN'?($editService['price']??'0'):'') ?>" <?= in_array($editService['slug']??'',['company-registration','trademark'],true)?'readonly':'' ?>>
        </div>
        <?php endif; ?>
        <?php if(!in_array($editService['slug']??'',['company-registration','trademark'],true)): require_once __DIR__.'/../app/launch_packages.php'; ?>
        <div><label class="form-label" for="serviceUsdPrice">International price (USD)</label><input class="form-control" name="usd_price" id="serviceUsdPrice" type="number" min="0.01" max="1000000" step="0.01" value="<?= e((string)($editService?iworks_international_standard_rate($editService['slug']):'')) ?>" placeholder="Quote required"><small class="text-muted">Independent fixed fee. Blank requires a quote.</small></div>
        <?php endif; ?>
        <?php if($isSpecial): ?><p class="iw-svc-span iw-svc-note">This service has dedicated pricing. <a href="#<?= ($editService['slug']??'')==='company-registration'?'cac-pricing':'trademark-pricing' ?>">Manage service prices</a>.</p><?php endif; ?>
        <input type="hidden" name="currency" value="NGN">
        <div>
          <label class="form-label">Commission %</label>
          <input class="form-control" name="commission_percent" type="number" min="0" max="100" step="0.01" required value="<?= e($editService['commission_percent'] ?? '0') ?>">
        </div>
        <div>
          <label class="form-label">Tax %</label>
          <input class="form-control" name="tax_percent" type="number" min="0" max="100" step="0.01" required value="<?= e($editService['tax_percent'] ?? '0') ?>">
        </div>
      </div></details>
      <details class="iw-svc-panel"><summary><span><i class="bi bi-file-text"></i> Website content &amp; image</span><i class="bi bi-chevron-down"></i></summary><div class="iw-svc-fields">
        <div class="iw-svc-span">
          <label class="form-label">Description</label>
          <textarea class="form-control" name="description" rows="5" placeholder="<p>Short intro</p><ul><li>Feature one</li><li>Feature two</li></ul>"><?= e($editService['description'] ?? '') ?></textarea>
          <small class="text-muted">Supports clean HTML formatting: paragraph, list, bold, links.</small>
        </div>
        <div>
          <label class="form-label">Featured bullets</label>
          <textarea class="form-control" name="featured_bullets_text" rows="4" placeholder="Fast filing support&#10;Dedicated account guidance&#10;Remote document handling"><?= e(implode("\n", is_array($editService['featured_bullets'] ?? null) ? $editService['featured_bullets'] : [])) ?></textarea>
          <small class="text-muted">One bullet per line. Used on the website feature cards and service highlights.</small>
        </div>
        <div>
          <label class="form-label">Featured image</label>
          <?php render_admin_media_picker(
              $mediaAssets,
              'featured_image_id',
              (int) ($editService['featured_image_id'] ?? 0),
              'No featured image selected.',
              'Open media library'
          ); ?>
          <small class="text-muted">Select from media library. Upload new images from the same popup.</small>
        </div>
      </div></details>
      <details class="iw-svc-panel"><summary><span><i class="bi bi-eye"></i> Publishing &amp; visibility</span><i class="bi bi-chevron-down"></i></summary><div class="iw-svc-fields">
        <div class="iw-svc-span">
          <div class="row g-2">
            <div class="col-sm-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" id="isActiveService" <?= checked_if((bool) ($editService['is_active'] ?? true)) ?>>
                <label class="form-check-label" for="isActiveService">Active service</label>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_public" id="isPublicService" <?= checked_if((bool) ($editService['is_public'] ?? true)) ?>>
                <label class="form-check-label" for="isPublicService">Visible on public website</label>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_featured" id="isFeaturedService" <?= checked_if((bool) ($editService['is_featured'] ?? false)) ?>>
                <label class="form-check-label" for="isFeaturedService">Feature on home page</label>
              </div>
            </div>
          </div>
        </div>

      </div></details>
      <div class="iw-svc-save"><a class="btn btn-outline-secondary" href="<?= e(url('services')) ?>">Cancel</a><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Save service</button></div>
    </form>
    <?php if(($editService['slug']??'')==='trademark'): ?>
    <details class="iw-svc-panel iw-svc-special" id="trademark-pricing"><summary><span><i class="bi bi-cash-stack"></i> Trademark pricing per class</span><i class="bi bi-chevron-down"></i></summary><form method="post" action="<?= e(url('services')) ?>" class="row g-3 iw-svc-special-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="save_trademark_pricing"><input type="hidden" name="service_id" value="<?= (int)$editService['id'] ?>">
      <div class="col-md-6"><label class="form-label" for="trademarkPriceNgn">Nigeria price per class (NGN)</label><input class="form-control" type="number" id="trademarkPriceNgn" name="trademark_price_ngn_per_class" min="1" max="100000000" step="0.01" value="<?= e(setting('trademark_price_ngn_per_class','')) ?>" placeholder="Quote required until set"></div>
      <div class="col-md-6"><label class="form-label" for="trademarkPriceUsd">International price per class (USD)</label><input class="form-control" type="number" id="trademarkPriceUsd" name="trademark_price_usd_per_class" min="1" max="100000" step="0.01" required value="<?= e((string)trademark_price_usd()) ?>"></div>
      <div class="col-12"><button class="btn btn-primary">Save trademark prices</button></div>
    </form></details>
    <?php endif; ?>
</section>

<?php if($serviceFormMode && ($editService['slug']??'')==='company-registration'): ?>
<details class="iw-svc-panel iw-svc-special" id="cac-pricing"><summary><span><i class="bi bi-cash-stack"></i> Registration pricing</span><i class="bi bi-chevron-down"></i></summary>
  <div class="iw-svc-special-form">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
      <div>
         
        <h2 class="h6 mb-1">Nigeria pricing (NGN)</h2>
        <p class="small text-muted mb-0">One product for Business Name (sole or partnership) and Private Limited Company (single or multiple owners). These are iWorks filing/support fees, not automatically CAC statutory charges.</p>
      </div>
      <a class="btn btn-outline-secondary btn-sm" href="<?= e(portal_url('dashboard')) ?>" target="_blank" rel="noopener">View customer portal</a>
    </div>
    <?php if (has_role(['admin'])): ?>
    <form method="post" action="<?= e(url('services')) ?>" class="row g-3 mt-1">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="form_action" value="save_cac_pricing">
      <div class="col-md-4"><label class="form-label" for="cacBusinessBase">Business Name base · one proprietor (NGN)</label>
        <input id="cacBusinessBase" class="form-control" type="number" min="1" max="100000000" step="0.01" name="cac_business_base_ngn" value="<?= e((string)cac_money_setting('cac_business_base_ngn',35000)) ?>" required></div>
      <div class="col-md-4"><label class="form-label" for="cacPartnerBase">Each additional partner (NGN)</label>
        <input id="cacPartnerBase" class="form-control" type="number" min="0" max="100000000" step="0.01" name="cac_business_partner_extra_ngn" value="<?= e((string)cac_money_setting('cac_business_partner_extra_ngn',15000)) ?>" required></div>
      <div class="col-md-4"><label class="form-label" for="cacCompanyBase">Private Limited Company base (NGN)</label>
        <input id="cacCompanyBase" class="form-control" type="number" min="1" max="100000000" step="0.01" name="cac_company_base_ngn" value="<?= e((string)($cacUnifiedCompany['price'] ?? 75000)) ?>" required>
        <small class="form-text">Applies to new company registrations.</small></div>
      <div class="col-md-4"><label class="form-label" for="cacGrowthBase">Private Ltd ₦2m–₦5m share capital (NGN)</label>
        <input id="cacGrowthBase" class="form-control" type="number" min="1" max="100000000" step="0.01" name="cac_company_growth_ngn" value="<?= e((string)cac_money_setting('cac_company_growth_ngn',150000)) ?>" required></div>
      <div class="col-md-4"><label class="form-label" for="cacDirectorBase">Each additional director (NGN)</label>
        <input id="cacDirectorBase" class="form-control" type="number" min="0" max="100000000" step="0.01" name="cac_company_extra_director_ngn" value="<?= e((string)cac_money_setting('cac_company_extra_director_ngn',0)) ?>" required></div>
      <div class="col-md-4"><label class="form-label" for="cacVirtualFee">Managed registered-office fee (NGN)</label>
        <input id="cacVirtualFee" class="form-control" type="number" min="0" max="100000000" step="0.01" name="cac_virtual_address_ngn" value="<?= e((string)cac_money_setting('cac_virtual_address_ngn',0)) ?>" required></div>
      <div class="col-md-4"><label class="form-label" for="cacPrivacyFee">Optional director privacy advisory per director (NGN)</label>
        <input id="cacPrivacyFee" class="form-control" type="number" min="0" max="100000000" step="0.01" name="cac_privacy_advisory_per_director_ngn" value="<?= e((string)cac_money_setting('cac_privacy_advisory_per_director_ngn',50000)) ?>" required></div>
      <div class="col-12">
        <div class="iw-cac-office-config">
          <label class="form-check">
            <input class="form-check-input" type="checkbox" name="cac_virtual_address_enabled" value="1" <?= checked_if(setting('cac_virtual_address_enabled','0')==='1') ?>>
            <span class="form-check-label fw-semibold">Offer managed registered-office address where authorised</span>
          </label>
          <label class="form-label mt-2" for="cacOfficeDetails">Approved, traceable Nigerian office address (visible to customers choosing this service)</label>
          <textarea id="cacOfficeDetails" class="form-control" rows="2" maxlength="500" name="cac_virtual_address_details" placeholder="Building/number, street, city, LGA, state and postcode (where applicable)"><?= e(setting('cac_virtual_address_details','')) ?></textarea>
          <label class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="cac_office_authorized" value="1">
            <span class="form-check-label small">I confirm iWorks is authorised to offer this actual physical address for CAC registration and to receive official correspondence.</span>
          </label>
          <p class="small text-muted mt-2 mb-0">Virtual office means an eligible registered-office address, not a fictitious address or a guarantee of anonymity. An unconfigured service is unavailable at checkout.</p>
        </div>
      </div>
      <div class="col-12">
        <p class="small text-muted mb-2"><strong>Privacy advisory does not hide CAC-mandated public data.</strong> Beneficial owners, directors and other persons with significant control must be disclosed where required. The default ₦50,000 is a per-director advisory fee, not a statutory fee.</p>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Save registration pricing & options</button>
      </div>
    </form>
    <hr class="my-4">
    <details class="iw-cac-office-config">
      <summary class="fw-semibold">International registration pricing</summary>
      <p class="small text-muted mt-2">Set independent USD support fees for clients residing outside Nigeria. The proposed starting rates below remain inactive until enabled and saved. Office and privacy add-ons also have independent USD fees. Set an add-on to zero to leave it unavailable overseas. Tax is shown before payment. Statutory charges are separate.</p>
      <?php $diasporaDefaults=['business'=>99,'partner'=>39,'company'=>129,'growth'=>249,'director'=>25,'office'=>0,'privacy'=>0]; ?>
      <form method="post" action="<?= e(url('services')) ?>" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="form_action" value="save_cac_diaspora_pricing">
        <?php foreach(['business'=>'Business Name · one proprietor','partner'=>'Each additional partner','company'=>'Private Ltd · up to ₦1m capital','growth'=>'Private Ltd · above ₦1m to ₦5m capital','director'=>'Each additional director','office'=>'Managed registered-office address','privacy'=>'Privacy advisory · per director'] as $key=>$label): ?>
          <div class="col-md-4"><label class="form-label" for="cac-overseas-<?= e($key) ?>"><?= e($label) ?> (USD)</label><input class="form-control" id="cac-overseas-<?= e($key) ?>" type="number" name="cac_diaspora_<?= e($key) ?>_usd" min="<?= in_array($key,['business','company','growth'],true)?'0.01':'0' ?>" max="100000" step="0.01" value="<?= e(setting('cac_diaspora_'.$key.'_usd',(string)$diasporaDefaults[$key])) ?>" required></div>
        <?php endforeach; ?>
        <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="cac_diaspora_fixed_enabled" value="1" <?= checked_if(setting('cac_diaspora_fixed_enabled','0')==='1') ?>> Enable these fixed overseas prices for new registration quotations</label></div>
        <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="cac_stripe_adaptive_pricing" value="1" <?= checked_if(setting('cac_stripe_adaptive_pricing','0')==='1') ?>> Allow Stripe local-currency card checkout for USD CAC invoices</label><p class="small text-muted mb-0">Enable only after verifying Adaptive Pricing in your Stripe account and testing EUR/GBP in its sandbox. USD must be a settlement currency on your Stripe account. Stripe shows any conversion charge before payment; USD invoices and payment verification remain unchanged. This release uses cards only.</p></div>
        <div class="col-12"><button class="btn btn-primary" type="submit">Save international pricing</button></div>
      </form>
    </details>
    <?php else: ?>
      <p class="small text-muted">Only admins can change the unified product's pricing.</p>
    <?php endif; ?>
  </div>
</details>
<?php endif; ?>


<?php if (has_role(['admin'])): ?>
  <?php render_admin_media_modal($mediaAssets, [
      'return_to' => $servicesReturnUrl,
  ]); ?>
<?php endif; ?>
<?php endif; ?>



<?php if(!$serviceFormMode): ?>
<div class="iw-svc-panel" style="padding:14px"><strong>iWorks Business Launch</strong><p class="small text-muted mb-2">Dedicated package product. Requests arrive in Communications; confirm scope and use the existing custom service order workflow to invoice.</p><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="<?= e(public_url('service',['slug'=>'business-launch'])) ?>">View packages</a><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('website_inbox',['q'=>'business-launch'])) ?>">Launch requests</a></div></div>
<?php require_once __DIR__.'/../app/launch_packages.php'; ?>
<div class="iw-svc-toolbar">
  <div class="iw-svc-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="iwServiceSearch" class="form-control" aria-label="Search services" placeholder="Search services"></div>
  <select id="iwServiceFilter" class="form-select" aria-label="Filter services"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="public">Public</option><option value="private">Private</option></select>
  <small id="iwServiceCount" class="text-muted" aria-live="polite"><?= count($services) ?> services</small>
</div>
<div class="iw-svc-list" id="iwServiceList">
  <div class="iw-svc-list-head" aria-hidden="true"><span>Service</span><span>Nigeria (NGN)</span><span>International (USD)</span><span>Visibility</span><span>Actions</span></div>
  <?php foreach($services as $service):
    $slug=(string)$service['slug']; $active=(int)$service['is_active']===1; $public=(int)($service['is_public']??1)===1;
    $category=ucwords(str_replace(['-','_'],' ',(string)($service['category']??'general')));
    $offer=iworks_customer_published_service($service);$mode=(string)($offer['_iworks_checkout_mode']??'');
    $checkout=$offer===null?'Not offered to customers':match($mode){'cac'=>'Customer: Enterprise + Private Ltd (guided)','trademark'=>'Guided trademark','consultation'=>'Specialist enquiry',default=>'Standard checkout'};
    $editUrl=url('services',['action'=>'edit','id'=>(int)$service['id']]);
    if($slug==='company-registration')$domestic='From NGN '.number_format(cac_money_setting('cac_business_base_ngn',26000),0);
    elseif($slug==='trademark'){try{$domestic=money(trademark_market_unit_price('NGN'),'NGN').' / class';}catch(RuntimeException $error){$domestic='Quote required';}}
    else $domestic=($service['currency']??'NGN')==='NGN'?money((float)$service['price'],'NGN'):'Set Nigeria price';
    $rate=iworks_international_standard_rate($slug);
    $international=$slug==='company-registration'?'Guided pricing':($slug==='trademark'?money(trademark_price_usd(),'USD').' / class':($rate===null?'Quote required':money($rate,'USD')));
  ?>
    <article class="iw-svc-row" data-iw-service data-state="<?= $active?'active':'inactive' ?>" data-visibility="<?= $public?'public':'private' ?>" data-search="<?= e((string)$service['name'].' '.$category.' '.$slug) ?>">
      <div class="iw-svc-identity"><span class="iw-svc-service-icon"><i class="bi bi-grid" aria-hidden="true"></i></span><div>
        <?php if($canEditServices): ?><a class="iw-svc-name" href="<?= e($editUrl) ?>"><?= e($service['name']) ?></a><?php else: ?><strong class="iw-svc-name"><?= e($service['name']) ?></strong><?php endif; ?>
        <small><?= e($category) ?> · <?= e($checkout) ?></small>
      </div></div>
      <div class="iw-svc-price"><small>Nigeria (NGN)</small><strong><?= e($domestic) ?></strong></div>
      <div class="iw-svc-price"><small>International (USD)</small><strong><?= e($international) ?></strong></div>
      <div class="iw-svc-status"><span class="iw-svc-state" data-active="<?= $active?'1':'0' ?>"><?= $active?'Active':'Inactive' ?></span><small><?= $public?'Public':'Private' ?><?= !empty($service['is_featured'])?' · Featured':'' ?></small></div>
      <div class="iw-svc-actions">
        <?php if($canEditServices): ?><a class="btn btn-sm btn-outline-primary" href="<?= e($editUrl) ?>"><i class="bi bi-pencil"></i> Edit</a><?php endif; ?>
        <?php if(($active&&$public&&$slug!=='')||($canEditServices&&$slug!=='company-registration')): ?>
          <details class="iw-svc-more"><summary aria-label="More actions for <?= e($service['name']) ?>"><i class="bi bi-three-dots"></i></summary><div class="iw-svc-more-body">
            <?php if($active&&$public&&$slug!==''): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(public_url('service', ['slug'=>(string)$service['slug']])) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View public page</a><?php endif; ?>
            <?php if($canEditServices&&$slug!=='company-registration'): ?>
            <form method="post" action="<?= e(url('services')) ?>" onsubmit="return confirm('Delete this service? Existing orders are protected.');">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_service"><input type="hidden" name="service_id" value="<?= (int)$service['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Delete service</button>
            </form><?php endif; ?>
          </div></details>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  <p id="iwServiceEmpty" class="iw-svc-empty" <?= $services?'hidden':'' ?>><?= $services?'No matching services.':'No services yet.' ?></p>
</div>
<?php endif; ?>
</div>
<script>
(function(){
  const root=document.querySelector('.iw-service-admin');if(!root)return;
  const search=root.querySelector('#iwServiceSearch'),filter=root.querySelector('#iwServiceFilter'),rows=Array.from(root.querySelectorAll('[data-iw-service]'));
  if(search&&filter){
    function update(){const q=search.value.trim().toLowerCase(),f=filter.value;let count=0;
      rows.forEach(row=>{const visible=(!q||row.dataset.search.toLowerCase().includes(q))&&(!f||row.dataset.state===f||row.dataset.visibility===f);row.hidden=!visible;if(visible)count++;});
      root.querySelector('#iwServiceCount').textContent=count+' '+(count===1?'service':'services');root.querySelector('#iwServiceEmpty').hidden=count!==0;
    }
    search.addEventListener('input',update);filter.addEventListener('change',update);
  }
  root.querySelectorAll('a[href="#cac-pricing"],a[href="#trademark-pricing"]').forEach(a=>a.addEventListener('click',()=>{const panel=document.querySelector(a.getAttribute('href'));if(panel)panel.open=true;}));
  root.addEventListener('invalid',event=>{let panel=event.target.closest('details');while(panel){panel.open=true;panel=panel.parentElement.closest('details');}},true);
  root.querySelectorAll('.iw-svc-more').forEach(menu=>menu.addEventListener('toggle',()=>{if(menu.open)root.querySelectorAll('.iw-svc-more[open]').forEach(other=>{if(other!==menu)other.open=false;});}));
  document.addEventListener('click',event=>{root.querySelectorAll('.iw-svc-more[open]').forEach(menu=>{if(!menu.contains(event.target))menu.open=false;});});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')root.querySelectorAll('.iw-svc-more[open]').forEach(menu=>{menu.open=false;menu.querySelector('summary').focus();});});
})();
</script>
