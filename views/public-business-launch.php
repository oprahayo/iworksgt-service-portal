<?php
require_once __DIR__.'/../app/business_launch.php';
$plans=iw_business_launch_plans();
$market=iworks_catalogue_market_currency()==='USD'?'USD':'NGN';
$selected=is_string($_GET['plan']??null)&&isset($plans[$_GET['plan']])?$_GET['plan']:'';
$user=function_exists('current_user')?current_user():null;
?>
<style>
.iw-launch{max-width:1120px;margin:auto;padding:40px 20px 60px;color:#24313e}.iw-launch h1{font-size:clamp(30px,5vw,54px);line-height:1.12;letter-spacing:-.04em;margin:12px 0}.iw-launch-intro{max-width:730px;color:#64707d;line-height:1.7}.iw-launch-label{color:#d95c14;font-size:12px;font-weight:750;letter-spacing:.08em}.iw-launch-prices{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:26px 0 16px}.iw-launch-plan{border:1px solid #e1e6eb;border-radius:12px;padding:20px;display:flex;flex-direction:column;min-width:0;background:#fff}.iw-launch-plan h2{font-size:19px;margin:0 0 7px}.iw-launch-plan p{font-size:13px;color:#657386;line-height:1.55}.iw-launch-fee{font-size:30px;font-weight:750;letter-spacing:-.03em}.iw-launch-alt{font-size:12px;color:#657386;margin:4px 0 12px}.iw-launch-plan ul{padding:0;list-style:none;margin:8px 0 18px;font-size:13px;line-height:1.5}.iw-launch-plan li{display:flex;gap:7px;margin:9px 0}.iw-launch-plan li i{color:#20764b}.iw-launch-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;padding:12px 16px;background:#f56613;color:white!important;font-weight:650;font-size:14px;text-decoration:none;cursor:pointer}.iw-launch-plan .iw-launch-btn{margin-top:auto}.iw-launch-note{font-size:13px;color:#657386;line-height:1.65}.iw-launch-form{max-width:700px;border:1px solid #e1e6eb;border-radius:12px;padding:24px;margin:32px auto 0;background:#fff;scroll-margin-top:100px}.iw-launch-form h2{font-size:23px;margin:0 0 6px}.iw-launch-form p{font-size:13px;color:#657386;line-height:1.6}.iw-launch-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.iw-launch-fields label{display:grid;gap:5px;font-weight:600;font-size:13px;min-width:0}.iw-launch-fields input,.iw-launch-fields select,.iw-launch-fields textarea{width:100%;min-width:0;box-sizing:border-box;padding:11px 12px;border:1px solid #d6dde4;border-radius:7px;font:inherit;background:#fff;color:#24313e}.iw-launch-wide{grid-column:1/-1}.iw-launch-steps{display:flex;gap:9px;flex-wrap:wrap;font-size:12px;color:#657386;margin-bottom:16px}.iw-launch-steps strong{color:#24313e}.iw-launch-total{background:#f7f8fa;border-radius:8px;padding:12px;margin:14px 0;font-size:14px}.iw-launch-form [hidden]{display:none!important}.iw-launch-alert{padding:14px;border:1px solid #b6d8c6;background:#f5fbf7;border-radius:8px;margin:15px 0}.iw-launch-error{border-color:#e4b7b7;background:#fff6f6}.iw-launch-actions{display:flex;gap:8px;margin-top:12px;align-items:center;justify-content:flex-end}.iw-launch-back{border:1px solid #d6dde4;background:white;border-radius:8px;padding:12px 16px;cursor:pointer}.iw-launch-form a{color:#c75213}.iw-launch-banner{display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff8f3;border:1px solid #f1d8c8;border-radius:10px;padding:18px;margin:16px 0}.iw-launch-banner a{color:#b94f10;font-weight:700}.iw-launch-banner p{margin:4px 0;color:#657386;font-size:13px}@media(max-width:760px){.iw-launch-prices{grid-template-columns:1fr}.iw-launch-plan{padding:18px}.iw-launch{padding:24px 16px 40px}.iw-launch-form{padding:16px}.iw-launch-fields{grid-template-columns:1fr}.iw-launch-actions .iw-launch-btn{flex:1}.iw-launch-banner{flex-wrap:wrap}}

.iw-launch,.iw-launch *{box-sizing:border-box}
.iw-launch{width:100%;min-width:0;overflow-wrap:anywhere}
.iw-launch-prices,.iw-launch-fields,.iw-launch-plan,.iw-launch-form,.iw-launch-faq{min-width:0;max-width:100%}
.iw-launch-plan li span{min-width:0}
.iw-launch-actions{flex-wrap:wrap}
.iw-launch-btn,.iw-launch-back{min-width:0;max-width:100%;white-space:normal;text-align:center}
.iw-launch-faq summary{white-space:normal;overflow-wrap:anywhere}
@media(max-width:480px){.iw-launch{padding-inline:10px}.iw-launch-plan,.iw-launch-form{padding:12px}.iw-launch-actions .iw-launch-btn{flex:1 1 140px}.iw-launch-fields select{max-width:100%}}
</style>
<main id="main-content" class="public-main iw-launch">
  <span class="iw-launch-label">iWORKS BUSINESS LAUNCH</span>
  <h1>Start your business in Nigeria.<br>From anywhere.</h1>
  <p class="iw-launch-intro">Registration, branding and digital setup in one coordinated package. For local entrepreneurs, diaspora Nigerians and international investors.</p>
  <?php if($m=flash('success')): ?><div class="iw-launch-alert" role="status"><?= e($m) ?></div><?php endif; ?>
  <?php if($m=flash('error')): ?><div class="iw-launch-alert iw-launch-error" role="alert"><?= e($m) ?></div><?php endif; ?>
  <section class="iw-launch-prices" aria-label="Business launch packages">
    <?php foreach($plans as $key=>$plan): $other=$market==='USD'?'NGN':'USD'; ?>
    <article class="iw-launch-plan"><h2><?= e($plan['name']) ?></h2><p><?= e($plan['summary']) ?></p><div class="iw-launch-fee"><?= e(iw_business_launch_amount($plan[$market],$market)) ?></div><div class="iw-launch-alt"><?= $market==='USD'?'International resident fee':'Nigeria resident fee' ?> · <?= $market==='USD'?'Nigeria':'International' ?>: <?= e(iw_business_launch_amount($plan[$other],$other)) ?></div><ul><?php foreach($plan['items'] as $item): ?><li><i class="bi bi-check2" aria-hidden="true"></i><span><?= e($item) ?></span></li><?php endforeach; ?></ul><a href="<?= e(public_url('service',['slug'=>'business-launch','plan'=>$key])) ?>#launch-request" class="iw-launch-btn" data-launch-choose="<?= e($key) ?>">Choose package <i class="bi bi-arrow-right"></i></a></article>
    <?php endforeach; ?>
  </section>
  <p class="iw-launch-note">Prices are professional-service fees for the listed standard scope. Official fees, capital, permits, office rental, additional requirements and applicable tax are separate and will be confirmed in your quotation before payment. Foreign or uncertain ownership receives a bespoke quotation after a free initial assessment; the displayed standard package fees do not determine the foreign incorporation price. Government approval and bank account opening are not guaranteed. Domain and hosting renewals after year one are separate.</p>
  <form class="iw-launch-form" id="launch-request" method="post" action="<?= e(public_url('service',['slug'=>'business-launch'])) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="business_launch_request">
    <h2>Start your business</h2><p>Two short steps. No account or payment required to request your quotation.</p>
    <div class="iw-launch-steps"><strong data-launch-step-label>1. Your business</strong><span>→</span><span>2. Your contact details</span></div>
    <div data-launch-step="1">
      <div class="iw-launch-fields">
        <label class="iw-launch-wide">Package<select name="launch_plan" required><option value="">Choose a package</option><?php foreach($plans as $key=>$plan): ?><option value="<?= e($key) ?>" <?= $selected===$key?'selected':'' ?>><?= e($plan['name']) ?></option><?php endforeach; ?></select></label>
        <label>Where do you live?<select name="launch_residence" required><option value="">Choose</option><option value="nigeria">Nigeria</option><option value="abroad">Outside Nigeria</option></select></label>
        <label>Who will own the business?<select name="launch_ownership" required><option value="">Choose</option><option value="nigerian">All owners are Nigerian</option><option value="foreign">At least one foreign owner</option><option value="unsure">Not sure yet</option></select></label>
        <label class="iw-launch-wide">What will your business do?<textarea name="launch_activity" rows="3" maxlength="1000" required placeholder="A short description of your proposed business"></textarea></label>
      </div>
      <div class="iw-launch-total" data-launch-total aria-live="polite">Choose a package and residence to see your fee.</div>
      <div class="iw-launch-actions"><button type="button" class="iw-launch-btn" data-launch-next hidden>Continue <i class="bi bi-arrow-right"></i></button></div>
    </div>
    <div data-launch-step="2">
      <div class="iw-launch-total" data-launch-confirm-total aria-live="polite"></div>
      <div class="iw-launch-fields">
        <label class="iw-launch-wide">Full name<input name="full_name" autocomplete="name" maxlength="150" value="<?= e((string)($user['full_name']??'')) ?>" required></label>
        <label>Email<input type="email" name="email" autocomplete="email" maxlength="190" value="<?= e((string)($user['email']??'')) ?>" required></label>
        <label>Phone / WhatsApp (optional)<input type="tel" name="phone" autocomplete="tel" maxlength="50"></label>
      </div>
      <p>We will confirm your structure, scope and total fees, then provide an invoice. Read our <a href="<?= e(public_url('privacy')) ?>">Privacy Policy</a> and <a href="<?= e(public_url('terms')) ?>">Terms</a>.</p>
      <div class="iw-launch-actions"><button class="iw-launch-back" type="button" data-launch-back hidden>Back</button><button type="submit" class="iw-launch-btn">Request my quotation <i class="bi bi-arrow-right"></i></button></div>
    </div>
  </form>
  <section class="iw-launch-faq" aria-labelledby="iwLaunchFaq" style="max-width:700px;margin:32px auto 0"><h2 id="iwLaunchFaq" style="font-size:23px">Frequently asked questions</h2>
  <details style="padding:14px 0;border-bottom:1px solid #e1e6eb"><summary>Can I register a business in Nigeria while living abroad?</summary><p class="iw-launch-note">Yes, we coordinate remote registration support for Nigerian founders abroad. Identity verification, business address and official requirements still apply.</p></details>
  <details style="padding:14px 0;border-bottom:1px solid #e1e6eb"><summary>Can a foreign national establish a company in Nigeria?</summary><p class="iw-launch-note">Foreign participation is assessed individually. Share capital, investment registration, business permits and sector requirements can differ. See the <a href="https://nipc.gov.ng/faq">Nigerian Investment Promotion Commission guidance</a>.</p></details>
  <details style="padding:14px 0;border-bottom:1px solid #e1e6eb"><summary>What is included in the business launch price?</summary><p class="iw-launch-note">The prices cover the professional service scope listed in each package. Government fees, applicable tax, additional permits and rental are itemised before payment. You receive a confirmed quotation first.</p></details>
  </section>
</main>
<script>
(function(){
const form=document.getElementById('launch-request');
const one=form.querySelector('[data-launch-step="1"]'),two=form.querySelector('[data-launch-step="2"]'),next=form.querySelector('[data-launch-next]'),back=form.querySelector('[data-launch-back]'),plan=form.elements.launch_plan,residence=form.elements.launch_residence,ownership=form.elements.launch_ownership,total=form.querySelector('[data-launch-total]'),confirmation=form.querySelector('[data-launch-confirm-total]'),submit=form.querySelector('[type=submit]');
const plans=<?= json_encode($plans,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
function price(){
 const p=plans[plan.value],currency=residence.value==='nigeria'?'NGN':'USD',specialist=['foreign','unsure'].includes(ownership.value);
 let message='Choose a package and residence to see your fee.';
 if(p&&residence.value)message=specialist?'Custom quotation · '+p.name+' selected as scope reference. Free initial ownership assessment.':p.name+' · Professional fee: '+(currency==='USD'?'$':'₦')+p[currency].toLocaleString('en-US')+' · Official fees and tax confirmed separately.';
 total.textContent=message;confirmation.textContent=message;
}
function stage(n){one.hidden=n===2;two.hidden=n===1;next.hidden=false;back.hidden=false;form.querySelector('[data-launch-step-label]').textContent=n===1?'1. Your business':'2. Contact details';if(n===2)form.elements.full_name.focus();}
document.querySelectorAll('[data-launch-choose]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();plan.value=a.dataset.launchChoose;stage(1);price();form.scrollIntoView({block:'start'});plan.focus({preventScroll:true});}));
[plan,residence,ownership].forEach(x=>{x.addEventListener('change',price);x.addEventListener('input',price);});
window.addEventListener('pageshow',()=>{submit.disabled=false;price();});
next.addEventListener('click',()=>{for(const x of one.querySelectorAll('input,select,textarea'))if(!x.reportValidity())return;stage(2);});
back.addEventListener('click',()=>stage(1));
form.addEventListener('invalid',e=>{if(one.contains(e.target))stage(1);},true);
form.addEventListener('keydown',e=>{if(e.key==='Enter'&&one.contains(e.target)&&e.target.tagName==='INPUT'){e.preventDefault();next.click();}});
form.addEventListener('submit',e=>{price();if(!one.hidden){e.preventDefault();next.click();}else submit.disabled=true;});
stage(1);price();
})();
</script>
