import { chromium } from 'playwright';
import assert from 'node:assert/strict';
const browser=await chromium.launch();
try{
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const width of [320,390,768,1440]){
  await page.setViewportSize({width,height:700});
  await page.goto('http://127.0.0.1:8098/tests/suite_launcher_fixture.php');
  await page.evaluate(()=>localStorage.clear());await page.reload();
  const root=page.locator('#iwSuite'),panel=page.locator('#iwSuitePanel'),trigger=root.locator('summary');
  await trigger.click();
  assert.equal(await panel.isVisible(),true);
  assert.equal(await root.locator('[data-app]').count(),14);
  assert.equal(await root.locator('[data-suite-group=favorites] [data-app]').count(),6);
  const bounds=await panel.boundingBox();assert.ok(bounds.x>=0&&bounds.x+bounds.width<=width+1&&bounds.y+bounds.height<=701);
  assert.equal(await panel.evaluate(el=>el.scrollWidth>el.clientWidth+1),false);
  await root.locator('.iw-suite-edit').click();
  await root.locator('[data-app=hub] .iw-suite-pin').click();
  assert.equal(await root.locator('[data-suite-group=more] [data-app=hub]').count(),1);
  await root.locator('[data-app=estimates] .iw-suite-pin').click();
  assert.equal(await root.locator('[data-suite-group=favorites] [data-app=estimates]').count(),1);
  await page.keyboard.press('Escape');
  assert.equal(await panel.isVisible(),false);assert.equal(await trigger.evaluate(el=>el===document.activeElement),true);
  await page.reload();await trigger.click();
  assert.equal(await root.locator('[data-suite-group=favorites] [data-app=estimates]').count(),1);
  assert.equal(await root.locator('[data-app=invoice] a').getAttribute('href'),'business-invoicing.php');
  await page.mouse.click(2,2);assert.equal(await panel.isVisible(),false);
  await page.goto('http://127.0.0.1:8098/tests/suite_launcher_fixture.php?account=2&dark=1');await trigger.click();
  assert.equal(await root.locator('[data-suite-group=favorites] [data-app=hub]').count(),1);
  assert.equal(await root.locator('[data-suite-group=more] [data-app=estimates]').count(),1);
  await page.keyboard.press('Escape');
  const nav=page.locator('.iw-mobile-tabs');
  assert.equal(await nav.isVisible(),width<768);
  if(width<768){
    const bounds=await nav.boundingBox();assert.ok(bounds.x>=0&&bounds.x+bounds.width<=width+1&&bounds.y+bounds.height<=701);
    assert.equal(await nav.locator('a').count(),4);
    await nav.locator('[data-iw-open-apps]').click();
    assert.equal(await panel.isVisible(),true);
    await nav.locator('[data-iw-open-apps]').click();
    assert.equal(await panel.isVisible(),false);
  }
  await trigger.click();
  await page.screenshot({path:'test-results/suite-'+width+'.png'});
 }
 await page.setViewportSize({width:390,height:700});
 await page.emulateMedia({reducedMotion:'reduce'});
 await page.goto('http://127.0.0.1:8098/tests/suite_launcher_fixture.php');
 await page.locator('#iwSuite summary').click();
 assert.equal(await page.locator('#iwSuitePanel').evaluate(el=>getComputedStyle(el).animationName),'none');
 await page.keyboard.press('Escape');
 await page.emulateMedia({reducedMotion:'no-preference'});
 await page.locator('#iwSuite summary').click();
 assert.equal(await page.locator('#iwSuitePanel').evaluate(el=>getComputedStyle(el).animationName),'iw-pop-in');
 await page.keyboard.press('Escape');
 const previousScope=await page.locator('#iwSuite').getAttribute('data-scope');
 await Promise.all([page.waitForURL(url=>url.pathname.endsWith('/suite_launcher_fixture.php')&&url.searchParams.get('account')==='2'),page.locator('#nextPage').click()]);
 assert.notEqual(await page.locator('#iwSuite').getAttribute('data-scope'),previousScope);
 assert.equal(await page.locator('#iwSuite').count(),1);
 assert.deepEqual(errors,[]);console.log('PASS: responsive launcher, favorites persistence, account isolation and keyboard dismissal');
}finally{await browser.close();}
