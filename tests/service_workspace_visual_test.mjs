import {chromium} from 'playwright';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';

const browser=await chromium.launch({headless:true});
try {
  const page=await browser.newPage();
  const errors=[];page.on('pageerror',error=>errors.push(error.message));
  for(const width of [320,390,1280]) {
    for(const view of ['dashboard','job','job-delivered','media','insights','insight-editor','author-editor','tracking','business-launch','services','service-edit','registration-edit','trademark-edit','trademark']) {
      await page.setViewportSize({width,height:900});
      await page.goto('file://'+resolve('test-results/services/'+view+'.html'));
      const overflow=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,offenders:[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>innerWidth+1&&e.getBoundingClientRect().width>0).slice(0,12).map(e=>({tag:e.tagName,cls:String(e.className),right:e.getBoundingClientRect().right}))}));
      assert.equal(overflow.scroll>overflow.width+1,false,view+' must fit at '+width+' '+JSON.stringify(overflow));
      if(view==='business-launch'){
        await page.locator('[data-launch-choose=starter]').click();
        await page.locator('[name=launch_residence]').selectOption('abroad');
        await page.locator('[name=launch_ownership]').selectOption('nigerian');
        assert.match(await page.locator('[data-launch-total]').innerText(),/99/);
        await page.locator('[name=launch_residence]').selectOption('nigeria');
        assert.match(await page.locator('[data-launch-total]').innerText(),/49,000/);
        await page.locator('[name=launch_plan]').selectOption('professional');assert.match(await page.locator('[data-launch-total]').innerText(),/349,000/);
        await page.locator('[name=launch_ownership]').selectOption('foreign');
        assert.equal(await page.locator('[name=launch_plan]').inputValue(),'professional');
        assert.match(await page.locator('[data-launch-total]').innerText(),/Custom quotation/);
        await page.locator('[name=launch_activity]').fill('Consulting');await page.locator('[data-launch-next]').click();
        assert.equal(await page.locator('[data-launch-step="2"]').isVisible(),true);assert.match(await page.locator('[data-launch-confirm-total]').innerText(),/Custom quotation/);await page.locator('[data-launch-back]').click();
        assert.equal(await page.locator('[data-launch-step="1"]').isVisible(),true);
        await page.locator('[name=launch_ownership]').selectOption('nigerian');
        await page.locator('[name=launch_plan]').selectOption('global');
        await page.locator('[name=launch_residence]').selectOption('abroad');
        assert.match(await page.locator('[data-launch-total]').innerText(),/899/);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
      }
      if(view==='tracking'){
        assert.equal(await page.locator('[data-iw-legacy-contact]').isVisible(),false);
        await page.locator('#iwTrackCode').fill('JOB-OLD-123');assert.equal(await page.locator('[data-iw-legacy-contact]').isVisible(),true);assert.equal(await page.locator('#iwTrackIdentifier').evaluate(e=>e.required),true);
        await page.locator('#iwTrackCode').fill('JOB-0123456789ABCDEF01234567');assert.equal(await page.locator('[data-iw-legacy-contact]').isVisible(),false);
      }
      if(view==='insights'){
        await page.locator('[data-post-filter=published]').click();assert.equal(await page.locator('[data-post-row]:visible').count(),1);
        await page.locator('#iwInsightSearch').fill('missing');assert.equal(await page.locator('#iwInsightEmpty').isVisible(),true);
      }
      if(view==='insight-editor'||view==='author-editor'){
        await page.locator('#iwInsightTitle').fill('Article title');await page.locator('#iwInsightVisual').fill('Article body');
        assert.equal(await page.locator('#iwBlogEditor').inputValue(),'Article body');
        await page.locator('[data-iw-blog-preview-toggle]').click();assert.equal(await page.locator('#iwInsightPreview').isVisible(),true);await page.keyboard.press('Escape');
        await page.locator('[data-media-open]').click();await page.locator('[data-iw-picker-search]').fill('banner');await page.locator('[data-library-item]:visible').click();await page.locator('[data-media-modal-apply]').click();assert.equal(await page.locator('[name=featured_image_id]').inputValue(),'12');
      }
      if(view==='media'){
        assert.equal(await page.locator('.iw-media-tile').count(),2);
        await page.locator('#iwMediaSearch').fill('logo');assert.equal(await page.locator('.iw-media-tile').count(),1);
        await page.locator('.iw-media-tile').click();assert.equal(await page.locator('#iwMediaDetails').isVisible(),true);
        assert.equal(await page.locator('#iwMediaName').innerText(),'Sample logo');assert.equal(await page.locator('#iwMediaLabel').inputValue(),'Sample logo');
        await page.keyboard.press('Escape');assert.equal(await page.locator('#iwMediaDetails').isVisible(),false);
        await page.locator('#iwMediaSearch').fill('');await page.locator('#iwMediaBulk').click();
        await page.locator('.iw-media-tile').first().click();assert.equal(await page.locator('[data-selected-count]').innerText(),'1 selected');
        await page.locator('#iwMediaCancel').click();await page.locator('#iwMediaAdd').click();assert.equal(await page.locator('#iwMediaUpload').isVisible(),true);
      }
      if(view==='services'){
        assert.equal(await page.locator('[data-iw-service]:visible').count(),2);
        await page.locator('#iwServiceSearch').fill('scuml');
        assert.equal(await page.locator('[data-iw-service]:visible').count(),1);
        await page.locator('#iwServiceFilter').selectOption('inactive');
        assert.equal(await page.locator('[data-iw-service]:visible').count(),0);
        assert.equal(await page.locator('#iwServiceEmpty').isVisible(),true);
        await page.locator('#iwServiceSearch').fill('');
        assert.equal(await page.locator('[data-iw-service]:visible').count(),1);
        await page.locator('#iwServiceFilter').selectOption('');
        await page.locator('.iw-svc-more summary').first().click();
        assert.equal(await page.locator('.iw-svc-more[open]').count(),1);
        await page.keyboard.press('Escape');
        assert.equal(await page.locator('.iw-svc-more[open]').count(),0);
      }
      if(view==='service-edit'){
        const content=page.locator('details').filter({has:page.locator('summary',{hasText:'Website content'})});
        assert.equal(await content.locator('textarea[name=description]').isVisible(),false);
        await content.locator('summary').click();
        assert.equal(await content.locator('textarea[name=description]').isVisible(),true);
        assert.equal(await page.locator('input[name=usd_price]').inputValue(),'99');
        await page.locator('[data-media-open]').click();
        await page.locator('[data-iw-picker-search]').fill('banner');
        await page.locator('[data-library-item]:visible').click();
        await page.locator('[data-media-modal-apply]').click();
        assert.equal(await page.locator('[name=featured_image_id]').inputValue(),'12');
      }
      if(view==='registration-edit'||view==='trademark-edit'){
        await page.locator('.iw-svc-header-actions a').click();
        assert.equal(await page.locator('.iw-svc-special').isVisible(),true);
        assert.notEqual(await page.locator('.iw-svc-special').getAttribute('open'),null);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
      }
      if(view==='job') {
        const docs=page.locator('.iw-job-documents');
        assert.equal(await docs.locator('.iw-job-document').count(),1);
        assert.equal(await docs.evaluate(el=>el.scrollWidth>el.clientWidth+1),false,'Long file name must wrap');
        assert.equal(await docs.locator('[data-file-preview]').isVisible(),true);
        const assignment=page.locator('details').filter({has:page.locator('summary',{hasText:'Assign staff'})});
        assert.equal(await assignment.locator('form select[name="agent_id"]').count(),1,'Assignment form remains inside its disclosure');
        await page.locator('summary').filter({hasText:'Update customer'}).click();
        await page.locator('select[name="event_code"]').selectOption('working');
        assert.equal(await page.locator('input[name="form_action"][value="service_progress"]').evaluate(el=>el.form.elements.event_code.value),'working');
      }
      if(view==='trademark') {
        const input=page.locator('#tmCurrency');
        assert.equal(await input.inputValue(),'NGN');
        assert.notEqual(await input.getAttribute('readonly'),null);
        await page.locator('input[name="classes[]"][value="42"]').check();
        assert.equal(await page.locator('#tmPayTotal').innerText(),'NGN 180,000.00','Browser total must use the fixed domestic tariff');
      }
      await page.screenshot({path:'test-results/services/'+view+'-'+width+'.png',fullPage:true});
    }
  }
  assert.deepEqual(errors,[],'Rendered pages must not throw JavaScript errors');
  console.log('PASS 42 desktop/mobile views, catalogue search and editor sections, assignment and fixed-price class totals.');
} finally {await browser.close();}
