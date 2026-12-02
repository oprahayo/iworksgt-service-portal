<?php
require_once __DIR__.'/../app/business_launch.php';
$plans=iw_business_launch_plans();
$market=iw_business_launch_market();
$browserPlans=array_map(static fn(array $p):array=>['name'=>$p['name'],'fee'=>iw_business_launch_amount($p[$market],$market),'items'=>$p['items']],$plans);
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

.iw-launch{--launch-ink:#17232f;--launch-muted:#586575;--launch-orange:#c64e0a;--launch-soft:#fff2e7}
.iw-launch-hero{display:grid;grid-template-columns:1.2fr .8fr;gap:26px;align-items:center;padding:clamp(20px,4vw,40px);background:#fff5ed;border:1px solid #f0dfd1;border-radius:20px;overflow:hidden}
.iw-launch-hero h1{color:var(--launch-ink);font-size:clamp(32px,4.6vw,52px)}.iw-launch-hero h1 span{color:var(--launch-orange)}
.iw-launch-intro{margin:10px 0 18px;font-size:15px;line-height:1.55}.iw-launch-hero-art{min-width:0;display:grid;gap:9px}
.iw-launch-art-row{background:#fff;border:1px solid #ecdccd;border-radius:10px;display:grid;grid-template-columns:40px 1fr 22px;gap:12px;align-items:center;padding:12px;box-shadow:0 6px 20px #b74c0810}
.iw-launch-art-row>i:first-child,.iw-launch-plan-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:10px;background:#ffe8d6;color:#a93e05;font-size:21px}
.iw-launch-art-row small{display:block;color:var(--launch-muted);font-size:11px}.iw-launch-art-row>i:last-child{color:#24764b}
.iw-launch-market{display:flex;align-items:center;gap:7px;flex-wrap:wrap;font-size:12px;color:var(--launch-muted);margin:18px 0 0}.iw-launch-market strong{color:var(--launch-ink)}
.iw-launch-section-heading{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin:27px 0 12px}.iw-launch-section-heading h2{font-size:25px;letter-spacing:-.03em;margin:0}
.iw-launch-prices{margin:0 0 18px;gap:14px}.iw-launch-plan{position:relative;padding:18px;border-radius:14px;border:1px solid #dfe4ea;box-shadow:0 4px 12px #17232f08}
.iw-launch-plan[data-tier=professional]{border:2px solid #c64e0a;background:#fffcf9;padding:17px}
.iw-launch-plan-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px}.iw-launch-plan[data-tier=global] .iw-launch-plan-icon{background:#e8effa;color:#294a83}.iw-launch-plan[data-tier=starter] .iw-launch-plan-icon{background:#e4f2e9;color:#216b46}
.iw-launch-plan-tag{font-size:11px;color:#913b0d;font-weight:650;line-height:1.2}.iw-launch-fee{font-size:clamp(27px,3vw,34px);line-height:1.2;margin:6px 0 2px;color:var(--launch-ink)}.iw-launch-alt{margin:3px 0 10px}
.iw-launch-plan p{margin:0 0 6px;min-height:44px}.iw-launch-plan ul{border-top:1px solid #e8e9eb;padding:9px 0 0;margin:6px 0 14px}.iw-launch-plan li{margin:7px 0}
.iw-launch-btn{background:#c64e0a;min-height:44px}.iw-launch-btn:hover,.iw-launch-btn:focus-visible{background:#a83c07;color:white}.iw-launch a:focus-visible,.iw-launch summary:focus-visible,.iw-launch button:focus-visible{outline:2px solid #a83c07;outline-offset:3px}
.iw-launch-compare{border:1px solid #dfe4ea;border-radius:13px;background:#fff;margin:18px 0}.iw-launch-compare h2{font-size:21px;margin:0;padding:16px 18px 10px}.iw-launch-compare p{padding:0 18px;margin:0 0 10px}
.iw-launch-table-scroll{overflow-x:auto;max-width:100%;-webkit-overflow-scrolling:touch}.iw-launch-table{width:100%;min-width:600px;border-collapse:collapse;font-size:13px;color:var(--launch-ink)}.iw-launch-table th,.iw-launch-table td{padding:11px 12px;border-top:1px solid #e8eaed;vertical-align:middle;text-align:center}.iw-launch-table th:first-child,.iw-launch-table td:first-child{text-align:left;width:38%;padding-left:18px}.iw-launch-table thead th{background:#f6f7f9;font-weight:700}.iw-launch-table td:nth-child(3),.iw-launch-table th:nth-child(3){background:#fff6ee}.iw-launch-table .included{color:#237049;font-size:19px}.iw-launch-table .excluded{color:#697480;font-size:15px}
.iw-launch-process{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:20px 0}.iw-launch-process>div{display:flex;align-items:flex-start;gap:9px;border:1px solid #e3e7eb;border-radius:10px;padding:12px}.iw-launch-process b{display:grid;place-items:center;flex:none;width:29px;height:29px;border-radius:50%;background:#fff0e2;color:#a83c07}.iw-launch-process span{font-size:13px;line-height:1.4}.iw-launch-process small{display:block;color:var(--launch-muted);margin-top:3px}
.iw-launch-form{max-width:100%;margin:24px auto 0;border-radius:15px;background:#fff;padding:22px;box-shadow:0 6px 24px #17232f09}.iw-launch-request-layout{display:grid;grid-template-columns:minmax(0,1fr) minmax(230px,300px);gap:14px;align-items:start}.iw-launch-request-layout .iw-launch-form{margin:0}.iw-launch-request-side{border-radius:14px;border:1px solid #f0d7c6;background:#fff7ef;padding:18px}.iw-launch-request-side h3{margin:0 0 10px;font-size:19px}.iw-launch-request-side p{font-size:13px;color:var(--launch-muted)}.iw-launch-request-side ul{list-style:none;padding:0;margin:12px 0 0;font-size:13px}.iw-launch-request-side li{display:flex;gap:8px;margin:10px 0}.iw-launch-request-side i{color:#a83c07}.iw-launch-total{background:#fff2e7;border:1px solid #f0d7c6}.iw-launch-steps{padding-bottom:10px;border-bottom:1px solid #e4e6ea}
@media(max-width:850px){.iw-launch-hero{grid-template-columns:1fr .65fr;gap:15px;padding:20px}.iw-launch-prices{gap:9px}.iw-launch-plan{padding:12px}.iw-launch-plan[data-tier=professional]{padding:11px}.iw-launch-plan h2{font-size:17px}.iw-launch-request-layout{grid-template-columns:1fr}.iw-launch-request-side{display:none}}
@media(max-width:700px){.iw-launch-hero{grid-template-columns:1fr;padding:20px 16px}.iw-launch-hero-art{grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.iw-launch-art-row{grid-template-columns:1fr;gap:5px;padding:9px;text-align:center;justify-items:center}.iw-launch-art-row>i:first-child{width:30px;height:30px;font-size:17px}.iw-launch-art-row>i:last-child,.iw-launch-art-row small{display:none}.iw-launch-art-row strong{font-size:11px}.iw-launch-prices{grid-template-columns:1fr;gap:10px}.iw-launch-plan{padding:15px}.iw-launch-plan[data-tier=professional]{padding:14px}.iw-launch-plan p{min-height:0}.iw-launch-plan ul{display:grid;gap:3px;grid-template-columns:1fr 1fr}.iw-launch-plan li{margin:3px 0;font-size:12px}.iw-launch-plan-top{margin-bottom:6px}.iw-launch-section-heading{align-items:flex-start;flex-direction:column;gap:3px}.iw-launch-process{grid-template-columns:1fr}.iw-launch-form{padding:15px}.iw-launch-table{min-width:550px}.iw-launch-table th:first-child{position:sticky;left:0;background:#fff;box-shadow:2px 0 3px #0001;z-index:1}.iw-launch-table thead th:first-child{background:#f6f7f9}.iw-launch-hero .iw-launch-btn{width:100%}}
@media(prefers-reduced-motion:reduce){.iw-launch *{scroll-behavior:auto!important}}

.iw-launch-plan-details{margin:0 0 12px;font-size:12px;color:#a83c07}.iw-launch-plan-details summary{cursor:pointer;min-height:32px;display:list-item;padding:5px 0}.iw-launch-plan-details ul{color:var(--launch-ink);margin-bottom:4px;padding-top:4px}.iw-launch-plan.iw-selected-plan{outline:2px solid #c64e0a;outline-offset:2px}.iw-launch-request-side{position:sticky;top:90px}.iw-launch-request-side h3{margin-top:8px}.iw-launch-request-side ul{line-height:1.45}.iw-launch-request-side .iw-launch-fee:empty{display:none}.iw-launch-table th:first-child{width:37%}.iw-launch-table th,.iw-launch-table td{padding:9px 10px}.iw-launch-plan .iw-launch-btn{min-height:44px}
@media(max-width:700px){.iw-launch{padding-top:14px}.iw-launch-hero{padding:14px}.iw-launch-hero h1{font-size:30px;margin:6px 0}.iw-launch-hero-art{display:none}.iw-launch-intro{font-size:13px;margin:6px 0 12px}.iw-launch-plan{display:grid;grid-template-columns:1fr auto;column-gap:8px;align-items:start}.iw-launch-plan-top,.iw-launch-plan p,.iw-launch-plan ul,.iw-launch-plan-details,.iw-launch-plan .iw-launch-btn{grid-column:1/-1}.iw-launch-plan h2{grid-column:1;font-size:16px;align-self:center}.iw-launch-plan .iw-launch-fee{grid-column:2;grid-row:2;font-size:24px;margin:0}.iw-launch-plan .iw-launch-alt{grid-column:2;font-size:10px;text-align:right}.iw-launch-plan p{margin:0}.iw-launch-plan ul{grid-template-columns:1fr;gap:1px;margin:4px 0 2px;padding:4px 0}.iw-launch-plan-details{margin-bottom:4px}.iw-launch-table{min-width:0;table-layout:fixed;font-size:11px}.iw-launch-table th,.iw-launch-table td{padding:8px 3px;overflow-wrap:anywhere}.iw-launch-table th:first-child,.iw-launch-table td:first-child{position:static;width:37%;padding-left:7px;box-shadow:none}.iw-launch-table-scroll{overflow:visible}.iw-launch-compare h2{padding:12px}.iw-launch-compare p{padding:0 12px}}
</style>
<main id="main-content" class="public-main iw-launch">
  <section class="iw-launch-hero" aria-labelledby="iwLaunchTitle">
    <div><span class="iw-launch-label">iWORKS BUSINESS LAUNCH</span>
      <h1 id="iwLaunchTitle">Your business starts here.<br><span>Build it from anywhere.</span></h1>
      <p class="iw-launch-intro">Launch a business in Nigeria with registration, branding and digital setup in one coordinated package.</p>
      <a class="iw-launch-btn" href="#launch-packages">Compare packages <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
    </div>
    <div class="iw-launch-hero-art" aria-label="Three steps to launch">
      <?php foreach([['bi-buildings','Register','Business setup'],['bi-palette','Build your brand','Professional identity'],['bi-globe2','Go digital','Website and support']] as [$icon,$label,$detail]): ?>
        <div class="iw-launch-art-row"><i class="bi <?= e($icon) ?>" aria-hidden="true"></i><div><strong><?= e($label) ?></strong><small><?= e($detail) ?></small></div><i class="bi bi-check-circle-fill" aria-hidden="true"></i></div>
      <?php endforeach; ?>
    </div>
  </section>
  <div class="iw-launch-market"><i class="bi bi-globe2" aria-hidden="true"></i><strong><?= $market==='NGN'?'Nigeria pricing · NGN':'International pricing · USD' ?></strong><span>Automatically determined by your network location.</span></div>
  <?php if($m=flash('success')): ?><div class="iw-launch-alert" role="status"><?= e($m) ?></div><?php endif; ?>
  <?php if($m=flash('error')): ?><div class="iw-launch-alert iw-launch-error" role="alert"><?= e($m) ?></div><?php endif; ?>
  <div class="iw-launch-section-heading" id="launch-packages"><h2>Choose your launch package</h2><small>One-time professional service fees</small></div>
  <section class="iw-launch-prices" aria-label="Business launch packages">
    <?php foreach($plans as $key=>$plan): $icons=['starter'=>'bi-lightning-charge','professional'=>'bi-briefcase','global'=>'bi-globe2']; ?>
    <article class="iw-launch-plan" data-tier="<?= e($key) ?>">
      <div class="iw-launch-plan-top"><span class="iw-launch-plan-icon"><i class="bi <?= e($icons[$key]??'bi-check-circle') ?>" aria-hidden="true"></i></span><?php if($key==='professional'): ?><span class="iw-launch-plan-tag">For growing businesses</span><?php elseif($key==='global'): ?><span class="iw-launch-plan-tag">Remote support</span><?php endif; ?></div>
      <h2><?= e($plan['name']) ?></h2><p><?= e($plan['summary']) ?></p>
      <div class="iw-launch-fee"><?= e(iw_business_launch_amount($plan[$market],$market)) ?></div><div class="iw-launch-alt">Professional service fee · <?= e($market) ?></div>
      <ul><?php foreach(array_slice($plan['items'],0,3) as $item): ?><li><i class="bi bi-check2" aria-hidden="true"></i><span><?= e($item) ?></span></li><?php endforeach; ?></ul><details class="iw-launch-plan-details"><summary>Full package details</summary><ul><?php foreach(array_slice($plan['items'],3) as $item): ?><li><i class="bi bi-check2" aria-hidden="true"></i><span><?= e($item) ?></span></li><?php endforeach; ?></ul></details>
      <a href="<?= e(public_url('service',['slug'=>'business-launch','plan'=>$key])) ?>#launch-request" class="iw-launch-btn" data-launch-choose="<?= e($key) ?>">Choose package <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </article>
    <?php endforeach; ?>
  </section>
  <section class="iw-launch-compare" aria-labelledby="iwCompareTitle"><h2 id="iwCompareTitle">Compare what is included</h2><p class="iw-launch-note">See exactly what each package includes.</p>
    <div class="iw-launch-table-scroll" tabindex="0" role="region" aria-label="Plan comparison table"><table class="iw-launch-table"><thead><tr><th scope="col">What's included</th><th scope="col">Starter</th><th scope="col">Professional</th><th scope="col">Global</th></tr></thead><tbody>
      <?php foreach([
        ['Business Name registration support',true,false,false],
        ['Limited company registration support',false,true,true],
        ['Tax assistance and compliance guidance',true,true,true],
        ['Logo and letterhead',false,true,true],
        ['Business website (up to 5 pages)',false,true,true],
        ['Domain, hosting and one mailbox (1 year)',false,true,true],
        ['Dedicated remote coordinator',false,false,true],
        ['Registered-office guidance',false,false,true],
        ['Ownership and investment assessment',false,false,true],
        ['Corporate profile document',false,false,true],
        ['90 days post-launch support',false,false,true]
      ] as [$label,$starter,$professional,$global]): ?><tr><th scope="row"><?= e($label) ?></th><?php foreach([$starter,$professional,$global] as $included): ?><td><span class="<?= $included?'included':'excluded' ?>" aria-label="<?= $included?'Included':'Not included' ?>"><?= $included?'✓':'—' ?></span></td><?php endforeach; ?></tr><?php endforeach; ?>
      <tr><th scope="row">Professional fee</th><?php foreach($plans as $plan): ?><td><strong><?= e(iw_business_launch_amount($plan[$market],$market)) ?></strong></td><?php endforeach; ?></tr>
    </tbody></table></div>
  </section>
  <p class="iw-launch-note">Prices are professional-service fees for the listed standard scope. Official fees, capital, permits, office rental, additional requirements and applicable tax are separate and will be confirmed in your quotation before payment. Foreign or uncertain ownership receives a bespoke quotation after a free initial assessment; the displayed standard package fees do not determine the foreign incorporation price. Government approval and bank account opening are not guaranteed. Domain and hosting renewals after year one are separate.</p>
  <div class="iw-launch-process" aria-label="How it works"><div><b>1</b><span><strong>Choose your plan</strong><small>Tell us what you want to launch.</small></span></div><div><b>2</b><span><strong>Get your quotation</strong><small>We confirm your scope and total fees.</small></span></div><div><b>3</b><span><strong>Launch with support</strong><small>Track your work through the portal.</small></span></div></div>
  <div class="iw-launch-request-layout">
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
      <div class="iw-launch-total" data-launch-total aria-live="polite">Choose a package to see your professional fee.</div>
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
  <aside class="iw-launch-request-side" aria-label="Selected package summary"><span class="iw-launch-label">YOUR PACKAGE</span><h3 data-selected-name>Choose a package</h3><div class="iw-launch-fee" data-selected-fee></div><p data-selected-note>See your selected scope and fee here.</p><ul data-selected-items></ul><p class="iw-launch-note">No payment is taken until your quotation is confirmed.</p></aside>
  </div>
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
const plans=<?= json_encode($browserPlans,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?>;
function price(){
 const p=plans[plan.value],specialist=['foreign','unsure'].includes(ownership.value);
 let message='Choose a package to see your professional fee.';
 if(p)message=specialist?'Custom quotation · '+p.name+' selected as scope reference. Free initial ownership assessment.':p.name+' · Professional fee: '+p.fee+' · Official fees and tax confirmed separately.';
 total.textContent=message;confirmation.textContent=message;
 const side=document.querySelector('.iw-launch-request-side');
 side.querySelector('[data-selected-name]').textContent=p?p.name:'Choose a package';
 side.querySelector('[data-selected-fee]').textContent=p?(specialist?'Custom quote':p.fee):'';
 side.querySelector('[data-selected-note]').textContent=p?'Included in standard scope:':'See your selected scope and fee here.';
 const list=side.querySelector('[data-selected-items]');list.replaceChildren();if(p)for(const item of p.items){const li=document.createElement('li'),icon=document.createElement('i');icon.className='bi bi-check-circle-fill';icon.setAttribute('aria-hidden','true');li.append(icon,document.createTextNode(item));list.append(li);}
 document.querySelectorAll('.iw-launch-plan').forEach(card=>{card.classList.toggle('iw-selected-plan',card.dataset.tier===plan.value);const a=card.querySelector('[data-launch-choose]');a.textContent=card.dataset.tier===plan.value?'Selected package':'Choose package';});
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
