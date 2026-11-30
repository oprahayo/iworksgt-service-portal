import {chromium} from 'playwright';
import {resolve,join} from 'node:path';
import {readFileSync,existsSync} from 'node:fs';
import assert from 'node:assert/strict';
const dir=resolve('docs/visual-qa/auth');
const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
const png=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aCJ8AAAAASUVORK5CYII=','base64');
const origin='https://portal-fixture.invalid';
try{
 for(const width of [320,390,768,991]){
  for(const role of ['admin','client']){
   const page=await browser.newPage({viewport:{width,height:640}});
   await page.route('**/*',async r=>{
    const u=new URL(r.request().url()),path=u.pathname;
    if(path.endsWith('/bootstrap.min.css'))return r.fulfill({contentType:'text/css',body:readFileSync(join(dir,'bootstrap.css'))});
    if(path.endsWith('/bootstrap.bundle.min.js'))return r.fulfill({contentType:'application/javascript',body:readFileSync(join(dir,'bootstrap.js'))});
    if(u.origin===origin&&path==='/index.php'&&r.request().isNavigationRequest())return r.fulfill({contentType:'text/html',body:readFileSync(join(dir,'portal-'+role+'.html'))});
    if(u.origin===origin&&path==='/preview.php'){
      const image=u.searchParams.get('id')==='902';
      if(u.searchParams.get('mode')==='meta')return r.fulfill({json:{success:true,kind:image?'image':'pdf',name:image?'Image.png':'Very-long-filename-for-mobile.pdf',mime:image?'image/png':'application/pdf',size:128}});
      return r.fulfill({contentType:image?'image/png':'application/pdf',body:image?png:Buffer.from('%PDF-1.4\n%%EOF\n')});
    }
    const asset=path.startsWith('/assets/')?resolve('.'+path):null;
    if(asset&&asset.startsWith(resolve('assets')+'/')&&existsSync(asset)&&path.endsWith('.css'))return r.fulfill({contentType:'text/css',body:readFileSync(asset)});
    // Real local styles, bootstrap and fixture data only. No live portal requests.
    return r.abort();
   });
   await page.goto(origin+'/index.php?page=dashboard');
   const side=page.locator('#portalSidebar'),open=page.locator('#sidebarOpenBtn'),close=page.locator('#sidebarCloseBtn');
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false,role+' top-level overflow '+width);
   const actions=await page.locator('.portal-topbar').evaluate(el=>({width:el.getBoundingClientRect().width,scroll:el.scrollWidth}));
   assert.ok(actions.scroll<=actions.width+2,role+' header overflow '+width+JSON.stringify(actions));
   await page.locator('[data-iw-account-menu] summary').click();
   assert.equal(await page.locator('[data-iw-account-menu] a[href="logout.php"]').isVisible(),true);
   assert.equal(await page.locator('[data-iw-account-menu] a').filter({hasText:'My profile'}).isVisible(),true);
   await page.keyboard.press('Escape');
   assert.equal(await page.locator('[data-iw-account-menu]').getAttribute('open'),null);
   await open.click();
   await page.waitForFunction(()=>Math.abs(document.getElementById('portalSidebar').getBoundingClientRect().left)<1);
   const box=await side.boundingBox();assert.ok(box.width>=width-1&&box.height>=639,role+' menu must fill viewport '+JSON.stringify(box));
   assert.equal(await open.getAttribute('aria-expanded'),'true');
   await side.evaluate(el=>el.scrollTop=el.scrollHeight);
   const logout=side.locator('a[href="logout.php"]'),logoutBox=await logout.boundingBox();
   assert.ok(logoutBox.y>=0&&logoutBox.y+logoutBox.height<=641,role+' logout must be reachable '+JSON.stringify(logoutBox));
   if(role==='admin')assert.equal(await side.locator('.sidebar-bottom a').count(),3);
   await close.click();
   assert.equal(await open.getAttribute('aria-expanded'),'false');
   assert.equal(await page.locator('.portal-main').evaluate(el=>el.inert),false);
   await page.locator('#fixturePdf').click();
   const modal=page.locator('#globalFilePreviewModal');
   await modal.waitFor({state:'visible'});
   await page.locator('#filePreviewPdf').waitFor({state:'visible'});
   const preview=await page.locator('#filePreviewPdf').boundingBox(),content=await modal.locator('.modal-content').boundingBox();
   assert.ok(content.width>=width-1&&content.height>=639,role+' preview must be fullscreen '+JSON.stringify(content));
   assert.ok(preview.width>=width-2&&preview.height>=540,role+' document must use available viewport '+JSON.stringify(preview));
   assert.match(await page.locator('#filePreviewOpenBtn').getAttribute('href'),/preview\.php\?id=901$/);
   assert.match(await page.locator('#filePreviewDownloadBtn').getAttribute('href'),/download\.php\?id=901$/);
   await modal.locator('[aria-label="Close preview"]').click();await modal.waitFor({state:'hidden'});
   await page.locator('#fixtureImage').click();await page.locator('#filePreviewImage').waitFor({state:'visible'});
   const imageBox=await page.locator('#filePreviewImage').boundingBox();assert.ok(imageBox.width>=width-2&&imageBox.height>=540);
   await modal.locator('[aria-label="Close preview"]').click();await modal.waitFor({state:'hidden'});
   if(width===390)await page.screenshot({path:join(dir,'portal-'+role+'-'+width+'.png'),fullPage:true});
   await page.close();
  }
 }
 console.log('PASS admin and customer mobile menu, account dropdown and fullscreen PDF/image preview at 320, 390, 768 and 991px.');
}finally{await browser.close();}
