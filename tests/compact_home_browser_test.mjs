import { chromium } from 'playwright';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import assert from 'node:assert/strict';
const browser=await chromium.launch({headless:true});
try{
  const page=await browser.newPage({reducedMotion:'reduce'});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const open=async(name)=>page.goto(pathToFileURL(resolve('test-results/compact-home/'+name+'.html')).href);
  for(const width of [320,390,768,1024,1440]){
    await page.setViewportSize({width,height:900});
    for(const name of ['client-first','client-returning','public-services']){
      await open(name);
      const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1);
      assert.equal(overflow,false,name+' fits '+width);
      assert.equal(await page.locator('.iw-launch-side').count(),1);
      assert.equal(await page.locator('.iw-launch-cta').getAttribute('href'),'/services/business-launch');
      assert.match(await page.locator('.iw-launch-price').innerText(),/49,000.*99/s);
      if(width>=1024){
        const main=await page.locator('.iw-launch-main').boundingBox();
        const aside=await page.locator('.iw-launch-side').boundingBox();
        assert.ok(aside.x>=main.x+main.width-1,name+' sidebar at right');
      }
      if(name==='client-first'){
        assert.equal(await page.locator('#iwFirstWelcome').isVisible(),true);
        assert.equal(await page.locator('.iw-confetti').count(),0,'reduced motion');
        await page.locator('#iwDismissWelcome').click();
        assert.equal(await page.locator('#iwFirstWelcome').count(),0);
      }
      if(name==='client-returning'){
        assert.equal(await page.locator('#iwFirstWelcome').count(),0);
        await page.locator('#clientServiceSearch').fill('trademark');
        assert.equal(await page.locator('#clientServiceGrid article:visible').count(),1);
        await page.locator('#clientServiceSearch').fill('no-such-service');
        assert.equal(await page.locator('#clientServiceEmpty').isVisible(),true);
        await page.locator('#clientServiceSearch').fill('');
        await page.locator('#clientServiceCategory').selectOption('growth');
        assert.equal(await page.locator('#clientServiceGrid article:visible').count(),1);
      }
      await page.screenshot({path:'test-results/compact-home/'+name+'-'+width+'.png',fullPage:true});
      console.log('PASS '+name+' '+width);
    }
  }
  await page.emulateMedia({reducedMotion:'no-preference'});
  await page.setViewportSize({width:390,height:844});
  await open('client-first');
  assert.equal(await page.locator('.iw-confetti i').count(),42);
  await page.locator('.iw-confetti').waitFor({state:'detached',timeout:4500});
  assert.equal(await page.locator('.iw-confetti').count(),0);
  assert.deepEqual(errors,[]);
  console.log('PASS ribbon cleanup and no script errors');
}finally{await browser.close();}
