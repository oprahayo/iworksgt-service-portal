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
  assert.equal(await home.isVisible(),true);assert.equal(await home.locator('.iwh-app').count(),15);
  assert.equal(await home.locator('.iwh-grid').count(),1);
  assert.equal(await home.locator('.iwh-app-icon>svg').count(),15);
  assert.equal(await home.locator('.iwh-app-lock').count(),0);
  assert.doesNotMatch(await home.textContent(),/Website project|Example Company|Verified business|Recent orders|Account & services/);
  assert.equal(await home.locator('a[href="business-hub.php"]').count(),1);
  const links=await home.locator('.iwh-app').evaluateAll(nodes=>nodes.map(n=>n.getAttribute('href')));assert.equal(new Set(links).size,15);
  assert.equal(await home.locator('.iwh-grid').evaluate(el=>getComputedStyle(el).gridTemplateColumns.split(' ').length),width<768?3:5);
  assert.equal(await page.locator('#clientServiceGrid').count(),0);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
  assert.equal(await home.locator('.iwh-app[href="business-invoicing.php"]').isVisible(),true);
  await page.screenshot({path:'test-results/iworks-returning-'+width+'.png',fullPage:true});
  await page.goto(url);
  assert.equal(await home.locator('.iwh-app-lock').count(),8);
  assert.equal(await home.locator('.iwh-verified').count(),0);
  assert.match(await home.textContent(),/Welcome to your iWorks/);
  assert.equal(await home.locator('.iwh-app').count(),15);
  await page.goto(url+'?mode=order');
  assert.equal(await home.locator('.iwh-app').count(),15);
  assert.doesNotMatch(await home.textContent(),/Website project/);
  await page.goto(url+'?mode=unavailable');
  assert.equal(await home.locator('.iwh-app-lock').count(),9);
  await page.goto(url+'?section=services');
  assert.equal(await home.count(),0);assert.equal(await page.locator('#clientServiceGrid').isVisible(),true);
  assert.match(await page.locator('h1').textContent(),/iWorks services/);
  if(width<768){
   assert.equal(await page.locator('.iw-mobile-tabs [aria-current=page]').count(),1);
   assert.match(await page.locator('.iw-mobile-tabs [aria-current=page]').textContent(),/Services/);
  }
  await page.locator('#clientServiceSearch').fill('nomatch');assert.equal(await page.locator('#clientServiceEmpty').isVisible(),true);
 }
 assert.deepEqual(errors,[]);console.log('PASS: home-first workspace, one-tap grid, unique destinations, access restrictions, catalogue separation and responsive layouts');
}finally{await browser.close();}
