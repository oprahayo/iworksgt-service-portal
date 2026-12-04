import {chromium} from 'playwright';
import assert from 'node:assert/strict';
import path from 'node:path';
const browser=await chromium.launch();
try{
 const page=await browser.newPage({hasTouch:true,serviceWorkers:'block'});const errors=[];page.on('pageerror',e=>errors.push(e.message));
 await page.route('https://**',r=>r.abort());
 await page.route('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',r=>r.fulfill({path:path.resolve('node_modules/bootstrap/dist/css/bootstrap.min.css'),contentType:'text/css'}));
 const url='http://127.0.0.1:8098/tests/iw_workspace_fixture.php';
 for(const width of [320,390,768,1024,1440]){
  await page.setViewportSize({width,height:820});
  await page.goto(url+'?mode=returning');
  const home=page.locator('#iwWorkspace');
  assert.equal(await home.isVisible(),true);assert.equal(await home.locator('.iwh-app').count(),12);
  assert.equal(await home.locator('.iwh-verified').count(),1);
  assert.equal(await home.locator('.iwh-app-lock').count(),0);
  assert.match(await home.textContent(),/Website project/);
  assert.equal(await home.locator('a[href="business-hub.php?id=17"]').count(),1);
  assert.equal(await page.locator('#clientServiceGrid').count(),0);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
  assert.equal(await home.locator('.iwh-app[href="business-invoicing.php"]').isVisible(),true);
  await page.screenshot({path:'test-results/iworks-returning-'+width+'.png',fullPage:true});
  await page.goto(url);
  assert.equal(await home.locator('.iwh-app-lock').count(),8);
  assert.equal(await home.locator('.iwh-verified').count(),0);
  assert.match(await home.textContent(),/Set up Business Hub/);
  assert.match(await home.textContent(),/No recent orders/);
  await page.goto(url+'?mode=order');
  assert.match(await home.textContent(),/Keep your business moving/);
  assert.match(await home.textContent(),/Website project/);
  await page.goto(url+'?mode=unavailable');
  assert.match(await home.textContent(),/temporarily unavailable/);
  await page.goto(url+'?section=services');
  assert.equal(await home.count(),0);assert.equal(await page.locator('#clientServiceGrid').isVisible(),true);
  assert.match(await page.locator('h1').textContent(),/iWorks services/);
  if(width<768){
   assert.equal(await page.locator('.iw-mobile-tabs [aria-current=page]').count(),1);
   assert.match(await page.locator('.iw-mobile-tabs [aria-current=page]').textContent(),/Services/);
  }
  await page.locator('#clientServiceSearch').fill('nomatch');assert.equal(await page.locator('#clientServiceEmpty').isVisible(),true);
 }
 assert.deepEqual(errors,[]);console.log('PASS: home-first workspace, actual business verification state, recent orders, access restrictions, catalogue separation and responsive layouts');
}finally{await browser.close();}
