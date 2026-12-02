import { chromium } from 'playwright';
import { pathToFileURL } from 'node:url';
import { resolve } from 'node:path';
import assert from 'node:assert/strict';
const browser=await chromium.launch();
try{
 const page=await browser.newPage();
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const width of [320,390,768,1024,1440]){
   await page.setViewportSize({width,height:900});
   for(const region of ['ES','NG']){
     await page.goto(pathToFileURL(resolve('test-results/launch/'+region+'.html')).href);
     assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false,'Page overflow '+width);
     assert.equal(await page.locator('.iw-launch-plan').count(),3);
     await page.locator('[data-launch-choose="professional"]').click();
     const marketFee=region==='ES'?'$599':'₦349,000';
     assert.match(await page.locator('[data-launch-total]').innerText(),new RegExp(marketFee.replace('$','\\$')));
     await page.locator('[name=launch_residence]').selectOption('nigeria');
     assert.ok((await page.locator('[data-launch-total]').innerText()).includes(marketFee));
     assert.equal(await page.locator('.iw-selected-plan').count(),1);
     await page.locator('[name=launch_ownership]').selectOption('foreign');
     assert.match(await page.locator('[data-launch-total]').innerText(),/Custom quotation/);
     await page.locator('[name=launch_ownership]').selectOption('nigerian');
     await page.locator('[name=launch_activity]').fill('Example consulting business');
     await page.locator('[data-launch-next]').click();
     assert.equal(await page.locator('[data-launch-step="2"]').isVisible(),true);
     assert.equal(await page.locator('[data-launch-step="1"]').isVisible(),false);
     await page.locator('[data-launch-back]').click();
     assert.equal(await page.locator('[data-launch-step="1"]').isVisible(),true);
     await page.screenshot({path:'test-results/launch/'+region+'-'+width+'.png',fullPage:true});
     console.log('PASS '+region+' '+width);
   }
 }
 assert.deepEqual(errors,[]);
}finally{await browser.close();}
