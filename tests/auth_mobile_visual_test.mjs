
import {chromium} from 'playwright';
import {resolve} from 'node:path';
import {pathToFileURL} from 'node:url';
const dir=resolve('docs/visual-qa/auth');
const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
try{
 for(const width of [320,390,768,1440]){
  const page=await browser.newPage({viewport:{width,height:850}});
  // Deliberately block all remote/local external assets: inline critical CSS must suffice.
  await page.route('**/*',r=>r.request().isNavigationRequest()?r.continue():r.abort());
  for(const name of ['root','pretty-login','query-login','register']){
   await page.goto(pathToFileURL(resolve(dir,name+'.html')).href);
   const result=await page.evaluate(()=>{
    const panel=document.querySelector('.iw-auth-panel'),input=document.querySelector('.iw-auth-form input:not([type=hidden]):not([type=checkbox])'),button=document.querySelector('.iw-auth-submit:not([hidden])');
    return {overflow:document.documentElement.scrollWidth>innerWidth+2,panel:panel.getBoundingClientRect().x,field:input.getBoundingClientRect().height,font:parseFloat(getComputedStyle(input).fontSize),button:getComputedStyle(button).backgroundColor};
   });
   if(result.overflow||result.panel<8||result.field<44||result.font<16||result.button!=='rgb(199, 79, 11)')throw Error(name+' '+width+' '+JSON.stringify(result));
   if(name==='root'){await page.locator('[data-iw-password]').click();if(await page.locator('#iwLoginPassword').getAttribute('type')!=='text')throw Error('Password toggle failed');}
   if(width===390||width===1440)await page.screenshot({path:resolve(dir,name+'-'+width+'.png'),fullPage:true});
  }
  await page.close();
 }
}finally{await browser.close();}
console.log('PASS standalone auth across four widths even with all external assets blocked.');
