import {chromium} from 'playwright';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';

const browser=await chromium.launch({headless:true});
try {
  const page=await browser.newPage();
  const errors=[];page.on('pageerror',error=>errors.push(error.message));
  for(const width of [320,390,1280]) {
    for(const view of ['dashboard','job','services','service-edit','registration-edit','trademark-edit','trademark']) {
      await page.setViewportSize({width,height:900});
      await page.goto('file://'+resolve('test-results/services/'+view+'.html'));
      assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false,view+' must fit at '+width);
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
      }
      if(view==='registration-edit'||view==='trademark-edit'){
        await page.locator('.iw-svc-header-actions a').click();
        assert.equal(await page.locator('.iw-svc-special').isVisible(),true);
        assert.notEqual(await page.locator('.iw-svc-special').getAttribute('open'),null);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
      }
      if(view==='job') {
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
  console.log('PASS 21 desktop/mobile views, catalogue search and editor sections, assignment and fixed-price class totals.');
} finally {await browser.close();}
