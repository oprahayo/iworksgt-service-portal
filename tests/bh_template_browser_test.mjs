import { chromium } from 'playwright';
import assert from 'node:assert/strict';
const browser=await chromium.launch();
try{
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const width of [320,390,768,1440]){
  await page.setViewportSize({width,height:900});
  await page.goto('http://127.0.0.1:8098/tests/bh_template_browser_fixture.php');
  assert.equal(await page.locator('#bhTemplatePicker input[type=radio]').count(),8);
  for(const key of ['professional','merchandise','minimal','executive','studio','classic','letterhead','compact']){
   await page.locator('#bhTemplatePicker input[value='+key+']').check();
   await page.locator('#bhTemplatePreviewOpen').click();
   assert.equal(await page.locator('#bhTemplateDialog').evaluate(el=>el.open),true);
   assert.equal(await page.locator('#bhTemplateSample').getAttribute('data-template'),key);
   assert.equal(await page.locator('#bhTemplateSample').evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
   await page.locator('#bhTemplateClose').click();
  }
  await page.locator('[data-brand-color="#2563EB"]').click();
  assert.equal(await page.locator('#bhColor').inputValue(),'#2563EB');
  await page.locator('#bhTemplatePreviewOpen').click();
  assert.equal(await page.locator('#bhTemplateSample').evaluate(el=>el.style.getPropertyValue('--bh-accent')),'#2563EB');
  await page.keyboard.press('Escape');
  assert.equal(await page.locator('#bhTemplateDialog').evaluate(el=>el.open),false);
  assert.equal(await page.locator('#bhTemplatePicker input:checked').inputValue(),'compact');
  await page.screenshot({path:'test-results/templates-'+width+'.png',fullPage:true});
 }
 for(const width of [320,390,1440]){
  await page.setViewportSize({width,height:900});
  await page.goto('http://127.0.0.1:8098/tests/bh_template_browser_fixture.php?setup=1&company=17');
  assert.equal(await page.locator('#bhCompany').inputValue(),'17');
  assert.equal(await page.locator('#bhTradeField').isVisible(),false);
  assert.equal(await page.locator('#bhTrade').isDisabled(),true);
  await page.locator('#bhCompany').selectOption('0');
  assert.equal(await page.locator('#bhTradeField').isVisible(),true);
  assert.equal(await page.locator('#bhTrade').evaluate(el=>el.required),true);
  await page.locator('#bhTrade').fill('Test trading name');
  assert.equal(await page.locator('#bhTrade').inputValue(),'Test trading name');
  await page.locator('#bhCompany').selectOption('17');
  assert.equal(await page.locator('#bhTrade').isDisabled(),true);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
  await page.screenshot({path:'test-results/setup-'+width+'.png',fullPage:true});
 }
 for(const width of [320,390,1440]){
  await page.setViewportSize({width,height:900});
  await page.goto('http://127.0.0.1:8098/tests/bh_template_browser_fixture.php?editor=1');
  await page.locator('#bhIssue').fill('2026-12-02');
  for(const [term,due] of [['0','2026-12-02'],['1','2026-12-03'],['7','2026-12-09'],['90','2027-03-02']]){
   await page.locator('#bhTermLabel').click();
   await page.locator('[data-term="'+term+'"]').click();
   assert.equal(await page.locator('#bhDue').inputValue(),due);
  }
  await page.locator('#bhDue').fill('2027-01-15');
  assert.equal(await page.locator('#bhTerm').inputValue(),'custom');
  await page.locator('#bhSaveMenu summary').click();
  assert.equal(await page.locator('#bhSaveMenu button[name=save_next]').count(),3);
  assert.equal(await page.locator('#bhSaveMenu button[value=review]').isVisible(),true);
  await page.keyboard.press('Escape');
  await page.locator('#bhPreviewBtn').click();
  assert.equal(await page.locator('#bhPreviewPanel').isVisible(),true);
  assert.equal(await page.locator('#bhPaper').evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
  await page.screenshot({path:'test-results/editor-'+width+'.png',fullPage:true});
 }
 assert.deepEqual(errors,[]);
 console.log('PASS: eight previews, mobile layout, brand color, keyboard dismissal');
}finally{await browser.close();}
