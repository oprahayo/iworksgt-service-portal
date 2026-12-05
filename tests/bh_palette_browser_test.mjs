import { chromium } from 'playwright';
import assert from 'node:assert/strict';
const browser=await chromium.launch();
try {
 const page=await browser.newPage({hasTouch:true,serviceWorkers:'block'});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://**',r=>r.abort());
 for(const width of [320,390,768,1440]){
  await page.setViewportSize({width,height:900});
  await page.goto('http://127.0.0.1:8098/tests/bh_template_browser_fixture.php');
  const field=page.locator('.bh-color-field'),selected=field.locator('[aria-pressed=true]'),input=page.locator('#bhColor'),hex=page.locator('#bhColorHex'),custom=page.locator('#bhCustomColor');
  assert.equal(await field.locator('.bh-palette-row').count(),7);
  assert.equal(await field.locator('[data-brand-color]').count(),49);
  assert.equal(await selected.count(),1);
  assert.equal(await input.inputValue(),'#EA580C');
  assert.equal(await custom.evaluate(el=>el.open),false);
  assert.equal(await field.locator('input[type=color]').count(),0);
  assert.equal(await field.evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
  const grid=field.locator('.bh-palette-grid');
  assert.equal(await grid.evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
  assert.ok((await grid.boundingBox()).width<=225);
  assert.equal(await page.locator('.iw-branding-layout').evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
  if(width>=768)assert.equal(await page.locator('.iw-branding-layout').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),2);
  await field.locator('[data-brand-color="#2563EB"]').tap();
  assert.equal(await input.inputValue(),'#2563EB');assert.equal(await selected.getAttribute('data-brand-color'),'#2563EB');
  assert.equal(await page.locator('#bhTemplatePicker').evaluate(el=>el.style.getPropertyValue('--bh-accent')),'#2563EB');
  await custom.locator('summary').tap();await hex.fill('#ab12cd');
  assert.equal(await input.inputValue(),'#AB12CD');assert.equal(await selected.count(),0);
  assert.equal(await field.locator('#bhColorName').textContent(),'Custom color · #AB12CD');
  assert.equal(await input.evaluate(el=>new FormData(el.form).get('color')),'#AB12CD');
  await hex.fill('#123');assert.equal(await hex.evaluate(el=>el.checkValidity()),false);assert.equal(await input.inputValue(),'#AB12CD');
  await field.locator('[data-brand-color="#DC2626"]').tap();assert.equal(await hex.inputValue(),'');assert.equal(await hex.evaluate(el=>el.checkValidity()),true);
  await page.locator('#bhTemplatePreviewOpen').tap();assert.equal(await page.locator('#bhTemplateSample').evaluate(el=>el.style.getPropertyValue('--bh-accent')),'#DC2626');
  await page.locator('#bhTemplateClose').tap();
  for(const key of ['professional-v2','merchandise-v2','minimal-v2','executive-v2','studio-v2','classic-v2']){
    await page.locator('input[name=template][value="'+key+'"]').check();
    await page.locator('#bhTemplatePreviewOpen').tap();
    assert.equal(await page.locator('#bhTemplateSample').getAttribute('data-template'),key);
    assert.equal(await page.locator('#bhTemplateSample').evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
    await page.locator('#bhTemplateClose').tap();
  }
  await page.locator('#bhTemplateReset').tap();assert.equal(await input.inputValue(),'#EA580C');
  await page.screenshot({path:'test-results/palette-'+width+'.png',fullPage:true});
  await page.goto('http://127.0.0.1:8098/tests/bh_template_browser_fixture.php?color=%23123456');
  assert.equal(await input.inputValue(),'#123456');assert.equal(await hex.inputValue(),'#123456');assert.equal(await selected.count(),0);
 }
 assert.deepEqual(errors,[]);console.log('PASS: 49 presets, touch selection, custom HEX, preview, reset, saved custom color and responsive palette');
}finally{await browser.close();}
