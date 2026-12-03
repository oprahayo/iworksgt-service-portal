import {chromium} from 'playwright';
import assert from 'node:assert/strict';
import path from 'node:path';
const browser=await chromium.launch();
try{
 const page=await browser.newPage({serviceWorkers:'block'});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://**',r=>r.abort());
 await page.route('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',r=>r.fulfill({path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css'),contentType:'text/css'}));
 const url='http://127.0.0.1:8098/tests/bh_template_browser_fixture.php?shell=1&register=';
 for(const width of [320,390,768,1024,1440]){
  await page.setViewportSize({width,height:820});
  await page.goto(url+'invoice');
  const root=page.locator('[data-bh-register]'),visible=root.locator('[data-register-row]:visible');
  assert.equal(await visible.count(),4);
  assert.match(await root.locator('.bh-register-summary').textContent(),/₦50,000.00/);
  assert.match(await root.locator('.bh-register-summary').textContent(),/₦20,000.00/);
  assert.match(await root.locator('.bh-register-summary').textContent(),/₦70,000.00/);
  await root.locator('button[data-group=open]').click();assert.equal(await visible.count(),2);
  await root.locator('[data-filter=customer]').selectOption('Alpha Ltd');assert.equal(await visible.count(),1);
  assert.match(await visible.first().textContent(),/₦50,000.00/);
  await root.locator('[data-filter-reset]').click();assert.equal(await visible.count(),2);
  await root.locator('button[data-group=draft]').click();assert.equal(await visible.count(),1);
  await root.locator('button[data-group=all]').click();
  await root.locator('[data-filter=query]').fill('INV-004');assert.equal(await visible.count(),1);
  await root.locator('[data-filter-reset]').click();
  const menu=visible.first().locator('.bh-register-menu');await menu.locator('summary').click();assert.equal(await menu.locator('.bh-register-menu-content').isVisible(),true);await page.keyboard.press('Escape');
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
  const hub=page.locator('.iw-client-menu > .iw-business-nav'),sales=hub.locator(':scope > .iw-sales-nav');
  assert.equal(await hub.count(),1);assert.equal(await sales.count(),1);assert.equal(await page.locator('.iw-client-menu > .iw-sales-nav').count(),0);
  assert.equal(await sales.locator('a').count(),8);assert.match(await sales.locator('[aria-current=page]').textContent(),/Invoices/);
  assert.equal(await hub.evaluate(el=>el.open),true);assert.equal(await sales.evaluate(el=>el.open),true);
  if(width>=1440){assert.equal(await sales.isVisible(),true);assert.equal(await page.locator('.bh-inv-tabs').isVisible(),false);await hub.locator(':scope > summary').click();assert.equal(await sales.isVisible(),false);await hub.locator(':scope > summary').click();await sales.locator(':scope > summary').click();assert.equal(await sales.locator('a').first().isVisible(),false);await sales.locator(':scope > summary').click();assert.equal(await sales.locator('a').first().isVisible(),true);}
  await page.screenshot({path:'test-results/sales-invoices-'+width+'.png',fullPage:true});
  await page.goto(url+'estimate');
  await root.locator('button[data-group=open]').click();assert.equal(await visible.count(),1);assert.match(await visible.first().textContent(),/Active/);
  await root.locator('button[data-group=draft]').click();assert.equal(await visible.count(),1);assert.match(await visible.first().textContent(),/Draft/);
  await root.locator('button[data-group=all]').click();assert.equal(await visible.count(),4);
  await root.locator('[data-filter=status]').selectOption('Converted');assert.equal(await visible.count(),1);
  await root.locator('[data-filter-reset]').click();
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
  await page.screenshot({path:'test-results/sales-estimates-'+width+'.png',fullPage:true});
 }
 assert.deepEqual(errors,[]);console.log('PASS: invoice balances, estimate states, filters, menus and responsive register at five widths');
}finally{await browser.close();}
