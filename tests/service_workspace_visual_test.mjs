import {chromium} from 'playwright';
import {resolve} from 'node:path';
import assert from 'node:assert/strict';

const browser=await chromium.launch({headless:true});
try {
  const page=await browser.newPage();
  const errors=[];page.on('pageerror',error=>errors.push(error.message));
  for(const width of [390,1280]) {
    for(const view of ['dashboard','job','services','service-edit','registration-edit','trademark']) {
      await page.setViewportSize({width,height:900});
      await page.goto('file://'+resolve('test-results/services/'+view+'.html'));
      assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false,view+' must fit at '+width);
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
  console.log('PASS 12 desktop/mobile views, assignment and update forms, and fixed-price class totals.');
} finally {await browser.close();}
