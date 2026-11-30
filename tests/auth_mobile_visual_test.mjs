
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
  for(const name of ['root','pretty-login','query-login','register','otp','otp-login']){
   await page.goto(pathToFileURL(resolve(dir,name+'.html')).href);
   const result=await page.evaluate(()=>{
    const panel=document.querySelector('.iw-auth-panel'),input=document.querySelector('.iw-auth-form input:not([type=hidden]):not([type=checkbox])'),button=document.querySelector('.iw-auth-submit:not([hidden])');
    return {overflow:document.documentElement.scrollWidth>innerWidth+2,panel:panel.getBoundingClientRect().x,field:input.getBoundingClientRect().height,font:parseFloat(getComputedStyle(input).fontSize),button:getComputedStyle(button).backgroundColor};
   });
   if(result.overflow||result.panel<8||result.field<44||result.font<16||result.button!=='rgb(199, 79, 11)')throw Error(name+' '+width+' '+JSON.stringify(result));
   if(name==='root'){await page.locator('[data-iw-password]').click();if(await page.locator('#iwLoginPassword').getAttribute('type')!=='text')throw Error('Password toggle failed');}
   if(name.startsWith('otp')){
    if(await page.locator('.iw-otp-panel h1').count()!==1||await page.locator('.brand-hero').count()!==0)throw Error('Duplicate OTP title');
    await page.locator('#otp_code').fill('012345');
    if(await page.locator('#otp_code').inputValue()!=='012345')throw Error('OTP leading zero lost');
    if(await page.locator('#remember_30days').count()!==1)throw Error('Trust control missing');
    if(name==='otp'){await page.locator('#otpResendBtn').waitFor({state:'visible'});await page.waitForFunction(()=>!document.getElementById('otpResendBtn').disabled);}
    if(name==='otp-login'&&await page.locator('button').filter({hasText:'Try alternative delivery'}).count()!==1)throw Error('Fallback missing');
   }
   if(width===390||width===1440)await page.screenshot({path:resolve(dir,name+'-'+width+'.png'),fullPage:true});
  }
  await page.close();
 }
}finally{await browser.close();}
console.log('PASS standalone auth across four widths even with all external assets blocked.');
