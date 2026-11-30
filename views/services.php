<?php $canEditServices=has_role(['admin']); $isSpecial=in_array($editService['slug']??'',['company-registration','trademark'],true); ?>
<div class="iw-service-admin">
<header class="iw-svc-header">
  <div><?php if($serviceFormMode): ?><a class="iw-svc-back" href="<?= e(url('services')) ?>"><i class="bi bi-arrow-left"></i> All services</a><?php endif; ?>
  <h1><?= $serviceFormMode?e((string)($editService['name']??'New service')):'Services' ?></h1>
  <p><?= $serviceFormMode?'Manage service details, pricing and visibility.':'Manage your catalogue, prices and website visibility.' ?></p></div>
  <div class="iw-svc-header-actions">
    <?php if(!$serviceFormMode): ?>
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
    $checkout=$offer===null?'Not offered':match($mode){'cac'=>'Guided registration','trademark'=>'Guided trademark','consultation'=>'Specialist enquiry',default=>'Standard checkout'};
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
            <?php if($active&&$public&&$slug!==''): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(public_url('service',['slug'=>$slug])) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View public page</a><?php endif; ?>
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
